/// Normalised API failure, mapped from dio errors and the backend error shape {message, errors}.
enum ApiErrorKind { network, unauthorized, forbidden, notFound, validation, server, unknown }

class ApiException implements Exception {
  ApiException(this.kind, {this.message, this.statusCode, this.fieldErrors = const {}});

  final ApiErrorKind kind;
  final String? message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;

  /// Retrying later can succeed (network drop, 5xx, 429, or after signing in again). Validation/permission errors never will.
  bool get isRetryable =>
      kind == ApiErrorKind.network || kind == ApiErrorKind.server || kind == ApiErrorKind.unauthorized || statusCode == 429;

  String? firstFieldError(String field) => fieldErrors[field]?.firstOrNull;

  @override
  String toString() => 'ApiException($kind, $statusCode, $message)';
}
