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
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/features/notifications/notification_repository.dart';
import 'package:unipath/features/reporting/domain/report_models.dart';
import 'package:unipath/features/reservations/reservation_repository.dart';

void main() {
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
        final primary = find.text('Cari Kelas Kosong');
        expect(primary, findsOneWidget);
        expect(Theme.of(tester.element(primary)).brightness, Brightness.dark);
        final button = find.widgetWithText(FilledButton, 'Cari Kelas Kosong');
        expect(tester.getSize(button).height, greaterThanOrEqualTo(48));
        await tester.scrollUntilVisible(find.text('Aktivitas Saya'), 240);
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
    for (final label in [
      'Cari Kelas Kosong',
      'Reservasi Ruangan',
      'Pelaporan Kampus',
    ]) {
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
      expect(find.text('YOUR CAMPUS JOURNEY'), findsOneWidget);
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
            labels: const ['Beranda', 'Jelajah', 'Profil'],
            icons: const [Icons.home, Icons.explore, Icons.person],
            selectedIndex: 0,
            onSelected: (index) => selected = index,
          ),
        ),
      ),
    );
    await tester.tap(find.text('Profil'));
    expect(selected, 2);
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

  testWidgets('guest dashboard exposes only working home and explore tabs', (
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
    expect(find.text('Profil'), findsNothing);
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
    await tester.tap(find.text('Profil'));
    await tester.pumpAndSettle();
    expect(find.text('MAHASISWA'), findsOneWidget);

    await tester.tap(find.byTooltip('Keluar dari akun'));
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
    await tester.tap(find.text('Profil'));
    await tester.pumpAndSettle();

    expect(find.text('Rani Simulasi'), findsOneWidget);
    expect(find.text('MAHASISWA'), findsOneWidget);
    expect(find.text('SIM-S-001'), findsOneWidget);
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

Widget _testApp(_FakeAuthRepository repository, {bool standard = false}) =>
    ProviderScope(
      overrides: [
        authRepositoryProvider.overrideWithValue(repository),
        campusEventsProvider.overrideWith(
          (ref, filter) async => const CampusEventPage(
            items: [],
            currentPage: 1,
            lastPage: 1,
            publishedTotal: 0,
          ),
        ),
        unreadNotificationsProvider.overrideWith((ref) async => 0),
        profileReportsProvider.overrideWith(
          (ref, account) async => <CampusReport>[],
        ),
        profileReservationsProvider.overrideWith(
          (ref, account) async => <Reservation>[],
        ),
      ],
      child: standard
          ? const UniPathApp()
          : const MaterialApp(home: AuthGate()),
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
