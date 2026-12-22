/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// In-app notifications are also polled: push needs google-services.json and Google services on the phone.
  static const pollInterval = Duration(seconds: 60);
}
