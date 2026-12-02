import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/lost_found/application/lost_found_providers.dart';
import 'package:unipath/features/lost_found/domain/lost_found_models.dart';
import 'package:unipath/features/lost_found/presentation/lost_found_screens.dart';

void main() {
  testWidgets('guest sees the real empty-state copy and can browse publicly', (
    tester,
  ) async {
    const filter = (page: 1, type: null, category: null, query: null);
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(_GuestController.new),
          lostFoundCategoriesProvider.overrideWith(
            (ref) async => const {'keys': 'Kunci'},
          ),
          lostFoundBrowseProvider(filter).overrideWith(
            (ref) async => const LostFoundPage<LostFoundItem>(
              items: [],
              currentPage: 1,
              lastPage: 1,
              total: 0,
            ),
          ),
        ],
        child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Barang Hilang dan Temuan'), findsOneWidget);
    expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);
    expect(find.text('Laporkan barang'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('guest does not see private item and claim tabs', (tester) async {
    const filter = (page: 1, type: null, category: null, query: null);
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(_GuestController.new),
          lostFoundCategoriesProvider.overrideWith(
            (ref) async => const {'keys': 'Kunci'},
          ),
          lostFoundBrowseProvider(filter).overrideWith(
            (ref) async => const LostFoundPage<LostFoundItem>(
              items: [],
              currentPage: 1,
              lastPage: 1,
              total: 0,
            ),
          ),
        ],
        child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Laporan saya'), findsNothing);
    expect(find.text('Klaim saya'), findsNothing);
  });

  testWidgets('authenticated report form validates without submitting', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(420, 1800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    const filter = (page: 1, type: null, category: null, query: null);
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(_StudentController.new),
          lostFoundCategoriesProvider.overrideWith(
            (ref) async => const {'keys': 'Kunci'},
          ),
          lostFoundBrowseProvider(filter).overrideWith(
            (ref) async => const LostFoundPage<LostFoundItem>(
              items: [],
              currentPage: 1,
              lastPage: 1,
              total: 0,
            ),
          ),
        ],
        child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Laporkan barang'));
    await tester.pumpAndSettle();
    expect(find.byType(LostFoundSubmitScreen), findsOneWidget);
    expect(find.text('Kategori'), findsOneWidget);
    expect(find.text('Kirim untuk ditinjau'), findsOneWidget);
    await tester.tap(find.text('Kirim untuk ditinjau'));
    await tester.pumpAndSettle();

    expect(find.text('Pilih kategori barang.'), findsOneWidget);
    expect(find.text('Nama barang minimal 4 karakter.'), findsOneWidget);
    expect(find.text('Deskripsi minimal 10 karakter.'), findsOneWidget);
    expect(find.text('Lokasi minimal 3 karakter.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}

void _noop() {}

class _GuestController extends AuthController {
  @override
  AuthState build() => const AuthState(isGuest: true);
}

class _StudentController extends AuthController {
  @override
  AuthState build() => const AuthState(
    user: AuthUser(
      id: 'test-student-id',
      role: 'student',
      loginId: 'test-student',
      name: 'Mahasiswa Uji',
    ),
  );
}
