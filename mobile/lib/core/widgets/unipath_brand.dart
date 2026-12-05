import 'package:flutter/material.dart';

import '../theme/app_tokens.dart';

class UniPathMark extends StatelessWidget {
  const UniPathMark({this.size = 44, super.key});

  final double size;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: const Color(0xFF241A41),
      borderRadius: BorderRadius.circular(AppRadius.control),
    ),
    child: Padding(
      padding: EdgeInsets.all(size * .12),
      child: Image.asset(
        'assets/branding/unipath-symbol.png',
        width: size * .76,
        height: size * .76,
        semanticLabel: 'Logo UniPath',
      ),
    ),
  );
}

class UniPathBrand extends StatelessWidget {
  const UniPathBrand({this.markSize = 44, this.compact = false, super.key});

  final double markSize;
  final bool compact;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      UniPathMark(size: markSize),
      SizedBox(width: compact ? AppSpacing.x2 : AppSpacing.x3),
      Text(
        'UniPath',
        style: Theme.of(context).textTheme.titleLarge?.copyWith(
          fontWeight: FontWeight.w800,
          letterSpacing: -0.4,
          color: Theme.of(context).colorScheme.onSurface,
        ),
      ),
    ],
  );
}
