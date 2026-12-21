import 'package:dawai/core/util/money.dart';
import 'package:dawai/core/widgets/chips.dart';
import 'package:dawai/features/dispense/data/fefo.dart';
import 'package:dawai/features/expiry/presentation/expiry_screen.dart';
import 'package:flutter_test/flutter_test.dart';

import '../support/test_app.dart';

void main() {
  test('FEFO takes the earliest expiry first, then the next batch', () async {
    final db = memoryDb();
    await seed(db);
    final r = allocateFefo(await db.batchesFor(1), 6);
    expect(r.allocations.map((a) => (a.batchNo, a.qty)).toList(), [('EARLY', 4), ('LATE', 2)]);
    expect(r.complete, isTrue);
    await db.close();
  });

  test('FEFO never uses an expired batch nor reserved packs, and reports the shortfall', () async {
    final db = memoryDb();
    await seed(db);
    await db.upsertCatalog(const [], const [], [batch(11, 1, 10, 300, reserved: 8, no: 'LATE')], const []);
    final r = allocateFefo(await db.batchesFor(1), 10);
    expect(r.allocations.map((a) => a.batchNo), isNot(contains('EXPIRED')));
    expect(r.allocations.fold(0, (s, a) => s + a.qty), 6); // 4 early + (10 - 8) late
    expect(r.shortfall, 4);
    // shortfall packs are charged like the server does: at the last batch used
    expect(r.shortfallPriceMinor, 1500);
    expect(CartLine(medicine: (await db.medicine(1))!, qty: 10, fefo: r).totalMinor, 10 * 1500);
    await db.close();
  });

  test('with no usable batch at all, the shortfall is priced from the latest known batch', () async {
    final db = memoryDb();
    await db.upsertCatalog([med(1, 'x')], const [], [batch(1, 1, 5, -10, price: 900), batch(2, 1, 5, -2, price: 1100)], const []);
    final r = allocateFefo(await db.batchesFor(1), 3);
    expect(r.allocations, isEmpty);
    expect(r.shortfall, 3);
    expect(r.shortfallPriceMinor, 1100);
    await db.close();
  });

  test('a batch expiring today is still dispensable', () async {
    final db = memoryDb();
    await db.upsertCatalog([med(1, 'x')], const [], [batch(1, 1, 3, 0)], const []);
    expect(allocateFefo(await db.batchesFor(1), 2).complete, isTrue);
    await db.close();
  });

  test('cart totals, prescription flag and line replacement', () async {
    final db = memoryDb();
    await seed(db);
    final m1 = (await db.medicine(1))!;
    final m2 = (await db.medicine(2))!;
    var cart = const Cart().put(CartLine(medicine: m1, qty: 2, fefo: allocateFefo(await db.batchesFor(1), 2)));
    cart = cart.put(CartLine(medicine: m2, qty: 1, fefo: allocateFefo(await db.batchesFor(2), 1)));
    expect(cart.totalMinor, 2 * 1500 + 2000);
    expect(cart.needsPrescription, isTrue);
    cart = cart.put(CartLine(medicine: m1, qty: 3, fefo: allocateFefo(await db.batchesFor(1), 3)));
    expect(cart.qtyOf(1), 3);
    expect(cart.remove(2).needsPrescription, isFalse);
    await db.close();
  });

  test('money format/parse in agorot with Arabic digits', () {
    expect(Money.format(123456), '1,234.56 ₪');
    expect(Money.format(-50), '-0.50 ₪');
    expect(Money.parse('١٢٫٥'), 1250);
    expect(Money.parse('7'), 700);
    expect(Money.parse('abc'), isNull);
    expect(normalizeDigits(' ٠٥٩٩ ١٢٣ ٤٥٦ '), '0599123456');
  });

  test('expiry bands and value at risk ignore expired stock', () async {
    expect(expiryBand(ymd(today().subtract(const Duration(days: 1)))), ExpiryBand.expired);
    expect(expiryBand(ymd(today().add(const Duration(days: 30)))), ExpiryBand.d30);
    expect(expiryBand(ymd(today().add(const Duration(days: 31)))), ExpiryBand.d90);
    expect(expiryBand(ymd(today().add(const Duration(days: 91)))), ExpiryBand.ok);
    final db = memoryDb();
    await seed(db);
    final rows = await db.watchExpiring(90).first;
    expect(rows.map((r) => r.$1.batchNo).toList(), ['EXPIRED', 'EARLY']);
    expect(valueAtRisk(rows), 4 * 1000);
    expect(canOffer(rows.last.$1), isFalse); // 20 days left < 30
    await db.close();
  });
}
