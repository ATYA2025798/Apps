import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Small, non-secret preferences: language, theme, sync cursor, cached user.
class Prefs {
  Prefs(this._p);

  final SharedPreferences _p;

  static Future<Prefs> load() async => Prefs(await SharedPreferences.getInstance());

  Locale get locale => Locale(_p.getString('locale') ?? 'ar');
  Future<void> setLocale(Locale l) => _p.setString('locale', l.languageCode);

  ThemeMode get themeMode => ThemeMode.values.byName(_p.getString('theme') ?? 'system');
  Future<void> setThemeMode(ThemeMode m) => _p.setString('theme', m.name);

  /// server_time of the last route pull (updated_since for the next one).
  String? get routeCursor => _p.getString('route_cursor');
  Future<void> setRouteCursor(String? v) => v == null ? _p.remove('route_cursor') : _p.setString('route_cursor', v);

  DateTime? get lastSyncAt => DateTime.tryParse(_p.getString('last_sync_at') ?? '');
  Future<void> setLastSyncAt(DateTime t) => _p.setString('last_sync_at', t.toIso8601String());

  String? get userJson => _p.getString('user');
  Future<void> setUserJson(String? v) => v == null ? _p.remove('user') : _p.setString('user', v);

  Future<void> clearSession() async {
    for (final k in ['user', 'route_cursor', 'last_sync_at']) {
      await _p.remove(k);
    }
  }
}
