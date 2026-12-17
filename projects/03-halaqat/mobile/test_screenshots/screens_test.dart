// Renders phone-size screenshots of the main screens with the bundled fonts.
// Run: flutter test test_screenshots --update-goldens  (images land in test_screenshots/goldens/)
// Not part of the regular `flutter test` run (goldens differ across machines).
// Note: student-map/recitation screenshots hung in the cloud test host and were left out; see the PR notes.
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../test/support/test_app.dart';

Future<void> loadFonts() async {
  Future<void> family(String name, List<String> files) async {
    final l = FontLoader(name);
    for (final f in files) {
      l.addFont(Future.value(ByteData.sublistView(File('assets/fonts/$f').readAsBytesSync())));
    }
    await l.load();
  }

  await family('IBMPlexSansArabic', ['IBMPlexSansArabic-Regular.ttf', 'IBMPlexSansArabic-Medium.ttf', 'IBMPlexSansArabic-SemiBold.ttf', 'IBMPlexSansArabic-Bold.ttf']);
  await family('Amiri', ['Amiri-Regular.ttf', 'Amiri-Bold.ttf']);
  await family('MaterialIcons', []);
  final icons = FontLoader('MaterialIcons');
  final flutterRoot = Platform.environment['FLUTTER_ROOT'] ?? '/root/flutter';
  final iconFile = File('$flutterRoot/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf');
  if (iconFile.existsSync()) {
    icons.addFont(Future.value(ByteData.sublistView(iconFile.readAsBytesSync())));
    await icons.load();
  }
}

void main() {
  setUpAll(loadFonts);

  Future<void> phone(WidgetTester tester) async {
    tester.view.physicalSize = const Size(1080, 2160);
    tester.view.devicePixelRatio = 2.7;
    addTearDown(tester.view.reset);
  }

  testWidgets('teacher circle', (tester) async {
    await phone(tester);
    final api = MockApi();
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenAnswer((_) async => circleJson(today: 'present'));
    await pumpHalaqat(tester, auth: MockAuthRepository(), restoredUser: teacherUser, api: api);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-teacher-circle.png'));
  });
}
