import '../../../core/network/api_client.dart';

class QueueRow {
  const QueueRow({required this.id, required this.number, required this.kind, this.patientName, this.appointmentTime});

  factory QueueRow.fromJson(Map<String, dynamic> j) => QueueRow(
    id: j['id'] as int,
    number: j['number'] as int,
    kind: j['kind'] as String,
    patientName: j['patient_name'] as String?,
    appointmentTime: j['appointment_time'] as String?,
  );

  final int id;
  final int number;
  final String kind;
  final String? patientName;
  final String? appointmentTime;
}

class CurrentTicket extends QueueRow {
  const CurrentTicket({
    required super.id,
    required super.number,
    required super.kind,
    required this.status,
    super.patientName,
    super.appointmentTime,
  });

  factory CurrentTicket.fromJson(Map<String, dynamic> j) => CurrentTicket(
    id: j['id'] as int,
    number: j['number'] as int,
    kind: j['kind'] as String,
    status: j['status'] as String,
    patientName: j['patient_name'] as String?,
    appointmentTime: j['appointment_time'] as String?,
  );

  final String status;

  bool get isCalled => status == 'called';
}

class DoctorQueue {
  const DoctorQueue({
    required this.doctorName,
    required this.current,
    required this.waiting,
    this.skipped = const [],
    required this.doneCount,
    required this.avgVisit,
    required this.channel,
  });

  factory DoctorQueue.fromJson(Map<String, dynamic> j) => DoctorQueue(
    doctorName: ((j['doctor'] as Map?)?['name'] as String?) ?? '',
    current: j['current_ticket'] == null ? null : CurrentTicket.fromJson(j['current_ticket'] as Map<String, dynamic>),
    waiting: (j['waiting'] as List? ?? const []).map((e) => QueueRow.fromJson(e as Map<String, dynamic>)).toList(),
    skipped: (j['skipped'] as List? ?? const []).map((e) => QueueRow.fromJson(e as Map<String, dynamic>)).toList(),
    doneCount: (j['done_count'] as num?)?.toInt() ?? 0,
    avgVisit: (j['avg_visit_minutes'] as num?)?.toInt() ?? 0,
    channel: j['channel'] as String? ?? '',
  );

  final String doctorName;
  final CurrentTicket? current;
  final List<QueueRow> waiting;

  /// Skipped today, by hand or by the server's timer; each can be brought back.
  final List<QueueRow> skipped;
  final int doneCount;
  final int avgVisit;
  final String channel;
}

/// The doctor's screen (spec §4 POST doctor/queue/next). Actions are online-only on purpose: the queue is shared
/// live with reception and the TV, so a stale offline "next" would call the wrong patient.
class DoctorRepository {
  DoctorRepository(this.api);

  final ApiClient api;

  Future<DoctorQueue> queue() async => DoctorQueue.fromJson(await api.get('/doctor/queue'));

  Future<DoctorQueue> next() async => DoctorQueue.fromJson(await api.post('/doctor/queue/next'));

  Future<DoctorQueue> act(int ticketId, String action) async =>
      DoctorQueue.fromJson(await api.post('/doctor/queue/tickets/$ticketId/$action'));
}
