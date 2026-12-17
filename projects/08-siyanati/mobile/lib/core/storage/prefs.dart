import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Small, non-secret preferences: language, theme, cached user JSON and the last good API answers (offline copy).
class Prefs {
  Prefs(this._p);

  final SharedPreferences _p;

  static Future<Prefs> load() async => Prefs(await SharedPreferences.getInstance());

  Locale get locale => Locale(_p.getString('locale') ?? 'ar');
  Future<void> setLocale(Locale l) => _p.setString('locale', l.languageCode);

  ThemeMode get themeMode => ThemeMode.values.byName(_p.getString('theme') ?? 'system');
  Future<void> setThemeMode(ThemeMode m) => _p.setString('theme', m.name);

  String? cached(String key) => _p.getString('cache:$key');
  Future<void> cache(String key, String json) => _p.setString('cache:$key', json);

  String? get userJson => _p.getString('user');
  Future<void> setUserJson(String? v) => v == null ? _p.remove('user') : _p.setString('user', v);

  Future<void> clearSession() async {
    for (final k in _p.getKeys().where((k) => k == 'user' || k.startsWith('cache:')).toList()) {
      await _p.remove(k);
    }
  }
}
