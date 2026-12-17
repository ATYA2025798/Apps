import '../../../core/db/app_database.dart';
import '../../../core/network/api_client.dart';
import '../../../core/sync/sync_service.dart';

/// Owner-only stock correction from the phone (online). The returned product replaces the local row.
class StockRepository {
  StockRepository(this.db, this.api);

  final AppDatabase db;
  final ApiClient api;

  Future<void> adjust(int productId, {required String reason, required String qty, String? note}) async {
    final res = await api.post('/products/$productId/stock-adjustments', data: {'reason': reason, 'qty': qty, 'note': ?note});
    await db.into(db.products).insertOnConflictUpdate(SyncService.productFromJson((res['product'] as Map).cast<String, dynamic>()));
  }
}
