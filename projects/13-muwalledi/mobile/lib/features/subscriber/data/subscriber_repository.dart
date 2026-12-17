import '../../../core/network/api_client.dart';

/// The subscriber's own account (online; the server only returns his data).
class SubscriberRepository {
  SubscriberRepository(this.api);

  final ApiClient api;

  Future<Map<String, dynamic>> account() async => ((await api.get('/me/account'))['data'] as Map).cast<String, dynamic>();

  Future<List<Map<String, dynamic>>> bills() async => ((await api.get('/me/bills'))['data'] as List).cast<Map<String, dynamic>>();

  Future<List<Map<String, dynamic>>> readings() async => ((await api.get('/me/readings'))['data'] as List).cast<Map<String, dynamic>>();

  Future<Map<String, dynamic>> schedule() async => ((await api.get('/me/schedule'))['data'] as Map).cast<String, dynamic>();

  Future<List<int>> pdf(String url) => api.download(url);
}
