import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'config.dart';
import 'i18n.dart';
import 'push.dart';
import 'screens/language_screen.dart';
import 'screens/lock_screen.dart';
import 'screens/login_screen.dart';
import 'screens/pin_setup_screen.dart';
import 'screens/shell.dart';
import 'session.dart';
import 'theme.dart';

final navigatorKey = GlobalKey<NavigatorState>();

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  await Lang.load();
  // Outfit and Karla are bundled (assets/fonts); show their licence.
  LicenseRegistry.addLicense(() async* {
    for (final family in ['Outfit', 'Karla']) {
      yield LicenseEntryWithLineBreaks([family], await rootBundle.loadString('assets/fonts/OFL-$family.txt'));
    }
  });
  await Push.init();
  final firstRun = await Lang.needsChoice();
  final loggedIn = await Session.restore();
  final hasPin = loggedIn && await Session.hasPin();

  final Widget start = firstRun
      ? const LanguageScreen()
      : !loggedIn
          ? const LoginScreen()
          : hasPin
              ? const LockScreen()
              : const PinSetupScreen();

  runApp(OppahApp(start: start));
}

/// Where to go next; one place so every screen follows the same journey:
/// language (first time) -> login -> create PIN -> home; later PIN -> home.
class Go {
  static void _replaceAll(Widget screen) =>
      navigatorKey.currentState?.pushAndRemoveUntil(MaterialPageRoute(builder: (_) => screen), (_) => false);

  static void home() {
    AutoLock.locked = false;
    _replaceAll(const HomeShell());
  }

  static void login() {
    AutoLock.locked = false;
    _replaceAll(const LoginScreen());
  }

  static void createPin() => _replaceAll(const PinSetupScreen());

  static Future<void> logout() async {
    await Session.logout();
    login();
  }
}

/// Locks the app with the PIN after it sat in the background for
/// [Config.autoLock] (a phone left on the counter).
class AutoLock {
  static bool locked = false;
  static DateTime? _leftAt;

  static void paused() => _leftAt = DateTime.now();

  static Future<void> resumed() async {
    final left = _leftAt;
    _leftAt = null;
    if (left == null || locked || Session.api.token == null) return;
    if (DateTime.now().difference(left) < Config.autoLock) return;
    if (!await Session.hasPin()) return;
    locked = true;
    navigatorKey.currentState?.push(MaterialPageRoute(fullscreenDialog: true, builder: (_) => const LockScreen(unlockOnly: true)));
  }
}

class OppahApp extends StatefulWidget {
  final Widget start;

  const OppahApp({super.key, required this.start});

  @override
  State<OppahApp> createState() => _OppahAppState();
}

class _OppahAppState extends State<OppahApp> with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    if (widget.start is LockScreen) AutoLock.locked = true;
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) AutoLock.paused();
    if (state == AppLifecycleState.resumed) AutoLock.resumed();
  }

  @override
  Widget build(BuildContext context) {
    // Rebuild every screen when the language changes.
    return ValueListenableBuilder<String>(
      valueListenable: Lang.code,
      builder: (context, lang, child) => MaterialApp(
        title: 'Oppah',
        navigatorKey: navigatorKey,
        debugShowCheckedModeBanner: false,
        theme: OppahTheme.light,
        // Keep text readable but stop huge system font sizes from breaking layouts.
        builder: (context, child) {
          final mq = MediaQuery.of(context);
          return MediaQuery(data: mq.copyWith(textScaler: mq.textScaler.clamp(maxScaleFactor: 1.3)), child: child!);
        },
        home: widget.start,
      ),
    );
  }
}
