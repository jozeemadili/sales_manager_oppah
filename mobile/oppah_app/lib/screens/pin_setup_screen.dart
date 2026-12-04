import 'package:flutter/material.dart';

import '../i18n.dart';
import '../main.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/pin_pad.dart';

/// Create (or change) the 4-digit PIN: type it, type it again, then offer
/// the fingerprint if the phone has one.
class PinSetupScreen extends StatefulWidget {
  /// From Settings: go back when done instead of opening the home screen.
  final bool changing;

  const PinSetupScreen({super.key, this.changing = false});

  @override
  State<PinSetupScreen> createState() => _PinSetupScreenState();
}

class _PinSetupScreenState extends State<PinSetupScreen> {
  final _pad = GlobalKey<PinPadState>();
  String? _first;
  String? _message;

  Future<void> _onPin(String pin) async {
    if (_first == null) {
      if (Session.tooEasy(pin)) {
        setState(() => _message = tr('pin_too_easy'));
        _pad.currentState?.clear(error: true);
        return;
      }
      setState(() {
        _first = pin;
        _message = null;
      });
      _pad.currentState?.clear();
      return;
    }

    if (pin != _first) {
      setState(() {
        _first = null;
        _message = tr('pin_mismatch');
      });
      _pad.currentState?.clear(error: true);
      return;
    }

    await Session.setPin(pin);
    if (!mounted) return;

    if (!widget.changing && await Session.biometricsAvailable() && mounted) {
      final yes = await _askFingerprint();
      if (yes == true && await Session.unlockWithBiometrics(tr('fingerprint_reason'))) {
        await Session.setBiometrics(true);
      }
    }

    if (!mounted) return;
    toast(context, tr('pin_saved'));
    if (widget.changing) {
      Navigator.of(context).pop();
    } else {
      Go.home();
    }
  }

  Future<bool?> _askFingerprint() => showModalBottomSheet<bool>(
        context: context,
        isDismissible: false,
        backgroundColor: Colors.white,
        shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
        builder: (context) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(24, 28, 24, 16),
            child: Column(mainAxisSize: MainAxisSize.min, children: [
              Container(
                width: 76,
                height: 76,
                decoration: const BoxDecoration(color: OppahTheme.greenSoft, shape: BoxShape.circle),
                child: const Icon(Icons.fingerprint, size: 48, color: OppahTheme.green),
              ),
              const SizedBox(height: 16),
              Text(tr('fingerprint_question'),
                  textAlign: TextAlign.center, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: OppahTheme.ink)),
              const SizedBox(height: 6),
              Text(tr('fingerprint_hint'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 15, color: OppahTheme.muted)),
              const SizedBox(height: 24),
              BigButton(tr('yes_use_it'), icon: Icons.fingerprint, onPressed: () => Navigator.pop(context, true)),
              const SizedBox(height: 8),
              TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('not_now'))),
            ]),
          ),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final confirming = _first != null;
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: widget.changing ? AppBar(title: Text(tr('change_pin'))) : null,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
            child: Column(children: [
              if (!widget.changing) ...[Image.asset('assets/logo.png', height: 72), const SizedBox(height: 16)],
              Text(confirming ? tr('pin_confirm') : tr('pin_create'),
                  style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: OppahTheme.ink)),
              const SizedBox(height: 6),
              Text(confirming ? tr('pin_confirm_hint') : tr('pin_create_hint'),
                  textAlign: TextAlign.center, style: const TextStyle(fontSize: 15, color: OppahTheme.muted)),
              SizedBox(
                height: 44,
                child: Center(
                  child: _message == null
                      ? null
                      : Text(_message!, textAlign: TextAlign.center, style: const TextStyle(color: OppahTheme.red, fontWeight: FontWeight.w600)),
                ),
              ),
              PinPad(key: _pad, onComplete: _onPin),
            ]),
          ),
        ),
      ),
    );
  }
}
