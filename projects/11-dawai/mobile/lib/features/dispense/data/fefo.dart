import '../../../core/db/app_database.dart';
import '../../../core/util/money.dart';

/// One slice of a cart line taken from one batch.
class Allocation {
  const Allocation({
    required this.batchId,
    required this.batchNo,
    required this.expiryDate,
    required this.qty,
    required this.unitPriceMinor,
  });

  final int batchId;
  final String batchNo;
  final String expiryDate;
  final int qty;
  final int unitPriceMinor;

  int get totalMinor => qty * unitPriceMinor;
}

class FefoResult {
  const FefoResult(this.allocations, this.shortfall, {this.shortfallPriceMinor = 0});

  final List<Allocation> allocations;

  /// Packs that could not be covered by valid local stock.
  final int shortfall;

  /// Price charged for the shortfall packs — the same rule as the server: the last batch used, else the latest
  /// known batch of that medicine. Keeps the local receipt total equal to the server's.
  final int shortfallPriceMinor;

  bool get complete => shortfall == 0;
}

/// FEFO (first-expiry-first-out), the same rule as the server: earliest expiry first, never an expired batch
/// (expiry date before [on]), never the packs reserved for an exchange transfer.
FefoResult allocateFefo(List<BatchRow> batches, int qty, {DateTime? on}) {
  final day = ymd(on ?? today());
  final usable = batches.where((b) => b.expiryDate.compareTo(day) >= 0 && b.quantity - b.reservedQty > 0).toList()
    ..sort((a, b) {
      final c = a.expiryDate.compareTo(b.expiryDate);
      return c != 0 ? c : a.id.compareTo(b.id);
    });
  var left = qty;
  final out = <Allocation>[];
  for (final b in usable) {
    if (left == 0) break;
    final take = left < b.quantity - b.reservedQty ? left : b.quantity - b.reservedQty;
    out.add(Allocation(batchId: b.id, batchNo: b.batchNo, expiryDate: b.expiryDate, qty: take, unitPriceMinor: b.salePriceMinor));
    left -= take;
  }
  var shortfallPrice = 0;
  if (left > 0) {
    if (out.isNotEmpty) {
      shortfallPrice = out.last.unitPriceMinor;
    } else if (batches.isNotEmpty) {
      shortfallPrice = batches.reduce((a, b) => a.id >= b.id ? a : b).salePriceMinor;
    }
  }
  return FefoResult(out, left, shortfallPriceMinor: shortfallPrice);
}

/// The pharmacist's cart: medicine id → packs.
class CartLine {
  const CartLine({required this.medicine, required this.qty, required this.fefo});

  final Medicine medicine;
  final int qty;
  final FefoResult fefo;

  int get totalMinor => fefo.allocations.fold(0, (s, a) => s + a.totalMinor) + fefo.shortfall * fefo.shortfallPriceMinor;
}

class Cart {
  const Cart([this.lines = const []]);

  final List<CartLine> lines;

  bool get isEmpty => lines.isEmpty;
  int get totalMinor => lines.fold(0, (s, l) => s + l.totalMinor);
  int get packs => lines.fold(0, (s, l) => s + l.qty);
  bool get needsPrescription => lines.any((l) => l.medicine.prescriptionOnly);

  int qtyOf(int medicineId) => lines.where((l) => l.medicine.id == medicineId).fold(0, (s, l) => s + l.qty);

  Cart put(CartLine line) => Cart([
    for (final l in lines)
      if (l.medicine.id != line.medicine.id) l,
    if (line.qty > 0) line,
  ]);

  Cart remove(int medicineId) => Cart([
    for (final l in lines)
      if (l.medicine.id != medicineId) l,
  ]);
}
