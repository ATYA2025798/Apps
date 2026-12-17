import 'package:uuid/uuid.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/cached_api.dart';
import 'models.dart';

/// Booking needs a live answer (slots change every minute), so writes are online-only; the request carries
/// a client_uuid so a retry after a dropped connection never books twice (the server is idempotent).
class BookingRepository {
  BookingRepository(this.api, this.cached, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final ApiClient api;
  final CachedApi cached;
  final Uuid _uuid;

  Future<(List<Clinic>, bool)> clinics() async {
    final r = await cached.get('clinics', '/clinics');
    return ((r.data['data'] as List).map((e) => Clinic.fromJson(e as Map<String, dynamic>)).toList(), r.stale);
  }

  Future<List<Doctor>> doctors(int clinicId) async {
    final r = await cached.get('doctors:$clinicId', '/clinics/$clinicId/doctors');
    return (r.data['data'] as List).map((e) => Doctor.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<List<Slot>> slots(int doctorId, String date) async {
    final r = await api.get('/doctors/$doctorId/slots', query: {'date': date});
    return (r['data'] as List).map((e) => Slot.fromJson(e as Map<String, dynamic>)).toList();
  }

  String newRequestId() => _uuid.v4();

  Future<Appointment> book({required int doctorId, required String date, required String time, required String requestId}) async {
    final r = await api.post('/appointments', data: {'doctor_id': doctorId, 'date': date, 'time': time, 'client_uuid': requestId});
    return Appointment.fromJson(r['data'] as Map<String, dynamic>);
  }

  Future<(List<Appointment>, bool)> myAppointments({String scope = 'all'}) async {
    final r = await cached.get('appointments:$scope', '/appointments', query: {'scope': scope, 'per_page': 50});
    return ((r.data['data'] as List).map((e) => Appointment.fromJson(e as Map<String, dynamic>)).toList(), r.stale);
  }

  Future<Appointment> cancel(int id) async {
    final r = await api.delete('/appointments/$id');
    return Appointment.fromJson(r['data'] as Map<String, dynamic>);
  }
}
