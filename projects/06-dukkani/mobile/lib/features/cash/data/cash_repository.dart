import '../../../core/network/api_client.dart';

class CashSession {
  const CashSession({
    required this.id,
    required this.openedAt,
    required this.openingMinor,
    required this.expectedMinor,
    required this.salesCount,
    this.closedAt,
    this.countedMinor,
    this.differenceMinor,
  });

  factory CashSession.fromJson(Map<String, dynamic> j) => CashSession(
    id: j['id'] as int,
    openedAt: DateTime.parse(j['opened_at'] as String),
    closedAt: j['closed_at'] == null ? null : DateTime.parse(j['closed_at'] as String),
    openingMinor: j['opening_minor'] as int,
    expectedMinor: j['expected_minor'] as int,
    countedMinor: j['counted_minor'] as int?,
    differenceMinor: j['difference_minor'] as int?,
    salesCount: j['sales_count'] as int? ?? 0,
  );

  final int id;
  final DateTime openedAt;
  final DateTime? closedAt;
  final int openingMinor;
  final int expectedMinor;
  final int? countedMinor;
  final int? differenceMinor;
  final int salesCount;
}

/// Drawer sessions are opened/closed online (the expected cash is computed by the server from synced sales).
class CashRepository {
  CashRepository(this.api);

  final ApiClient api;

  Future<CashSession?> current() async {
    final res = await api.get('/cash-sessions/current');
    final s = res['session'];
    return s == null ? null : CashSession.fromJson((s as Map).cast<String, dynamic>());
  }

  Future<CashSession> open(int openingMinor) async => CashSession.fromJson(
    ((await api.post('/cash-sessions/open', data: {'opening_minor': openingMinor}))['session'] as Map).cast<String, dynamic>(),
  );

  Future<CashSession> close(int countedMinor, {String? note}) async => CashSession.fromJson(
    ((await api.post('/cash-sessions/close', data: {'counted_minor': countedMinor, 'note': ?note}))['session'] as Map)
        .cast<String, dynamic>(),
  );
}
