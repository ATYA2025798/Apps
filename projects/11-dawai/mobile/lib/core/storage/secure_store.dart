import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Bearer token in the Android keystore-backed secure storage.
class SecureStore {
  SecureStore([FlutterSecureStorage? storage]) : _s = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _s;
  static const _tokenKey = 'auth_token';
  String? _cache;

  Future<String?> token() async => _cache ??= await _s.read(key: _tokenKey);

  Future<void> saveToken(String token) async {
    _cache = token;
    await _s.write(key: _tokenKey, value: token);
  }

  Future<void> clear() async {
    _cache = null;
    await _s.delete(key: _tokenKey);
  }
}
