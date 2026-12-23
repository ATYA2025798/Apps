import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/member/presentation/member_providers.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../router/app_router.dart';
import 'push_service.dart';

final messengerKey = GlobalKey<ScaffoldMessengerState>();

/// Keeps this phone registered for the signed-in member, and reacts to notifications. Watched by the app widget.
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
    } else if (auth is SignedIn && auth.user.role == UserRole.member && auth.user.id != _user) {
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
        // Push is an extra: the card and the bookings are in the app anyway.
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

  /// The card shows the end of the subscription; the other two are about a booking.
  static bool _isRenewal(PushMessage m) => m.data['kind'] == 'renewal_due';

  void _open(PushMessage m) {
    if (_user == null || !ref.mounted) return;
    _refresh();
    ref.read(routerProvider).go(_isRenewal(m) ? '/member' : '/member/bookings');
  }

  void _refresh() {
    ref
      ..invalidate(membershipProvider)
      ..invalidate(bookingsProvider)
      ..invalidate(classesProvider);
  }

  void _show(PushMessage m) {
    if (_user == null || !ref.mounted) return;
    _refresh();
    final messenger = messengerKey.currentState;
    final title = m.title;
    if (messenger == null || title == null) return;
    final t = AppLocalizations.of(messenger.context);
    messenger.showSnackBar(
      SnackBar(
        content: Text(title),
        action: SnackBarAction(label: _isRenewal(m) ? t.myCard : t.myBookings, onPressed: () => _open(m)),
      ),
    );
  }
}
