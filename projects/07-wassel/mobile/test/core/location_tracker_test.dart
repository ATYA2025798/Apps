import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:wassel/core/location/location_tracker.dart';
import 'package:wassel/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  late MockApi api;
  late FakePositionSource source;
  late DateTime now;
  late LocationTracker tracker;

  setUp(() {
    api = MockApi();
    source = FakePositionSource();
    now = DateTime(2026, 12, 17, 10);
    tracker = LocationTracker(api: api, source: source, clock: () => now);
    when(() => api.post('/driver/location', data: any(named: 'data'))).thenAnswer((_) async => {'tracking': true});
  });

  test('does not track while no order is on the way (privacy)', () async {
    await tracker.update(anyOnTheWay: false);
    expect(source.started, isFalse);
    expect(tracker.isTracking, isFalse);
  });

  test('starts when an order is on the way and sends at most every 30 s', () async {
    await tracker.update(anyOnTheWay: true);
    expect(source.started, isTrue);
    await source.emit(31.5, 34.45);
    now = now.add(const Duration(seconds: 10));
    await source.emit(31.51, 34.45); // too soon — skipped
    now = now.add(const Duration(seconds: 25));
    await source.emit(31.52, 34.45);
    verify(() => api.post('/driver/location', data: any(named: 'data'))).called(2);
  });

  test('stops automatically when no order is on the way any more', () async {
    await tracker.update(anyOnTheWay: true);
    await tracker.update(anyOnTheWay: false);
    expect(source.started, isFalse);
    expect(tracker.isTracking, isFalse);
    await source.emit(31.5, 34.45);
    verifyNever(() => api.post(any(), data: any(named: 'data')));
  });

  test('stops when the server answers 409 tracking=false', () async {
    when(() => api.post('/driver/location', data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.unknown, statusCode: 409));
    await tracker.update(anyOnTheWay: true);
    await source.emit(31.5, 34.45);
    expect(tracker.isTracking, isFalse);
    expect(source.started, isFalse);
  });

  test('keeps going after a network error (the next ping retries)', () async {
    when(() => api.post('/driver/location', data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await tracker.update(anyOnTheWay: true);
    await source.emit(31.5, 34.45);
    expect(tracker.isTracking, isTrue);
  });

  test('when permission is refused nothing is shared', () async {
    source.allow = false;
    await tracker.update(anyOnTheWay: true);
    expect(tracker.isTracking, isFalse);
  });
}
