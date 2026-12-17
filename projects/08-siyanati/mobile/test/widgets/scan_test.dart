import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:siyanati/core/l10n/app_localizations.dart';
import 'package:siyanati/core/providers.dart';
import 'package:siyanati/core/storage/prefs.dart';
import 'package:siyanati/features/scan/scan_screen.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('rejects a QR that is not a ticket code', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await Prefs.load();
    final api = MockApi();
    late void Function(String) feed;
    await tester.pumpWidget(
      ProviderScope(
        overrides: [prefsProvider.overrideWithValue(prefs), apiClientProvider.overrideWithValue(api)],
        child: MaterialApp(
          locale: const Locale('ar'),
          supportedLocales: AppLocalizations.supportedLocales,
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          home: ScanScreen(
            scannerBuilder: (onCode) {
              feed = onCode;
              return const SizedBox.expand();
            },
          ),
        ),
      ),
    );
    await settle(tester);
    feed('https://example.com/not-a-ticket');
    await settle(tester);
    expect(find.text('هذا الرمز ليس رمز تذكرة من صيانتي'), findsOneWidget);
    verifyNever(() => api.get(any(), query: any(named: 'query')));
  });
}
