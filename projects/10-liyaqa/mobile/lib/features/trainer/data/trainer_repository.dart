import '../../../core/network/api_client.dart';

typedef Json = Map<String, dynamic>;

/// Trainer endpoints. The server only ever returns the trainer's own trainees (others → 404).
class TrainerRepository {
  TrainerRepository(this.api);

  final ApiClient api;

  Future<List<Json>> members() async => ((await api.get('/trainer/members'))['data'] as List).cast<Json>();

  Future<Json> member(int id) async => ((await api.get('/trainer/members/$id'))['data'] as Map).cast();

  /// [data] carries a client_uuid, kept by the form so that a second try after a lost answer is not a second row.
  Future<Json> addMeasurement(int memberId, Json data) async {
    final res = await api.post('/trainer/members/$memberId/measurements', data: data);
    return (res['data'] as Map).cast();
  }

  Future<Json> savePlan(int memberId, Json plan) async {
    final (_, body) = await api.send('PUT', '/trainer/members/$memberId/workout-plan', plan);
    return (body['data'] as Map).cast();
  }

  Future<List<Json>> sessions(String date) async =>
      ((await api.get('/trainer/sessions', query: {'date': date}))['data'] as List).cast<Json>();

  Future<List<Json>> markAttendance(int sessionId, Map<int, bool> marks) async {
    final res = await api.post(
      '/trainer/sessions/$sessionId/attendance',
      data: {
        'marks': [
          for (final e in marks.entries) {'booking_id': e.key, 'attended': e.value},
        ],
      },
    );
    return (res['data'] as List).cast<Json>();
  }
}
