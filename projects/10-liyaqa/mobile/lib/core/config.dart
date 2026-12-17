/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// Check-ins are pushed in chunks (the server accepts up to 500 per request).
  static const syncChunk = 200;

  /// How long the green/red scan verdict stays on screen before the camera accepts the next card.
  static const scanResultDuration = Duration(milliseconds: 2500);
}
