import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/auth/presentation/profile_activity.dart';
import 'package:unipath/features/reporting/domain/report_models.dart';
import 'package:unipath/features/reservations/reservation_repository.dart';

class _Auth extends AuthController {
  _Auth(this.account);
  final AuthUser account;

  @override
  AuthState build() => AuthState(user: account);

  void change(AuthUser? account) => state = AuthState(user: account);
}

void main() {
  testWidgets(
    'Aktivitas memuat, mengosongkan hasil, dan menyembunyikan sesi lama',
    (tester) async {
      const first = AuthUser(id: '1', role: 'student', loginId: '1', name: 'A');
      const second = AuthUser(
        id: '2',
        role: 'lecturer',
        loginId: '2',
        name: 'B',
      );
      final auth = _Auth(first);
      final gate = Completer<List<CampusReport>>();
      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            authControllerProvider.overrideWith(() => auth),
            profileReportsProvider(first).overrideWith((ref) => gate.future),
            profileReservationsProvider(first)
                .overrideWith((ref) async => <Reservation>[]),
          ],
          child: const MaterialApp(
            home: Scaffold(body: ProfileActivity(account: first)),
          ),
        ),
      );
      await tester.pump();
      expect(find.byType(LinearProgressIndicator), findsWidgets);
      expect(find.text('Belum ada pengajuan reservasi.'), findsOneWidget);
      gate.complete([
        CampusReport(
          id: 'a',
          title: 'Judul privat A',
          status: 'verified',
          createdAt: DateTime.utc(2026, 12, 1),
        ),
      ]);
      await tester.pumpAndSettle();
      expect(find.text('Judul privat A'), findsOneWidget);
      expect(find.textContaining('Ditinjau'), findsOneWidget);
      auth.change(second);
      await tester.pump();
      expect(find.text('Judul privat A'), findsNothing);
      expect(find.text('Aktivitas Saya'), findsNothing);
      auth.change(null);
      await tester.pump();
      expect(find.text('Judul privat A'), findsNothing);
    },
  );

  test('Masuk ulang dengan ID yang sama tetap membutuhkan sesi baru', () {
    const first = AuthUser(id: '1', role: 'student', loginId: '1', name: 'A');
    final second = AuthUser(
      id: first.id,
      role: first.role,
      loginId: first.loginId,
      name: first.name,
    );
    expect(() => requireProfileSession(second, first), throwsException);
    expect(() => requireProfileSession(null, first), throwsException);
    expect(() => requireProfileSession(first, first), returnsNormally);
  });
}
