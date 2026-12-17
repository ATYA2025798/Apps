import 'package:dukkani/core/db/app_database.dart';
import 'package:dukkani/core/util/money.dart';
import 'package:dukkani/features/pos/data/cart.dart';
import 'package:flutter_test/flutter_test.dart';

Product p(int id, int price, {bool weight = false}) => Product(
  id: id,
  name: 'p$id',
  priceMinor: price,
  unit: weight ? 'kg' : 'piece',
  soldByWeight: weight,
  stockMilli: 0,
  lowStockMilli: 0,
  isActive: true,
);

void main() {
  group('Money', () {
    test('formats agorot with grouping, sign and LTR-safe symbol', () {
      expect(Money.format(1250), '12.50 ₪');
      expect(Money.format(123456789), '1,234,567.89 ₪');
      expect(Money.format(-500), '-5.00 ₪');
      expect(Money.format(99, symbol: r'$'), r'0.99 $');
    });

    test('parses amounts typed with Arabic digits or a decimal comma', () {
      expect(Money.parse('12.5'), 1250);
      expect(Money.parse('١٢٫٥'), 1250);
      expect(Money.parse('7'), 700);
      expect(Money.parse('3,25'), 325);
      expect(Money.parse('abc'), isNull);
      expect(Money.parse('1.234'), isNull);
    });

    test('rounds line totals half-up exactly like the server', () {
      expect(Money.lineTotal(1250, 800), 1000);
      expect(Money.lineTotal(333, 999), 333);
      expect(Money.lineTotal(1250, 650), 813);
    });

    test('converts dollars', () {
      expect(Money.usdToIls(1000, 3.65), 3650);
      expect(Money.ilsToUsdCeil(1300, 3.6), 362);
    });

    test('Qty parses, displays and serialises thousandths', () {
      expect(Qty.parse('1.25'), 1250);
      expect(Qty.parse('٠٫٥'), 500);
      expect(Qty.display(1250), '1.25');
      expect(Qty.display(3000), '3');
      expect(Qty.wire(1250), '1.250');
    });
  });

  group('Cart', () {
    test('adds pieces, increments on repeat tap, and replaces weight for weighed goods', () {
      var c = const Cart().add(p(1, 650)).add(p(1, 650)).add(p(2, 800, weight: true), qtyMilli: 1250);
      expect(c.lines, hasLength(2));
      expect(c.lines.first.qtyMilli, 2000);
      expect(c.subtotalMinor, 1300 + 1000);
      c = c.add(p(2, 800, weight: true), qtyMilli: 500);
      expect(c.lines.last.qtyMilli, 500);
    });

    test('increment / remove / discount clamp', () {
      var c = const Cart().add(p(1, 650));
      c = c.increment(1, 2);
      expect(c.lines.single.qtyMilli, 3000);
      c = c.increment(1, -3);
      expect(c.isEmpty, isTrue);
      c = const Cart().add(p(1, 650)).withDiscount(10000);
      expect(c.discountMinor, 650);
      expect(c.totalMinor, 0);
    });

    test('splits payments like the server and refuses an impossible mix', () {
      final s = PaymentSplit.of(PayMethod.mixed, 2600, cash: 1000, app: 600)!;
      expect([s.cashMinor, s.appMinor, s.debtMinor], [1000, 600, 1000]);
      expect(PaymentSplit.of(PayMethod.debt, 500)!.debtMinor, 500);
      expect(PaymentSplit.of(PayMethod.mixed, 500, cash: 600), isNull);
    });

    test('credit check: customer needed, owner PIN above the limit, owner and no-limit pass', () {
      expect(checkCredit(debtMinor: 0, hasCustomer: false, balanceMinor: 0, limitMinor: 0, isOwner: false), CreditCheck.ok);
      expect(checkCredit(debtMinor: 100, hasCustomer: false, balanceMinor: 0, limitMinor: 0, isOwner: false), CreditCheck.needsCustomer);
      expect(
        checkCredit(debtMinor: 600, hasCustomer: true, balanceMinor: 9500, limitMinor: 10000, isOwner: false),
        CreditCheck.needsOwnerPin,
      );
      expect(checkCredit(debtMinor: 500, hasCustomer: true, balanceMinor: 9500, limitMinor: 10000, isOwner: false), CreditCheck.ok);
      expect(checkCredit(debtMinor: 600, hasCustomer: true, balanceMinor: 9500, limitMinor: 10000, isOwner: true), CreditCheck.ok);
      expect(checkCredit(debtMinor: 99999, hasCustomer: true, balanceMinor: 0, limitMinor: null, isOwner: false), CreditCheck.ok);
    });
  });
}
