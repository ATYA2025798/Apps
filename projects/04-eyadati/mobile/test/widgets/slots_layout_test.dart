import 'package:eyadati/core/l10n/app_localizations.dart';
import 'package:eyadati/core/theme/app_theme.dart';
import 'package:eyadati/features/booking/data/models.dart';
import 'package:eyadati/features/booking/presentation/booking_providers.dart';
import 'package:eyadati/features/booking/presentation/slots_screen.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('time slots stay on one line on a 360dp phone', (tester) async {
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    const times = ['09:00', '09:20', '10:40', '11:00', '12:20', '13:40'];
    const doctor = Doctor(id: 5, name: 'د. ريم النجار', fee: 5000, currency: 'ILS');
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          slotsProvider.overrideWith((ref, k) async => [for (final t in times) Slot(t, true)]),
        ],
        child: MaterialApp(
          theme: AppTheme.light(),
          locale: const Locale('ar'),
          supportedLocales: AppLocalizations.supportedLocales,
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          home: SlotsScreen(doctor: doctor, today: DateTime(2026, 12, 19)),
        ),
      ),
    );
    await settle(tester);

    for (final time in times) {
      final p = tester.renderObject<RenderParagraph>(find.descendant(of: find.byKey(Key('slot-$time')), matching: find.text(time)));
      final oneLine = TextPainter(text: p.text, textDirection: p.textDirection, textScaler: p.textScaler)..layout();
      addTearDown(oneLine.dispose);
      expect(p.size.height, moreOrLessEquals(oneLine.height, epsilon: .5), reason: '$time wrapped');
    }
  });
}
