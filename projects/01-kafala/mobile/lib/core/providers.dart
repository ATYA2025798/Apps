import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import 'config.dart';
import 'db/app_database.dart';
import 'network/api_client.dart';
import 'storage/prefs.dart';
import 'storage/secure_store.dart';
import 'sync/sync_service.dart';
import 'sync/tus_uploader.dart';
import 'sync/upload_queue.dart';
import 'sync/video_compressor.dart';

/// Overridden in main() with the loaded instance.
final prefsProvider = Provider<Prefs>((ref) => throw UnimplementedError('prefsProvider must be overridden'));
final secureStoreProvider = Provider<SecureStore>((ref) => SecureStore());

/// Each user of a shared phone has his own database, so what one agent has not sent yet waits for him
/// and never leaves under the name of the next one. The first user keeps the original file.
String databaseNameFor(Prefs prefs, int? userId) {
  if (userId == null) return 'kafala';
  if (prefs.firstUserId == null) unawaited(prefs.setFirstUserId(userId));
  return (prefs.firstUserId ?? userId) == userId ? 'kafala' : 'kafala_$userId';
}

final openDatabaseProvider = Provider<AppDatabase Function(String name)>((ref) => AppDatabase.named);

final dbProvider = Provider<AppDatabase>((ref) {
  final userId = ref.watch(authProvider.select((s) => s is SignedIn ? s.user.id : null));
  final db = ref.read(openDatabaseProvider)(databaseNameFor(ref.read(prefsProvider), userId));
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

final syncServiceProvider = Provider<SyncService>((ref) {
  final api = ref.read(apiClientProvider);
  final tusDio = Dio(BaseOptions(baseUrl: AppConfig.apiBaseUrl, connectTimeout: const Duration(seconds: 20)));
  tusDio.interceptors.add(
    InterceptorsWrapper(
      onRequest: (o, h) async {
        final t = await ref.read(secureStoreProvider).token();
        if (t != null) o.headers['Authorization'] = 'Bearer $t';
        h.next(o);
      },
    ),
  );
  final db = ref.watch(dbProvider);
  final sync = SyncService(
    db: db,
    api: api,
    prefs: ref.read(prefsProvider),
    uploads: UploadQueue(
      db: db,
      tus: TusUploader(tusDio),
      compressor: NativeVideoCompressor(),
      attach: (uuid, uploadId) => api.patch('/agent/deliveries/$uuid/video', data: {'upload_id': uploadId}),
    ),
  );
  ref.onDispose(sync.stop);
  return sync;
});

/// Runs a sync when connectivity returns and every 2 minutes while the agent app is open.
final autoSyncProvider = Provider<void>((ref) {
  if (!ref.watch(authProvider.select((s) => s is SignedIn))) return;
  final sync = ref.watch(syncServiceProvider);
  ref.listen<AsyncValue<bool>>(connectivityProvider, (prev, next) {
    if (next.value == true && prev?.value != true) unawaited(sync.run());
  });
  final timer = Timer.periodic(const Duration(minutes: 2), (_) => unawaited(sync.run()));
  ref.onDispose(timer.cancel);
  unawaited(sync.run());
});
