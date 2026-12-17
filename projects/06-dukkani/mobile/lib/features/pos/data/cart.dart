import '../../../core/db/app_database.dart';
import '../../../core/util/money.dart';

class CartLine {
  const CartLine({
    required this.productId,
    required this.name,
    required this.unitPriceMinor,
    required this.qtyMilli,
    required this.byWeight,
    this.unit = 'piece',
  });

  final int productId;
  final String name;
  final int unitPriceMinor;
  final int qtyMilli;
  final bool byWeight;
  final String unit;

  int get totalMinor => Money.lineTotal(qtyMilli, unitPriceMinor);

  CartLine withQty(int milli) =>
      CartLine(productId: productId, name: name, unitPriceMinor: unitPriceMinor, qtyMilli: milli, byWeight: byWeight, unit: unit);

  Map<String, dynamic> toJson() => {
    'product_id': productId,
    'name': name,
    'qty': Qty.wire(qtyMilli),
    'unit_price_minor': unitPriceMinor,
    'line_total_minor': totalMinor,
  };
}

enum PayMethod { cash, app, debt, mixed }

/// Immutable cart. All arithmetic in agorot / thousandths, rounding identical to the server.
class Cart {
  const Cart({this.lines = const [], this.discountMinor = 0});

  final List<CartLine> lines;
  final int discountMinor;

  bool get isEmpty => lines.isEmpty;
  int get subtotalMinor => lines.fold(0, (s, l) => s + l.totalMinor);
  int get totalMinor => (subtotalMinor - discountMinor).clamp(0, subtotalMinor);
  int get itemCount => lines.fold(0, (s, l) => s + (l.byWeight ? 1 : l.qtyMilli ~/ 1000));

  /// Adds one piece (or [qtyMilli] for weighed goods); tapping a piece product again increments it.
  Cart add(Product p, {int? qtyMilli}) {
    final add = qtyMilli ?? 1000;
    final i = lines.indexWhere((l) => l.productId == p.id);
    if (i >= 0) {
      final l = lines[i];
      final next = [...lines]..[i] = l.withQty(p.soldByWeight && qtyMilli != null ? qtyMilli : l.qtyMilli + add);
      return Cart(lines: next, discountMinor: discountMinor);
    }
    return Cart(
      lines: [
        ...lines,
        CartLine(productId: p.id, name: p.name, unitPriceMinor: p.priceMinor, qtyMilli: add, byWeight: p.soldByWeight, unit: p.unit),
      ],
      discountMinor: discountMinor,
    );
  }

  Cart setQty(int productId, int qtyMilli) {
    if (qtyMilli <= 0) return remove(productId);
    return Cart(lines: [for (final l in lines) l.productId == productId ? l.withQty(qtyMilli) : l], discountMinor: discountMinor);
  }

  Cart increment(int productId, int deltaPieces) {
    final l = lines.firstWhere((l) => l.productId == productId);
    return setQty(productId, l.qtyMilli + deltaPieces * 1000);
  }

  Cart remove(int productId) => Cart(lines: lines.where((l) => l.productId != productId).toList(), discountMinor: discountMinor);

  Cart withDiscount(int minor) => Cart(lines: lines, discountMinor: minor.clamp(0, subtotalMinor));

  Cart clear() => const Cart();
}

/// How a total is paid. Mirrors RecordSale on the server.
class PaymentSplit {
  const PaymentSplit({required this.cashMinor, required this.appMinor, required this.debtMinor});

  final int cashMinor;
  final int appMinor;
  final int debtMinor;

  /// Returns null when the mixed amounts exceed the total.
  static PaymentSplit? of(PayMethod m, int total, {int cash = 0, int app = 0}) => switch (m) {
    PayMethod.cash => PaymentSplit(cashMinor: total, appMinor: 0, debtMinor: 0),
    PayMethod.app => PaymentSplit(cashMinor: 0, appMinor: total, debtMinor: 0),
    PayMethod.debt => PaymentSplit(cashMinor: 0, appMinor: 0, debtMinor: total),
    PayMethod.mixed =>
      cash < 0 || app < 0 || cash + app > total ? null : PaymentSplit(cashMinor: cash, appMinor: app, debtMinor: total - cash - app),
  };
}

enum CreditCheck { ok, needsCustomer, needsOwnerPin }

/// Client-side copy of the credit-limit rule: debt that takes the balance over the limit needs the owner.
CreditCheck checkCredit({
  required int debtMinor,
  required bool hasCustomer,
  required int balanceMinor,
  required int? limitMinor,
  required bool isOwner,
}) {
  if (debtMinor <= 0) return CreditCheck.ok;
  if (!hasCustomer) return CreditCheck.needsCustomer;
  if (limitMinor == null || isOwner) return CreditCheck.ok;
  return balanceMinor + debtMinor > limitMinor ? CreditCheck.needsOwnerPin : CreditCheck.ok;
}
