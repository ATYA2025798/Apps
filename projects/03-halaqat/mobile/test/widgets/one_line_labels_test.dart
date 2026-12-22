import 'package:flutter/rendering.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';
import 'recitation_test.dart' show pumpRecitation;

/// Height of [text] laid out on a single line with the same span, scaler and direction.
double oneLineHeight(RenderParagraph p) {
  final tp = TextPainter(text: p.text, textDirection: p.textDirection, textScaler: p.textScaler)..layout();
  addTearDown(tp.dispose);
  return tp.height;
}

void expectOneLine(WidgetTester tester, Finder f) {
  final p = tester.renderObject<RenderParagraph>(f);
  expect(p.size.height, moreOrLessEquals(oneLineHeight(p), epsilon: .5), reason: '"${p.text.toPlainText()}" wrapped');
}

void main() {
  // A typical small Android phone: 360×640dp.
  void phone(WidgetTester tester) {
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
  }

  testWidgets('attendance buttons keep every label (incl. «معذور») on one line at 360dp', (tester) async {
    phone(tester);
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenAnswer((_) async => circleJson());
    await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api);

    final row = find.byKey(const ValueKey('attendance-11'));
    for (final label in ['حاضر', 'متأخر', 'غائب', 'معذور']) {
      expectOneLine(tester, find.descendant(of: row, matching: find.text(label)));
    }

    // Marking absent adds the WhatsApp button to the same row: labels must still fit.
    await tester.ensureVisible(row);
    await tester.pump();
    await tester.tap(find.descendant(of: row, matching: find.text('غائب')));
    await settle(tester);
    for (final label in ['حاضر', 'متأخر', 'غائب', 'معذور']) {
      expectOneLine(tester, find.descendant(of: row, matching: find.text(label)));
    }
  });

  testWidgets('recitation type segments stay on one line at 360dp', (tester) async {
    phone(tester);
    await pumpRecitation(tester);
    for (final label in ['حفظ جديد', 'مراجعة قريبة', 'مراجعة بعيدة']) {
      expectOneLine(tester, find.text(label));
    }
  });
}
