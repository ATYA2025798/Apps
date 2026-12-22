import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Small, non-secret preferences: language, theme, chosen point, sync cursors, cached user / today JSON.
class Prefs {
  Prefs(this._p);

  final SharedPreferences _p;

  static Future<Prefs> load() async => Prefs(await SharedPreferences.getInstance());

  Locale get locale => Locale(_p.getString('locale') ?? 'ar');
  Future<void> setLocale(Locale l) => _p.setString('locale', l.languageCode);

  ThemeMode get themeMode => ThemeMode.values.byName(_p.getString('theme') ?? 'system');
  Future<void> setThemeMode(ThemeMode m) => _p.setString('theme', m.name);

  int? get pointId => _p.getInt('point_id');
  Future<void> setPointId(int? v) => v == null ? _p.remove('point_id') : _p.setInt('point_id', v);

  /// Last /distributor/today payload for the chosen point (works offline).
  String? get todayJson => _p.getString('today');
  Future<void> setTodayJson(String? v) => v == null ? _p.remove('today') : _p.setString('today', v);

  String? householdsCursor(int pointId) => _p.getString('hh_cursor_$pointId');
  Future<void> setHouseholdsCursor(int pointId, String? v) =>
      v == null ? _p.remove('hh_cursor_$pointId') : _p.setString('hh_cursor_$pointId', v);

  DateTime? get lastSyncAt => DateTime.tryParse(_p.getString('last_sync_at') ?? '');
  Future<void> setLastSyncAt(DateTime t) => _p.setString('last_sync_at', t.toIso8601String());

  String? get userJson => _p.getString('user');
  Future<void> setUserJson(String? v) => v == null ? _p.remove('user') : _p.setString('user', v);

  /// Points of the signed-in distributor, to choose one of them offline.
  String? get pointsJson => _p.getString('points');
  Future<void> setPointsJson(String v) => _p.setString('points', v);

  /// Whose claims are the "local" ones in the database. Kept after signing out.
  int? get claimsOwner => _p.getInt('claims_owner');
  Future<void> setClaimsOwner(int id) => _p.setInt('claims_owner', id);

  /// Stable per-install id sent with every claim (shown on the Conflicts page).
  String get deviceId => _p.getString('device_id') ?? '';
  Future<void> setDeviceId(String v) => _p.setString('device_id', v);

  Future<void> clearSession() async {
    for (final k in _p.getKeys().where(
      (k) => k == 'user' || k == 'today' || k == 'point_id' || k == 'points' || k.startsWith('hh_cursor_'),
    )) {
      await _p.remove(k);
    }
  }
}
