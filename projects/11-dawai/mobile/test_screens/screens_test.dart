// Renders app screens to PNG for the README (not part of `flutter test`, which only runs test/).
// Run: flutter test test_screens --update-goldens  → test_screens/goldens/*.png
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../test/support/test_app.dart';

Future<void> loadFonts() async {
  final loader = FontLoader('IBM Plex Sans Arabic');
  for (final w in ['Regular', 'Medium', 'SemiBold', 'Bold']) {
    loader.addFont(Future.value(ByteData.sublistView(File('assets/fonts/IBMPlexSansArabic-$w.ttf').readAsBytesSync())));
  }
  await loader.load();
  final root0 = Platform.environment['FLUTTER_ROOT'] ?? '/root/flutter';
  // Roboto: the theme's fallback for ₪; also stands in for the device's monospace font (batch numbers).
  for (final family in ['Roboto', 'monospace']) {
    final latin = FontLoader(family);
    for (final w in ['Regular', 'Medium', 'Bold']) {
      latin.addFont(Future.value(ByteData.sublistView(File('$root0/bin/cache/artifacts/material_fonts/Roboto-$w.ttf').readAsBytesSync())));
    }
    await latin.load();
  }
  final icons = FontLoader('MaterialIcons');
  final root = Platform.environment['FLUTTER_ROOT'] ?? '/root/flutter';
  icons.addFont(Future.value(ByteData.sublistView(File('$root/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf').readAsBytesSync())));
  await icons.load();
}

Future<void> phone(WidgetTester tester) async {
  tester.view.physicalSize = const Size(1080, 2160);
  tester.view.devicePixelRatio = 2.6;
  addTearDown(tester.view.reset);
}

MockApi patientApi() {
  final a = MockApi();
  when(() => a.get('/medicines/search', query: any(named: 'query'))).thenAnswer((_) async => {
    'data': [
      {'id': 5, 'name_ar': 'سيفاليكس', 'name_en': 'Sifalex', 'strength': '500 mg', 'form': 'tablet', 'form_label': 'أقراص', 'active_ingredient': {'id': 1, 'name': 'Paracetamol', 'name_ar': 'باراسيتامول'}, 'pharmacies_count': 3},
      {'id': 6, 'name_ar': 'سيفاليكس شراب', 'name_en': 'Sifalex syrup', 'strength': '120 mg/5 ml', 'form': 'syrup', 'form_label': 'شراب', 'active_ingredient': {'id': 1, 'name_ar': 'باراسيتامول'}, 'pharmacies_count': 1},
      {'id': 7, 'name_ar': 'سيفاليكس فورت', 'name_en': 'Sifalex forte', 'strength': '1 g', 'form': 'tablet', 'form_label': 'أقراص', 'active_ingredient': {'id': 1, 'name_ar': 'باراسيتامول'}, 'pharmacies_count': 0},
    ],
  });
  when(() => a.get('/medicines/5/availability', query: any(named: 'query'))).thenAnswer((_) async => {
    'medicine': {'id': 5, 'name_ar': 'سيفاليكس', 'name_en': 'Sifalex', 'strength': '500 mg', 'form': 'tablet', 'form_label': 'أقراص', 'active_ingredient': {'id': 1, 'name_ar': 'باراسيتامول'}},
    'data': [
      {'id': 1, 'name': 'صيدلية النور', 'district': 'حي الندى', 'availability': 'available', 'phone': '082860000', 'lat': 31.52, 'lng': 34.44, 'distance_km': 0.6},
      {'id': 2, 'name': 'صيدلية البلسم', 'district': 'حي السنابل', 'availability': 'limited', 'phone': '082860137', 'distance_km': 1.4},
      {'id': 3, 'name': 'صيدلية الشفاء', 'district': 'حي الزيتون', 'availability': 'available', 'phone': '082860274', 'distance_km': 2.9},
    ],
    'found': true,
  });
  when(() => a.get('/medicines/5/alternatives')).thenAnswer((_) async => {
    'data': [
      {'id': 8, 'name_ar': 'باراتيك', 'name_en': 'Paratek', 'strength': '500 mg', 'form': 'tablet', 'form_label': 'أقراص', 'same_form': true, 'pharmacies_count': 4},
      {'id': 6, 'name_ar': 'سيفاليكس شراب', 'name_en': 'Sifalex syrup', 'strength': '500 mg', 'form': 'syrup', 'form_label': 'شراب', 'same_form': false, 'pharmacies_count': 1},
    ],
  });
  return a;
}

void main() {
  setUpAll(loadFonts);

  testWidgets('login', (tester) async {
    await phone(tester);
    await pumpDawai(tester, auth: MockAuthRepository());
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-login.png'));
  });

  testWidgets('pharmacist POS (offline)', (tester) async {
    await phone(tester);
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: pharmacistUser, online: false);
    for (var i = 0; i < 3; i++) {
      await tester.tap(find.byKey(const Key('med-1')));
      await settle(tester, frames: 3);
    }
    await tester.tap(find.byKey(const Key('med-2')));
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-dispense.png'));
  });

  testWidgets('checkout with FEFO batches', (tester) async {
    await phone(tester);
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: pharmacistUser, online: false);
    for (var i = 0; i < 6; i++) {
      await tester.tap(find.byKey(const Key('med-1')));
      await settle(tester, frames: 3);
    }
    await tester.tap(find.byKey(const Key('checkoutFab')));
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-checkout-fefo.png'));
  });

  testWidgets('patient search', (tester) async {
    await phone(tester);
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: patientApi());
    await tester.enterText(find.byKey(const Key('patientSearch')), 'سيفا');
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-patient-search.png'));
  });

  testWidgets('patient availability', (tester) async {
    await phone(tester);
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: patientApi());
    await tester.enterText(find.byKey(const Key('patientSearch')), 'سيفا');
    await settle(tester);
    await tester.tap(find.byKey(const Key('hit-5')));
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-patient-availability.png'));
  });
}
