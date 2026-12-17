import 'package:flutter_test/flutter_test.dart';

import '../support/test_app.dart';

void main() {
  final q = loadMeta();

  test('bundles 114 surahs, 604 pages and 6236 ayahs', () {
    expect(q.surahs, hasLength(114));
    expect(q.pages, hasLength(604));
    expect(q.surahs.fold<int>(0, (a, s) => a + s.ayahCount), 6236);
    expect(q.surah(2).nameAr, 'البقرة');
  });

  test('Al-Baqarah 1 – 141 covers pages 2–21 (same rule as the server)', () {
    final r = q.pagesForRange(2, 1, 2, 141)!;
    expect((r.from, r.to, r.count), (2, 21, 20));
  });

  test('maps known ayahs to Madani pages', () {
    expect(q.pageOf(1, 1), 1);
    expect(q.pageOf(2, 142), 22);
    expect(q.pageOf(2, 255), 42);
    expect(q.pageOf(18, 1), 293);
    expect(q.pageOf(78, 1), 582);
    expect(q.pageOf(114, 6), 604);
  });

  test('rejects reversed ranges and missing ayahs', () {
    expect(q.pagesForRange(2, 141, 2, 1), isNull);
    expect(q.pagesForRange(1, 1, 1, 8), isNull);
    expect(q.pageOf(115, 1), isNull);
    expect(q.pageOf(2, 0), isNull);
  });

  test('juz and labels', () {
    expect(q.juzOfPage(1), 1);
    expect(q.juzOfPage(22), 2);
    expect(q.juzOfPage(604), 30);
    expect(q.pageLabel(22, 'ar'), 'البقرة 142');
    expect(q.pageLabel(22, 'en'), 'Al-Baqara 142');
  });
}
