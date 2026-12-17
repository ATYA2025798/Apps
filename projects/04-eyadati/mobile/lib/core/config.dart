/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// Fallback refresh when the WebSocket (Reverb) is unreachable — spec §4.
  static const pollInterval = Duration(seconds: 15);

  /// "Your turn is near" when this many people (or fewer) are before you — spec §6.
  static const approachingAt = 3;
}
