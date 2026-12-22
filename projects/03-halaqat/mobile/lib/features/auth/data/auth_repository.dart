import 'dart:convert';

import '../../../core/db/app_database.dart';
import '../../../core/network/api_client.dart';
import '../../../core/storage/prefs.dart';
import '../../../core/storage/secure_store.dart';
import 'app_user.dart';

final _local = RegExp(r'^05\d{8}$');
final _intl = RegExp(r'^\+[1-9]\d{7,14}$');

/// Same rule as the backend: local 05XXXXXXXX or international E.164.
bool isValidPhone(String v) => _local.hasMatch(v) || _intl.hasMatch(v);

/// Converts Arabic-Indic digits typed on an Arabic keyboard to ASCII.
String normalizeDigits(String v) {
  const ar = '٠١٢٣٤٥٦٧٨٩';
  const fa = '۰۱۲۳۴۵۶۷۸۹';
  final b = StringBuffer();
  for (final ch in v.trim().split('')) {
    final i = ar.indexOf(ch);
    final j = fa.indexOf(ch);
    b.write(i >= 0 ? '$i' : (j >= 0 ? '$j' : ch));
  }
  return b.toString().replaceAll(' ', '');
}

class AuthRepository {
  AuthRepository(this.api, this.secure, this.prefs, this.db);

  final ApiClient api;
  final SecureStore secure;
  final Prefs prefs;
  final AppDatabase db;

  Future<AppUser> login(String phone, String password) async {
    final res = await api.post('/auth/login', data: {'phone': normalizeDigits(phone), 'password': password, 'device_name': 'android'});
    final user = AppUser.fromJson(res['user'] as Map<String, dynamic>);
    // An expired session keeps the queue. Another person must not send it under his name.
    final before = _cachedUser();
    if (before != null && before.id != user.id) await db.setAside(before.id);
    await db.takeBack(user.id);
    await secure.saveToken(res['token'] as String);
    await prefs.setUserJson(jsonEncode(user.toJson()));
    return user;
  }

  /// Offline-first restore: cached user if a token exists; refreshed from /me when online.
  Future<AppUser?> restore() async {
    if (await secure.token() == null) return null;
    return _cachedUser();
  }

  AppUser? _cachedUser() {
    final cached = prefs.userJson;
    return cached == null ? null : AppUser.fromJson(jsonDecode(cached) as Map<String, dynamic>);
  }

  Future<AppUser> refresh() async {
    final res = await api.get('/me');
    final user = AppUser.fromJson(res['data'] as Map<String, dynamic>);
    await prefs.setUserJson(jsonEncode(user.toJson()));
    return user;
  }

  Future<void> logout() async {
    try {
      await api.post('/auth/logout');
    } catch (_) {
      // offline logout still clears the device
    }
    await secure.clear();
    final user = _cachedUser();
    if (user != null) await db.setAside(user.id);
    await prefs.clearSession();
  }
}
