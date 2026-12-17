/// Build-time configuration: flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
abstract final class AppConfig {
  static const apiBaseUrl = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// Spec: delivery video maximum 3 minutes (server setting video_max_seconds mirrors this).
  static const maxVideoSeconds = 180;

  /// tus chunk size (spec: 2MB chunks that resume after a network drop).
  static const tusChunkBytes = 2 * 1024 * 1024;
}
