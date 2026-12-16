import 'package:flutter/material.dart';

import '../theme/v4.dart';

import 'package:flutter_svg/flutter_svg.dart';

import '../theme/app_tokens.dart';

/// Compact floating navigation for the app's currently available destinations.
/// Labels remain visible to make the selected tab clear without relying on color.
class UniPathBottomPill extends StatelessWidget {
  const UniPathBottomPill({
    required this.labels,
    required this.icons,
    required this.selectedIndex,
    required this.onSelected,
    super.key,
  }) : assert(labels.length == icons.length);

  final List<String> labels;
  final List<IconData> icons;
  final int selectedIndex;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    // Only the shell follows the system theme over the legacy light pages.
    final dark = MediaQuery.platformBrightnessOf(context) == Brightness.dark;
    final theme = V4.theme(
      context,
      brightness: dark ? Brightness.dark : Brightness.light,
    );
    final colors = theme.colorScheme;

    return Theme(
      data: theme,
      child: SafeArea(
        top: false,
        minimum: const EdgeInsets.fromLTRB(12, 4, 12, 8),
        child: Center(
          heightFactor: 1,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 358),
            child: Stack(
              children: [
                Positioned.fill(
                  top: 12,
                  child: Material(
                    elevation: AppElevation.l3,
                    color: colors.surface,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(24),
                      side: BorderSide(color: colors.outlineVariant),
                    ),
                  ),
                ),
                Material(
                  type: MaterialType.transparency,
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 3),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        for (var index = 0; index < labels.length; index++)
                          Expanded(
                            child: _PillDestination(
                              label: labels[index],
                              icon: icons[index],
                              selected: index == selectedIndex,
                              onTap: () => onSelected(index),
                            ),
                          ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _PillDestination extends StatelessWidget {
  const _PillDestination({
    required this.label,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final IconData icon;
  final bool selected;
  final VoidCallback onTap;
  Widget _svg(String name, Color color) => SvgPicture.asset(
    'assets/home_v4/$name.svg',
    width: 22,
    height: 22,
    colorFilter: ColorFilter.mode(color, BlendMode.srcIn),
  );

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final foreground = selected ? colors.primary : colors.onSurfaceVariant;

    return Semantics(
      button: true,
      selected: selected,
      label: label,
      onTap: onTap,
      child: ExcludeSemantics(
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(20),
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: AppSizes.touchTarget),
            child: Padding(
              padding: const EdgeInsets.only(bottom: 7),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (icon == Icons.auto_awesome)
                    Material(
                      elevation: AppElevation.l3,
                      shape: CircleBorder(
                        side: selected
                            ? BorderSide(color: colors.primary, width: 2)
                            : BorderSide.none,
                      ),
                      color: const Color(0xff4338ca),
                      child: SizedBox.square(
                        dimension: 52,
                        child: Center(
                          child: Image.asset(
                            'assets/branding/unipath-symbol.png',
                            width: 30,
                            height: 30,
                            excludeFromSemantics: true,
                          ),
                        ),
                      ),
                    )
                  else
                    AnimatedContainer(
                      duration: MediaQuery.disableAnimationsOf(context)
                          ? Duration.zero
                          : const Duration(milliseconds: 120),
                      decoration: BoxDecoration(
                        color: selected
                            ? colors.primary.withValues(alpha: .12)
                            : null,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      child: switch (icon) {
                        Icons.home_outlined => _svg('home', foreground),
                        Icons.map_outlined => _svg('map', foreground),
                        Icons.event_outlined => _svg('agenda', foreground),
                        Icons.person_outline_rounded => _svg(
                          'user',
                          foreground,
                        ),
                        _ => Icon(icon, size: 22, color: foreground),
                      },
                    ),
                  const SizedBox(height: 4),
                  DecoratedBox(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(10),
                      color: selected && icon == Icons.auto_awesome
                          ? colors.primary.withValues(alpha: .14)
                          : null,
                    ),
                    child: Text(
                      label,
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.labelSmall?.copyWith(
                        color: foreground,
                        fontWeight: selected
                            ? FontWeight.w800
                            : FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
