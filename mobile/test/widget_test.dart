import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:flutter/services.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/app.dart';
import 'package:unipath/core/widgets/campus_route_pattern.dart';
import 'package:unipath/core/widgets/unipath_bottom_pill.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/data/auth_repository.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/auth/presentation/auth_gate.dart';
import 'package:unipath/features/auth/presentation/login_screen.dart';
import 'package:unipath/features/auth/presentation/profile_activity.dart';
import 'package:unipath/features/navigation/application/navigation_providers.dart';
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/features/notifications/notification_repository.dart';
import 'package:unipath/features/reporting/domain/report_models.dart';
import 'package:unipath/features/reservations/reservation_repository.dart';

void main() {
  testWidgets(
    'Protected 401 while Account is active removes private tabs immediately',
    (tester) async {
      final repository = _FakeAuthRepository()
        ..restoredUser = const AuthUser(
          id: '3',
          role: 'student',
          loginId: 'g2',
          name: 'Mahasiswa QA',
        );
      await tester.pumpWidget(
        _testApp(repository, standard: true, storage: _HomeToken()),
      );
      await tester.pumpAndSettle();
      final events = ProviderScope.containerOf(
        tester.element(find.byType(UniPathBottomPill)),
        listen: false,
      ).read(sessionEventsProvider);
      await tester.tap(find.text('Akun'));
      await tester.pumpAndSettle();
      expect(find.text('MAHASISWA'), findsOneWidget);
      await Future.wait([
        events.unauthorized('old'),
        events.unauthorized('old'),
      ]);
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 150));
      expect(
        find.text('Sesi Anda telah berakhir. Silakan masuk kembali.'),
        findsOneWidget,
      );
      expect(find.byType(UniPathBottomPill, skipOffstage: false), findsNothing);
      expect(find.text('Mahasiswa QA', skipOffstage: false), findsNothing);
      await tester.ensureVisible(find.text('Masuk kembali'));
      await tester.tap(find.text('Masuk kembali'));
      await tester.pumpAndSettle();
      expect(find.byType(LoginScreen), findsOneWidget);
    },
  );

  for (final role in ['student', 'lecturer']) {
    for (final bright in Brightness.values) {
      testWidgets(
        'Home V4 $role $bright retains tabs and displays real event data',
        (tester) async {
          final student = role == 'student';
          tester.view.devicePixelRatio = 1;
          tester.view.physicalSize = student
              ? const Size(390, 844)
              : const Size(421, 937);
          tester.view.padding = const FakeViewPadding(top: 24, bottom: 20);
          tester.platformDispatcher.platformBrightnessTestValue = bright;
          tester.platformDispatcher.textScaleFactorTestValue = student ? 1 : 2;
          addTearDown(tester.view.reset);
          addTearDown(
            tester.platformDispatcher.clearPlatformBrightnessTestValue,
          );
          addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
          final repository = _FakeAuthRepository()
            ..restoredUser = AuthUser(
              id: '2',
              role: role,
              loginId: 'demo',
              name: 'Nabila Azzahra Dengan Nama Panjang',
              program: 'Informatika',
            );
          final title = List.filled(5, 'Diskusi kampus').join(' ');
          final start = DateTime.utc(2026, 12, 17, 20);
          var reads = 0;
          await tester.pumpWidget(
            _testApp(
              repository,
              standard: true,
              unread: () {
                reads++;
                return 8;
              },
              events: [
                CampusEvent(
                  id: 'a',
                  title: title,
                  category: 'Seminar',
                  organizer: 'Tim',
                  startsAt: start,
                  endsAt: start.add(const Duration(hours: 1)),
                  startsAtWib: '',
                  endsAtWib: '',
                  location: 'A01',
                  posterUrl: null,
                  informationUrl: null,
                ),
              ],
            ),
          );
          await tester.pumpAndSettle();
          expect(find.text('8'), findsOneWidget);
          expect(find.text('NA'), findsOneWidget);
          expect(
            find.text(student ? 'Informatika' : 'Dosen \u00b7 Informatika'),
            findsOneWidget,
          );
          final pill = find.byType(UniPathBottomPill);
          await tester.tap(
            find.descendant(of: pill, matching: find.text('Akun')),
          );
          await tester.pumpAndSettle();
          expect(tester.widget<UniPathBottomPill>(pill).selectedIndex, 4);
          expect(find.text(student ? 'MAHASISWA' : 'DOSEN'), findsOneWidget);
          await tester.tap(
            find.descendant(of: pill, matching: find.text('Beranda')),
          );
          await tester.pumpAndSettle();
          expect(reads, 1);
          await tester.scrollUntilVisible(find.text(title), 160);
          expect(find.text('18'), findsOneWidget);
          expect(find.text('DES'), findsOneWidget);
          expect(tester.takeException(), isNull);
        },
      );
    }
  }
  testWidgets(
    'Guest system back from Assistant selects Home without a second route',
    (tester) async {
      await tester.pumpWidget(_testApp(_FakeAuthRepository(), standard: true));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Jelajahi sebagai tamu'));
      await tester.pumpAndSettle();
      expect(find.byTooltip('Buka notifikasi'), findsNothing);
      await tester.tap(find.text('Asisten AI'));
      await tester.pumpAndSettle();
      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();
      expect(find.text('Jelajahi FT UNP'), findsOneWidget);
      expect(
        tester
            .widget<UniPathBottomPill>(find.byType(UniPathBottomPill))
            .selectedIndex,
        0,
      );
    },
  );

  for (final size in [
    const Size(390, 844),
    const Size(421, 937),
    const Size(320, 560),
  ]) {
    testWidgets('V4 recovery hands off to web with insets at $size', (
      tester,
    ) async {
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = size;
      tester.view.viewInsets = const FakeViewPadding(bottom: 240);
      addTearDown(tester.view.reset);
      const channel = MethodChannel('id.ac.unp.unipath/external_links');
      final messenger = tester.binding.defaultBinaryMessenger;
      MethodCall? call;
      messenger.setMockMethodCallHandler(channel, (value) async {
        call = value;
        return null;
      });
      addTearDown(() => messenger.setMockMethodCallHandler(channel, null));
      await tester.pumpWidget(_testApp(_FakeAuthRepository(), standard: true));
      await tester.pumpAndSettle();
      final link = find.textContaining('Lupa kata sandi');
      await tester.ensureVisible(link);
      await tester.pumpAndSettle();
      await tester.tap(link);
      await tester.pumpAndSettle();
      expect(call?.method, 'openUrl');
      expect(call?.arguments, endsWith('/lupa-kata-sandi'));
      expect(tester.takeException(), isNull);
    });
  }

  for (final width in [320.0, 360.0, 390.0, 412.0, 768.0]) {
    for (final scale in [1.0, 1.5, 2.0]) {
      testWidgets('Beranda dark accommodates $width dp at text scale $scale', (
        tester,
      ) async {
        tester.view.physicalSize = Size(width, 720);
        tester.view.devicePixelRatio = 1;
        tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
        tester.platformDispatcher.textScaleFactorTestValue = scale;
        addTearDown(tester.view.resetPhysicalSize);
        addTearDown(tester.view.resetDevicePixelRatio);
        addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
        addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
        final repository = _FakeAuthRepository()
          ..restoredUser = const AuthUser(
            id: '1',
            role: 'student',
            loginId: 'SIM-LONG',
            name: 'Mahasiswa Simulasi Dengan Nama Panjang Untuk Pengujian',
          );
        await tester.pumpWidget(_testApp(repository, standard: true));
        await tester.pumpAndSettle();
        final primary = find.widgetWithText(FilledButton, 'Pindai QR');
        await tester.scrollUntilVisible(primary, 160);
        expect(primary, findsOneWidget);
        expect(Theme.of(tester.element(primary)).brightness, Brightness.dark);
        final button = find.widgetWithText(FilledButton, 'Pindai QR');
        expect(tester.getSize(button).height, greaterThanOrEqualTo(48));
        await tester.scrollUntilVisible(
          find.text('Belum ada kegiatan mendatang yang dipublikasikan.'),
          180,
        );
        expect(
          find.text('Belum ada kegiatan mendatang yang dipublikasikan.'),
          findsOneWidget,
        );
        expect(tester.takeException(), isNull);
      });
    }
  }

  testWidgets('guest is redirected to sign in from each protected Home link', (
    tester,
  ) async {
    await tester.pumpWidget(_testApp(_FakeAuthRepository(), standard: true));
    await tester.pumpAndSettle();
    for (final label in ['Cari Ruang', 'Reservasi', 'Lapor Fasilitas']) {
      final guest = find.text('Jelajahi sebagai tamu');
      await tester.ensureVisible(guest);
      await tester.tap(guest);
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(find.text(label), 180);
      await Scrollable.ensureVisible(
        tester.element(find.text(label)),
        alignment: .5,
      );
      await tester.pumpAndSettle();
      expect(find.text(label).hitTestable(), findsOneWidget);
      await tester.tap(find.text(label));
      await tester.pumpAndSettle();
      expect(find.byType(LoginScreen), findsOneWidget);
    }
  });

  testWidgets(
    'standard login and shell follow system dark with legacy isolation',
    (tester) async {
      tester.view.physicalSize = const Size(320, 520);
      tester.view.devicePixelRatio = 1;
      tester.platformDispatcher.platformBrightnessTestValue = Brightness.dark;
      tester.platformDispatcher.textScaleFactorTestValue = 2;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      addTearDown(tester.platformDispatcher.clearPlatformBrightnessTestValue);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);

      await tester.pumpWidget(_testApp(_FakeAuthRepository(), standard: true));
      await tester.pumpAndSettle();
      expect(
        Theme.of(tester.element(find.byType(LoginScreen))).brightness,
        Brightness.dark,
      );
      expect(find.text('Masuk ke UniPath'), findsOneWidget);
      await tester.ensureVisible(find.text('Masuk'));
      await tester.tap(find.text('Masuk'));
      await tester.pumpAndSettle();
      expect(find.text('Login ID wajib diisi.'), findsOneWidget);
      await tester.ensureVisible(find.text('Jelajahi sebagai tamu'));
      // Exercise the legacy dashboard at its existing supported text scale.
      tester.platformDispatcher.textScaleFactorTestValue = 1;
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Jelajahi sebagai tamu'));
      await tester.tap(find.text('Jelajahi sebagai tamu'));
      await tester.pumpAndSettle();
      final shell = find.byType(UniPathBottomPill);
      expect(Theme.of(tester.element(shell)).brightness, Brightness.light);
      final exploreTab = find.descendant(
        of: shell,
        matching: find.text('Jelajah'),
      );
      expect(Theme.of(tester.element(exploreTab)).brightness, Brightness.dark);
      expect(
        tester
            .getSize(
              find
                  .ancestor(of: exploreTab, matching: find.byType(InkWell))
                  .first,
            )
            .height,
        greaterThanOrEqualTo(48),
      );
      await tester.tap(exploreTab);
      await tester.pumpAndSettle();
      final scaffold = tester.widget<Scaffold>(
        find.byKey(const ValueKey('unipath-home-shell')),
      );
      expect(scaffold.backgroundColor, const Color(0xff191625));
    },
  );

  testWidgets('shell labels fit in 320 dp at double text scale', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 520);
    tester.view.devicePixelRatio = 1;
    tester.platformDispatcher.textScaleFactorTestValue = 2;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    int? selected;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          bottomNavigationBar: UniPathBottomPill(
            labels: const [
              'Beranda',
              'Jelajah',
              'Asisten AI',
              'Agenda',
              'Akun',
            ],
            icons: const [
              Icons.home,
              Icons.explore,
              Icons.auto_awesome,
              Icons.event,
              Icons.person,
            ],
            selectedIndex: 0,
            onSelected: (index) => selected = index,
          ),
        ),
      ),
    );
    await tester.tap(find.text('Akun'));
    expect(selected, 4);
    expect(tester.takeException(), isNull);
  });

  testWidgets('campus background is decorative and does not block controls', (
    tester,
  ) async {
    var tapped = false;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: SizedBox(
            width: 240,
            height: 120,
            child: Stack(
              children: [
                const Positioned.fill(
                  child: CampusRoutePattern(style: CampusPatternStyle.route),
                ),
                Center(
                  child: IconButton(
                    tooltip: 'Kontrol uji',
                    onPressed: () => tapped = true,
                    icon: const Icon(Icons.place_outlined),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.byTooltip('Kontrol uji'));

    expect(tapped, isTrue);
    expect(tester.takeException(), isNull);
  });

  testWidgets('small phone dashboard remains scrollable and role-aware', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(320, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final repository = _FakeAuthRepository();
    await tester.pumpWidget(_testApp(repository));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField).at(0), 'SIM-S-001');
    await tester.enterText(
      find.byType(TextFormField).at(1),
      'fake-test-password',
    );
    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();

    expect(repository.lastLoginId, 'SIM-S-001');
    expect(find.text('Halo, Rani Simulasi'), findsOneWidget);
    expect(find.text('Jelajah'), findsOneWidget);
    expect(find.byType(UniPathBottomPill), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('guest shell opens the assistant with an explicit login action', (
    tester,
  ) async {
    await tester.pumpWidget(_testApp(_FakeAuthRepository()));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.text('Jelajahi sebagai tamu'));
    await tester.tap(find.text('Jelajahi sebagai tamu'));
    await tester.pumpAndSettle();

    expect(find.text('Beranda'), findsOneWidget);
    expect(find.text('Jelajah'), findsOneWidget);
    expect(find.byType(UniPathBottomPill), findsOneWidget);
    expect(
      find.descendant(
        of: find.byType(UniPathBottomPill),
        matching: find.text('Akun'),
      ),
      findsNothing,
    );
    final pill = find.byType(UniPathBottomPill);
    expect(
      find.descendant(of: pill, matching: find.text('Masuk')),
      findsOneWidget,
    );
    await tester.tap(
      find.descendant(of: pill, matching: find.text('Asisten AI')),
    );
    await tester.pumpAndSettle();
    expect(
      find.text('Masuk untuk menggunakan Asisten Kampus.'),
      findsOneWidget,
    );
    expect(tester.widget<UniPathBottomPill>(pill).selectedIndex, 2);
    await tester.tap(find.byTooltip('Kembali ke Beranda'));
    await tester.pumpAndSettle();
    expect(tester.widget<UniPathBottomPill>(pill).selectedIndex, 0);
    await tester.tap(
      find.descendant(of: pill, matching: find.text('Asisten AI')),
    );
    await tester.pumpAndSettle();
    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(tester.widget<UniPathBottomPill>(pill).selectedIndex, 0);
    expect(tester.takeException(), isNull);
  });

  testWidgets('login opens role-aware home and logout returns to login', (
    tester,
  ) async {
    final repository = _FakeAuthRepository();
    await tester.pumpWidget(_testApp(repository));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    await tester.enterText(find.byType(TextFormField).at(0), 'SIM-S-001');
    await tester.enterText(
      find.byType(TextFormField).at(1),
      'fake-test-password',
    );
    await tester.ensureVisible(find.text('Masuk'));
    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();

    expect(repository.lastLoginId, 'SIM-S-001');
    expect(find.text('Halo, Rani Simulasi'), findsOneWidget);
    expect(find.text('Jelajah'), findsOneWidget);
    await tester.tap(find.text('Akun'));
    await tester.pumpAndSettle();
    expect(find.text('MAHASISWA'), findsOneWidget);

    await tester.scrollUntilVisible(find.byTooltip('Keluar dari akun'), 180);
    await tester.tap(find.byTooltip('Keluar dari akun'));
    await tester.pumpAndSettle();
    expect(repository.logoutCalls, 0);
    await tester.tap(find.text('Keluar'));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(repository.logoutCalls, 1);
  });

  testWidgets('authenticated profile uses API identity and keeps logout', (
    tester,
  ) async {
    final repository = _FakeAuthRepository();
    await tester.pumpWidget(_testApp(repository));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField).at(0), 'SIM-S-001');
    await tester.enterText(
      find.byType(TextFormField).at(1),
      'fake-test-password',
    );
    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Akun'));
    await tester.pumpAndSettle();

    expect(find.text('Rani Simulasi'), findsOneWidget);
    expect(find.text('MAHASISWA'), findsOneWidget);
    expect(find.text('SIM-S-001'), findsOneWidget);
    await tester.scrollUntilVisible(find.byTooltip('Keluar dari akun'), 180);
    expect(find.byTooltip('Keluar dari akun'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets('login displays a friendly connection error', (tester) async {
    final repository = _FakeAuthRepository()
      ..loginError = const ApiException(failure: ApiFailure.connection);
    await tester.pumpWidget(_testApp(repository));
    await tester.pumpAndSettle();

    await tester.enterText(find.byType(TextFormField).at(0), 'SIM-L-01');
    await tester.enterText(
      find.byType(TextFormField).at(1),
      'fake-test-password',
    );
    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();

    expect(
      find.text(
        'Periksa koneksi internet Anda, lalu coba lagi. Jika masih gagal, coba beberapa saat lagi.',
      ),
      findsOneWidget,
    );
  });

  testWidgets(
    'empty fields show inline validation and password can be revealed',
    (tester) async {
      await tester.pumpWidget(_testApp(_FakeAuthRepository()));
      await tester.pumpAndSettle();

      final passwordInput = find.descendant(
        of: find.byType(TextFormField).at(1),
        matching: find.byType(EditableText),
      );
      expect(tester.widget<EditableText>(passwordInput).obscureText, isTrue);
      await tester.tap(find.byTooltip('Tampilkan password'));
      await tester.pump();
      expect(tester.widget<EditableText>(passwordInput).obscureText, isFalse);

      await tester.tap(find.text('Masuk'));
      await tester.pumpAndSettle();
      expect(find.text('Login ID wajib diisi.'), findsOneWidget);
      expect(find.text('Password wajib diisi.'), findsOneWidget);
    },
  );
}

Widget _testApp(
  _FakeAuthRepository repository, {
  bool standard = false,
  TokenStorage? storage,
  int Function()? unread,
  List<CampusEvent> events = const [],
}) => ProviderScope(
  overrides: [
    if (storage != null) tokenStorageProvider.overrideWithValue(storage),
    authRepositoryProvider.overrideWithValue(repository),
    campusEventsProvider.overrideWith(
      (ref, filter) async => CampusEventPage(
        items: events,
        currentPage: 1,
        lastPage: 1,
        publishedTotal: events.length,
      ),
    ),
    navigationBuildingsProvider.overrideWith((_) async => []),
    unreadNotificationsProvider.overrideWith(
      (ref) async => unread?.call() ?? 0,
    ),
    profileReportsProvider.overrideWith(
      (ref, account) async => <CampusReport>[],
    ),
    profileReservationsProvider.overrideWith(
      (ref, account) async => <Reservation>[],
    ),
  ],
  child: standard ? const UniPathApp() : const MaterialApp(home: AuthGate()),
);

class _FakeAuthRepository implements AuthRepository {
  AuthUser? restoredUser;
  Object? loginError;
  String? lastLoginId;
  int logoutCalls = 0;

  @override
  Future<AuthUser?> restoreSession() async => restoredUser;

  @override
  Future<AuthUser> login({
    required String loginId,
    required String password,
  }) async {
    lastLoginId = loginId;
    if (loginError != null) throw loginError!;
    return const AuthUser(
      id: '1',
      role: 'student',
      loginId: 'SIM-S-001',
      name: 'Rani Simulasi',
      program: 'Informatika',
      className: 'IF-A',
    );
  }

  @override
  Future<void> logout() async {
    logoutCalls++;
  }

  @override
  Future<void> clearLocalSession() async {}
}

class _HomeToken implements TokenStorage {
  @override
  Future<String?> readToken() async => 'old';
  @override
  Future<void> writeToken(String token) async {}
  @override
  Future<void> deleteToken() async {}
}
