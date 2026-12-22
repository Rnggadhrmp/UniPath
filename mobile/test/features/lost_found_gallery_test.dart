import 'dart:async';
import 'dart:io';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:image_picker/image_picker.dart';
import 'package:unipath/features/lost_found/application/lost_found_providers.dart';
import 'package:unipath/features/lost_found/presentation/lost_found_screens.dart';

class _Picker extends Fake implements ImagePicker {
  _Picker(this.folder);
  final String folder;
  bool denied = true;
  @override
  dynamic noSuchMethod(Invocation call) {
    if (call.memberName == #pickMultiImage) {
      return Future<List<XFile>>.value([
        XFile.fromData(
          File('$folder/bag0.jpg').readAsBytesSync(),
          path: '$folder/bag0.jpg',
          name: 'bag0.jpg',
        ),
        XFile.fromData(
          File('$folder/bag1.jpg').readAsBytesSync(),
          path: '$folder/bag1.jpg',
          name: 'bag1.jpg',
        ),
      ]);
    }
    if (call.memberName == #pickImage) {
      if (denied) throw PlatformException(code: 'camera_access_denied');
      return Future<XFile?>.value(
        XFile.fromData(
          File('$folder/bag2.jpg').readAsBytesSync(),
          path: '$folder/bag2.jpg',
          name: 'bag2.jpg',
        ),
      );
    }
    return super.noSuchMethod(call);
  }
}

void main() {
  testWidgets(
    'Izin kamera, pemilihan ganda, penggantian dan penghapusan foto',
    (t) async {
      t.view.physicalSize = const Size(390, 2800);
      t.view.devicePixelRatio = 1;
      final dir = Directory.systemTemp.createTempSync('item-photo-');
      addTearDown(() => dir.deleteSync(recursive: true));
      for (int i = 0; i < 3; i++) {
        File('${dir.path}/bag$i.jpg').writeAsBytesSync(
          base64Decode(
            '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAGAAYDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwDxyiiiv3E8w//Z',
          ),
        );
      }
      await t.runAsync(() async {
        for (var i = 0; i < 3; i++) {
          final source = ResizeImage(
            FileImage(File('${dir.path}/bag$i.jpg')),
            width: 840,
            height: 840,
            policy: ResizeImagePolicy.fit,
          );
          final stream = source.resolve(ImageConfiguration.empty);
          final ready = Completer<void>();
          final listener = ImageStreamListener(
            (_, _) {
              if (!ready.isCompleted) ready.complete();
            },
            onError: (Object error, StackTrace? trace) =>
                ready.completeError(error),
          );
          stream.addListener(listener);
          await ready.future;
          stream.removeListener(listener);
        }
      });
      final picker = _Picker(dir.path);
      await t.pumpWidget(
        ProviderScope(
          overrides: [
            lostFoundCategoriesProvider.overrideWith(
              (_) async => {'bags': 'Tas'},
            ),
          ],
          child: MaterialApp(home: LostFoundSubmitScreen(picker: picker)),
        ),
      );
      await t.pumpAndSettle();
      Future<void> action(String text) async {
        final finder = find.text(text).first;
        if (find.text(text).evaluate().isEmpty) {
          await t.scrollUntilVisible(
            find.text(text),
            230,
            scrollable: find.byType(Scrollable).first,
          );
        }
        await t.ensureVisible(finder);
        await t.pumpAndSettle();
        await t.tap(finder);
        await t.runAsync(
          () => Future<void>.delayed(const Duration(milliseconds: 120)),
        );
        await t.pumpAndSettle();
      }

      await action('Ambil foto');
      expect(find.textContaining('Periksa izin kamera'), findsOneWidget);
      picker.denied = false;
      await action('Pilih foto');
      expect(find.textContaining('2/3'), findsOneWidget);
      await action('Ganti foto 1');
      expect(find.textContaining('2/3'), findsOneWidget);
      await action('Ambil foto');
      expect(find.textContaining('3/3'), findsOneWidget);
      await action('Hapus');
      expect(find.textContaining('2/3'), findsOneWidget);
    },
  );
}
