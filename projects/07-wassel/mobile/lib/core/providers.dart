import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../features/auth/data/app_user.dart';
import '../features/auth/data/auth_repository.dart';
import '../features/custody/data/custody_repository.dart';
import '../features/orders/data/driver_order.dart';
import '../features/orders/data/orders_repository.dart';
import 'config.dart';
import 'db/app_database.dart';
import 'location/geolocator_source.dart';
import 'location/location_tracker.dart';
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
    if (user != null) await _claimDevice(user.id, ref.read(prefsProvider).dataOwner);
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
    final prefs = ref.read(prefsProvider);
    final cached = prefs.userJson;
    final owner = prefs.dataOwner ?? (cached == null ? null : (jsonDecode(cached) as Map)['id'] as int?);
    final user = await ref.read(authRepositoryProvider).login(phone, password);
    await _claimDevice(user.id, owner);
    state = SignedIn(user);
  }

  /// The local database belongs to one user. When a session expired and somebody else signs in, the first user's unsent
  /// changes are set aside (never sent under the second one's name) and come back when he signs in again.
  Future<void> _claimDevice(int userId, int? owner) async {
    final prefs = ref.read(prefsProvider);
    if (owner != userId) {
      final db = ref.read(dbProvider);
      if (owner != null) {
        final rows = await db.unfinished();
        if (rows.isNotEmpty) await prefs.setParkedOutbox(owner, jsonEncode([for (final r in rows) r.toJson()]));
        await db.clearAll();
        await prefs.setCustodyJson(null);
      }
      final parked = prefs.parkedOutbox(userId);
      if (parked != null) {
        await db.restoreOutbox([for (final r in jsonDecode(parked) as List) OutboxData.fromJson((r as Map).cast<String, dynamic>())]);
        await prefs.setParkedOutbox(userId, null);
      }
    }
    await prefs.setDataOwner(userId);
  }

  Future<void> logout() async {
    await ref.read(locationTrackerProvider).stop();
    await ref.read(authRepositoryProvider).logout();
    await ref.read(dbProvider).clearAll();
    await ref.read(prefsProvider).setDataOwner(null);
    state = const SignedOut();
  }

  /// Keeps the cached user's driver status in step with the "available" switch.
  void setDriverStatus(String status) {
    final s = state;
    if (s is SignedIn) {
      final u = s.user.withDriverStatus(status);
      state = SignedIn(u);
      unawaited(ref.read(authRepositoryProvider).cache(u));
    }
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

final ordersRepositoryProvider = Provider<OrdersRepository>((ref) => OrdersRepository(ref.read(dbProvider), ref.read(apiClientProvider)));

final custodyRepositoryProvider = Provider<CustodyRepository>(
  (ref) => CustodyRepository(ref.read(apiClientProvider), ref.read(prefsProvider)),
);

final activeOrdersProvider = StreamProvider<List<DriverOrder>>((ref) => ref.watch(ordersRepositoryProvider).watchActive());

final orderProvider = StreamProvider.family<DriverOrder?, int>((ref, id) => ref.watch(ordersRepositoryProvider).watchOrder(id));

final pendingCountProvider = StreamProvider<int>((ref) => ref.watch(dbProvider).watchPendingCount());

/// Cash (agorot) of deliveries saved on the device that the company does not know about yet.
final unsentCashProvider = StreamProvider<int>(
  (ref) => ref
      .watch(dbProvider)
      .watchPending()
      .map(
        (rows) => rows
            .where((r) => r.status == OrderStatus.delivered.value)
            .fold(0, (sum, r) => sum + ((jsonDecode(r.payloadJson) as Map)['collected_amount'] as int? ?? 0)),
      ),
);

final problemsProvider = StreamProvider<List<OutboxData>>((ref) => ref.watch(dbProvider).watchProblems());

final syncServiceProvider = Provider<SyncService>(
  (ref) => SyncService(
    db: ref.read(dbProvider),
    api: ref.read(apiClientProvider),
    prefs: ref.read(prefsProvider),
    orders: ref.read(ordersRepositoryProvider),
  ),
);

/// Counts finished syncs: screens with totals computed by the server watch it to reload.
class SyncTick extends Notifier<int> {
  @override
  int build() => 0;

  void bump() => state++;
}

final syncTickProvider = NotifierProvider<SyncTick, int>(SyncTick.new);

/// Runs a sync. Overridden with a fake in widget tests.
final syncNowProvider = Provider<Future<SyncState> Function()>(
  (ref) => () async {
    final result = await ref.read(syncServiceProvider).run();
    if (result == SyncState.idle) ref.read(syncTickProvider.notifier).bump();
    return result;
  },
);

/// Text of the Android foreground notification shown while the location is shared (set from the localisations).
final trackingNotificationProvider = Provider<(String, String)>((ref) => ('وصّل', 'يشارك موقعك أثناء توصيل الطلب فقط'));

final positionSourceProvider = Provider<PositionSource>((ref) {
  final (title, text) = ref.read(trackingNotificationProvider);
  return GeolocatorSource(notificationTitle: title, notificationText: text);
});

final locationTrackerProvider = Provider<LocationTracker>((ref) {
  final t = LocationTracker(
    api: ref.read(apiClientProvider),
    source: ref.read(positionSourceProvider),
    interval: AppConfig.locationInterval,
  );
  ref.onDispose(t.dispose);
  return t;
});

final trackingProvider = StreamProvider<bool>((ref) async* {
  final t = ref.watch(locationTrackerProvider);
  yield t.isTracking;
  yield* t.changes;
});

/// While signed in: sync when connectivity returns and periodically; drive the location tracker from the orders.
final driverSessionProvider = Provider<void>((ref) {
  ref.listen<AsyncValue<bool>>(connectivityProvider, (prev, next) {
    if (next.value == true && prev?.value != true) unawaited(ref.read(syncNowProvider)());
  });
  ref.listen<AsyncValue<List<DriverOrder>>>(activeOrdersProvider, (_, next) {
    final orders = next.value;
    if (orders == null) return;
    unawaited(ref.read(locationTrackerProvider).update(anyOnTheWay: orders.any((o) => o.status == OrderStatus.onTheWay)));
  }, fireImmediately: true);
  final timer = Timer.periodic(AppConfig.refreshInterval, (_) => unawaited(ref.read(syncNowProvider)()));
  ref.onDispose(timer.cancel);
  unawaited(ref.read(syncNowProvider)());
});
