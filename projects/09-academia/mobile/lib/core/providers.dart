import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/academy/data/models.dart';
import '../features/academy/data/student_repository.dart';
import '../features/trainer/data/trainer_models.dart';
import '../features/trainer/data/trainer_repository.dart';
import 'network/api_client.dart';
import 'network/cached_api.dart';
import 'storage/prefs.dart';
import 'storage/secure_store.dart';

/// Overridden in main() with the loaded instance.
final prefsProvider = Provider<Prefs>((ref) => throw UnimplementedError('prefsProvider must be overridden'));
final secureStoreProvider = Provider<SecureStore>((ref) => SecureStore());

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

final cachedApiProvider = Provider<CachedApi>((ref) => CachedApi(ref.read(apiClientProvider), ref.read(prefsProvider)));

final studentRepositoryProvider = Provider<StudentRepository>(
  (ref) => StudentRepository(ref.read(apiClientProvider), ref.read(cachedApiProvider)),
);

final catalogRepositoryProvider = Provider<CatalogRepository>((ref) => CatalogRepository(ref.read(cachedApiProvider)));

final trainerRepositoryProvider = Provider<TrainerRepository>(
  (ref) => TrainerRepository(ref.read(apiClientProvider), ref.read(cachedApiProvider)),
);

/// (data, stale) pairs: stale = shown from the offline copy.
final enrollmentsProvider = FutureProvider.autoDispose<(List<Enrollment>, bool)>(
  (ref) => ref.read(studentRepositoryProvider).enrollments(),
  retry: noAutoRetry,
);
final scheduleProvider = FutureProvider.autoDispose<(List<Session>, bool)>(
  (ref) => ref.read(studentRepositoryProvider).schedule(),
  retry: noAutoRetry,
);
final installmentsProvider = FutureProvider.autoDispose<(List<Installment>, bool)>(
  (ref) => ref.read(studentRepositoryProvider).installments(),
  retry: noAutoRetry,
);
final certificatesProvider = FutureProvider.autoDispose<(List<Certificate>, bool)>(
  (ref) => ref.read(studentRepositoryProvider).certificates(),
  retry: noAutoRetry,
);
final coursesProvider = FutureProvider.autoDispose<(List<Course>, bool)>(
  (ref) => ref.read(catalogRepositoryProvider).courses(),
  retry: noAutoRetry,
);
final trainerGroupsProvider = FutureProvider.autoDispose<(List<GroupInfo>, bool)>(
  (ref) => ref.read(trainerRepositoryProvider).groups(),
  retry: noAutoRetry,
);
final groupSessionsProvider = FutureProvider.autoDispose.family<List<Session>, int>(
  (ref, groupId) => ref.read(trainerRepositoryProvider).sessions(groupId),
  retry: noAutoRetry,
);
final groupStudentsProvider = FutureProvider.autoDispose.family<List<StudentProgress>, int>(
  (ref, groupId) => ref.read(trainerRepositoryProvider).students(groupId),
  retry: noAutoRetry,
);
final sessionRosterProvider = FutureProvider.autoDispose.family<(Session, List<RosterRow>), int>(
  (ref, sessionId) => ref.read(trainerRepositoryProvider).attendance(sessionId),
  retry: noAutoRetry,
);

/// Current time; overridden in tests.
final clockProvider = Provider<DateTime Function()>((ref) => DateTime.now);

/// Builds the camera scanner; widget tests replace it (no camera in tests). Calls [onCode] with the raw text.
typedef ScannerBuilder = Widget Function(BuildContext context, void Function(String code) onCode);
final scannerBuilderProvider = Provider<ScannerBuilder?>((ref) => null);

/// Screens show an explicit "retry" button (and fall back to cached data), so failed loads are not
/// retried automatically in the background.
Duration? noAutoRetry(int retryCount, Object error) => null;
