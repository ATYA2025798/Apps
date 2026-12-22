/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// The server expects a location ping every 30 s while an order is on the way (spec §3).
  static const locationInterval = Duration(seconds: 30);

  /// Active orders are refreshed this often while the app is open (Reverb is used by the dashboard;
  /// the driver app relies on polling + pushing its own changes).
  static const refreshInterval = Duration(seconds: 45);

  /// After this many attempts an outbox item the server keeps failing on (5xx) no longer holds back the other orders.
  /// It is still retried: a delivery with its cash is never given up.
  static const maxAttempts = 5;
}
