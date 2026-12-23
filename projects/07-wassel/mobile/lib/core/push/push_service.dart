import 'package:firebase_app_installations/firebase_app_installations.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

/// A notification that reached this phone.
class PushMessage {
  const PushMessage({required this.data, this.title});

  final Map<String, dynamic> data;
  final String? title;
}

/// The phone's side of push notifications. Every call may throw (no Google services, no network).
abstract interface class PushService {
  /// False when push cannot work here: a browser, or a build without google-services.json.
  Future<bool> start();

  Future<void> askPermission();

  /// Turns push on for this phone and returns its Firebase installation id, the address the server sends to.
  Future<String> register();

  /// Fires with the id, also when Firebase renews it.
  Stream<String> get registered;

  /// Arrived while the app is on screen (Android shows nothing by itself then).
  Stream<PushMessage> get received;

  Stream<PushMessage> get tapped;

  /// The notification whose tap started the app.
  Future<PushMessage?> launchedBy();

  /// This phone must stop ringing for the person who left.
  Future<void> forget();
}

class FirebasePushService implements PushService {
  FirebaseMessaging get _fcm => FirebaseMessaging.instance;

  static PushMessage _message(RemoteMessage m) => PushMessage(data: m.data, title: m.notification?.title);

  @override
  Future<bool> start() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return false;
    try {
      if (Firebase.apps.isEmpty) await Firebase.initializeApp();
      return true;
    } catch (_) {
      return false; // built without google-services.json: the app works, only without push
    }
  }

  @override
  Future<void> askPermission() => _fcm.requestPermission();

  @override
  Future<String> register() async {
    await _fcm.register();
    return FirebaseInstallations.instance.getId();
  }

  @override
  Stream<String> get registered => _fcm.onRegistered;

  @override
  Stream<PushMessage> get received => FirebaseMessaging.onMessage.map(_message);

  @override
  Stream<PushMessage> get tapped => FirebaseMessaging.onMessageOpenedApp.map(_message);

  @override
  Future<PushMessage?> launchedBy() async {
    final m = await _fcm.getInitialMessage();
    return m == null ? null : _message(m);
  }

  @override
  Future<void> forget() => _fcm.unregister();
}

final pushServiceProvider = Provider<PushService>((ref) => FirebasePushService());
