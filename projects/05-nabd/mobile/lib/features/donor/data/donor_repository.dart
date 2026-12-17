import '../../../core/network/api_client.dart';
import '../../../core/network/cached_api.dart';
import 'models.dart';

/// Donor endpoints (spec §4). Reads fall back to the last saved copy when offline.
class DonorRepository {
  DonorRepository(this.api, this.cached);

  final ApiClient api;
  final CachedApi cached;

  Future<({DonorProfile profile, bool stale})> profile() async {
    final r = await cached.get('profile', '/donor/profile');
    return (profile: DonorProfile.fromJson((r.data['data'] as Map).cast<String, dynamic>()), stale: r.stale);
  }

  /// Creates the profile on first save, updates it afterwards.
  Future<DonorProfile> saveProfile(Map<String, dynamic> data) async {
    final res = await api.put('/donor/profile', data: data);
    return DonorProfile.fromJson((res['data'] as Map).cast<String, dynamic>());
  }

  Future<DonorProfile> setAvailable(bool available) async {
    final res = await api.put('/donor/availability', data: {'available': available});
    return DonorProfile.fromJson((res['data'] as Map).cast<String, dynamic>());
  }

  Future<({List<BloodRequestItem> items, bool stale})> nearby() async {
    final r = await cached.get('nearby', '/donor/requests/nearby');
    final items = (r.data['data'] as List).map((e) => BloodRequestItem.fromJson((e as Map).cast<String, dynamic>())).toList();
    return (items: items, stale: r.stale);
  }

  Future<BloodRequestItem> request(int id) async {
    final res = await api.get('/donor/requests/$id');
    return BloodRequestItem.fromJson((res['data'] as Map).cast<String, dynamic>());
  }

  /// [action] is `accept` or `decline`. The server is idempotent per (request, donor).
  Future<void> respond(int requestId, String action) => api.post('/requests/$requestId/respond', data: {'action': action});

  Future<({List<DonationItem> items, int count, int lives, bool stale})> donations() async {
    final r = await cached.get('donations', '/donor/donations');
    final items = (r.data['data'] as List).map((e) => DonationItem.fromJson((e as Map).cast<String, dynamic>())).toList();
    final stats = (r.data['meta_stats'] as Map?) ?? const {};
    return (items: items, count: stats['donations'] as int? ?? items.length, lives: stats['lives'] as int? ?? 0, stale: r.stale);
  }

  Future<({List<NotificationItem> items, int unread})> notifications() async {
    final res = await api.get('/notifications');
    final items = (res['data'] as List).map((e) => NotificationItem.fromJson((e as Map).cast<String, dynamic>())).toList();
    return (items: items, unread: res['unread'] as int? ?? 0);
  }

  Future<void> markAllRead() => api.post('/notifications/read-all');

  /// Cities and options for the registration form.
  Future<List<String>> cities() async {
    final r = await cached.get('options', '/options');
    return ((r.data['data'] as Map)['cities'] as List).map((e) => e.toString()).toList();
  }
}
