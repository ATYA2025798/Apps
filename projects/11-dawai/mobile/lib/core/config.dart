/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// Dispenses are pushed in chunks (the server accepts up to 250 per request).
  static const dispenseChunk = 50;

  /// Automatic sync period while the app is open.
  static const syncEvery = Duration(minutes: 2);

  /// Public indicator threshold (same as the server): ≥ 5 packs = available, 1–4 = limited.
  static const availableThreshold = 5;

  /// Exchange board: only batches expiring at least this many days from today may be offered.
  static const exchangeMinDays = 30;
}
