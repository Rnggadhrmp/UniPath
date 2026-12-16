import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/auth/presentation/home_screen.dart';
import 'package:unipath/features/auth/presentation/profile_activity.dart';
import 'package:unipath/features/events/application/event_providers.dart';
import 'package:unipath/features/events/domain/event_models.dart';
import 'package:unipath/features/notifications/notification_repository.dart';
import 'package:unipath/features/reporting/domain/report_models.dart';
import 'package:unipath/features/reservations/reservation_repository.dart';

class _Session extends AuthController {
  _Session(this.account);
  final AuthUser? account;
  bool requestedLogin = false;

  @override
  AuthState build() => AuthState(user: account, isGuest: account == null);

  @override
  Future<void> continueToLogin() async {
    requestedLogin = true;
  }
}

void main() {
  for (final signedIn in [false, true]) {
    testWidgets('Beranda sempit dengan sesi aktif: $signedIn', (tester) async {
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = const Size(320, 760);
      addTearDown(tester.view.reset);
      const account = AuthUser(
        id: 'a',
        role: 'student',
        loginId: 'a',
        name: 'A',
      );
      final session = _Session(signedIn ? account : null);
      var privateReads = 0;
      var unreadCount = 0;
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            authControllerProvider.overrideWith(() => session),
            campusEventsProvider.overrideWith(
              (ref, arg) async => const CampusEventPage(
                items: [],
                currentPage: 1,
                lastPage: 1,
                publishedTotal: 0,
              ),
            ),
            unreadNotificationsProvider.overrideWith((ref) async {
              privateReads++;
              return unreadCount;
            }),
            profileReportsProvider(account).overrideWith((ref) async {
              privateReads++;
              return <CampusReport>[];
            }),
            profileReservationsProvider(account).overrideWith((ref) async {
              privateReads++;
              return <Reservation>[];
            }),
          ],
          child: MaterialApp(
            builder: (context, child) => MediaQuery(
              data: MediaQuery.of(context)
                  .copyWith(textScaler: const TextScaler.linear(1.5)),
              child: child!,
            ),
            home: HomeScreen(user: session.account),
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(
        find.byTooltip('Buka notifikasi'),
        signedIn ? findsOneWidget : findsNothing,
      );
      if (signedIn) {
        final container = ProviderScope.containerOf(
          tester.element(find.byType(HomeScreen)),
          listen: false,
        );
        for (final count in [99, 100, 0]) {
          unreadCount = count;
          container.invalidate(unreadNotificationsProvider);
          await tester.pumpAndSettle();
          expect(find.text('99+'), count > 99 ? findsOneWidget : findsNothing);
          if (count == 99) expect(find.text('99'), findsOneWidget);
        }
      }
      final search = find.text('Cari gedung, ruang, atau kegiatan');
      await tester.scrollUntilVisible(search, 160);
      await Scrollable.ensureVisible(tester.element(search), alignment: .5);
      await tester.pumpAndSettle();
      await tester.tap(search);
      await tester.pumpAndSettle();
      expect(find.text('Pencarian Kampus'), findsOneWidget);
      tester.state<NavigatorState>(find.byType(Navigator)).pop();
      await tester.pumpAndSettle();
      await tester.scrollUntilVisible(
        find.text('Belum ada kegiatan mendatang yang dipublikasikan.'),
        200,
      );
      expect(
        find.text('Belum ada kegiatan mendatang yang dipublikasikan.'),
        findsOneWidget,
      );

      if (signedIn) {
        await tester.scrollUntilVisible(find.text('Aktivitas Saya'), 200);
        await tester.pumpAndSettle();
        expect(find.text('Belum ada laporan kampus.'), findsOneWidget);
        expect(privateReads, greaterThanOrEqualTo(3));
      } else {
        await tester.scrollUntilVisible(find.text('Lapor Fasilitas'), -160);
        await Scrollable.ensureVisible(
          tester.element(find.text('Lapor Fasilitas')),
          alignment: .5,
        );
        await tester.pumpAndSettle();
        await tester.tap(find.text('Lapor Fasilitas'));
        expect(session.requestedLogin, isTrue);
        expect(privateReads, 0);
        expect(find.text('Aktivitas Saya'), findsNothing);
      }
      expect(tester.takeException(), isNull);
    });
  }

  for (final role in ['student', 'lecturer']) {
    for (final brightness in Brightness.values) {
      testWidgets(
        'Profil $role memilih ikon status bar yang kontras pada ${brightness.name}',
        (tester) async {
          tester.view.devicePixelRatio = 1;
          tester.view.physicalSize = const Size(320, 760);
          tester.platformDispatcher.platformBrightnessTestValue = brightness;
          tester.platformDispatcher.textScaleFactorTestValue = 2;
          addTearDown(tester.view.reset);
          addTearDown(
            tester.platformDispatcher.clearPlatformBrightnessTestValue,
          );
          addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
          final account = AuthUser(
            id: 'fixture',
            role: role,
            loginId: 'SIM-UJI-1',
            name: 'Nama Akun yang Panjang untuk Simulasi',
          );
          await tester.pumpWidget(
            ProviderScope(
              overrides: [
                authControllerProvider.overrideWith(() => _Session(account)),
                unreadNotificationsProvider.overrideWith((_) async => 0),
                campusEventsProvider.overrideWith(
                  (_, _) async => const CampusEventPage(
                    items: [],
                    currentPage: 1,
                    lastPage: 1,
                    publishedTotal: 0,
                  ),
                ),
                profileReportsProvider(account)
                    .overrideWith((_) async => <CampusReport>[]),
                profileReservationsProvider(account)
                    .overrideWith((_) async => <Reservation>[]),
              ],
              child: MaterialApp(home: HomeScreen(user: account)),
            ),
          );
          await tester.pumpAndSettle();
          await tester.tap(find.text('Akun'));
          await tester.pumpAndSettle();
          final name = find.text(account.name);
          expect(tester.widget<Text>(name).maxLines, isNull);
          expect(Theme.of(tester.element(name)).brightness, brightness);
          final isStudent = role == 'student';
          expect(find.text(isStudent ? 'MAHASISWA' : 'DOSEN'), findsOneWidget);
          final layer = tester.binding.renderViews.single.debugLayer!;
          final style = layer.find<SystemUiOverlayStyle>(const Offset(160, 1));
          expect(
            style?.statusBarIconBrightness,
            brightness == Brightness.dark ? Brightness.light : Brightness.dark,
          );
          await tester.scrollUntilVisible(
            find.text(isStudent ? 'NIM' : 'NIP'),
            160,
          );
          expect(find.text(isStudent ? 'NIP' : 'NIM'), findsNothing);
          expect(find.text('Program studi'), findsNothing);
          expect(tester.takeException(), isNull);
        },
      );
    }
  }
}
