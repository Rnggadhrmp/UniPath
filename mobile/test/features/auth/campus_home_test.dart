import 'package:flutter/material.dart';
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
      await tester.binding.setSurfaceSize(const Size(320, 760));
      addTearDown(() => tester.binding.setSurfaceSize(null));
      const account = AuthUser(
        id: 'a',
        role: 'student',
        loginId: 'a',
        name: 'A',
      );
      final session = _Session(signedIn ? account : null);
      var privateReads = 0;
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
              return 0;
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
      final search = find.text('Cari gedung, ruang, atau kegiatan');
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
        await tester.ensureVisible(find.text('Pelaporan Kampus'));
        await tester.tap(find.text('Pelaporan Kampus'));
        expect(session.requestedLogin, isTrue);
        expect(privateReads, 0);
        expect(find.text('Aktivitas Saya'), findsNothing);
      }
      expect(tester.takeException(), isNull);
    });
  }
}
