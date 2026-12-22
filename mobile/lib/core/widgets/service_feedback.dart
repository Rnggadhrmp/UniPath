import 'package:flutter/material.dart';

enum FeedbackTone { success, error, info }

/// Short confirmations and recoverable actions. Form errors stay inline.
SnackBar serviceFeedback(
  BuildContext context,
  String message,
  FeedbackTone tone,
) {
  final dark = Theme.of(context).brightness == Brightness.dark;
  final (icon, foreground, background) = switch (tone) {
    FeedbackTone.success => (
      Icons.check_circle_outline,
      dark ? const Color(0xff80ddc1) : const Color(0xff116554),
      dark ? const Color(0xff173930) : const Color(0xffe4f5ed),
    ),
    FeedbackTone.error => (
      Icons.error_outline,
      dark ? const Color(0xffffb5b5) : const Color(0xff9c2230),
      dark ? const Color(0xff452930) : const Color(0xfffff1f2),
    ),
    FeedbackTone.info => (
      Icons.info_outline,
      dark ? const Color(0xffc5b7ff) : const Color(0xff3730a3),
      dark ? const Color(0xff352b50) : const Color(0xffedecff),
    ),
  };
  return SnackBar(
    behavior: SnackBarBehavior.floating,
    backgroundColor: background,
    elevation: 0,
    margin: const EdgeInsets.fromLTRB(12, 0, 12, 4),
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
    shape: RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(14),
      side: BorderSide(color: foreground.withValues(alpha: .32)),
    ),
    content: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, color: foreground, size: 20),
        const SizedBox(width: 12),
        Expanded(
          child: Text(
            message,
            style: Theme.of(context).textTheme.bodyMedium?.copyWith(
              color: foreground,
              fontWeight: FontWeight.w600,
              height: 1.45,
            ),
          ),
        ),
      ],
    ),
  );
}
