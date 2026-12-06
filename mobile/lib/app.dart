import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'core/theme/app_theme.dart';
import 'features/auth/presentation/auth_gate.dart';
import 'features/auth/application/auth_controller.dart';

class UniPathApp extends ConsumerWidget {
  const UniPathApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final usesLegacyContent = ref.watch(
      authControllerProvider.select(
        (state) =>
            !state.isCheckingSession &&
            !state.sessionCheckFailed &&
            (state.user != null || state.isGuest),
      ),
    );
    return MaterialApp(
      title: 'UniPath',
      debugShowCheckedModeBanner: false,
      locale: const Locale('id', 'ID'),
      supportedLocales: const [Locale('id', 'ID')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: AppTheme.light,
      darkTheme: AppTheme.dark,
      themeMode: ThemeMode.system,
      // Legacy screens and their routes still render fixed light surfaces.
      builder: (context, child) {
        final theme = usesLegacyContent ? AppTheme.light : Theme.of(context);
        final dark = theme.brightness == Brightness.dark;
        return AnnotatedRegion<SystemUiOverlayStyle>(
          value: (dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark)
              .copyWith(
                systemNavigationBarColor: theme.scaffoldBackgroundColor,
              ),
          child: usesLegacyContent ? Theme(data: theme, child: child!) : child!,
        );
      },
      home: const AuthGate(),
    );
  }
}
