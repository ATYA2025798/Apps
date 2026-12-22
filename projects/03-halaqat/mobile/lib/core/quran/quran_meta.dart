import 'dart:convert';

import 'package:flutter/services.dart' show rootBundle;

/// Surah reference row (Tanzil metadata, CC BY 3.0 — bundled in assets/data).
class SurahInfo {
  const SurahInfo({
    required this.number,
    required this.nameAr,
    required this.nameEn,
    required this.ayahCount,
    required this.startPage,
    required this.endPage,
  });

  final int number;
  final String nameAr;
  final String nameEn;
  final int ayahCount;
  final int startPage;
  final int endPage;

  String name(String lang) => lang == 'en' ? nameEn : nameAr;
}

class PageInfo {
  const PageInfo(this.page, this.firstSurah, this.firstAyah, this.lastSurah, this.lastAyah, this.juz);

  final int page;
  final int firstSurah;
  final int firstAyah;
  final int lastSurah;
  final int lastAyah;
  final int juz;
}

/// Offline copy of the server's QuranIndex: lets the teacher pick a range and see the covered pages
/// before the recitation is synced. The server recomputes on sync and is the source of truth.
class QuranMeta {
  QuranMeta(this.surahs, this.pages);

  static const totalPages = 604;

  factory QuranMeta.fromJson(Map<String, dynamic> j) => QuranMeta(
    [
      for (final s in (j['surahs'] as List).cast<Map<String, dynamic>>())
        SurahInfo(
          number: s['number'] as int,
          nameAr: s['name_ar'] as String,
          nameEn: s['name_en'] as String,
          ayahCount: s['ayah_count'] as int,
          startPage: s['start_page'] as int,
          endPage: s['end_page'] as int,
        ),
    ],
    [
      for (final p in (j['pages'] as List).cast<Map<String, dynamic>>())
        PageInfo(
          p['page'] as int,
          p['first_surah'] as int,
          p['first_ayah'] as int,
          p['last_surah'] as int,
          p['last_ayah'] as int,
          p['juz'] as int,
        ),
    ],
  );

  static Future<QuranMeta> load() async =>
      QuranMeta.fromJson(jsonDecode(await rootBundle.loadString('assets/data/quran-metadata.json')) as Map<String, dynamic>);

  final List<SurahInfo> surahs;
  final List<PageInfo> pages;

  SurahInfo surah(int n) => surahs[n - 1];

  bool isValidAyah(int surah, int ayah) => surah >= 1 && surah <= 114 && ayah >= 1 && ayah <= this.surah(surah).ayahCount;

  static int _key(int s, int a) => s * 1000 + a;

  /// Page on which (surah, ayah) is printed, or null when the ayah does not exist.
  int? pageOf(int surah, int ayah) {
    if (!isValidAyah(surah, ayah)) return null;
    final k = _key(surah, ayah);
    var lo = 0, hi = pages.length - 1;
    while (lo < hi) {
      final mid = (lo + hi + 1) ~/ 2;
      if (_key(pages[mid].firstSurah, pages[mid].firstAyah) <= k) {
        lo = mid;
      } else {
        hi = mid - 1;
      }
    }
    return pages[lo].page;
  }

  /// Covered pages (inclusive), or null when the range is invalid or reversed.
  ({int from, int to, int count})? pagesForRange(int fromSurah, int fromAyah, int toSurah, int toAyah) {
    if (_key(fromSurah, fromAyah) > _key(toSurah, toAyah)) return null;
    final a = pageOf(fromSurah, fromAyah);
    final b = pageOf(toSurah, toAyah);
    if (a == null || b == null) return null;
    return (from: a, to: b, count: b - a + 1);
  }

  int juzOfPage(int page) => pages[page - 1].juz;

  /// "البقرة 142" — first ayah printed on the page.
  /// "البقرة 1 – البقرة 141" for a recitation still on the phone (the outbox payload).
  String rangeLabel(Map<String, dynamic> p, String lang) =>
      '${surah(p['from_surah'] as int).name(lang)} ${p['from_ayah']} – ${surah(p['to_surah'] as int).name(lang)} ${p['to_ayah']}';

  String pageLabel(int page, String lang) {
    final p = pages[page - 1];
    return '${surah(p.firstSurah).name(lang)} ${p.firstAyah}';
  }
}
