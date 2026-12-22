import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Small, non-secret preferences: language, theme, cached user, cached custody, last sync time.
class Prefs {
  Prefs(this._p);

  final SharedPreferences _p;

  static Future<Prefs> load() async => Prefs(await SharedPreferences.getInstance());

  Locale get locale => Locale(_p.getString('locale') ?? 'ar');
  Future<void> setLocale(Locale l) => _p.setString('locale', l.languageCode);

  ThemeMode get themeMode => ThemeMode.values.byName(_p.getString('theme') ?? 'system');
  Future<void> setThemeMode(ThemeMode m) => _p.setString('theme', m.name);

  DateTime? get lastSyncAt => DateTime.tryParse(_p.getString('last_sync_at') ?? '');
  Future<void> setLastSyncAt(DateTime t) => _p.setString('last_sync_at', t.toIso8601String());

  String? get userJson => _p.getString('user');
  Future<void> setUserJson(String? v) => v == null ? _p.remove('user') : _p.setString('user', v);

  /// Last GET /driver/settlement/today payload (custody screen works offline with the last known numbers).
  String? get custodyJson => _p.getString('custody');
  Future<void> setCustodyJson(String? v) => v == null ? _p.remove('custody') : _p.setString('custody', v);

  /// Whose orders and unsent changes the local database holds.
  int? get dataOwner => _p.getInt('data_owner');
  Future<void> setDataOwner(int? id) => id == null ? _p.remove('data_owner') : _p.setInt('data_owner', id);

  /// Unsent changes of a user whose session ended before somebody else signed in; given back when he returns.
  String? parkedOutbox(int userId) => _p.getString('parked_outbox_$userId');
  Future<void> setParkedOutbox(int userId, String? v) =>
      v == null ? _p.remove('parked_outbox_$userId') : _p.setString('parked_outbox_$userId', v);

  Future<void> clearSession() async {
    for (final k in ['user', 'custody', 'last_sync_at']) {
      await _p.remove(k);
    }
  }
}
