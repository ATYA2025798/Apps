import 'dart:async';

import '../network/api_client.dart';
import '../network/api_exception.dart';

class Position2D {
  const Position2D(this.lat, this.lng, {this.accuracy});

  final double lat;
  final double lng;
  final int? accuracy;
}

/// Where positions come from (geolocator on the phone, a fake in tests).
abstract class PositionSource {
  /// Starts updates (asks for permission). Returns false when the driver refused or location is off.
  Future<bool> start(void Function(Position2D) onPosition);

  Future<void> stop();
}

/// Spec §3: the location is shared every 30 s **only while an order is on the way** (privacy).
/// The tracker is driven by the list of active orders: it starts when one is on_the_way, stops otherwise,
/// and also stops when the server answers tracking=false (409).
class LocationTracker {
  LocationTracker({required this.api, required this.source, this.interval = const Duration(seconds: 30), DateTime Function()? clock})
    : _now = clock ?? DateTime.now;

  final ApiClient api;
  final PositionSource source;
  final Duration interval;
  final DateTime Function() _now;

  bool _active = false;
  bool _starting = false;
  DateTime? _lastSent;
  final _state = StreamController<bool>.broadcast();

  bool get isTracking => _active;

  /// true while sharing (the home screen shows a "sharing your location" chip).
  Stream<bool> get changes => _state.stream;

  /// Call whenever the active orders change.
  Future<void> update({required bool anyOnTheWay}) async {
    if (anyOnTheWay && !_active && !_starting) {
      _starting = true;
      try {
        final ok = await source.start(_onPosition);
        _set(ok);
      } finally {
        _starting = false;
      }
    } else if (!anyOnTheWay && _active) {
      await stop();
    }
  }

  Future<void> stop() async {
    await source.stop();
    _lastSent = null;
    _set(false);
  }

  Future<void> _onPosition(Position2D p) async {
    if (!_active) return;
    final now = _now();
    if (_lastSent != null && now.difference(_lastSent!) < interval - const Duration(seconds: 2)) return;
    _lastSent = now;
    try {
      await api.post(
        '/driver/location',
        data: {'lat': p.lat, 'lng': p.lng, 'accuracy': ?p.accuracy, 'recorded_at': now.toUtc().toIso8601String()},
      );
    } on ApiException catch (e) {
      // 409 = no order on the way on the server: stop immediately.
      if (e.statusCode == 409) await stop();
    }
  }

  void _set(bool v) {
    if (_active == v) return;
    _active = v;
    _state.add(v);
  }

  Future<void> dispose() async {
    await stop();
    await _state.close();
  }
}
