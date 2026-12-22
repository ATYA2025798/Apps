import '../../../core/network/api_client.dart';
import 'exchange_models.dart';

/// Exchange board between pharmacies (online only).
class ExchangeRepository {
  ExchangeRepository(this.api);

  final ApiClient api;

  Future<List<Offer>> offers({bool mine = false, String? q}) async {
    final res = await api.get('/exchange/offers', query: {if (mine) 'mine': 1, if (q != null && q.trim().isNotEmpty) 'q': q.trim()});
    return [for (final o in (res['data'] as List).cast<Map<String, dynamic>>()) Offer.fromJson(o)];
  }

  Future<void> createOffer({required int batchId, required int quantity, required int priceMinor, required String reason, String? note}) =>
      api.post(
        '/exchange/offers',
        data: {'batch_id': batchId, 'quantity': quantity, 'price_minor': priceMinor, 'reason': reason, 'note': ?note},
      );

  Future<void> closeOffer(int id) => api.post('/exchange/offers/$id/close');

  Future<void> request(int offerId, int quantity, {String? note}) =>
      api.post('/exchange/offers/$offerId/requests', data: {'quantity': quantity, 'note': ?note});

  Future<List<Transfer>> transfers() async {
    final res = await api.get('/transfers');
    return [for (final t in (res['data'] as List).cast<Map<String, dynamic>>()) Transfer.fromJson(t)];
  }

  Future<Transfer> act(int transferId, String action) async {
    final res = await api.post('/transfers/$transferId/$action');
    return Transfer.fromJson((res['data'] as Map).cast<String, dynamic>());
  }
}
