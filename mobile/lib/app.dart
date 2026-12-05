import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'core/theme/app_theme.dart';
import 'features/auth/presentation/auth_gate.dart';
import 'features/auth/application/auth_controller.dart';

class UniPathApp extends ConsumerWidget {
  const UniPathApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final restoring = ref.watch(
      authControllerProvider.select(
        (state) => state.isCheckingSession || state.sessionCheckFailed,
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
      builder: (context, child) =>
          restoring ? child! : Theme(data: AppTheme.light, child: child!),
      home: const AuthGate(),
    );
  }
}
