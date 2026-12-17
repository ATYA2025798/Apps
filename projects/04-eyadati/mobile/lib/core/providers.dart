import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/booking/data/booking_repository.dart';
import '../features/doctor/data/doctor_repository.dart';
import '../features/ticket/data/ticket_repository.dart';
import 'network/api_client.dart';
import 'network/cached_api.dart';
import 'realtime/queue_live.dart';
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

  Future<void> verifyOtp(String phone, String code, {String? name}) async {
    state = SignedIn(await ref.read(authRepositoryProvider).verifyOtp(phone, code, name: name));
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

final bookingRepositoryProvider = Provider<BookingRepository>(
  (ref) => BookingRepository(ref.read(apiClientProvider), ref.read(cachedApiProvider)),
);

final ticketRepositoryProvider = Provider<TicketRepository>((ref) => TicketRepository(ref.read(cachedApiProvider)));

final doctorRepositoryProvider = Provider<DoctorRepository>((ref) => DoctorRepository(ref.read(apiClientProvider)));

/// Reverb settings from the server (GET /realtime); polling-only when unreachable.
final realtimeConfigProvider = FutureProvider<RealtimeConfig>((ref) async {
  try {
    return RealtimeConfig.fromJson(await ref.read(apiClientProvider).get('/realtime'));
  } catch (_) {
    return RealtimeConfig.disabled;
  }
});

/// Opens a [QueueLive] for a channel. Overridden in widget tests (no sockets, no timers).
final queueLiveFactoryProvider = Provider<QueueLive? Function(String channel, void Function() onChange)>((ref) {
  return (channel, onChange) {
    final cfg = channel.isEmpty ? RealtimeConfig.disabled : (ref.read(realtimeConfigProvider).value ?? RealtimeConfig.disabled);
    return QueueLive(config: cfg, channel: channel, onChange: onChange)..start();
  };
});

/// Screens show an explicit "retry" button (and fall back to cached data), so failed loads are not
/// retried automatically in the background.
Duration? noAutoRetry(int retryCount, Object error) => null;
