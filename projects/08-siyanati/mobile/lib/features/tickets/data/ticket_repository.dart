import 'package:dio/dio.dart';
import 'package:uuid/uuid.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/cached_api.dart' hide Json;
import 'models.dart';

/// Result of a status change / quote: the refreshed ticket and, at waiting_approval/ready, a wa.me link.
class TicketChange {
  const TicketChange(this.ticket, this.whatsappUrl);

  final TicketDetail ticket;
  final String? whatsappUrl;
}

class TicketList {
  const TicketList(this.items, {required this.stale});

  final List<TicketSummary> items;
  final bool stale;
}

/// Technician API. Reads fall back to the last copy on the device when offline; writes go straight to the server
/// (the technician works inside the shop) and the create calls carry a client_uuid so a retry never duplicates.
class TicketRepository {
  TicketRepository(this.api, this.cached, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final ApiClient api;
  final CachedApi cached;
  final Uuid _uuid;

  String newUuid() => _uuid.v4();

  Future<TicketList> myTickets({bool openOnly = true}) async {
    final scope = openOnly ? 'open' : 'all';
    final r = await cached.get('tickets:$scope', '/tech/tickets', query: {'scope': scope, 'per_page': 100});
    final items = (r.data['data'] as List? ?? const []).map((e) => TicketSummary.fromJson(e as Json)).toList();
    return TicketList(items, stale: r.stale);
  }

  Future<({TicketDetail ticket, bool stale})> ticket(int id) async {
    final r = await cached.get('ticket:$id', '/tickets/$id');
    return (ticket: TicketDetail.fromJson(r.data['data'] as Json), stale: r.stale);
  }

  Future<TicketDetail> byToken(String token) async {
    final r = await api.get('/tickets/by-token/$token');
    return TicketDetail.fromJson(r['data'] as Json);
  }

  Future<TicketChange> changeStatus(int id, String status, {String? note, bool isPublic = true}) async {
    final r = await api.post('/tickets/$id/status', data: {'status': status, 'note': ?_blank(note), 'is_public': isPublic});
    return TicketChange(TicketDetail.fromJson(r['data'] as Json), r['whatsapp_url'] as String?);
  }

  Future<TicketChange> sendQuote(int id, List<QuoteLine> items, {String? note}) async {
    final r = await api.post('/tickets/$id/quote', data: {'items': items.map((e) => e.toJson()).toList(), 'note': ?_blank(note)});
    return TicketChange(TicketDetail.fromJson(r['data'] as Json), r['whatsapp_url'] as String?);
  }

  Future<void> addPart(int id, int partId, int quantity, {String? clientUuid}) =>
      api.postIdempotent('/tickets/$id/parts', data: {'part_id': partId, 'quantity': quantity, 'client_uuid': clientUuid ?? newUuid()});

  Future<void> removePart(int id, int lineId) => api.delete('/tickets/$id/parts/$lineId');

  Future<void> uploadPhoto(int id, String filePath, String stage, {String? clientUuid}) async {
    final form = FormData.fromMap({
      'photo': await MultipartFile.fromFile(filePath, filename: filePath.split('/').last),
      'stage': stage,
      'client_uuid': clientUuid ?? newUuid(),
    });
    await api.post('/tickets/$id/photos', data: form);
  }

  /// Never cached: the code is shown for a few seconds and forgotten.
  Future<String> revealLock(int id) async {
    final r = await api.post('/tickets/$id/reveal-lock');
    return r['lock_code'].toString();
  }

  Future<List<SparePart>> searchParts({String? search, String? model}) async {
    final r = await api.get('/parts', query: {'search': ?_blank(search), 'model': ?_blank(model), 'in_stock': 1});
    return (r['data'] as List? ?? const []).map((e) => SparePart.fromJson(e as Json)).toList();
  }

  static String? _blank(String? v) => v == null || v.trim().isEmpty ? null : v.trim();
}
