import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Small, non-secret preferences: language, theme, scanner section, sync cursors, cached JSON for offline screens.
class Prefs {
  Prefs(this._p);

  final SharedPreferences _p;

  static Future<Prefs> load() async => Prefs(await SharedPreferences.getInstance());

  Locale get locale => Locale(_p.getString('locale') ?? 'ar');
  Future<void> setLocale(Locale l) => _p.setString('locale', l.languageCode);

  ThemeMode get themeMode => ThemeMode.values.byName(_p.getString('theme') ?? 'system');
  Future<void> setThemeMode(ThemeMode m) => _p.setString('theme', m.name);

  /// Reception: the section this device's door belongs to.
  int? get sectionId => _p.getInt('section_id');
  Future<void> setSectionId(int? v) => v == null ? _p.remove('section_id') : _p.setInt('section_id', v);

  /// Reception: server_time of the last complete member pull (updated_since cursor).
  String? get membersCursor => _p.getString('members_cursor');
  Future<void> setMembersCursor(String? v) => v == null ? _p.remove('members_cursor') : _p.setString('members_cursor', v);

  DateTime? get lastSyncAt => DateTime.tryParse(_p.getString('last_sync_at') ?? '');
  Future<void> setLastSyncAt(DateTime t) => _p.setString('last_sync_at', t.toIso8601String());

  String? get userJson => _p.getString('user');
  Future<void> setUserJson(String? v) => v == null ? _p.remove('user') : _p.setString('user', v);

  /// Who the unsent scans on this device belong to. Survives sign out and an expired session.
  int? get lastUserId => _p.getInt('last_user_id');
  Future<void> setLastUserId(int v) => _p.setInt('last_user_id', v);

  /// Another person signs in: his screens must not open on the previous person's card or bookings.
  Future<void> clearCaches() async {
    for (final k in _p.getKeys().where((k) => k == 'members_cursor' || k.startsWith('cache_')).toList()) {
      await _p.remove(k);
    }
  }

  /// Generic JSON cache for read-only screens (membership card works offline at the door).
  String? cached(String key) => _p.getString('cache_$key');
  Future<void> setCached(String key, String? v) => v == null ? _p.remove('cache_$key') : _p.setString('cache_$key', v);

  /// Stable per-install id sent with every check-in (visible in the dashboard log).
  String get deviceId => _p.getString('device_id') ?? '';
  Future<void> setDeviceId(String v) => _p.setString('device_id', v);

  Future<void> clearSession() async {
    for (final k in _p.getKeys().where((k) => k == 'user' || k == 'section_id' || k == 'members_cursor' || k.startsWith('cache_')).toList()) {
      await _p.remove(k);
    }
  }
}
