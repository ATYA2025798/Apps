import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/distributor/data/distributor_repository.dart';
import '../features/donor/data/donor_repository.dart';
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
    if (user != null) await _own(user);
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
    final user = await ref.read(authRepositoryProvider).login(phone, password);
    await _own(user);
    state = SignedIn(user);
  }

  /// One phone, two distributors: each uploads only the meals he recorded.
  Future<void> _own(AppUser user) async {
    final prefs = ref.read(prefsProvider);
    if (prefs.claimsOwner == user.id) return;
    await ref.read(dbProvider).switchOwner(prefs.claimsOwner, user.id);
    await prefs.setClaimsOwner(user.id);
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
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

final distributorRepositoryProvider = Provider<DistributorRepository>(
  (ref) => DistributorRepository(ref.read(dbProvider), ref.read(prefsProvider)),
);

final pointsApiProvider = Provider<PointsApi>((ref) => PointsApi(ref.read(apiClientProvider)));

final donorRepositoryProvider = Provider<DonorRepository>((ref) => DonorRepository(ref.read(apiClientProvider)));

/// The distribution point the distributor works at today (remembered on the device).
class PointNotifier extends Notifier<int?> {
  @override
  int? build() => ref.read(prefsProvider).pointId;

  /// null opens the picker. The batch of the current point is dropped only when another point is chosen, so going back
  /// to the same one works offline.
  Future<void> choose(int? id) async {
    if (id != null && ref.read(distributorRepositoryProvider).today?.pointId != id) await ref.read(prefsProvider).setTodayJson(null);
    await ref.read(prefsProvider).setPointId(id);
    state = id;
  }
}

final pointProvider = NotifierProvider<PointNotifier, int?>(PointNotifier.new);

/// Bumped after every sync so screens re-read the cached /today payload.
class TodayVersion extends Notifier<int> {
  @override
  int build() => 0;

  void bump() => state++;
}

final todayVersionProvider = NotifierProvider<TodayVersion, int>(TodayVersion.new);

final syncServiceProvider = Provider<SyncService>(
  (ref) => SyncService(
    db: ref.read(dbProvider),
    api: ref.read(apiClientProvider),
    prefs: ref.read(prefsProvider),
    repo: ref.read(distributorRepositoryProvider),
  ),
);

/// Runs a sync and tells listeners that /today may have changed. Overridden with a no-op in widget tests.
final syncNowProvider = Provider<Future<SyncState> Function()>((ref) {
  return () async {
    final s = await ref.read(syncServiceProvider).run();
    ref.read(todayVersionProvider.notifier).bump();
    return s;
  };
});

/// Sends a meal just recorded, so other phones and the kitchen know at once. A no-op in widget tests.
final pushNowProvider = Provider<Future<void> Function()>((ref) {
  return () async {
    await ref.read(syncServiceProvider).pushNow();
    ref.read(todayVersionProvider.notifier).bump();
  };
});

/// Syncs when connectivity returns and every minute while the distributor app is open.
final autoSyncProvider = Provider<void>((ref) {
  ref.listen<AsyncValue<bool>>(connectivityProvider, (prev, next) {
    if (next.value == true && prev?.value != true) unawaited(ref.read(syncNowProvider)());
  });
  final timer = Timer.periodic(const Duration(minutes: 1), (_) => unawaited(ref.read(syncNowProvider)()));
  ref.onDispose(timer.cancel);
  unawaited(ref.read(syncNowProvider)());
});
