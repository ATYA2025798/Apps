import 'dart:async';

import 'package:geolocator/geolocator.dart';

import 'location_tracker.dart';

/// Phone GPS through geolocator. On Android a foreground-service notification is shown while sharing,
/// so updates continue with the screen off — and the driver always sees that sharing is on.
class GeolocatorSource implements PositionSource {
  GeolocatorSource({required this.notificationTitle, required this.notificationText});

  final String notificationTitle;
  final String notificationText;
  StreamSubscription<Position>? _sub;

  @override
  Future<bool> start(void Function(Position2D) onPosition) async {
    if (!await Geolocator.isLocationServiceEnabled()) return false;
    var perm = await Geolocator.checkPermission();
    if (perm == LocationPermission.denied) perm = await Geolocator.requestPermission();
    if (perm == LocationPermission.denied || perm == LocationPermission.deniedForever) return false;

    final settings = AndroidSettings(
      accuracy: LocationAccuracy.high,
      distanceFilter: 0,
      intervalDuration: const Duration(seconds: 30),
      foregroundNotificationConfig: ForegroundNotificationConfig(
        notificationTitle: notificationTitle,
        notificationText: notificationText,
        enableWakeLock: false,
        setOngoing: true,
      ),
    );
    await _sub?.cancel();
    _sub = Geolocator.getPositionStream(locationSettings: settings)
        .listen((p) => onPosition(Position2D(p.latitude, p.longitude, accuracy: p.accuracy.round())), onError: (_) {});
    return true;
  }

  @override
  Future<void> stop() async {
    await _sub?.cancel();
    _sub = null;
  }
}
