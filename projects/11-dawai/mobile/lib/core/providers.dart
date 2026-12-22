import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/dispense/data/dispense_repository.dart';
import '../features/dispense/data/fefo.dart';
import '../features/exchange/data/exchange_repository.dart';
import '../features/patient/data/patient_repository.dart';
import '../features/receive/data/receive_repository.dart';
import 'config.dart';
import 'db/app_database.dart';
import 'location/location_service.dart';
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
final locationProvider = Provider<LocationService>((ref) => LocationService());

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
  (ref) => AuthRepository(
    ref.read(apiClientProvider),
    ref.read(secureStoreProvider),
    ref.read(prefsProvider),
    onLogout: () => ref.read(dbProvider).wipe(),
  ),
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

/// A patient searching without an account.
class Guest extends AuthState {
  const Guest();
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
    if (user == null) {
      state = ref.read(prefsProvider).guest ? const Guest() : const SignedOut();
      return;
    }
    await _claimDevice(user.id, ref.read(prefsProvider).dataOwner);
    state = SignedIn(user);
    try {
      state = SignedIn(await repo.refresh());
    } catch (_) {
      // offline: keep the cached user
    }
  }

  Future<void> login(String phone, String password) async {
    await _signIn(() => ref.read(authRepositoryProvider).login(phone, password));
  }

  Future<void> register(String name, String phone, String password) async {
    await _signIn(() => ref.read(authRepositoryProvider).register(name, phone, password, ref.read(localeProvider).languageCode));
  }

  Future<void> _signIn(Future<AppUser> Function() request) async {
    final prefs = ref.read(prefsProvider);
    final cached = prefs.userJson;
    final owner = prefs.dataOwner ?? (cached == null ? null : (jsonDecode(cached) as Map)['id'] as int?);
    final user = await request();
    await _claimDevice(user.id, owner);
    state = SignedIn(user);
  }

  /// The local database belongs to one user. When a session expired and somebody else signs in, the first user's unsent
  /// sales and receipts are set aside (never sent under the second one's name or pharmacy) and come back with him.
  Future<void> _claimDevice(int userId, int? owner) async {
    final prefs = ref.read(prefsProvider);
    if (owner != userId) {
      final db = ref.read(dbProvider);
      if (owner != null) {
        final rows = await db.unfinished();
        if (rows.isNotEmpty) await prefs.setParkedOutbox(owner, jsonEncode([for (final r in rows) r.toJson()]));
        await db.wipe();
        await prefs.clearData();
        ref.read(cartProvider.notifier).set(const Cart());
      }
      final parked = prefs.parkedOutbox(userId);
      if (parked != null) {
        await db.restoreOutbox([for (final r in jsonDecode(parked) as List) OutboxData.fromJson((r as Map).cast<String, dynamic>())]);
        await prefs.setParkedOutbox(userId, null);
      }
    }
    await prefs.setDataOwner(userId);
  }

  Future<void> continueAsGuest() async {
    await ref.read(prefsProvider).setGuest(true);
    state = const Guest();
  }

  /// From guest mode back to the login screen.
  Future<void> leaveGuest() async {
    await ref.read(prefsProvider).setGuest(false);
    state = const SignedOut();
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

/// The signed-in user (null for guests).
final currentUserProvider = Provider<AppUser?>((ref) {
  final a = ref.watch(authProvider);
  return a is SignedIn ? a.user : null;
});

final connectivityProvider = StreamProvider<bool>((ref) async* {
  final c = Connectivity();
  bool online(List<ConnectivityResult> r) => r.any((x) => x != ConnectivityResult.none);
  yield online(await c.checkConnectivity());
  yield* c.onConnectivityChanged.map(online);
});

final pendingCountProvider = StreamProvider<int>((ref) => ref.watch(dbProvider).watchPendingCount());

final dispenseRepositoryProvider = Provider<DispenseRepository>((ref) => DispenseRepository(ref.read(dbProvider)));
final receiveRepositoryProvider = Provider<ReceiveRepository>((ref) => ReceiveRepository(ref.read(dbProvider)));
final patientRepositoryProvider = Provider<PatientRepository>((ref) => PatientRepository(ref.read(apiClientProvider)));
final exchangeRepositoryProvider = Provider<ExchangeRepository>((ref) => ExchangeRepository(ref.read(apiClientProvider)));

/// The dispensing cart (kept while switching tabs).
class CartNotifier extends Notifier<Cart> {
  @override
  Cart build() => const Cart();

  void set(Cart c) => state = c;
}

final cartProvider = NotifierProvider<CartNotifier, Cart>(CartNotifier.new);

final syncServiceProvider = Provider<SyncService>(
  (ref) => SyncService(db: ref.read(dbProvider), api: ref.read(apiClientProvider), prefs: ref.read(prefsProvider)),
);

/// Last sync outcome (for the badge / sync screen).
class SyncStatusNotifier extends Notifier<SyncState> {
  @override
  SyncState build() => SyncState.idle;

  void set(SyncState s) => state = s;
}

final syncStatusProvider = NotifierProvider<SyncStatusNotifier, SyncState>(SyncStatusNotifier.new);

/// Counts finished syncs. Screens showing lists fetched from the server reload on it.
class SyncTick extends Notifier<int> {
  @override
  int build() => 0;

  void bump() => state++;
}

final syncTickProvider = NotifierProvider<SyncTick, int>(SyncTick.new);

/// Runs a sync. Overridden with a no-op in widget tests.
final syncNowProvider = Provider<Future<SyncState> Function()>((ref) {
  return () async {
    final s = await ref.read(syncServiceProvider).run();
    if (s == SyncState.idle) ref.read(syncTickProvider.notifier).bump();
    if (s != SyncState.running) ref.read(syncStatusProvider.notifier).set(s);
    return s;
  };
});

/// Staff only: syncs at sign-in, when connectivity returns and every [AppConfig.syncEvery] while the app is open.
final autoSyncProvider = Provider<void>((ref) {
  ref.listen<AsyncValue<bool>>(connectivityProvider, (prev, next) {
    if (next.value == true && prev?.value != true) unawaited(ref.read(syncNowProvider)());
  });
  final timer = Timer.periodic(AppConfig.syncEvery, (_) => unawaited(ref.read(syncNowProvider)()));
  ref.onDispose(timer.cancel);
  unawaited(ref.read(syncNowProvider)());
});
