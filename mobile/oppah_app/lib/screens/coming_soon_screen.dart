import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../tiles.dart';
import '../widgets/common.dart';

/// Placeholder for a home button whose app screen is not built yet: says so
/// plainly and opens the same page of the portal in the browser.
class ComingSoonScreen extends StatelessWidget {
  final String tileKey;

  const ComingSoonScreen({super.key, required this.tileKey});

  @override
  Widget build(BuildContext context) {
    final info = infoFor(tileKey);
    return Scaffold(
      appBar: AppBar(title: Text(tr('tile_$tileKey'))),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            const Spacer(),
            Center(
              child: Container(
                width: 104,
                height: 104,
                decoration: BoxDecoration(color: info.color.withValues(alpha: 0.12), shape: BoxShape.circle),
                child: Icon(info.icon, size: 54, color: info.color),
              ),
            ),
            const SizedBox(height: 22),
            Text(tr('coming_title'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800, color: OppahTheme.ink)),
            const SizedBox(height: 10),
            Text(tr('coming_body'), textAlign: TextAlign.center, style: const TextStyle(fontSize: 16, color: OppahTheme.muted, height: 1.4)),
            const Spacer(flex: 2),
            BigButton(tr('open_portal'), icon: Icons.open_in_browser, onPressed: () async {
              final url = Uri.parse('${Config.baseUrl}${portalPathFor(tileKey, Session.homeKind)}');
              if (!await launchUrl(url, mode: LaunchMode.externalApplication) && context.mounted) {
                toast(context, tr('err_offline'), error: true);
              }
            }),
            const SizedBox(height: 10),
            OutlinedButton(onPressed: () => Navigator.of(context).pop(), child: Text(tr('back_home'))),
          ]),
        ),
      ),
    );
  }
}
