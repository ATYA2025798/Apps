import 'dart:convert';

import '../../../core/network/api_client.dart';
import '../../../core/storage/prefs.dart';
import '../../../core/storage/secure_store.dart';
import '../../../core/util/money.dart';
import 'app_user.dart';

final _local = RegExp(r'^05\d{8}$');
final _intl = RegExp(r'^\+[1-9]\d{7,14}$');

/// Same rule as the backend: local 05XXXXXXXX or international E.164.
bool isValidPhone(String v) => _local.hasMatch(v) || _intl.hasMatch(v);

class AuthRepository {
  AuthRepository(this.api, this.secure, this.prefs, {this.onLogout});

  /// Wipes the local database (catalogue, batches, outbox) so the next user starts clean.
  final Future<void> Function()? onLogout;

  final ApiClient api;
  final SecureStore secure;
  final Prefs prefs;

  Future<AppUser> login(String phone, String password) async {
    final res = await api.post('/auth/login', data: {'phone': normalizeDigits(phone), 'password': password, 'device_name': 'android'});
    return _signedIn(res);
  }

  /// Patients create their own account.
  Future<AppUser> register(String name, String phone, String password, String locale) async {
    final res = await api.post('/auth/register', data: {
      'name': name.trim(),
      'phone': normalizeDigits(phone),
      'password': password,
      'locale': locale,
      'device_name': 'android',
    });
    return _signedIn(res);
  }

  Future<AppUser> _signedIn(Map<String, dynamic> res) async {
    await secure.saveToken(res['token'] as String);
    final user = AppUser.fromJson(res['user'] as Map<String, dynamic>);
    await prefs.setUserJson(jsonEncode(user.toJson()));
    await prefs.setGuest(false);
    return user;
  }

  /// Offline-first restore: cached user if a token exists; refreshed from /me when online.
  Future<AppUser?> restore() async {
    if (await secure.token() == null) return null;
    final cached = prefs.userJson;
    return cached == null ? null : AppUser.fromJson(jsonDecode(cached) as Map<String, dynamic>);
  }

  Future<AppUser> refresh() async {
    final res = await api.get('/auth/me');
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
    await prefs.clearSession();
    await onLogout?.call();
  }
}
