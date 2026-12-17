import '../../../core/network/api_client.dart';
import '../../../core/network/cached_api.dart';
import '../../academy/data/models.dart';
import 'trainer_models.dart';

/// Trainer endpoints (own groups only — enforced by the server).
class TrainerRepository {
  TrainerRepository(this.api, this.cached);

  final ApiClient api;
  final CachedApi cached;

  Future<(List<GroupInfo>, bool)> groups() async {
    final r = await cached.get('trainer_groups', '/trainer/groups');
    return ((r.data['data'] as List).map((e) => GroupInfo.fromJson(e as Json)).toList(), r.stale);
  }

  Future<List<Session>> sessions(int groupId) async {
    final r = await api.get('/trainer/groups/$groupId/sessions');
    return (r['data'] as List).map((e) => Session.fromJson(e as Json)).toList();
  }

  Future<List<StudentProgress>> students(int groupId) async {
    final r = await api.get('/trainer/groups/$groupId/students');
    return (r['data'] as List).map((e) => StudentProgress.fromJson(e as Json)).toList();
  }

  Future<Session> open(int sessionId) async => Session.fromJson((await api.post('/sessions/$sessionId/open'))['data'] as Json);

  Future<(String, Session)> close(int sessionId) async {
    final r = await api.post('/sessions/$sessionId/close');
    return (r['message'] as String, Session.fromJson(r['session'] as Json));
  }

  Future<QrFrame> qr(int sessionId) async => QrFrame.fromJson(await api.get('/sessions/$sessionId/qr'));

  Future<(Session, List<RosterRow>)> attendance(int sessionId) async {
    final r = await api.get('/sessions/$sessionId/attendance');
    return (Session.fromJson(r['session'] as Json), (r['data'] as List).map((e) => RosterRow.fromJson(e as Json)).toList());
  }

  Future<void> mark(int sessionId, int studentId, String status) =>
      api.post('/sessions/$sessionId/attendance/manual', data: {'student_id': studentId, 'status': status});
}
