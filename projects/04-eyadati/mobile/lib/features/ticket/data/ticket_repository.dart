import '../../../core/config.dart';
import '../../../core/network/cached_api.dart';

class MyTicket {
  const MyTicket({
    required this.id,
    required this.number,
    required this.status,
    required this.doctorName,
    this.room,
    this.currentNumber,
    this.ahead,
    this.etaMinutes,
    this.progress,
    required this.channel,
  });

  factory MyTicket.fromJson(Map<String, dynamic> j) => MyTicket(
    id: j['id'] as int,
    number: j['number'] as int,
    status: j['status'] as String,
    doctorName: ((j['doctor'] as Map?)?['name'] as String?) ?? '',
    room: (j['doctor'] as Map?)?['room'] as String?,
    currentNumber: (j['current_number'] as num?)?.toInt(),
    ahead: (j['ahead'] as num?)?.toInt(),
    etaMinutes: (j['eta_minutes'] as num?)?.toInt(),
    progress: (j['progress'] as num?)?.toDouble(),
    channel: j['channel'] as String? ?? '',
  );

  final int id;
  final int number;
  final String status;
  final String doctorName;
  final String? room;
  final int? currentNumber;
  final int? ahead;
  final int? etaMinutes;
  final double? progress;
  final String channel;

  bool get isOpen => status == 'waiting' || status == 'called' || status == 'serving';

  /// Spec §6: alert when 3 (or fewer) people are before you.
  bool get approaching => status == 'waiting' && ahead != null && ahead! <= AppConfig.approachingAt;

  bool get isCalled => status == 'called';
}

class PendingCheckIn {
  const PendingCheckIn(this.time, this.doctorName);

  final String time;
  final String doctorName;
}

class QueueStatus {
  const QueueStatus({required this.tickets, required this.pending, required this.stale});

  final List<MyTicket> tickets;
  final List<PendingCheckIn> pending;
  final bool stale;

  List<MyTicket> get open => tickets.where((t) => t.isOpen).toList();
}

/// GET me/queue — my number, the current number, people before me, estimated wait.
class TicketRepository {
  TicketRepository(this.cached);

  final CachedApi cached;

  Future<QueueStatus> myQueue() async {
    final r = await cached.get('me_queue', '/me/queue');
    return QueueStatus(
      tickets: (r.data['tickets'] as List).map((e) => MyTicket.fromJson(e as Map<String, dynamic>)).toList(),
      pending: (r.data['awaiting_check_in'] as List? ?? const [])
          .map((e) => e as Map<String, dynamic>)
          .map((a) => PendingCheckIn(a['time'] as String, ((a['doctor'] as Map?)?['name'] as String?) ?? ''))
          .toList(),
      stale: r.stale,
    );
  }
}
