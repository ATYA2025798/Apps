import 'package:flutter_test/flutter_test.dart';
import 'package:wassel/features/auth/data/app_user.dart';
import 'package:wassel/features/auth/data/auth_repository.dart';
import 'package:wassel/features/orders/data/driver_order.dart';

import '../support/test_app.dart';

void main() {
  test('money formats agorot with Western digits', () {
    expect(money(123456), '1,234.56 ₪');
    expect(money(-500), '-5.00 ₪');
    expect(money(0), '0.00 ₪');
  });

  test('parseShekels accepts Arabic digits and decimal separators, rejects negatives', () {
    expect(parseShekels('55'), 5500);
    expect(parseShekels('٥٥٫٥'), 5550);
    expect(parseShekels('12,25'), 1225);
    expect(parseShekels('-1'), isNull);
    expect(parseShekels('abc'), isNull);
  });

  test('status steps: one forward step, failure while active', () {
    expect(OrderStatus.assigned.nextStep, OrderStatus.pickedUp);
    expect(OrderStatus.pickedUp.nextStep, OrderStatus.onTheWay);
    expect(OrderStatus.onTheWay.nextStep, OrderStatus.delivered);
    expect(OrderStatus.delivered.nextStep, isNull);
    expect(OrderStatus.onTheWay.canFail, isTrue);
    expect(OrderStatus.returned.canFail, isFalse);
    expect(OrderStatus.from('on_the_way'), OrderStatus.onTheWay);
  });

  test('order reads the server JSON and keeps the optimistic local change', () {
    final o = DriverOrder(orderJson(1, cod: 5000, fee: 1000));
    expect(o.amountToCollect, 6000);
    expect(o.addressDescription, contains('مسجد النور'));
    expect(o.hasPin, isTrue);
    final local = o.withStatus(OrderStatus.onTheWay, label: 'في الطريق');
    expect(local.status, OrderStatus.onTheWay);
    expect(local.pending, isTrue);
    expect(local.json['next_statuses'], ['delivered', 'failed']);
    expect(DriverOrder(orderJson(2, pin: false)).hasPin, isFalse);
  });

  test('app user role: only accounts with a driver profile use the app', () {
    expect(driverUser.role, UserRole.driver);
    expect(merchantUser.role, UserRole.other);
    expect(driverUser.withDriverStatus('offline').driverStatus, 'offline');
    expect(AppUser.fromJson(driverUser.toJson()).driver?['id'], 1);
  });

  test('phone validation matches the backend', () {
    expect(isValidPhone(normalizeDigits('٠٥٩٠٠٠٠٠٠٤')), isTrue);
    expect(isValidPhone('+970590000004'), isTrue);
    expect(isValidPhone('12345'), isFalse);
  });
}
