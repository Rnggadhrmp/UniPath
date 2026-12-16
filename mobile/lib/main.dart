import 'features/auth/presentation/intro_v4.dart';
import 'core/theme/display_preferences.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'app.dart';
import 'core/network/api_exception.dart';

import 'package:flutter/services.dart';
import 'package:flutter/foundation.dart';

Duration? apiRetry(int count, Object error) {
  if (error is ApiException && error.statusCode == 401) return null;
  return ProviderContainer.defaultRetry(count, error);
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  LicenseRegistry.addLicense(() async* {
    yield LicenseEntryWithLineBreaks([
      'Plus Jakarta Sans',
    ], await rootBundle.loadString('assets/fonts/jakarta-OFL.txt'));
  });
  final install = IntroStorage().shouldIntroduce();
  final initial = await DisplayStorage().load();
  final first = await install;
  runApp(
    ProviderScope(
      overrides: [
        initialDisplayProvider.overrideWithValue(initial),
        initialIntroProvider.overrideWithValue(first),
      ],
      retry: apiRetry,
      child: const UniPathApp(),
    ),
  );
}
