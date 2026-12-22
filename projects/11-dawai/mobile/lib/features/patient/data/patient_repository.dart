import '../../../core/network/api_client.dart';
import 'patient_models.dart';

/// Public search (no login) + the signed-in patient's alerts and notifications. Online only.
class PatientRepository {
  PatientRepository(this.api);

  final ApiClient api;

  Future<List<MedicineHit>> search(String q) async {
    final res = await api.get('/medicines/search', query: {'q': q.trim(), 'per_page': 30});
    return [for (final m in (res['data'] as List).cast<Map<String, dynamic>>()) MedicineHit.fromJson(m)];
  }

  Future<(MedicineHit, List<PharmacyHit>)> availability(int medicineId, {double? lat, double? lng, double? radiusKm}) async {
    final res = await api.get(
      '/medicines/$medicineId/availability',
      query: {
        if (lat != null && lng != null) ...{'lat': lat, 'lng': lng},
        'radius': ?radiusKm,
      },
    );
    return (
      MedicineHit.fromJson((res['medicine'] as Map).cast<String, dynamic>()),
      [for (final p in (res['data'] as List).cast<Map<String, dynamic>>()) PharmacyHit.fromJson(p)],
    );
  }

  Future<List<MedicineHit>> alternatives(int medicineId) async {
    final res = await api.get('/medicines/$medicineId/alternatives');
    return [for (final m in (res['data'] as List).cast<Map<String, dynamic>>()) MedicineHit.fromJson(m)];
  }

  Future<List<AlertItem>> alerts() async {
    final res = await api.get('/availability-alerts');
    return [for (final a in (res['data'] as List).cast<Map<String, dynamic>>()) AlertItem.fromJson(a)];
  }

  Future<AlertItem> createAlert({int? medicineId, int? ingredientId, double? lat, double? lng, int? radiusKm}) async {
    final res = await api.post(
      '/availability-alerts',
      data: {
        'medicine_id': ?medicineId,
        if (medicineId == null) 'active_ingredient_id': ?ingredientId,
        if (lat != null && lng != null) ...{'lat': lat, 'lng': lng, 'radius_km': radiusKm ?? 10},
      },
    );
    return AlertItem.fromJson((res['data'] as Map).cast<String, dynamic>());
  }

  Future<void> deleteAlert(int id) => api.delete('/availability-alerts/$id');

  Future<(List<InboxItem>, int)> notifications() async {
    final res = await api.get('/me/notifications');
    return ([for (final n in (res['data'] as List).cast<Map<String, dynamic>>()) InboxItem.fromJson(n)], res['unread'] as int? ?? 0);
  }

  Future<void> markAllRead() => api.post('/me/notifications/read');
}
