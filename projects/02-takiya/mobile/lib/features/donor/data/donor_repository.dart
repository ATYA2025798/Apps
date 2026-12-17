import '../../../core/network/api_client.dart';

typedef Json = Map<String, dynamic>;

/// Donor: published reports (general + addressed to me) and my donation totals. Online only.
class DonorRepository {
  DonorRepository(this.api);

  final ApiClient api;

  Future<({Json me, List<Json> reports})> reports() async {
    final res = await api.get('/donor/reports');
    return (me: (res['me'] as Map).cast<String, dynamic>(), reports: (res['data'] as List).cast<Json>());
  }

  Future<Json> report(int id) async => ((await api.get('/donor/reports/$id'))['data'] as Map).cast<String, dynamic>();
}
