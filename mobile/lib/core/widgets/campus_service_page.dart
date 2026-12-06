import 'package:flutter/material.dart';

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
  Widget build(BuildContext context) => Theme(
    data: themeOf(context),
    child: Scaffold(
      appBar: AppBar(title: Text(title), actions: actions),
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
