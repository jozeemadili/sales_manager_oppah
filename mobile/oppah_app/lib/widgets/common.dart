import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../theme.dart';

final _money = NumberFormat('#,##0', 'en');

/// 1234567 -> "1,234,567"
String money(dynamic v) => _money.format((v is num) ? v : num.tryParse('$v') ?? 0);

void toast(BuildContext context, String message, {bool error = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      content: Text(message, style: const TextStyle(fontSize: 15)),
      backgroundColor: error ? OppahTheme.red : OppahTheme.ink,
    ));
}

/// Full-width main button that shows a spinner while [busy].
class BigButton extends StatelessWidget {
  final String label;
  final bool busy;
  final VoidCallback? onPressed;
  final IconData? icon;

  const BigButton(this.label, {super.key, this.busy = false, this.onPressed, this.icon});

  @override
  Widget build(BuildContext context) => FilledButton(
        onPressed: busy ? null : onPressed,
        child: busy
            ? const SizedBox(width: 24, height: 24, child: CircularProgressIndicator(strokeWidth: 2.6, color: Colors.white))
            : Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                if (icon != null) ...[Icon(icon, size: 22), const SizedBox(width: 10)],
                Flexible(child: Text(label, overflow: TextOverflow.ellipsis)),
              ]),
      );
}

/// Yellow note bar: offline, day closed and other warnings.
class NoteBar extends StatelessWidget {
  final String text;
  final IconData icon;

  const NoteBar(this.text, {super.key, this.icon = Icons.info_outline});

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(color: OppahTheme.yellow, borderRadius: BorderRadius.circular(12)),
        child: Row(children: [
          Icon(icon, color: OppahTheme.yellowInk, size: 20),
          const SizedBox(width: 10),
          Expanded(child: Text(text, style: const TextStyle(color: OppahTheme.yellowInk, fontSize: 14, fontWeight: FontWeight.w500))),
        ]),
      );
}
