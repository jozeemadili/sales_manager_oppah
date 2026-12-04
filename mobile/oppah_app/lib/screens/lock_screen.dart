import 'package:flutter/material.dart';

import '../config.dart';
import '../i18n.dart';
import '../main.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/pin_pad.dart';

/// Opens the app with the PIN or fingerprint. After [Config.maxPinAttempts]
/// wrong PINs the user must log in again with the password.
class LockScreen extends StatefulWidget {
  /// Shown on top of the app after auto-lock: just close when unlocked.
  final bool unlockOnly;

  const LockScreen({super.key, this.unlockOnly = false});

  @override
  State<LockScreen> createState() => _LockScreenState();
}

class _LockScreenState extends State<LockScreen> {
  final _pad = GlobalKey<PinPadState>();
  bool _bio = false;
  bool _checking = false;
  String? _message;

  @override
  void initState() {
    super.initState();
    _setUpFingerprint();
  }

  Future<void> _setUpFingerprint() async {
    final on = await Session.biometricsOn() && await Session.biometricsAvailable();
    if (!mounted) return;
    setState(() => _bio = on);
    if (on) _fingerprint();
  }

  Future<void> _fingerprint() async {
    if (await Session.unlockWithBiometrics(tr('fingerprint_reason'))) _open();
  }

  void _open() {
    AutoLock.locked = false;
    if (widget.unlockOnly) {
      Navigator.of(context).pop();
    } else {
      Go.home();
    }
  }

  Future<void> _onPin(String pin) async {
    setState(() => _checking = true);
    final left = await Session.checkPin(pin, Config.maxPinAttempts);
    if (!mounted) return;
    setState(() => _checking = false);

    if (left == -1) return _open();

    if (left == 0) {
      await Go.logout();
      return;
    }
    setState(() => _message = '${tr('pin_wrong')} $left');
    _pad.currentState?.clear(error: true);
  }

  String get _greeting {
    final h = DateTime.now().hour;
    return tr(h < 12 ? 'good_morning' : (h < 17 ? 'good_afternoon' : 'good_evening'));
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      child: Scaffold(
        backgroundColor: Colors.white,
        body: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
              child: Column(children: [
                Image.asset('assets/logo.png', height: 72),
                const SizedBox(height: 16),
                Text('$_greeting${Session.firstName.isEmpty ? '' : ', ${Session.firstName}'}',
                    textAlign: TextAlign.center, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: OppahTheme.ink)),
                const SizedBox(height: 6),
                Text(tr('pin_enter'), style: const TextStyle(fontSize: 16, color: OppahTheme.muted)),
                SizedBox(
                  height: 44,
                  child: Center(
                    child: _message == null
                        ? null
                        : Text(_message!, style: const TextStyle(color: OppahTheme.red, fontWeight: FontWeight.w600)),
                  ),
                ),
                PinPad(
                  key: _pad,
                  enabled: !_checking,
                  onComplete: _onPin,
                  extraKey: _bio
                      ? IconButton(
                          onPressed: _fingerprint,
                          iconSize: 38,
                          tooltip: tr('use_fingerprint'),
                          icon: const Icon(Icons.fingerprint, color: OppahTheme.green),
                        )
                      : null,
                ),
                const SizedBox(height: 12),
                TextButton(onPressed: () => Go.logout(), child: Text(tr('pin_forgot'))),
              ]),
            ),
          ),
        ),
      ),
    );
  }
}
