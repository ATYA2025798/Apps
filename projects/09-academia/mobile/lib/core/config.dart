/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// Public web pages (catalog + verification) live on the same host without the /api/v1 suffix.
  static String get webBaseUrl => apiBaseUrl.replaceFirst(RegExp(r'/api/v\d+/?$'), '');

  /// Fallback rotation if the server does not say otherwise (spec §3: QR changes every 30 s).
  static const qrRotateSeconds = 30;

  /// Trainer QR screen refreshes the present counter this often.
  static const counterPoll = Duration(seconds: 5);

  /// Student schedule window (days).
  static const scheduleDays = 14;
}
