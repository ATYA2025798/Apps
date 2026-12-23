import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/subscriber/presentation/providers.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../router/app_router.dart';
import 'push_service.dart';

final messengerKey = GlobalKey<ScaffoldMessengerState>();

/// Keeps this phone registered for the signed-in collector or subscriber, and reacts to notifications. Watched by the app widget.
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
  AppUser? _user;

  /// The id the server has for this person, null until it answered.
  String? _sent;
  bool _silenced = false;

  void onAuth(AuthState auth) {
    if (auth is SignedOut) {
      _user = null;
      _sent = null;
      _silenced = false;
      _then(_forget);
    } else if (auth is SignedIn && auth.user.role != UserRole.unknown && auth.user.id != _user?.id) {
      _user = auth.user;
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
        // Push is an extra: the screens show the same news when opened.
      }
    });
  }

  Future<void> _begin() async {
    final push = ref.read(pushServiceProvider);
    if (_subs.isEmpty) {
      _subs
        ..add(push.tapped.listen(_open))
        ..add(push.received.listen(_show))
        ..add(push.registered.listen((id) => _then(() => _send(id))));
      final launch = await push.launchedBy();
      if (launch != null) _open(launch);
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

  /// Collectors only get orders; everything a subscriber gets shows on his account, bills on their own screen.
  void _open(PushMessage m) {
    final user = _user;
    if (user == null || !ref.mounted) return;
    ref.read(routerProvider).go(switch (user.role) {
      UserRole.collector => '/c/orders',
      _ => m.data['kind'] == 'bill_issued' ? '/s/bills' : '/s/account',
    });
    _refresh(user);
  }

  void _refresh(AppUser user) {
    if (user.isCollector) {
      unawaited(ref.read(syncNowProvider)());
    } else {
      ref
        ..invalidate(accountProvider)
        ..invalidate(billsProvider);
    }
  }

  void _show(PushMessage m) {
    final user = _user;
    if (user == null || !ref.mounted) return;
    _refresh(user);
    final messenger = messengerKey.currentState;
    final title = m.title;
    if (messenger == null || title == null) return;
    final t = AppLocalizations.of(messenger.context);
    final label = user.isCollector
        ? t.tabOrders
        : m.data['kind'] == 'bill_issued'
        ? t.tabBills
        : t.tabAccount;
    messenger.showSnackBar(
      SnackBar(
        content: Text(title),
        action: SnackBarAction(label: label, onPressed: () => _open(m)),
      ),
    );
  }
}
