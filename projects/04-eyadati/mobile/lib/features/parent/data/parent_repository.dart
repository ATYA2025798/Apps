import '../../../core/network/api_client.dart';
import '../../../core/network/cached_api.dart';

class ParentRepository {
  ParentRepository(this.cached, this.api);

  final CachedApi cached;
  final ApiClient api;

  Future<CachedResult> children() => cached.get('children', '/parent/children');

  Future<CachedResult> summary(int id) => cached.get('summary:$id', '/parent/children/$id/summary');

  Future<CachedResult> notifications() => cached.get('notifications', '/notifications');

  Future<void> markRead(String id) => api.post('/notifications/$id/read');

  Future<void> markAllRead() => api.post('/notifications/read-all');
}
