import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../../../core/config.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/cached_api.dart';
import 'models.dart';

/// Student endpoints. Read endpoints go through [CachedApi] (offline copy); scanning is online-only by design
/// (the QR expires after 45 s, so a queued scan would always be rejected).
class StudentRepository {
  StudentRepository(this.api, this.cached);

  final ApiClient api;
  final CachedApi cached;

  Future<(List<Enrollment>, bool)> enrollments() async {
    final r = await cached.get('enrollments', '/me/enrollments');
    return ((r.data['data'] as List).map((e) => Enrollment.fromJson(e as Json)).toList(), r.stale);
  }

  Future<(List<Session>, bool)> schedule({int days = AppConfig.scheduleDays}) async {
    final r = await cached.get('schedule', '/me/schedule', query: {'days': days});
    return ((r.data['data'] as List).map((e) => Session.fromJson(e as Json)).toList(), r.stale);
  }

  Future<(List<Installment>, bool)> installments() async {
    final r = await cached.get('installments', '/me/installments');
    return ((r.data['data'] as List).map((e) => Installment.fromJson(e as Json)).toList(), r.stale);
  }

  Future<(List<Certificate>, bool)> certificates() async {
    final r = await cached.get('certificates', '/me/certificates');
    return ((r.data['data'] as List).map((e) => Certificate.fromJson(e as Json)).toList(), r.stale);
  }

  Future<ScanResult> scan(String payload) async =>
      ScanResult.fromJson(await api.post('/attendance/scan', data: {'payload': payload.trim()}));

  /// The certificate PDF (needs the bearer token, so it is downloaded rather than opened in a browser).
  Future<Uint8List> certificatePdf(int id) async {
    final res = await api.dio.get<List<int>>('/me/certificates/$id/pdf', options: Options(responseType: ResponseType.bytes));
    return Uint8List.fromList(res.data ?? const []);
  }
}

class CatalogRepository {
  CatalogRepository(this.cached);

  final CachedApi cached;

  Future<(List<Course>, bool)> courses() async {
    final r = await cached.get('courses', '/courses');
    return ((r.data['data'] as List).map((e) => Course.fromJson(e as Json)).toList(), r.stale);
  }
}
