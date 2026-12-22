import 'dart:convert';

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
  AuthRepository(this.api, this.secure, this.prefs);

  final ApiClient api;
  final SecureStore secure;
  final Prefs prefs;

  /// Doctors: phone + password.
  Future<AppUser> login(String phone, String password) async {
    final res = await api.post('/auth/login', data: {'phone': normalizeDigits(phone), 'password': password, 'device_name': 'android'});
    return _signedIn(res);
  }

  /// Patients: ask for a one-time code. Returns the demo code outside production (shown on screen), else null.
  Future<String?> requestOtp(String phone) async {
    final res = await api.post('/auth/otp/request', data: {'phone': normalizeDigits(phone)});
    return res['demo_code'] as String?;
  }

  Future<AppUser> verifyOtp(String phone, String code, {String? name}) async {
    final res = await api.post(
      '/auth/otp/verify',
      data: {
        'phone': normalizeDigits(phone),
        'code': normalizeDigits(code),
        if (name != null && name.trim().isNotEmpty) 'name': name.trim(),
        'device_name': 'android',
      },
    );
    return _signedIn(res);
  }

  Future<AppUser> _signedIn(Map<String, dynamic> res) async {
    await secure.saveToken(res['token'] as String);
    final user = AppUser.fromJson(res['user'] as Map<String, dynamic>);
    // An expired session leaves the offline copies behind; they are not this person's.
    final before = prefs.userJson;
    if (before != null && AppUser.fromJson(jsonDecode(before) as Map<String, dynamic>).id != user.id) await prefs.clearSession();
    await prefs.setUserJson(jsonEncode(user.toJson()));
    return user;
  }

  /// Offline-first restore: cached user if a token exists; refreshed from /me when online.
  Future<AppUser?> restore() async {
    if (await secure.token() == null) return null;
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
    await prefs.clearSession();
  }
}
