import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Small, non-secret preferences: language, theme, sync cursors, cached user / rate / report JSON.
class Prefs {
  Prefs(this._p);

  final SharedPreferences _p;

  static Future<Prefs> load() async => Prefs(await SharedPreferences.getInstance());

  Locale get locale => Locale(_p.getString('locale') ?? 'ar');
  Future<void> setLocale(Locale l) => _p.setString('locale', l.languageCode);

  ThemeMode get themeMode => ThemeMode.values.byName(_p.getString('theme') ?? 'system');
  Future<void> setThemeMode(ThemeMode m) => _p.setString('theme', m.name);

  String? get catalogCursor => _p.getString('catalog_cursor');
  Future<void> setCatalogCursor(String? v) => v == null ? _p.remove('catalog_cursor') : _p.setString('catalog_cursor', v);

  String? get customersCursor => _p.getString('customers_cursor');
  Future<void> setCustomersCursor(String? v) => v == null ? _p.remove('customers_cursor') : _p.setString('customers_cursor', v);

  /// Latest USD→ILS rate from the catalogue sync (null = the owner has not entered one).
  double? get usdRate => _p.getDouble('usd_rate');
  Future<void> setUsdRate(double? v) => v == null ? _p.remove('usd_rate') : _p.setDouble('usd_rate', v);

  DateTime? get lastSyncAt => DateTime.tryParse(_p.getString('last_sync_at') ?? '');
  Future<void> setLastSyncAt(DateTime t) => _p.setString('last_sync_at', t.toIso8601String());

  String? get userJson => _p.getString('user');
  Future<void> setUserJson(String? v) => v == null ? _p.remove('user') : _p.setString('user', v);

  /// Last daily report payload (owner), shown when offline.
  String? get reportJson => _p.getString('report');
  Future<void> setReportJson(String? v) => v == null ? _p.remove('report') : _p.setString('report', v);

  /// Whose records and unsent queue the local database holds.
  int? get dataOwner => _p.getInt('data_owner');
  Future<void> setDataOwner(int? id) => id == null ? _p.remove('data_owner') : _p.setInt('data_owner', id);

  /// Unsent records of a user whose session ended before somebody else signed in; given back when he returns.
  String? parkedOutbox(int userId) => _p.getString('parked_outbox_$userId');
  Future<void> setParkedOutbox(int userId, String? v) =>
      v == null ? _p.remove('parked_outbox_$userId') : _p.setString('parked_outbox_$userId', v);

  /// Everything that describes the content of the local database (cleared together with it).
  Future<void> clearData() async {
    for (final k in ['catalog_cursor', 'customers_cursor', 'usd_rate', 'report', 'last_sync_at', 'data_owner']) {
      await _p.remove(k);
    }
  }

  Future<void> clearSession() async {
    await _p.remove('user');
    await clearData();
  }
}
