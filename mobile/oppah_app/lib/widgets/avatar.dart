import 'package:flutter/material.dart';

import '../theme.dart';

/// Two letters of a name on a soft tint ("inch 3" -> "I3", "Juma Ali" -> "JA").
/// The tint comes from the name, so the same product always looks the same.
class InitialsAvatar extends StatelessWidget {
  final String name;
  final double size;
  final bool round;

  const InitialsAvatar(this.name, {super.key, this.size = 40, this.round = false});

  static const _tints = [OppahTheme.green, OppahTheme.gold, OppahTheme.info, OppahTheme.success, OppahTheme.warning, OppahTheme.neutral];

  static String initials(String name) {
    final words = name.trim().split(RegExp(r'\s+')).where((w) => w.isNotEmpty).toList();
    if (words.isEmpty) return '?';
    String first(String w) => w.characters.first.toUpperCase();
    if (words.length == 1) {
      // Mbao sizes like "1*10" or "2*2C": show the size itself (up to 4).
      final w = words.first;
      final hasLetters = RegExp(r'[A-Za-z]{2}').hasMatch(w);
      return (hasLetters ? w.characters.take(2) : w.characters.take(4)).toString().toUpperCase();
    }
    return first(words[0]) + first(words[1]);
  }

  @override
  Widget build(BuildContext context) {
    final tint = _tints[name.hashCode.abs() % _tints.length];
    final text = initials(name);
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: tint.withValues(alpha: .13),
        borderRadius: round ? null : BorderRadius.circular(size * .28),
        shape: round ? BoxShape.circle : BoxShape.rectangle,
      ),
      child: Text(
        text,
        maxLines: 1,
        style: TextStyle(fontFamily: OppahTheme.heading, fontSize: size * (text.length <= 2 ? .36 : (text.length == 3 ? .3 : .25)), fontWeight: FontWeight.w700, color: Color.lerp(tint, Colors.black, .25)),
      ),
    );
  }
}
