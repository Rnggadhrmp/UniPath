import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/theme/app_theme.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/widgets/unipath_brand.dart';

/// The Smart Spaces theme is route-local because the app still hosts legacy
/// light-only pages. Pickers and dialogs explicitly use the same route theme.
class SmartSpacesPage extends StatelessWidget {
  const SmartSpacesPage({
    required this.title,
    required this.children,
    this.actions,
    super.key,
  });

  final String title;
  final List<Widget> children;
  final List<Widget>? actions;

  static ThemeData themeOf(BuildContext context) =>
      MediaQuery.platformBrightnessOf(context) == Brightness.dark
      ? AppTheme.dark
      : AppTheme.light;

  @override
  Widget build(BuildContext context) {
    final theme = themeOf(context);
    final dark = theme.brightness == Brightness.dark;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: (dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark)
          .copyWith(systemNavigationBarColor: theme.scaffoldBackgroundColor),
      child: Theme(
        data: theme,
        child: Scaffold(
          appBar: AppBar(title: Text(title), actions: actions),
          body: SafeArea(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: ListView(
                  keyboardDismissBehavior:
                      ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
                  children: children,
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class SpacesIntro extends StatelessWidget {
  const SpacesIntro({required this.text, super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Card(
    color: const Color(0xFF241A41),
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const UniPathMark(size: 36),
          const SizedBox(width: AppSpacing.x2),
          Expanded(
            child: Text(
              text,
              style: Theme.of(context).textTheme.bodyMedium
                  ?.copyWith(color: Colors.white),
            ),
          ),
        ],
      ),
    ),
  );
}

class SpacesSection extends StatelessWidget {
  const SpacesSection({required this.title, required this.children, super.key});

  final String title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Semantics(
            header: true,
            child: Text(
              title,
              style: Theme.of(context).textTheme.titleMedium
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
          ),
          for (final child in children) ...[
            const SizedBox(height: AppSpacing.x3),
            child,
          ],
        ],
      ),
    ),
  );
}

class SpacesFeedback extends StatelessWidget {
  const SpacesFeedback(this.message, {this.error = false, super.key});

  final String message;
  final bool error;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Semantics(
      liveRegion: true,
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: error ? colors.errorContainer : colors.secondaryContainer,
          borderRadius: BorderRadius.circular(AppRadius.control),
        ),
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.x3),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                error ? Icons.error_outline : Icons.info_outline,
                color: error
                    ? colors.onErrorContainer
                    : colors.onSecondaryContainer,
              ),
              const SizedBox(width: AppSpacing.x2),
              Expanded(
                child: Text(
                  message,
                  style: TextStyle(
                    color: error
                        ? colors.onErrorContainer
                        : colors.onSecondaryContainer,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

Widget spacesPickerTheme(BuildContext routeContext, Widget? child) =>
    Theme(data: SmartSpacesPage.themeOf(routeContext), child: child!);
