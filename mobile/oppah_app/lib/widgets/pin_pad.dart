import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme.dart';

/// 4 dots + a big phone-style number pad. Calls [onComplete] when 4 digits
/// are in; the parent decides what happens and can [PinPadState.clear] it.
class PinPad extends StatefulWidget {
  final ValueChanged<String> onComplete;
  final Widget? extraKey; // bottom-left key, e.g. fingerprint
  final bool enabled;

  const PinPad({super.key, required this.onComplete, this.extraKey, this.enabled = true});

  @override
  State<PinPad> createState() => PinPadState();
}

class PinPadState extends State<PinPad> with SingleTickerProviderStateMixin {
  String _pin = '';
  bool _error = false;
  late final AnimationController _shake = AnimationController(vsync: this, duration: const Duration(milliseconds: 380));

  void clear({bool error = false}) {
    setState(() {
      _pin = '';
      _error = error;
    });
    if (error) {
      HapticFeedback.heavyImpact();
      _shake.forward(from: 0);
    }
  }

  void _tap(String d) {
    if (!widget.enabled || _pin.length >= 4) return;
    HapticFeedback.selectionClick();
    setState(() {
      _pin += d;
      _error = false;
    });
    if (_pin.length == 4) {
      final pin = _pin;
      Future.delayed(const Duration(milliseconds: 120), () => widget.onComplete(pin));
    }
  }

  void _back() {
    if (_pin.isEmpty) return;
    setState(() => _pin = _pin.substring(0, _pin.length - 1));
  }

  @override
  void dispose() {
    _shake.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(mainAxisSize: MainAxisSize.min, children: [
      AnimatedBuilder(
        animation: _shake,
        builder: (_, child) {
          final t = _shake.value;
          final dx = t == 0 || t == 1 ? 0.0 : 12 * (1 - t) * ((t * 10).floor().isEven ? 1 : -1);
          return Transform.translate(offset: Offset(dx, 0), child: child);
        },
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: List.generate(4, (i) {
            final filled = i < _pin.length;
            final color = _error ? OppahTheme.red : OppahTheme.green;
            return AnimatedContainer(
              duration: const Duration(milliseconds: 120),
              margin: const EdgeInsets.symmetric(horizontal: 11),
              width: 20,
              height: 20,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: filled ? color : Colors.transparent,
                border: Border.all(color: _error ? OppahTheme.red : OppahTheme.muted, width: 2),
              ),
            );
          }),
        ),
      ),
      const SizedBox(height: 28),
      for (final row in const [
        ['1', '2', '3'],
        ['4', '5', '6'],
        ['7', '8', '9'],
      ])
        Row(mainAxisAlignment: MainAxisAlignment.center, children: [for (final d in row) _key(d)]),
      Row(mainAxisAlignment: MainAxisAlignment.center, children: [
        SizedBox(width: 96, height: 76, child: Center(child: widget.extraKey)),
        _key('0'),
        SizedBox(
          width: 96,
          height: 76,
          child: IconButton(
            onPressed: _back,
            iconSize: 28,
            icon: const Icon(Icons.backspace_outlined, color: OppahTheme.muted),
            tooltip: 'Delete',
          ),
        ),
      ]),
    ]);
  }

  Widget _key(String d) => Padding(
        padding: const EdgeInsets.all(6),
        child: SizedBox(
          width: 84,
          height: 64,
          child: Material(
            color: Colors.white,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18), side: const BorderSide(color: OppahTheme.line)),
            child: InkWell(
              borderRadius: BorderRadius.circular(18),
              onTap: () => _tap(d),
              child: Center(child: Text(d, style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w600, color: OppahTheme.ink))),
            ),
          ),
        ),
      );
}
