import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/donor/data/donor_repository.dart';
import '../features/donor/data/models.dart';
import 'config.dart';
import 'location.dart';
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

  Future<void> verifyOtp(String phone, String code) async {
    state = SignedIn(await ref.read(authRepositoryProvider).verifyOtp(phone, code));
  }

  /// After the registration form: the router then leaves /register.
  Future<void> profileSaved(String name) async {
    final s = state;
    if (s is! SignedIn) return;
    final user = s.user.copyWith(name: name, hasDonorProfile: true);
    await ref.read(authRepositoryProvider).remember(user);
    state = SignedIn(user);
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

final donorRepositoryProvider = Provider<DonorRepository>(
  (ref) => DonorRepository(ref.read(apiClientProvider), ref.read(cachedApiProvider)),
);

final locationServiceProvider = Provider<LocationService>((ref) => GeolocatorLocationService());

/// The donor's profile + eligibility (home screen, account). Invalidate after saving.
final profileProvider = FutureProvider.autoDispose<({DonorProfile profile, bool stale})>(
  (ref) => ref.read(donorRepositoryProvider).profile(),
  retry: noAutoRetry,
);

final nearbyProvider = FutureProvider.autoDispose<({List<BloodRequestItem> items, bool stale})>(
  (ref) => ref.read(donorRepositoryProvider).nearby(),
  retry: noAutoRetry,
);

final requestProvider = FutureProvider.autoDispose.family<BloodRequestItem, int>(
  (ref, id) => ref.read(donorRepositoryProvider).request(id),
  retry: noAutoRetry,
);

final donationsProvider = FutureProvider.autoDispose<({List<DonationItem> items, int count, int lives, bool stale})>(
  (ref) => ref.read(donorRepositoryProvider).donations(),
  retry: noAutoRetry,
);

final citiesProvider = FutureProvider<List<String>>((ref) => ref.read(donorRepositoryProvider).cities(), retry: noAutoRetry);

final notificationsProvider = FutureProvider.autoDispose<({List<NotificationItem> items, int unread})>(
  (ref) => ref.read(donorRepositoryProvider).notifications(),
  retry: noAutoRetry,
);

/// Everything on screen that a new notification makes old.
void refreshDonorData(Ref ref) {
  ref.invalidate(profileProvider);
  ref.invalidate(nearbyProvider);
  ref.invalidate(donationsProvider);
  ref.invalidate(notificationsProvider);
  ref.invalidate(requestProvider);
}

/// Unread badge, refreshed every [AppConfig.pollInterval] while the app is open (also where push cannot work).
final unreadPollerProvider = StreamProvider.autoDispose<int>((ref) async* {
  final repo = ref.read(donorRepositoryProvider);
  final tick = ref.read(pollTickProvider);
  int? last;
  Future<int> load() async {
    try {
      final unread = (await repo.notifications()).unread;
      // Something happened (new request, cancelled, donation confirmed): what is on screen is old now.
      if (last != null && unread > last!) {
        refreshDonorData(ref);
      }
      return last = unread;
    } catch (_) {
      return last ?? 0;
    }
  }

  yield await load();
  await for (final _ in tick) {
    yield await load();
  }
});

/// Overridden in widget tests with an empty stream (no timers).
final pollTickProvider = Provider<Stream<void>>((ref) => Stream<void>.periodic(AppConfig.pollInterval));

/// Screens show an explicit "retry" button (and fall back to cached data), so failed loads are not
/// retried automatically in the background.
Duration? noAutoRetry(int retryCount, Object error) => null;
