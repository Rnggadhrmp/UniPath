import 'package:flutter/material.dart';

abstract final class V4 {
  static const unit = 4.0,
      margin = 5 * unit,
      control = 13 * unit,
      target = 12 * unit;
  static const shape = RoundedRectangleBorder(
    borderRadius: BorderRadius.all(Radius.circular(16)),
  );
  static ThemeData theme(BuildContext context, {Brightness? brightness}) {
    final dark =
        (brightness ?? Theme.of(context).brightness) == Brightness.dark;
    final bg = dark ? const Color(0xff191625) : const Color(0xfff8f7f4);
    final surface = dark ? const Color(0xff262239) : Colors.white;
    final ink = dark ? const Color(0xfff5f1ff) : const Color(0xff241a41);
    final accent = dark ? const Color(0xffc4b8ff) : const Color(0xff4338ca);
    final edge = dark ? const Color(0xff504965) : const Color(0xffdcd8e6);
    final muted = dark ? const Color(0xffc6bfd9) : const Color(0xff615b72);
    final colors =
        ColorScheme.fromSeed(
          seedColor: accent,
          brightness: dark ? Brightness.dark : Brightness.light,
        ).copyWith(
          primary: accent,
          onPrimary: dark ? const Color(0xff211a40) : Colors.white,
          surface: surface,
          onSurface: ink,
          onSurfaceVariant: muted,
          outline: edge,
          error: dark ? const Color(0xffffa8b7) : const Color(0xffaa2b43),
        );
    OutlineInputBorder border(Color c, [double width = 1]) =>
        OutlineInputBorder(
          borderSide: BorderSide(color: c, width: width),
          borderRadius: BorderRadius.circular(14),
        );
    final common = ButtonStyle(
      minimumSize: const WidgetStatePropertyAll(Size(0, control)),
      shape: const WidgetStatePropertyAll(shape),
      animationDuration: MediaQuery.disableAnimationsOf(context)
          ? Duration.zero
          : const Duration(milliseconds: 140),
      textStyle: const WidgetStatePropertyAll(
        TextStyle(
          fontFamily: 'Plus Jakarta Sans',
          fontWeight: FontWeight.w800,
          fontSize: 15,
        ),
      ),
      side: WidgetStateProperty.resolveWith(
        (s) => s.contains(WidgetState.focused)
            ? BorderSide(color: ink, width: 2)
            : null,
      ),
    );
    return ThemeData(
      colorScheme: colors,
      fontFamily: 'Plus Jakarta Sans',
      scaffoldBackgroundColor: bg,
      filledButtonTheme: FilledButtonThemeData(style: common),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: common.copyWith(
          backgroundColor: WidgetStatePropertyAll(surface),
          side: WidgetStateProperty.resolveWith(
            (s) => s.contains(WidgetState.focused)
                ? BorderSide(color: accent, width: 2)
                : BorderSide(color: edge),
          ),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          minimumSize: const Size(target, target),
          textStyle: const TextStyle(
            fontFamily: 'Plus Jakarta Sans',
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      dialogTheme: DialogThemeData(backgroundColor: surface, shape: shape),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: surface,
        showDragHandle: true,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: surface,
        enabledBorder: border(edge),
        border: border(edge),
        focusedBorder: border(accent, 2),
        errorBorder: border(colors.error),
        focusedErrorBorder: border(colors.error, 2),
        errorMaxLines: 5,
        hintStyle: TextStyle(color: muted, fontSize: 14),
        contentPadding: const EdgeInsets.symmetric(
          vertical: 14,
          horizontal: 12,
        ),
        constraints: const BoxConstraints(minHeight: control),
      ),
    );
  }
}

class V4Feedback extends StatelessWidget {
  const V4Feedback(this.message, {super.key, this.success = false});
  final String message;
  final bool success;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    final color = success
        ? (c.brightness == Brightness.dark
              ? const Color(0xff72ddb4)
              : const Color(0xff14694f))
        : c.error;
    return Semantics(
      liveRegion: true,
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: c.surface,
          borderRadius: BorderRadius.circular(14),
        ),
        child: Row(
          children: [
            Icon(
              success ? Icons.check_circle_outline : Icons.error_outline,
              color: color,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(message, style: TextStyle(color: color)),
            ),
          ],
        ),
      ),
    );
  }
}

class V4Page extends StatelessWidget {
  const V4Page({super.key, required this.child});
  final Widget child;
  @override
  Widget build(BuildContext context) => Scaffold(
    body: SafeArea(
      child: LayoutBuilder(
        builder: (context, size) => SingleChildScrollView(
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.symmetric(horizontal: V4.margin),
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: size.maxHeight),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 420),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 16),
                  child: child,
                ),
              ),
            ),
          ),
        ),
      ),
    ),
  );
}

class V4Progress extends StatelessWidget {
  const V4Progress({super.key});
  @override
  Widget build(BuildContext context) => SizedBox.square(
    dimension: 20,
    child: CircularProgressIndicator(
      strokeWidth: 2,
      value: MediaQuery.disableAnimationsOf(context) ? 0.7 : null,
    ),
  );
}
