import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

typedef DisplayOptions = ({ThemeMode theme, bool reduced});
const systemDisplay = (theme: ThemeMode.system, reduced: false);

class DisplayStorage {
  static const key = 'unipath_display_v4';
  final _storage = const FlutterSecureStorage();
  Future<DisplayOptions> load() async {
    try {
      final values = (await _storage.read(key: key))?.split('/');
      if (values == null || values.length != 2) return systemDisplay;
      return (
        theme: ThemeMode.values.byName(values.first),
        reduced: values.last == 'true',
      );
    } catch (_) {
      return systemDisplay;
    }
  }

  Future<void> save(DisplayOptions options) => _storage.write(
    key: key,
    value: '${options.theme.name}/${options.reduced}',
  );
}

final displayStorageProvider = Provider((_) => DisplayStorage());
final initialDisplayProvider = Provider((_) => systemDisplay);
final displayProvider = NotifierProvider<DisplayController, DisplayOptions>(
  DisplayController.new,
);

class DisplayController extends Notifier<DisplayOptions> {
  @override
  DisplayOptions build() => ref.watch(initialDisplayProvider);
  Future<void> update(DisplayOptions value) async {
    await ref.read(displayStorageProvider).save(value);
    if (ref.mounted) state = value;
  }
}
