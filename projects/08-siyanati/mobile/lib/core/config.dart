/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// The lock code disappears from the screen after this long (it is never stored on the device).
  static const lockCodeVisibleFor = Duration(seconds: 30);
}
