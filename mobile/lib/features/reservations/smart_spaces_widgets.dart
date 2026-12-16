import 'package:flutter/material.dart';

import 'package:flutter_svg/flutter_svg.dart';

import '../../core/theme/app_tokens.dart';
import '../../core/theme/v4.dart';

/// The Smart Spaces theme is route-local because the app still hosts legacy
/// light-only pages. Pickers and dialogs explicitly use the same route theme.
class SmartSpacesPage extends StatelessWidget {
  const SmartSpacesPage({
    required this.title,
    required this.children,
    this.actions,
    this.bottomAction,
    super.key,
  });

  final String title;
  final List<Widget> children;
  final List<Widget>? actions;
  final Widget? bottomAction;

  static ThemeData themeOf(BuildContext context) =>
      V4.theme(context, brightness: MediaQuery.platformBrightnessOf(context));

  @override
  Widget build(BuildContext context) {
    final theme = themeOf(context);
    return Theme(
      data: theme,
      child: Scaffold(
        appBar: AppBar(
          title: Text(
            title,
            style: theme.textTheme.titleLarge?.copyWith(
              fontSize: 19,
              fontWeight: FontWeight.w800,
            ),
          ),
          actions: actions,
          backgroundColor: theme.scaffoldBackgroundColor,
          scrolledUnderElevation: 0,
        ),
        bottomNavigationBar: bottomAction == null
            ? null
            : SafeArea(
                top: false,
                minimum: const EdgeInsets.fromLTRB(20, 8, 20, 16),
                child: Align(
                  heightFactor: 1,
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 600),
                    child: SizedBox(
                      width: double.infinity,
                      child: bottomAction,
                    ),
                  ),
                ),
              ),
        body: SafeArea(
          top: false,
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 640),
              child: ListView(
                keyboardDismissBehavior:
                    ScrollViewKeyboardDismissBehavior.onDrag,
                padding: const EdgeInsets.fromLTRB(
                  V4.margin,
                  16,
                  V4.margin,
                  32,
                ),
                children: children,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class SpacesIntro extends StatelessWidget {
  const SpacesIntro({required this.title, required this.text, super.key});
  final String title, text;
  @override
  Widget build(BuildContext context) {
    final compact =
        MediaQuery.sizeOf(context).width < 360 ||
        MediaQuery.textScalerOf(context).scale(16) > 20;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 16),
      constraints: const BoxConstraints(minHeight: 142),
      decoration: BoxDecoration(
        color: const Color(0xff302457),
        borderRadius: BorderRadius.circular(20),
        boxShadow: const [
          BoxShadow(
            color: Color(0x17261d42),
            blurRadius: 18,
            offset: Offset(0, 6),
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'JADWAL KAMPUS',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    color: Color(0xffcec6ff),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 21,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  text,
                  style: const TextStyle(
                    color: Color(0xffe9e3ff),
                    fontSize: 13,
                  ),
                ),
              ],
            ),
          ),
          if (!compact) const RoomArtwork(size: 108),
        ],
      ),
    );
  }
}

class RoomArtwork extends StatelessWidget {
  const RoomArtwork({this.size = 150, super.key});
  final double size;
  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: SizedBox.square(
      dimension: size,
      child: Stack(
        children: [
          SvgPicture.asset('assets/home_v4/classroom.svg', width: size),
          Positioned(
            left: size * .08,
            top: size * .15,
            child: SvgPicture.asset(
              'assets/home_v4/desk.svg',
              width: size * .74,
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
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (title.isNotEmpty)
          Semantics(
            header: true,
            child: Text(
              title,
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w800,
                color: colors.onSurface,
              ),
            ),
          ),
        for (final (index, item) in children.indexed) ...[
          if (index > 0 || title.isNotEmpty) const SizedBox(height: 16),
          item,
        ],
      ],
    );
  }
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

Widget spacesPickerTheme(BuildContext routeContext, Widget? child) => Theme(
  data: SmartSpacesPage.themeOf(routeContext),
  child: MediaQuery(
    data: MediaQuery.of(routeContext).copyWith(alwaysUse24HourFormat: true),
    child: child!,
  ),
);
