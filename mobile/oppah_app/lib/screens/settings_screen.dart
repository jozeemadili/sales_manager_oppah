import 'package:flutter/material.dart';

import '../config.dart';
import '../i18n.dart';
import '../main.dart';
import '../push.dart';
import '../session.dart';
import '../theme.dart';
import 'pin_setup_screen.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key});

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> {
  bool _bioAvailable = false;
  bool _bioOn = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final available = await Session.biometricsAvailable();
    final on = await Session.biometricsOn();
    if (mounted) {
      setState(() {
        _bioAvailable = available;
        _bioOn = on;
      });
    }
  }

  Future<void> _toggleBio(bool value) async {
    if (value && !await Session.unlockWithBiometrics(tr('fingerprint_reason'))) return;
    await Session.setBiometrics(value);
    if (mounted) setState(() => _bioOn = value);
  }

  Future<void> _logout() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('logout_question')),
        content: Text(tr('logout_hint')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: OppahTheme.red, minimumSize: const Size(100, 48)),
            onPressed: () => Navigator.pop(context, true),
            child: Text(tr('logout')),
          ),
        ],
      ),
    );
    if (yes == true) await Go.logout();
  }

  @override
  Widget build(BuildContext context) {
    final store = Session.store;
    return Scaffold(
      appBar: AppBar(title: Text(tr('settings'))),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(children: [
              CircleAvatar(
                radius: 28,
                backgroundColor: OppahTheme.greenSoft,
                child: Text(Session.fullName.isEmpty ? '?' : Session.fullName[0].toUpperCase(),
                    style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: OppahTheme.green)),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(Session.fullName, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 2),
                  Text(tr('role_${Session.role}'), style: const TextStyle(color: OppahTheme.muted)),
                  if (store != null) Text('${tr('store')}: ${store['name']}', style: const TextStyle(color: OppahTheme.muted)),
                ]),
              ),
            ]),
          ),
        ),
        const SizedBox(height: 16),
        Card(
          child: Column(children: [
            ListTile(
              minTileHeight: 60,
              leading: const Icon(Icons.translate, color: OppahTheme.green),
              title: Text(tr('language'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
              trailing: SegmentedButton<String>(
                showSelectedIcon: false,
                segments: const [ButtonSegment(value: 'sw', label: Text('SW')), ButtonSegment(value: 'en', label: Text('EN'))],
                selected: {Lang.code.value},
                onSelectionChanged: (s) async {
                  await Lang.set(s.first);
                  Push.languageChanged();
                  if (mounted) setState(() {});
                },
              ),
            ),
            const Divider(height: 1),
            ListTile(
              minTileHeight: 60,
              leading: const Icon(Icons.pin_outlined, color: OppahTheme.green),
              title: Text(tr('change_pin'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const PinSetupScreen(changing: true))),
            ),
            if (_bioAvailable) ...[
              const Divider(height: 1),
              SwitchListTile(
                minTileHeight: 60,
                secondary: const Icon(Icons.fingerprint, color: OppahTheme.green),
                title: Text(tr('use_fingerprint'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
                value: _bioOn,
                onChanged: _toggleBio,
              ),
            ],
          ]),
        ),
        const SizedBox(height: 16),
        Card(
          child: ListTile(
            minTileHeight: 60,
            leading: const Icon(Icons.logout, color: OppahTheme.red),
            title: Text(tr('logout'), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: OppahTheme.red)),
            onTap: _logout,
          ),
        ),
        const SizedBox(height: 20),
        Center(child: Text('${tr('app_version')} ${Config.version}', style: const TextStyle(color: OppahTheme.muted))),
      ]),
    );
  }
}
