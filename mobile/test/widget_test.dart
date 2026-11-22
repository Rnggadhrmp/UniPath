import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/core/network/api_exception.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/data/auth_repository.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/auth/presentation/auth_gate.dart';
import 'package:unipath/features/auth/presentation/login_screen.dart';

void main() {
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
    await tester.tap(find.text('Masuk'));
    await tester.pumpAndSettle();

    expect(find.text('Halo, Rani Simulasi'), findsOneWidget);
    expect(find.text('MAHASISWA'), findsOneWidget);
    expect(repository.lastLoginId, 'SIM-S-001');

    await tester.tap(find.byTooltip('Keluar dari akun'));
    await tester.pumpAndSettle();

    expect(find.byType(LoginScreen), findsOneWidget);
    expect(repository.logoutCalls, 1);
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
        'Tidak dapat terhubung ke server. Periksa Laravel dan koneksi USB.',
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

Widget _testApp(_FakeAuthRepository repository) => ProviderScope(
  overrides: [authRepositoryProvider.overrideWithValue(repository)],
  child: const MaterialApp(home: AuthGate()),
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
