import 'package:flutter/material.dart';

import '../i18n.dart';
import '../main.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// First screen ever: pick Kiswahili or English (can be changed in Settings).
class LanguageScreen extends StatefulWidget {
  const LanguageScreen({super.key});

  @override
  State<LanguageScreen> createState() => _LanguageScreenState();
}

class _LanguageScreenState extends State<LanguageScreen> {
  String _picked = Lang.code.value;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 24, 24, 20),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Spacer(),
            Image.asset('assets/logo.png', height: 140),
            const SizedBox(height: 24),
            const Text('Chagua lugha · Choose your language',
                textAlign: TextAlign.center, style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: OppahTheme.ink)),
            const SizedBox(height: 28),
            _option('sw', 'Kiswahili', 'Tumia programu kwa Kiswahili'),
            const SizedBox(height: 12),
            _option('en', 'English', 'Use the app in English'),
            const Spacer(flex: 2),
            BigButton(tr('continue'), icon: Icons.arrow_forward, onPressed: () async {
              await Lang.set(_picked);
              Go.login();
            }),
          ]),
        ),
      ),
    );
  }

  Widget _option(String code, String title, String sub) {
    final on = _picked == code;
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: () {
        setState(() => _picked = code);
        Lang.code.value = code; // preview the button text straight away
      },
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 150),
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 18),
        decoration: BoxDecoration(
          color: on ? OppahTheme.greenSoft : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: on ? OppahTheme.green : OppahTheme.line, width: on ? 2 : 1),
        ),
        child: Row(children: [
          Icon(on ? Icons.radio_button_checked : Icons.radio_button_off, color: on ? OppahTheme.green : OppahTheme.muted, size: 26),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, color: OppahTheme.ink)),
              const SizedBox(height: 2),
              Text(sub, style: const TextStyle(fontSize: 14, color: OppahTheme.muted)),
            ]),
          ),
        ]),
      ),
    );
  }
}
