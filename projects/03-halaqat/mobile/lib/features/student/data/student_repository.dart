import '../../../core/network/cached_api.dart';

/// Student views shared by teachers and parents (server checks the policy for each call).
class StudentRepository {
  StudentRepository(this.api);

  final CachedApi api;

  Future<CachedResult> profile(int id) => api.get('student:$id', '/students/$id');

  Future<CachedResult> mushafMap(int id) => api.get('map:$id', '/students/$id/mushaf-map');

  Future<CachedResult> reviewToday(int id) => api.get('wird:$id', '/students/$id/review-today');

  Future<CachedResult> recitations(int id) => api.get('recitations:$id', '/students/$id/recitations', query: {'per_page': 50});

  Future<CachedResult> attendance(int id) => api.get('attendance:$id', '/students/$id/attendance', query: {'per_page': 60});
}
