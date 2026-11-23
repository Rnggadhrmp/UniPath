import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../theme/app_tokens.dart';

class UniPathMark extends StatelessWidget {
  const UniPathMark({this.size = 44, super.key});

  final double size;

  @override
  Widget build(BuildContext context) => SvgPicture.asset(
    'assets/branding/unipath_mark.svg',
    width: size,
    height: size,
    semanticsLabel: 'Logo UniPath',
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
          color: AppColors.textPrimary,
        ),
      ),
    ],
  );
}
