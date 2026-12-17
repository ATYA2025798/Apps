/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// Sales are pushed in chunks (the server accepts up to 200 per request).
  static const salesChunk = 50;

  /// Automatic sync period while the app is open.
  static const syncEvery = Duration(minutes: 2);
}
