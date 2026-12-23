import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../l10n/app_localizations.dart';
import '../network/api_exception.dart';
import '../providers.dart';
import '../router/app_router.dart';
import 'push_service.dart';

final messengerKey = GlobalKey<ScaffoldMessengerState>();

/// Keeps this phone registered for the signed-in driver, and reacts to notifications. Watched by the app widget.
final pushProvider = Provider<void>((ref) {
  final c = _PushController(ref);
  ref.onDispose(c.dispose);
  ref.listen(authProvider, (_, next) => c.onAuth(next), fireImmediately: true);
  ref.listen(connectivityProvider, (_, next) {
    if (next.value == true) c.onOnline();
  });
});

class _PushController {
  _PushController(this.ref);

  final Ref ref;
  final _subs = <StreamSubscription<Object?>>[];
  Future<void> _last = Future.value();
  int? _user;

  /// The id the server has for this person, null until it answered.
  String? _sent;
  bool _silenced = false;

  void onAuth(AuthState auth) {
    if (auth is SignedOut) {
      _user = null;
      _sent = null;
      _silenced = false;
      _then(_forget);
    } else if (auth is SignedIn && auth.user.role == UserRole.driver && auth.user.id != _user) {
      _user = auth.user.id;
      _sent = null;
      _then(_begin);
    }
  }

  /// The first try may have failed without a network.
  void onOnline() {
    if (_user != null && _sent == null) _then(_register);
    if (ref.read(authProvider) is SignedOut && !_silenced) _then(_forget);
  }

  void dispose() {
    for (final s in _subs) {
      unawaited(s.cancel());
    }
  }

  /// One step at a time: signing out and in again must not cross each other.
  void _then(Future<void> Function() step) {
    _last = _last.then((_) async {
      try {
        if (ref.mounted && await ref.read(pushServiceProvider).start()) await step();
      } catch (_) {
        // Push is an extra: the order list refreshes by itself while the app is open.
      }
    });
  }

  Future<void> _begin() async {
    final push = ref.read(pushServiceProvider);
    if (_subs.isEmpty) {
      _subs
        ..add(push.tapped.listen((m) => unawaited(_open(m))))
        ..add(push.received.listen(_show))
        ..add(push.registered.listen((id) => _then(() => _send(id))));
      final launch = await push.launchedBy();
      if (launch != null) unawaited(_open(launch));
    }
    await push.askPermission();
    await _register();
  }

  Future<void> _register() async {
    if (_user == null || _sent != null) return;
    await _send(await ref.read(pushServiceProvider).register());
  }

  Future<void> _send(String id) async {
    final user = _user;
    if (user == null || id == _sent || !ref.mounted) return;
    await ref.read(apiClientProvider).post('/push-devices', data: {'installation_id': id});
    if (user == _user) _sent = id;
  }

  /// Also runs at every signed-out start, for a sign-out that happened without a network.
  Future<void> _forget() async {
    if (_user != null || _silenced) return;
    await ref.read(pushServiceProvider).forget();
    _silenced = true;
  }

  /// The list first, then the order itself if it is still this driver's: it may have gone to someone else since it rang.
  Future<void> _open(PushMessage m) async {
    if (_user == null || !ref.mounted) return;
    final router = ref.read(routerProvider)..go('/orders');
    unawaited(ref.read(syncNowProvider)());
    final id = int.tryParse('${m.data['order_id'] ?? ''}');
    if (id == null || m.data['kind'] != 'order_assigned') return;
    final mine = await _stillMine(id);
    if (!mine || _user == null || !ref.mounted) return;
    // Unless the driver moved on while the server was answering.
    if (router.routeInformationProvider.value.uri.path == '/orders') router.go('/orders/$id');
  }

  Future<bool> _stillMine(int id) async {
    final db = ref.read(dbProvider);
    try {
      await ref.read(ordersRepositoryProvider).fetch(id).timeout(const Duration(seconds: 5));
      return true;
    } on ApiException catch (e) {
      if (!e.isRetryable) return false;
    } on TimeoutException {
      // slow network: same as none
    }
    return await db.order(id) != null;
  }

  void _show(PushMessage m) {
    if (_user == null || !ref.mounted) return;
    unawaited(ref.read(syncNowProvider)());
    final messenger = messengerKey.currentState;
    final title = m.title;
    if (messenger == null || title == null) return;
    messenger.showSnackBar(
      SnackBar(
        content: Text(title),
        action: SnackBarAction(label: AppLocalizations.of(messenger.context).tabOrders, onPressed: () => unawaited(_open(m))),
      ),
    );
  }
}
