/// App-wide settings.
class Config {
  /// The portal the app talks to.
  /// For testing against a computer: flutter run --dart-define=API_BASE=http://10.0.2.2:8124
  static const String baseUrl = String.fromEnvironment('API_BASE', defaultValue: 'https://www.oppah01.co.tz');

  static const String apiPrefix = '/api/app/v1';

  /// Lock the app (PIN / fingerprint) after it has been in the background this long.
  static const Duration autoLock = Duration(minutes: 5);

  /// Wrong PIN attempts before the user must log in again with the password.
  static const int maxPinAttempts = 5;

  static const String version = '0.1.0';
}
