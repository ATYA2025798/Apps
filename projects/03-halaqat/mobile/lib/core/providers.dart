import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/parent/data/parent_repository.dart';
import '../features/student/data/student_repository.dart';
import '../features/teacher/data/teacher_repository.dart';
import 'db/app_database.dart';
import 'network/api_client.dart';
import 'network/cached_api.dart';
import 'quran/quran_meta.dart';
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
  (ref) => AuthRepository(ref.read(apiClientProvider), ref.read(secureStoreProvider), ref.read(prefsProvider), ref.read(dbProvider)),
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
    unawaited(ref.read(syncNowProvider)()); // records kept for him since the last time go up now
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

final cachedApiProvider = Provider<CachedApi>((ref) => CachedApi(ref.read(apiClientProvider), ref.read(dbProvider)));

final teacherRepositoryProvider = Provider<TeacherRepository>(
  (ref) => TeacherRepository(ref.read(dbProvider), ref.read(cachedApiProvider)),
);

final studentRepositoryProvider = Provider<StudentRepository>((ref) => StudentRepository(ref.read(cachedApiProvider)));

final parentRepositoryProvider = Provider<ParentRepository>(
  (ref) => ParentRepository(ref.read(cachedApiProvider), ref.read(apiClientProvider)),
);

/// Bundled Tanzil metadata (surahs + 604 pages), loaded once.
final quranMetaProvider = FutureProvider<QuranMeta>((ref) => QuranMeta.load());

/// Bumped after every sync so screens re-fetch.
class DataVersion extends Notifier<int> {
  @override
  int build() => 0;

  void bump() => state++;
}

final dataVersionProvider = NotifierProvider<DataVersion, int>(DataVersion.new);

final syncServiceProvider = Provider<SyncService>(
  (ref) => SyncService(db: ref.read(dbProvider), api: ref.read(apiClientProvider), prefs: ref.read(prefsProvider)),
);

/// Runs a sync and tells listeners that server data may have changed. Overridden with a no-op in widget tests.
final syncNowProvider = Provider<Future<SyncState> Function()>((ref) {
  return () async {
    if (ref.read(authProvider) is! SignedIn) return SyncState.idle;
    final s = await ref.read(syncServiceProvider).run();
    ref.read(dataVersionProvider.notifier).bump();
    return s;
  };
});

/// Syncs when connectivity returns and every two minutes while the teacher app is open.
final autoSyncProvider = Provider<void>((ref) {
  ref.listen<AsyncValue<bool>>(connectivityProvider, (prev, next) {
    if (next.value == true && prev?.value != true) unawaited(ref.read(syncNowProvider)());
  });
  final timer = Timer.periodic(const Duration(minutes: 2), (_) => unawaited(ref.read(syncNowProvider)()));
  ref.onDispose(timer.cancel);
  unawaited(ref.read(syncNowProvider)());
});

/// Coming back to the app after hours or days: send what waits and load fresh numbers (new day, new alerts).
final resumeProvider = Provider<void>((ref) {
  final listener = AppLifecycleListener(onResume: () => unawaited(ref.read(syncNowProvider)()));
  ref.onDispose(listener.dispose);
});

/// Screens show an explicit "retry" button (and fall back to cached data), so failed loads are not
/// retried automatically in the background.
Duration? noAutoRetry(int retryCount, Object error) => null;
