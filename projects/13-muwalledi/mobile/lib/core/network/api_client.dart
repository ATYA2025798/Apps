import 'dart:async';
import 'dart:math';

import 'package:dio/dio.dart';

import '../config.dart';
import 'api_exception.dart';

typedef TokenReader = Future<String?> Function();
typedef LocaleReader = String Function();

/// dio wrapper: base URL from --dart-define, bearer token, Accept-Language, retry with backoff
/// for idempotent requests, and mapping to [ApiException].
class ApiClient {
  ApiClient({required TokenReader token, required LocaleReader locale, Dio? dio, this.onUnauthorized})
    : dio = dio ?? Dio(BaseOptions(baseUrl: AppConfig.apiBaseUrl)) {
    this.dio.options
      ..connectTimeout = const Duration(seconds: 20)
      ..receiveTimeout = const Duration(seconds: 60)
      ..headers['Accept'] = 'application/json';
    this.dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final t = await token();
          if (t != null) options.headers['Authorization'] = 'Bearer $t';
          options.headers['Accept-Language'] = locale();
          handler.next(options);
        },
      ),
    );
    this.dio.interceptors.add(RetryInterceptor(this.dio));
  }

  final Dio dio;
  final void Function()? onUnauthorized;

  Future<Map<String, dynamic>> get(String path, {Map<String, dynamic>? query}) =>
      _wrap(() => dio.get<Map<String, dynamic>>(path, queryParameters: query));

  Future<Map<String, dynamic>> post(String path, {Object? data}) => _wrap(() => dio.post<Map<String, dynamic>>(path, data: data));

  Future<Map<String, dynamic>> patch(String path, {Object? data}) => _wrap(() => dio.patch<Map<String, dynamic>>(path, data: data));

  /// Generic send used by the outbox (method + path + JSON body). Returns status + body.
  Future<(int, Map<String, dynamic>)> send(String method, String path, Object? body) async {
    final res = await _raw(
      () => dio.request<Map<String, dynamic>>(
        path,
        data: body,
        options: Options(method: method),
      ),
    );
    return (res.statusCode ?? 0, res.data ?? const <String, dynamic>{});
  }

  /// Multipart upload (meter photo). Marked idempotent: the server overwrites the same reading's photo.
  Future<Map<String, dynamic>> upload(String path, String field, String filePath) async {
    final form = FormData.fromMap({field: await MultipartFile.fromFile(filePath)});
    return _wrap(
      () => dio.post<Map<String, dynamic>>(
        path,
        data: form,
        options: Options(extra: {'idempotent': true}),
      ),
    );
  }

  Future<List<int>> download(String url) async {
    final res = await _raw(() => dio.get<List<int>>(url, options: Options(responseType: ResponseType.bytes)));
    return res.data ?? const [];
  }

  Future<Map<String, dynamic>> _wrap(Future<Response<Map<String, dynamic>>> Function() call) async {
    final res = await _raw(call);
    return res.data ?? const {};
  }

  Future<Response<T>> _raw<T>(Future<Response<T>> Function() call) async {
    try {
      return await call();
    } on DioException catch (e) {
      final ex = mapDioError(e);
      if (ex.kind == ApiErrorKind.unauthorized) onUnauthorized?.call();
      throw ex;
    }
  }

  static ApiException mapDioError(DioException e) {
    final status = e.response?.statusCode;
    if (status == null) return ApiException(ApiErrorKind.network, message: e.message);
    final body = e.response?.data;
    String? message;
    final fields = <String, List<String>>{};
    if (body is Map) {
      message = body['message']?.toString();
      final errors = body['errors'];
      if (errors is Map) {
        errors.forEach((k, v) => fields[k.toString()] = v is List ? v.map((x) => x.toString()).toList() : [v.toString()]);
      }
    }
    final kind = switch (status) {
      401 => ApiErrorKind.unauthorized,
      403 => ApiErrorKind.forbidden,
      404 => ApiErrorKind.notFound,
      422 => ApiErrorKind.validation,
      >= 500 => ApiErrorKind.server,
      _ => ApiErrorKind.unknown,
    };
    return ApiException(kind, message: message, statusCode: status, fieldErrors: fields);
  }
}

/// Retries GET/HEAD (and requests marked `extra['idempotent'] = true`) on network errors and 5xx/429,
/// with exponential backoff + jitter: 1s, 2s, 4s.
class RetryInterceptor extends Interceptor {
  RetryInterceptor(this.dio, {this.maxRetries = 3, this.baseDelay = const Duration(seconds: 1)});

  final Dio dio;
  final int maxRetries;
  final Duration baseDelay;

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final o = err.requestOptions;
    final attempt = (o.extra['retry_attempt'] as int?) ?? 0;
    final idempotent = o.method == 'GET' || o.method == 'HEAD' || o.extra['idempotent'] == true;
    final status = err.response?.statusCode;
    final retryable = status == null ? err.type != DioExceptionType.cancel : (status >= 500 || status == 429);
    if (!idempotent || !retryable || attempt >= maxRetries) return handler.next(err);

    final delay = baseDelay * pow(2, attempt) + Duration(milliseconds: Random().nextInt(250));
    await Future<void>.delayed(delay);
    o.extra['retry_attempt'] = attempt + 1;
    try {
      handler.resolve(await dio.fetch(o));
    } on DioException catch (e) {
      handler.next(e);
    }
  }
}
