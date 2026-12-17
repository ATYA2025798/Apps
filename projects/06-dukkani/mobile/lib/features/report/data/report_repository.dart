import 'dart:convert';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/prefs.dart';

class DailyReport {
  const DailyReport({
    required this.summary,
    required this.topProducts,
    required this.lowStock,
    required this.outstandingMinor,
    required this.byHour,
    this.cached = false,
  });

  factory DailyReport.fromJson(Map<String, dynamic> j, {bool cached = false}) => DailyReport(
    summary: (j['summary'] as Map).cast<String, dynamic>(),
    topProducts: (j['top_products'] as List).map((e) => (e as Map).cast<String, dynamic>()).toList(),
    lowStock: (j['low_stock'] as List).map((e) => (e as Map).cast<String, dynamic>()).toList(),
    outstandingMinor: j['outstanding_debt_minor'] as int,
    byHour: (j['by_hour'] as List?)?.map((e) => e as int).toList() ?? const [],
    cached: cached,
  );

  final Map<String, dynamic> summary;
  final List<Map<String, dynamic>> topProducts;
  final List<Map<String, dynamic>> lowStock;
  final int outstandingMinor;
  final List<int> byHour;
  final bool cached;

  int s(String k) => (summary[k] as num?)?.toInt() ?? 0;
}

/// Owner's daily report (online; the last one is cached for offline viewing).
class ReportRepository {
  ReportRepository(this.api, this.prefs);

  final ApiClient api;
  final Prefs prefs;

  Future<DailyReport> daily(String date) async {
    try {
      final res = await api.get('/reports/daily', query: {'date': date});
      await prefs.setReportJson(jsonEncode({...res, 'date': date}));
      return DailyReport.fromJson(res);
    } on ApiException catch (e) {
      final cached = prefs.reportJson;
      if (e.kind == ApiErrorKind.network && cached != null) {
        final j = jsonDecode(cached) as Map<String, dynamic>;
        if (j['date'] == date) return DailyReport.fromJson(j, cached: true);
      }
      rethrow;
    }
  }
}
