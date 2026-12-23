import 'dart:async';

import 'package:muwalledi/core/push/push_service.dart';

/// Stands in for Firebase. Unavailable unless a test asks for it.
class FakePush implements PushService {
  FakePush({this.available = false, this.launch});

  final bool available;
  final PushMessage? launch;
  final receivedNow = StreamController<PushMessage>.broadcast();
  final tappedNow = StreamController<PushMessage>.broadcast();
  final renewed = StreamController<String>.broadcast();
  String current = 'phone-1';
  int asked = 0;
  int forgotten = 0;

  @override
  Future<bool> start() async => available;

  @override
  Future<void> askPermission() async => asked++;

  @override
  Future<String> register() async => current;

  @override
  Stream<String> get registered => renewed.stream;

  @override
  Stream<PushMessage> get received => receivedNow.stream;

  @override
  Stream<PushMessage> get tapped => tappedNow.stream;

  @override
  Future<PushMessage?> launchedBy() async => launch;

  @override
  Future<void> forget() async => forgotten++;
}
