import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/member/data/member_repository.dart';
import '../features/reception/data/reception_repository.dart';
import '../features/trainer/data/trainer_repository.dart';
import 'db/app_database.dart';
import 'network/api_client.dart';
import 'storage/prefs.dart';
import 'storage/secure_store.dart';
import 'sync/sync_service.dart';

/// Overridden in main() with the loaded instance.
final prefsProvider = Provider<Prefs>((ref) => throw UnimplementedError('prefsProvider must be overridden'));
final secureStoreProvider = Provider<SecureStore>((ref) => SecureStore());
final dbProvider = Provider<AppDatabase>((ref) {
  final db = AppDatabase();
  ref.onDispose(db.close);
  return db;
});

class LocaleNotifier extends Notifier<Locale> {
  @override
  Locale build() => ref.read(prefsProvider).locale;

  Future<void> set(Locale l) async {
    state = l;
    await ref.read(prefsProvider).setLocale(l);
  }
}

final localeProvider = NotifierProvider<LocaleNotifier, Locale>(LocaleNotifier.new);

class ThemeModeNotifier extends Notifier<ThemeMode> {
  @override
  ThemeMode build() => ref.read(prefsProvider).themeMode;

  Future<void> set(ThemeMode m) async {
    state = m;
    await ref.read(prefsProvider).setThemeMode(m);
  }
}

final themeModeProvider = NotifierProvider<ThemeModeNotifier, ThemeMode>(ThemeModeNotifier.new);

final apiClientProvider = Provider<ApiClient>((ref) {
  final secure = ref.read(secureStoreProvider);
  return ApiClient(
    token: secure.token,
    locale: () => ref.read(localeProvider).languageCode,
    onUnauthorized: () => ref.read(authProvider.notifier).expire(),
  );
});

final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => AuthRepository(ref.read(apiClientProvider), ref.read(secureStoreProvider), ref.read(prefsProvider)),
);

sealed class AuthState {
  const AuthState();
}

class AuthUnknown extends AuthState {
  const AuthUnknown();
}

class SignedOut extends AuthState {
  const SignedOut({this.expired = false});

  final bool expired;
}

class SignedIn extends AuthState {
  const SignedIn(this.user);

  final AppUser user;
}

class AuthNotifier extends Notifier<AuthState> {
  @override
  AuthState build() {
    unawaited(_restore());
    return const AuthUnknown();
  }

  Future<void> _restore() async {
    final repo = ref.read(authRepositoryProvider);
    final user = await repo.restore();
    state = user == null ? const SignedOut() : SignedIn(user);
    if (user != null) {
      try {
        state = SignedIn(await repo.refresh());
      } catch (_) {
        // offline: keep the cached user
      }
    }
  }

  Future<void> login(String phone, String password) async {
    state = SignedIn(await ref.read(authRepositoryProvider).login(phone, password));
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
    await ref.read(dbProvider).clearMirror();
    state = const SignedOut();
  }

  void expire() {
    if (state is SignedIn) {
      unawaited(ref.read(secureStoreProvider).clear());
      state = const SignedOut(expired: true);
    }
  }
}

final authProvider = NotifierProvider<AuthNotifier, AuthState>(AuthNotifier.new);

final connectivityProvider = StreamProvider<bool>((ref) async* {
  final c = Connectivity();
  bool online(List<ConnectivityResult> r) => r.any((x) => x != ConnectivityResult.none);
  yield online(await c.checkConnectivity());
  yield* c.onConnectivityChanged.map(online);
});

final pendingCountProvider = StreamProvider<int>((ref) => ref.watch(dbProvider).watchPendingCount());

final receptionRepositoryProvider = Provider<ReceptionRepository>(
  (ref) => ReceptionRepository(ref.read(dbProvider), ref.read(prefsProvider)),
);

final memberRepositoryProvider = Provider<MemberRepository>(
  (ref) => MemberRepository(ref.read(apiClientProvider), ref.read(prefsProvider)),
);

final trainerRepositoryProvider = Provider<TrainerRepository>((ref) => TrainerRepository(ref.read(apiClientProvider)));

/// The section this reception device scans for (remembered on the device).
class SectionNotifier extends Notifier<int?> {
  @override
  int? build() => ref.read(prefsProvider).sectionId;

  Future<void> choose(int? id) async {
    await ref.read(prefsProvider).setSectionId(id);
    state = id;
  }
}

final sectionProvider = NotifierProvider<SectionNotifier, int?>(SectionNotifier.new);

final membersCountProvider = StreamProvider<int>((ref) => ref.watch(dbProvider).watchMembersCount());

final syncServiceProvider = Provider<SyncService>(
  (ref) => SyncService(
    db: ref.read(dbProvider),
    api: ref.read(apiClientProvider),
    prefs: ref.read(prefsProvider),
    repo: ref.read(receptionRepositoryProvider),
  ),
);

/// Runs a reception sync. Overridden with a no-op in widget tests.
final syncNowProvider = Provider<Future<SyncState> Function()>((ref) {
  return () => ref.read(syncServiceProvider).run();
});

/// Reception: syncs when connectivity returns and every minute while the app is open.
final autoSyncProvider = Provider<void>((ref) {
  ref.listen<AsyncValue<bool>>(connectivityProvider, (prev, next) {
    if (next.value == true && prev?.value != true) unawaited(ref.read(syncNowProvider)());
  });
  final timer = Timer.periodic(const Duration(minutes: 1), (_) => unawaited(ref.read(syncNowProvider)()));
  ref.onDispose(timer.cancel);
  unawaited(ref.read(syncNowProvider)());
});
