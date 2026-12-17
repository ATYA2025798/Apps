// Renders app screenshots with the real fonts into ../screenshots (not part of the normal test run):
//   flutter test tool/screenshots/render_screens_test.dart --update-goldens
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../../test/support/test_app.dart';

Future<void> _loadFonts() async {
  final plex = FontLoader('IBMPlexSansArabic');
  for (final w in ['Regular', 'Medium', 'SemiBold', 'Bold']) {
    plex.addFont(rootBundle.load('assets/fonts/IBMPlexSansArabic-$w.ttf'));
  }
  await plex.load();
  final flutterRoot = Platform.environment['FLUTTER_ROOT'] ?? '/root/flutter';
  final icons = FontLoader('MaterialIcons')
    ..addFont(
      Future.value(
        ByteData.sublistView(File('$flutterRoot/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf').readAsBytesSync()),
      ),
    );
  await icons.load();
  final roboto = FontLoader('Roboto')
    ..addFont(
      Future.value(ByteData.sublistView(File('$flutterRoot/bin/cache/artifacts/material_fonts/Roboto-Regular.ttf').readAsBytesSync())),
    );
  await roboto.load();
}

void main() {
  setUpAll(_loadFonts);

  Future<void> phone(WidgetTester tester) async {
    tester.view.physicalSize = const Size(1080, 2280);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
  }

  MockApi api() {
    final a = MockApi();
    when(() => a.get('/tech/tickets', query: any(named: 'query'))).thenAnswer(
      (_) async => listJson([
        ticketJson(id: 12, number: 'S-2026-00012', priority: 'urgent', status: 'diagnosing', statusLabel: 'قيد الفحص'),
        ticketJson(lock: true),
        ticketJson(id: 13, number: 'S-2026-00013', status: 'waiting_parts', statusLabel: 'بانتظار قطع'),
      ]),
    );
    when(() => a.get('/tickets/11', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': ticketJson(
          lock: true,
          parts: [
            {
              'id': 1,
              'part': {'id': 5, 'name': 'شاشة Galaxy A14'},
              'quantity': 1,
              'unit_price': 18000,
              'total': 18000,
            },
          ],
          quote: {
            'id': 3,
            'status': 'approved',
            'status_label': 'موافق عليه',
            'total': 23000,
            'items': [
              {'description': 'شاشة Galaxy A14', 'qty': 1, 'unit_price': 18000},
              {'description': 'أجرة الصيانة', 'qty': 1, 'unit_price': 5000},
            ],
          },
        ),
      },
    );
    return a;
  }

  testWidgets('login', (tester) async {
    await phone(tester);
    await pumpSiyanati(tester, auth: MockAuthRepository());
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('../../../screenshots/app-login.png'));
  });

  testWidgets('my tickets', (tester) async {
    await phone(tester);
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api());
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('../../../screenshots/app-my-tickets.png'));
  });

  testWidgets('ticket', (tester) async {
    await phone(tester);
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api());
    await tapKey(tester, 'ticket-11');
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('../../../screenshots/app-ticket.png'));
  });

  testWidgets('status sheet', (tester) async {
    await phone(tester);
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api());
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'changeStatus');
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('../../../screenshots/app-change-status.png'));
  });
}
