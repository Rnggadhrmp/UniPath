import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme/app_theme.dart';

/// Only migrated service routes follow system brightness while legacy pages
/// continue using their existing fallback.
class CampusServicePage extends StatelessWidget {
  const CampusServicePage({
    required this.title,
    required this.body,
    this.floatingActionButton,
    this.actions,
    super.key,
  });

  final String title;
  final Widget body;
  final Widget? floatingActionButton;
  final List<Widget>? actions;
  static final _light = AppTheme.light;
  static final _dark = AppTheme.dark;

  static ThemeData themeOf(BuildContext context) =>
      MediaQuery.platformBrightnessOf(context) == Brightness.dark
      ? _dark
      : _light;

  @override
  Widget build(BuildContext context) => CampusRouteSurface(
    child: Scaffold(
      appBar: CampusPageBar(title: title, actions: actions),
      floatingActionButton: floatingActionButton,
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 680),
            child: body,
          ),
        ),
      ),
    ),
  );
}

/// Applies system theme and system bar contrast to migrated Standard routes.
class CampusRouteSurface extends StatelessWidget {
  const CampusRouteSurface({required this.child, super.key});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final theme = CampusServicePage.themeOf(context);
    final style = theme.brightness == Brightness.dark
        ? SystemUiOverlayStyle.light
        : SystemUiOverlayStyle.dark;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: style.copyWith(
        systemNavigationBarColor: theme.scaffoldBackgroundColor,
      ),
      child: Theme(data: theme, child: child),
    );
  }
}

class CampusPageBar extends StatelessWidget implements PreferredSizeWidget {
  const CampusPageBar({required this.title, this.actions, super.key});

  final String title;
  final List<Widget>? actions;

  @override
  Size get preferredSize => const Size.fromHeight(64);

  @override
  Widget build(BuildContext context) => AppBar(
    toolbarHeight: preferredSize.height,
    title: Text(
      title,
      style: Theme.of(context).textTheme.titleMedium
          ?.copyWith(fontWeight: FontWeight.w800),
    ),
    titleSpacing: 16,
    actions: actions,
  );
}

class ServiceProgress extends StatelessWidget {
  const ServiceProgress(this.label, {super.key});
  final String label;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Semantics(
      liveRegion: true,
      label: label,
      child: ExcludeSemantics(
        child: Wrap(
          alignment: WrapAlignment.center,
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 12,
          runSpacing: 4,
          children: [
            SizedBox.square(
              dimension: 20,
              child: CircularProgressIndicator(
                strokeWidth: 2.5,
                color: colors.onSurface,
              ),
            ),
            Text(label, style: TextStyle(color: colors.onSurface)),
          ],
        ),
      ),
    );
  }
}

class ServiceSubmit extends StatelessWidget {
  const ServiceSubmit({
    required this.label,
    required this.busy,
    required this.onPressed,
    super.key,
  });
  final String label;
  final bool busy;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) => FilledButton(
    onPressed: busy ? null : onPressed,
    style: busy
        ? FilledButton.styleFrom(
            disabledBackgroundColor: Theme.of(context)
                .colorScheme
                .surfaceContainerHigh,
          )
        : null,
    child: busy ? const ServiceProgress('Sedang mengirim…') : Text(label),
  );
}

class ServiceGuidance extends StatelessWidget {
  const ServiceGuidance(this.text, {required this.icon, super.key});
  final String text;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: colors.secondaryContainer,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: colors.onSecondaryContainer),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                text,
                style: TextStyle(color: colors.onSecondaryContainer),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
