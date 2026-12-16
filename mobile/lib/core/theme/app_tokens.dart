import 'package:flutter/material.dart';

abstract final class AppColors {
  static const brandDeep = Color(0xFF3730A3);
  static const brandPrimary = Color(0xFF4F46E5);
  static const brandSoft = Color(0xFFA5B4FC);
  static const brandTint = Color(0xFFEEF2FF);
  static const canvas = Color(0xFFF8FAFC);
  static const surface = Color(0xFFFFFFFF);
  static const subtle = Color(0xFFF1F5F9);
  static const textPrimary = Color(0xFF0F172A);
  static const textSecondary = Color(0xFF475569);
  static const textMuted = Color(0xFF64748B);
  static const border = Color(0xFFCBD5E1);
  static const success = Color(0xFF15803D);
  static const warning = Color(0xFFB45309);
  static const error = Color(0xFFB91C1C);
  static const info = Color(0xFF0369A1);
  static Color warningFor(Brightness brightness) =>
      brightness == Brightness.dark ? const Color(0xFFFFD29B) : warning;
  static Color successFor(Brightness brightness) =>
      brightness == Brightness.dark ? const Color(0xFF9DDFBA) : success;
  static Color infoFor(Brightness brightness) =>
      brightness == Brightness.dark ? const Color(0xFFAAD8FF) : info;
  static const route = brandPrimary;
  static const routeStart = brandDeep;
  static const routeDestination = Color(0xFF0F766E);
}

abstract final class AppSpacing {
  static const double x1 = 4;
  static const double x2 = 8;
  static const double x3 = 12;
  static const double x4 = 16;
  static const double x5 = 20;
  static const double x6 = 24;
  static const double x8 = 32;
  static const double x10 = 40;
}

abstract final class AppRadius {
  static const double control = 12;
  static const double card = 16;
  static const double sheet = 16;
  static const double badge = 8;
}

abstract final class AppSizes {
  static const double icon = 24;
  static const double touchTarget = 48;
}

abstract final class AppElevation {
  static const double l0 = 0, l1 = 1, l2 = 3, l3 = 6;
}
