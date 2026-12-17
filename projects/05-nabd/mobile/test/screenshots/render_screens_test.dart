// Renders phone-size PNGs of the main screens into ../screenshots (run on demand):
//   flutter test test/screenshots --dart-define=SCREENSHOTS=true
// Uses the bundled Cairo font and the SDK's Material Icons so the images look like the real app.
import 'dart:io';
import 'dart:ui' as ui;

import 'package:flutter/rendering.dart' show OffsetLayer;
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/features/donor/data/models.dart';

import '../support/test_app.dart';

const enabled = bool.fromEnvironment('SCREENSHOTS');

Future<void> _loadFonts() async {
  final cairo = FontLoader('Cairo');
  for (final w in ['Regular', 'SemiBold', 'Bold']) {
    cairo.addFont(rootBundle.load('assets/fonts/Cairo-$w.ttf'));
  }
  await cairo.load();
  final sdk = Platform.environment['FLUTTER_ROOT'] ?? '${Platform.environment['HOME']}/flutter';
  final icons = FontLoader('MaterialIcons')
    ..addFont(Future.value(ByteData.sublistView(File('$sdk/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf').readAsBytesSync())));
  await icons.load();
}

Future<void> _capture(WidgetTester tester, String name) async {
  await settle(tester, 10);
  final layer = tester.binding.renderViews.first.debugLayer! as OffsetLayer;
  final image = await tester.runAsync(() => layer.toImage(Offset.zero & tester.view.physicalSize, pixelRatio: 2 / tester.view.devicePixelRatio));
  final bytes = await tester.runAsync(() => image!.toByteData(format: ui.ImageByteFormat.png));
  File('../screenshots/$name.png').writeAsBytesSync(bytes!.buffer.asUint8List());
}

void main() {
  setUpAll(() async {
    if (enabled) await _loadFonts();
  });

  void phone(WidgetTester tester) {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
  }

  testWidgets('app-home', (tester) async {
    phone(tester);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser,
        repo: donorRepo(p: profile(eligible: false, daysLeft: 18, total: 56, next: '2027-01-04')));
    await _capture(tester, 'app-home');
  }, skip: !enabled);

  testWidgets('app-requests', (tester) async {
    phone(tester);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser,
        repo: donorRepo(nearby: [request(), request(id: 12, urgency: 'urgent'), request(id: 13, urgency: 'normal', myResponse: 'accepted')]));
    await tester.tap(find.text('الطلبات'));
    await _capture(tester, 'app-requests');
  }, skip: !enabled);

  testWidgets('app-request-detail', (tester) async {
    phone(tester);
    final repo = donorRepo();
    when(() => repo.request(11)).thenAnswer((_) async => request());
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);
    await tester.tap(find.text('الطلبات'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('request-11')));
    await _capture(tester, 'app-request-detail');
  }, skip: !enabled);

  testWidgets('app-register', (tester) async {
    phone(tester);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: newDonorUser);
    await tester.tap(find.byKey(const Key('bt-O-')));
    await _capture(tester, 'app-register');
  }, skip: !enabled);

  testWidgets('app-donations', (tester) async {
    phone(tester);
    final repo = donorRepo();
    when(() => repo.donations()).thenAnswer((_) async => (
          items: [
            DonationItem(id: 1, donatedOn: DateTime(2026, 11, 10), component: 'whole', hospitalName: 'مستشفى الأمل التجريبي'),
            DonationItem(id: 2, donatedOn: DateTime(2026, 6, 2), component: 'platelets', hospitalName: 'مجمع النور الطبي التجريبي'),
            DonationItem(id: 3, donatedOn: DateTime(2026, 1, 20), component: 'whole', hospitalName: 'مستشفى الرحمة التجريبي'),
          ],
          count: 3,
          lives: 9,
          stale: false,
        ));
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);
    await tester.tap(find.text('تبرعاتي'));
    await _capture(tester, 'app-donations');
  }, skip: !enabled);
}
