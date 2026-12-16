import 'dart:async';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart' show RenderParagraph;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/lost_found/application/lost_found_providers.dart';
import 'package:unipath/features/lost_found/data/lost_found_repository.dart';
import 'package:unipath/features/lost_found/domain/lost_found_models.dart';
import 'package:unipath/features/lost_found/presentation/lost_found_screens.dart';

void main() {
  testWidgets(
    'Detail publik mewarisi kontras gelap tanpa foto privat atau klaim barang hilang',
    (tester) async {
      tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
      addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      const item = LostFoundItem(
        id: 'g2',
        type: 'lost',
        typeLabel: 'Barang hilang',
        category: 'bags',
        categoryLabel: 'Tas',
        title: 'Ransel ungu',
        location: 'A08',
        incidentDate: null,
        createdAt: null,
        description: 'Kantong depan',
        photoUrl: '/private',
      );
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            publicLostFoundItemProvider('g2').overrideWith((_) async => item),
          ],
          child: const MaterialApp(home: LostFoundItemDetailScreen(item: item)),
        ),
      );
      await tester.pumpAndSettle();
      for (final label in ['Ransel ungu', 'Kantong depan']) {
        final text = tester.renderObject<RenderParagraph>(find.text(label));
        expect(text.text.style!.color!.computeLuminance(), greaterThan(.55));
      }
      expect(find.byType(Image), findsNothing);
      expect(find.text('Ajukan klaim'), findsNothing);
    },
  );

  testWidgets(
    'Klaim pribadi dibuka dari riwayat tanpa mengambil bukti yang tidak ada',
    (tester) async {
      const claim = LostFoundClaim(
        id: 'c1',
        status: 'pending',
        statusLabel: 'Menunggu tinjauan',
        createdAt: null,
        evidenceDescription: 'Bukti privat untuk pemeriksaan',
      );
      var requests = 0;
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            authControllerProvider.overrideWith(_StudentController.new),
            lostFoundCategoriesProvider.overrideWith(
              (_) async => {'keys': 'Kunci'},
            ),
            lostFoundBrowseProvider.overrideWith(
              (ref, f) async => const LostFoundPage(
                items: [],
                currentPage: 1,
                lastPage: 1,
                total: 0,
              ),
            ),
            myLostFoundClaimsProvider.overrideWith(
              (ref, page) async => const LostFoundPage(
                items: [claim],
                currentPage: 1,
                lastPage: 1,
                total: 1,
              ),
            ),
            myLostFoundClaimProvider.overrideWith((ref, id) async {
              expect(id, 'c1');
              return claim;
            }),
            myLostFoundClaimEvidenceProvider.overrideWith((ref, id) async {
              requests++;
              throw StateError('private');
            }),
          ],
          child: MaterialApp(home: LostFoundScreen(requireLogin: () {})),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('Klaim saya'));
      await tester.pumpAndSettle();
      expect(find.text(claim.evidenceDescription!), findsNothing);
      await tester.tap(find.text('Menunggu tinjauan'));
      await tester.pumpAndSettle();
      expect(find.text(claim.evidenceDescription!), findsOneWidget);
      expect(find.text('Riwayat keputusan'), findsOneWidget);
      expect(requests, 0);
    },
  );

  testWidgets('claim form displays the duplicate error from errors.item', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(420, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    const duplicate =
        'Anda sudah memiliki klaim yang menunggu tinjauan untuk barang ini.';
    final repository = _ClaimRepository();
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(_StudentController.new),
          lostFoundRepositoryProvider.overrideWithValue(repository),
        ],
        child: const MaterialApp(
          home: LostFoundClaimScreen(
            item: LostFoundItem(
              id: '11111111-1111-4111-8111-111111111111',
              type: 'found',
              typeLabel: 'Barang temuan',
              category: 'keys',
              categoryLabel: 'Kunci',
              title: 'Kunci sintetis',
              location: 'Lobi',
              incidentDate: null,
              createdAt: null,
            ),
          ),
        ),
      ),
    );
    final submit = find.text('Kirim klaim untuk ditinjau');
    await tester.enterText(
      find.byType(TextFormField),
      'Gantungan kunci sintetis.',
    );
    await tester.ensureVisible(submit);
    await tester.tap(submit);
    await tester.pumpAndSettle();

    expect(find.text(duplicate), findsOneWidget);
    expect(find.text('Data permintaan tidak valid.'), findsNothing);
    expect(find.text('diagnostik internal sintetis'), findsNothing);
    expect(repository.submissions, 1);
  });

  testWidgets('guest sees the real empty-state copy and can browse publicly', (
    tester,
  ) async {
    const filter = (page: 1, type: null, category: null, query: null);
    var loginRequested = false;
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
        child: MaterialApp(
          home: LostFoundScreen(requireLogin: () => loginRequested = true),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Barang Hilang dan Temuan'), findsOneWidget);
    expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);
    expect(find.text('Laporkan barang'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.tap(find.text('Laporkan barang'));
    expect(loginRequested, isTrue);
    expect(find.byType(LostFoundSubmitScreen), findsNothing);
  });

  testWidgets('pull-to-refresh refetches an empty list with active filters', (
    tester,
  ) async {
    final requests = <LostFoundBrowseFilter>[];
    tester.view.physicalSize = const Size(800, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(_GuestController.new),
          lostFoundCategoriesProvider.overrideWith(
            (ref) async => const {'keys': 'Kunci'},
          ),
          lostFoundBrowseProvider.overrideWith((ref, filter) async {
            requests.add(filter);
            return const LostFoundPage<LostFoundItem>(
              items: [],
              currentPage: 1,
              lastPage: 1,
              total: 0,
            );
          }),
        ],
        child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
      ),
    );
    await tester.pumpAndSettle();
    expect(requests, hasLength(1));
    expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);
    expect(tester.takeException(), isNull);

    await tester.ensureVisible(find.text('Barang temuan'));
    await tester.tap(find.text('Barang temuan'));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('Kategori'));
    await tester.tap(find.text('Kategori'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Kunci'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'kunci');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();
    tester.testTextInput.hide();
    await tester.pumpAndSettle();

    expect(requests.last.type, 'found');
    expect(requests.last.category, 'keys');
    expect(requests.last.query, 'kunci');
    final beforeRefresh = requests.length;

    await tester.drag(find.byType(ListView).last, const Offset(0, 320));
    await tester.pumpAndSettle();

    expect(requests, hasLength(beforeRefresh + 1));
    expect(requests.last.type, 'found');
    expect(requests.last.category, 'keys');
    expect(requests.last.query, 'kunci');
    expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);

    await tester.drag(find.byType(ListView).last, const Offset(0, 320));
    await tester.pumpAndSettle();
    expect(requests, hasLength(beforeRefresh + 2));
    await tester.ensureVisible(find.text('Kunci'));
    await tester.tap(find.text('Kunci'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Semua kategori'));
    await tester.pumpAndSettle();
    expect(requests.last.category, isNull);
    expect(requests.last.query, 'kunci');
    expect(requests.last.type, 'found');
    expect(find.byType(RefreshProgressIndicator), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('public API errors use safe Indonesian messages', (tester) async {
    final cases = <({int status, String? message, String expected})>[
      (status: 401, message: null, expected: 'Sesi berakhir.'),
      (status: 403, message: null, expected: 'tidak memiliki akses'),
      (status: 404, message: null, expected: 'sudah tidak tersedia'),
      (
        status: 422,
        message: 'Data pencarian tidak valid.',
        expected: 'Data pencarian tidak valid.',
      ),
      (
        status: 500,
        message: 'secret server detail',
        expected: 'Informasi belum dapat dimuat.',
      ),
    ];
    for (final scenario in cases) {
      await tester.pumpWidget(
        ProviderScope(
          key: ValueKey(scenario.status),
          overrides: [
            authControllerProvider.overrideWith(_GuestController.new),
            lostFoundCategoriesProvider.overrideWith(
              (ref) async => const {'keys': 'Kunci'},
            ),
            lostFoundBrowseProvider.overrideWith((ref, filter) async {
              throw ApiException.fromStatus(
                scenario.status,
                'SERVER_ERROR',
                message: scenario.message,
              );
            }),
          ],
          child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.textContaining(scenario.expected), findsOneWidget);
      expect(find.textContaining('secret server detail'), findsNothing);
      expect(tester.takeException(), isNull);
    }
  });

  testWidgets('empty public listing fits a compact Android viewport', (
    tester,
  ) async {
    const filter = (page: 1, type: null, category: null, query: null);
    tester.view.physicalSize = const Size(320, 720);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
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
    expect(find.text('Cari barang'), findsOneWidget);
    expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'loading and refresh retry transition to correct error/empty states',
    (tester) async {
      final initialRequest = Completer<LostFoundPage<LostFoundItem>>();
      var requests = 0;
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            authControllerProvider.overrideWith(_GuestController.new),
            lostFoundCategoriesProvider.overrideWith(
              (ref) async => const {'keys': 'Kunci'},
            ),
            lostFoundBrowseProvider.overrideWith((ref, filter) {
              requests++;
              if (requests == 1) {
                return initialRequest.future;
              }
              return Future.value(
                const LostFoundPage<LostFoundItem>(
                  items: [],
                  currentPage: 1,
                  lastPage: 1,
                  total: 0,
                ),
              );
            }),
          ],
          child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
        ),
      );
      await tester.pump();
      expect(find.byType(CircularProgressIndicator), findsOneWidget);
      initialRequest.completeError(
        const ApiException(failure: ApiFailure.connection),
      );
      await tester.pumpAndSettle();
      expect(find.textContaining('Tidak dapat terhubung.'), findsOneWidget);
      await tester.tap(find.text('Coba lagi'));
      await tester.pump();
      expect(requests, 2);

      await tester.pumpAndSettle();
      expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);
      expect(find.textContaining('Tidak dapat terhubung.'), findsNothing);
      expect(tester.takeException(), isNull);
    },
  );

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

  testWidgets('personal list disappears when the session expires', (
    tester,
  ) async {
    late _MutableAuthController auth;
    const filter = (page: 1, type: null, category: null, query: null);
    const privatePage = LostFoundPage<LostFoundItem>(
      items: [
        LostFoundItem(
          id: '11111111-1111-4111-8111-111111111111',
          type: 'lost',
          typeLabel: 'Barang hilang',
          category: 'keys',
          categoryLabel: 'Kunci',
          title: 'Item privat akun',
          location: 'Lokasi privat',
          incidentDate: null,
          createdAt: null,
        ),
      ],
      currentPage: 1,
      lastPage: 1,
      total: 1,
    );
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(
            () => auth = _MutableAuthController(),
          ),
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
          myLostFoundItemsProvider(1).overrideWith((ref) async => privatePage),
        ],
        child: const MaterialApp(home: LostFoundScreen(requireLogin: _noop)),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Laporan saya'));
    await tester.pumpAndSettle();
    expect(find.text('Item privat akun'), findsOneWidget);

    auth.expireSession();
    await tester.pumpAndSettle();

    expect(find.text('Laporan saya'), findsNothing);
    expect(find.text('Klaim saya'), findsNothing);
    expect(find.text('Item privat akun'), findsNothing);
    expect(find.text('Belum ada barang yang dipublikasikan'), findsOneWidget);
    expect(tester.takeException(), isNull);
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

class _ClaimRepository implements LostFoundRepository {
  int submissions = 0;

  @override
  Future<LostFoundClaim> submitClaim({
    required String itemId,
    required String evidenceDescription,
    Uint8List? photo,
    String? fileName,
    String? contentType,
  }) async {
    submissions++;
    throw ApiException.fromStatus(
      422,
      'VALIDATION_FAILED',
      message: 'Data permintaan tidak valid.',
      errors: const {
        'internal': 'diagnostik internal sintetis',
        'item': 'Anda sudah memiliki klaim yang menunggu tinjauan untuk barang ini.',
      },
    );
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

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

class _MutableAuthController extends AuthController {
  @override
  AuthState build() => const AuthState(
    user: AuthUser(
      id: 'test-student-id',
      role: 'student',
      loginId: 'test-student',
      name: 'Mahasiswa Uji',
    ),
  );

  void expireSession() => state = const AuthState(isGuest: true);
}
