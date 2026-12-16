import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/theme/app_theme.dart';
import 'package:unipath/core/widgets/unipath_brand.dart';

void main() {
  test(
    'Theme variants share Material 3 and expose distinct semantic colors',
    () {
      final light = AppTheme.light;
      final dark = AppTheme.dark;
      expect(light.brightness, Brightness.light);
      expect(dark.brightness, Brightness.dark);
      expect(light.useMaterial3, isTrue);
      expect(dark.useMaterial3, isTrue);
      expect(dark.colorScheme.surface, const Color(0xFF211D32));
      expect(dark.colorScheme.onSurface, const Color(0xFFF1EEF8));
      expect(light.scaffoldBackgroundColor, const Color(0xFFF8F7F4));
      expect(light.colorScheme.onSurface, const Color(0xFF241A41));
      expect(light.colorScheme.primary, const Color(0xFF4338CA));
      expect(dark.scaffoldBackgroundColor, const Color(0xFF191625));
      expect(dark.colorScheme.outlineVariant, const Color(0xFF47405F));
      expect(dark.inputDecorationTheme.fillColor, dark.colorScheme.surface);
    },
  );

  testWidgets('Shared brand uses the official local symbol', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.dark,
        home: const Scaffold(body: UniPathBrand()),
      ),
    );
    await tester.pumpAndSettle();
    final image = tester.widget<Image>(find.byType(Image));
    expect(
      (image.image as AssetImage).assetName,
      'assets/branding/unipath-symbol.png',
    );
    expect(image.semanticLabel, 'Logo UniPath');
    expect(tester.takeException(), isNull);
  });
}
