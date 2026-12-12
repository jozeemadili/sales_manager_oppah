import 'package:flutter/material.dart';

import '../theme.dart';

/// Skeleton loading: grey shapes in the layout of what is coming, with a soft
/// light sweeping across them, instead of a spinner.
class Shimmer extends StatefulWidget {
  final Widget child;

  const Shimmer({super.key, required this.child});

  @override
  State<Shimmer> createState() => _ShimmerState();
}

class _ShimmerState extends State<Shimmer> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(milliseconds: 1300))..repeat();

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AnimatedBuilder(
        animation: _c,
        child: widget.child,
        builder: (context, child) => ShaderMask(
          blendMode: BlendMode.srcATop,
          shaderCallback: (rect) {
            final x = -1.0 + 3.0 * _c.value; // the light moves left to right
            return LinearGradient(
              begin: Alignment(x - 1, 0),
              end: Alignment(x, 0),
              colors: const [Color(0xFFE7EAE8), Color(0xFFF7F8F7), Color(0xFFE7EAE8)],
              stops: const [0.25, 0.5, 0.75],
            ).createShader(rect);
          },
          child: child,
        ),
      );
}

/// One grey block (a line of text, a picture, a button).
class SkeletonBox extends StatelessWidget {
  final double? width;
  final double height;
  final double radius;

  const SkeletonBox({super.key, this.width, this.height = 14, this.radius = 8});

  @override
  Widget build(BuildContext context) => Container(
        width: width,
        height: height,
        decoration: BoxDecoration(color: const Color(0xFFE7EAE8), borderRadius: BorderRadius.circular(radius)),
      );
}

/// A list of card-shaped placeholders: the default "loading" of every screen.
class SkeletonList extends StatelessWidget {
  final int count;

  const SkeletonList({super.key, this.count = 6});

  @override
  // The light runs over the grey blocks only, so the white cards stay white.
  Widget build(BuildContext context) => ListView.builder(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
        itemCount: count,
        itemBuilder: (_, i) => Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: OppahTheme.line),
          ),
          child: Shimmer(
            child: Row(children: [
              const SkeletonBox(width: 44, height: 44, radius: 22),
              const SizedBox(width: 14),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  SkeletonBox(width: i.isEven ? 170 : 130, height: 16),
                  const SizedBox(height: 10),
                  SkeletonBox(width: i.isEven ? 110 : 150, height: 12),
                ]),
              ),
              const SizedBox(width: 12),
              const SkeletonBox(width: 64, height: 18),
            ]),
          ),
        ),
      );
}
