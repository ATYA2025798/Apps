import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:open_filex/open_filex.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/providers.dart';

typedef Json = Map<String, dynamic>;

/// Sponsor data is read-only and online (the sponsor is usually abroad with good connectivity).
class SponsorRepository {
  SponsorRepository(this.api);

  final ApiClient api;

  List<Json> _list(Json res) => (res['data'] as List? ?? const []).cast<Json>();

  Future<List<Json>> sponsorships() async => _list(await api.get('/sponsor/sponsorships'));

  Future<List<Json>> deliveries(int sponsorshipId) async => _list(await api.get('/sponsor/sponsorships/$sponsorshipId/deliveries'));

  Future<List<Json>> updates(int orphanId) async => _list(await api.get('/sponsor/orphans/$orphanId/updates'));

  Future<List<Json>> payments() async => _list(await api.get('/sponsor/payments'));

  Future<List<Json>> reports() async => _list(await api.get('/sponsor/reports'));

  Future<void> markViewed(int deliveryId) => api.post('/sponsor/deliveries/$deliveryId/viewed');

  /// Downloads a PDF (receipt/report) with the bearer token, then opens it with the system viewer.
  Future<void> openPdf(String url, String name) async {
    final bytes = await api.download(url);
    final dir = await getTemporaryDirectory();
    final file = File(p.join(dir.path, name));
    await file.writeAsBytes(bytes, flush: true);
    await OpenFilex.open(file.path, type: 'application/pdf');
  }
}

final sponsorRepositoryProvider = Provider((ref) => SponsorRepository(ref.read(apiClientProvider)));

final sponsorshipsProvider = FutureProvider<List<Json>>((ref) => ref.read(sponsorRepositoryProvider).sponsorships());
final sponsorDeliveriesProvider = FutureProvider.family<List<Json>, int>((ref, id) => ref.read(sponsorRepositoryProvider).deliveries(id));
final orphanUpdatesProvider = FutureProvider.family<List<Json>, int>((ref, id) => ref.read(sponsorRepositoryProvider).updates(id));
final paymentsProvider = FutureProvider<List<Json>>((ref) => ref.read(sponsorRepositoryProvider).payments());
final reportsProvider = FutureProvider<List<Json>>((ref) => ref.read(sponsorRepositoryProvider).reports());
