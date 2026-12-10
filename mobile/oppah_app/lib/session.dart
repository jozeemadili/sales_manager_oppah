import 'dart:convert';
import 'dart:math';

import 'package:crypto/crypto.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:local_auth/local_auth.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'push.dart';

/// The logged-in user: token and PIN in the phone's secure storage, the
/// profile (role, store, home tiles) cached so the home screen opens even
/// without network. Nothing about sales or stock is kept after logout.
class Session {
  static const _storage = FlutterSecureStorage();
  static final Api api = Api();
  static final _auth = LocalAuthentication();

  static Map<String, dynamic>? profile;

  // ---- Profile ----------------------------------------------------------

  static Map<String, dynamic> get user => Map<String, dynamic>.from(profile?['user'] ?? const {});
  static String get firstName => (user['first_name'] ?? '').toString();
  static String get fullName => (user['name'] ?? '').toString();
  static String get role => (user['role'] ?? '').toString();
  static String get homeKind => (profile?['home'] ?? 'none').toString();
  static List<String> get tiles => List<String>.from(profile?['tiles'] ?? const []);
  /// Business modules switched on by the server (an older server sends none: all on).
  static List<String> get modules => List<String>.from(profile?['modules'] ?? const ['mbao', 'hardware', 'trucks']);
  static bool moduleOn(String m) => m == 'all' || modules.contains(m);
  static bool get canSwitchStore => profile?['can_switch_store'] == true;
  static Map<String, dynamic>? get store => profile?['store'] == null ? null : Map<String, dynamic>.from(profile!['store']);
  static List<Map<String, dynamic>> get stores =>
      List<Map<String, dynamic>>.from((profile?['stores'] as List? ?? const []).map((e) => Map<String, dynamic>.from(e)));
  static bool get dayClosed => profile?['day']?['closed'] == true;

  /// Restore a saved login. Returns true when a token is available.
  static Future<bool> restore() async {
    api.token = await _storage.read(key: 'token');
    final prefs = await SharedPreferences.getInstance();
    final cached = prefs.getString('profile');
    if (cached != null) profile = jsonDecode(cached);
    api.storeId = prefs.getInt('store_id');
    return api.token != null;
  }

  static Future<void> login(String login, String password) async {
    final res = await api.post('login', {'login': login, 'password': password, 'device_name': 'Oppah app'});
    api.token = res['token'];
    await _storage.write(key: 'token', value: api.token);
    await _saveProfile(res);
  }

  /// Refresh role, store and tiles. Throws when offline so the caller can
  /// show the "last saved details" note; logs out on 401.
  static Future<void> refresh() async => _saveProfile(await api.get('me'));

  /// Admins only: look at another store (the server checks the role).
  static Future<void> switchStore(int id) async {
    api.storeId = id;
    (await SharedPreferences.getInstance()).setInt('store_id', id);
    await refresh();
  }

  static Future<void> _saveProfile(Map<String, dynamic> res) async {
    res.remove('token');
    profile = res;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('profile', jsonEncode(profile));
  }

  static Future<void> logout() async {
    await Push.unregister();
    try {
      if (api.token != null) await api.post('logout');
    } catch (_) {}
    api.token = null;
    api.storeId = null;
    profile = null;
    await _storage.deleteAll();
    final prefs = await SharedPreferences.getInstance();
    final lang = prefs.getString('lang');
    await prefs.clear();
    if (lang != null) await prefs.setString('lang', lang);
  }

  // ---- PIN --------------------------------------------------------------

  static Future<bool> hasPin() async => (await _storage.read(key: 'pin_hash')) != null;

  static String _hash(String salt, String pin) => sha256.convert(utf8.encode('$salt:$pin')).toString();

  static Future<void> setPin(String pin) async {
    final rnd = Random.secure();
    final salt = base64Url.encode(List<int>.generate(16, (_) => rnd.nextInt(256)));
    await _storage.write(key: 'pin_salt', value: salt);
    await _storage.write(key: 'pin_hash', value: _hash(salt, pin));
    await _storage.write(key: 'pin_fails', value: '0');
  }

  /// Checks the PIN. Returns the tries left (0 = locked out, -1 = correct).
  static Future<int> checkPin(String pin, int maxTries) async {
    final salt = await _storage.read(key: 'pin_salt') ?? '';
    final hash = await _storage.read(key: 'pin_hash');
    if (hash != null && hash == _hash(salt, pin)) {
      await _storage.write(key: 'pin_fails', value: '0');
      return -1;
    }
    final fails = (int.tryParse(await _storage.read(key: 'pin_fails') ?? '0') ?? 0) + 1;
    await _storage.write(key: 'pin_fails', value: '$fails');
    return max(0, maxTries - fails);
  }

  /// PINs anyone could guess.
  static bool tooEasy(String pin) {
    const weak = {'0000', '1111', '2222', '3333', '4444', '5555', '6666', '7777', '8888', '9999', '1234', '4321', '1212', '0123'};
    return weak.contains(pin);
  }

  // ---- Fingerprint ------------------------------------------------------

  static Future<bool> biometricsAvailable() async {
    try {
      return await _auth.isDeviceSupported() && (await _auth.getAvailableBiometrics()).isNotEmpty;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> biometricsOn() async => (await _storage.read(key: 'bio')) == '1';

  static Future<void> setBiometrics(bool on) => _storage.write(key: 'bio', value: on ? '1' : '0');

  static Future<bool> unlockWithBiometrics(String reason) async {
    try {
      return await _auth.authenticate(localizedReason: reason, biometricOnly: true);
    } catch (_) {
      return false;
    }
  }
}
