import 'dart:convert';

import '../../../core/network/api_client.dart';
import '../../../core/storage/prefs.dart';
import '../../orders/data/driver_order.dart';

/// "عهدتي اليوم" — GET /driver/settlement/today, cached so the last numbers stay visible offline.
class Custody {
  Custody(this.json);

  final Json json;

  int get cashOnHand => json['cash_on_hand'] as int? ?? 0;
  int get commission => json['commission'] as int? ?? 0;
  int get toHandOver => json['to_hand_over'] as int? ?? 0;
  int get activeOrders => json['active_orders'] as int? ?? 0;
  Json? get open => (json['open'] as Map?)?.cast<String, dynamic>();
  List<Json> get openOrders => ((json['open_orders'] as List?) ?? const []).cast<Map>().map((e) => e.cast<String, dynamic>()).toList();
  List<Json> get closedToday => ((json['closed_today'] as List?) ?? const []).cast<Map>().map((e) => e.cast<String, dynamic>()).toList();
}

class CustodyRepository {
  CustodyRepository(this.api, this.prefs);

  final ApiClient api;
  final Prefs prefs;

  Custody? get cached {
    final s = prefs.custodyJson;
    return s == null ? null : Custody((jsonDecode(s) as Map).cast<String, dynamic>());
  }

  Future<Custody> today() async {
    final res = await api.get('/driver/settlement/today');
    final data = (res['data'] as Map).cast<String, dynamic>();
    await prefs.setCustodyJson(jsonEncode(data));
    return Custody(data);
  }

  /// Past settlements (السجل).
  Future<List<Json>> settlements() async {
    final res = await api.get('/driver/settlements');
    return (res['data'] as List).cast<Map>().map((e) => e.cast<String, dynamic>()).toList();
  }

  /// The "أنا متاح" switch. Returns the new driver status.
  Future<String> setAvailable(bool available) async {
    final res = await api.post('/driver/availability', data: {'available': available});
    return res['status'] as String;
  }
}
