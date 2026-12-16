import 'package:unipath/features/auth/data/auth_repository.dart';

import 'package:unipath/core/theme/v4.dart';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:unipath/core/theme/display_preferences.dart';
import 'package:unipath/core/network/api_providers.dart';
import 'package:unipath/core/network/api_client.dart';
import 'package:unipath/core/network/binary_api.dart';
import 'package:unipath/core/network/multipart_api.dart';
import 'package:unipath/core/config/api_config.dart';
import 'package:unipath/core/storage/token_storage.dart';
import 'package:unipath/features/auth/data/student_account.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/domain/auth_user.dart';
import 'package:unipath/features/auth/presentation/account_v4.dart';

const student = AuthUser(
  id: 's',
  name: 'Nadia Aruna',
  loginId: 'N01',
  role: 'student',
);

class Session extends AuthController {
  @override
  AuthState build() => const AuthState(user: student);
  void switchTo(AuthUser? user) => state = AuthState(user: user);
}

class Tokens implements TokenStorage {
  String? token = 'first';
  @override
  Future<String?> readToken() async => token;
  @override
  Future<void> deleteToken() async {
    token = null;
  }

  @override
  Future<void> writeToken(String value) async {
    token = value;
  }
}

class SettingsStore extends DisplayStorage {
  DisplayOptions value = systemDisplay;
  @override
  Future<void> save(DisplayOptions options) async {
    value = options;
  }

  @override
  Future<DisplayOptions> load() async => value;
}

class FakeApi extends ApiClient {
  FakeApi()
    : super(config: ApiConfig(baseUrl: 'http://127.0.0.1:18089/api/v1'));
  String? phone;
  bool photo = false;
  int reads = 0;
  @override
  Future<Map<String, dynamic>> request({
    required String method,
    required String path,
    String? bearerToken,
    Map<String, Object?>? body,
  }) async {
    expect(bearerToken, 'first');
    if (method == 'PATCH') {
      expect(path, 'profile/contact');
      phone = body!['phone'] as String?;
    }
    if (method == 'DELETE') {
      expect(path, 'profile/photo');
      expect(body!['confirm'], true);
      photo = false;
    }
    if (method == 'GET') {
      reads++;
      expect(path, 'profile');
    }
    return {
      'success': true,
      'data': {
        'name': student.name,
        'login_id': student.loginId,
        'phone': phone,
        'has_photo': photo,
      },
    };
  }

  @override
  Future<Map<String, dynamic>> sendMultipart(MultipartUpload upload) async {
    expect(upload.path, 'profile/photo');
    expect(upload.bearerToken, 'first');
    expect(upload.contentType, 'image/png');
    photo = true;
    return {'success': true};
  }

  @override
  Future<BinaryApiResponse> getBytes({
    required String path,
    String? bearerToken,
  }) async {
    expect(path, 'profile/photo');
    expect(bearerToken, 'first');
    return BinaryApiResponse(
      bytes: Uint8List.fromList([1, 2]),
      contentType: 'image/jpeg',
    );
  }
}

class FakeAuth implements AuthRepository {
  FakeAuth(this.tokens);
  final Tokens tokens;
  @override
  Future<AuthUser?> restoreSession() async => student;
  @override
  Future<void> clearLocalSession() => tokens.deleteToken();
  @override
  Future<void> logout() => clearLocalSession();
  @override
  Future<AuthUser> login({
    required String loginId,
    required String password,
  }) async {
    await tokens.writeToken('replacement');
    return student;
  }
}

void main() {
  test(
    'Kata sandi baru menutup sesi dan respons lama tidak memutus login baru',
    () async {
      final tokens = Tokens();
      final client = FakeApi();
      final c = ProviderContainer(
        overrides: [
          authRepositoryProvider.overrideWithValue(FakeAuth(tokens)),
          tokenStorageProvider.overrideWithValue(tokens),
          apiClientProvider.overrideWithValue(client),
        ],
      );
      addTearDown(c.dispose);
      addTearDown(client.close);
      final auth = c.read(authControllerProvider.notifier);
      await c.pump();
      c.listen(accountApiProvider(student), (_, _) {});
      await c
          .read(accountApiProvider(student))
          .password('old', 'new-password-test', 'new-password-test');
      expect(tokens.token, isNull);
      expect(c.read(authControllerProvider).passwordChanged, isTrue);
      await auth.signIn(loginId: 'N01', password: 'new-password-test');
      await auth.passwordChanged('first');
      await c.read(sessionEventsProvider).unauthorized('first');
      expect(tokens.token, 'replacement');
      expect(c.read(authControllerProvider).user, student);
    },
  );

  late ProviderContainer scope;
  late FakeApi api;
  late SettingsStore store;
  setUp(() {
    api = FakeApi();
    store = SettingsStore();
    scope = ProviderContainer(
      overrides: [
        authControllerProvider.overrideWith(Session.new),
        tokenStorageProvider.overrideWithValue(Tokens()),
        apiClientProvider.overrideWithValue(api),
        displayStorageProvider.overrideWithValue(store),
      ],
    );
  });
  tearDown(() {
    scope.dispose();
    api.close();
  });
  test(
    'Kontak dan foto privat mengikuti sesi dan tidak dapat dipakai lintas akun',
    () async {
      scope.listen(avatarProvider(student), (_, _) {});
      expect(await scope.read(avatarProvider(student).future), isNull);
      final repo = scope.read(accountApiProvider(student));
      await repo.contact('+620000000');
      expect(api.phone, '+620000000');
      await repo.contact('');
      expect(api.phone, isNull);
      await repo.upload(Uint8List(2), true);
      scope.invalidate(profileProvider(student));
      expect(await scope.read(avatarProvider(student).future), [1, 2]);
      await repo.remove();
      scope.invalidate(profileProvider(student));
      expect(await scope.read(avatarProvider(student).future), isNull);
      (scope.read(authControllerProvider.notifier) as Session).switchTo(null);
      await expectLater(repo.contact('1234567'), throwsA(isA<Exception>()));
      expect(api.phone, isNull);
    },
  );
  test(
    'Preferensi bertahan setelah sesi ditutup dan penyimpanan dibaca ulang',
    () async {
      await scope.read(displayProvider.notifier).update((
        theme: ThemeMode.dark,
        reduced: true,
      ));
      (scope.read(authControllerProvider.notifier) as Session).switchTo(null);
      expect(await store.load(), (theme: ThemeMode.dark, reduced: true));
    },
  );
  for (final brightness in Brightness.values) {
    testWidgets('Pintasan publik akun tamu $brightness', (t) async {
      await (FontLoader(
        'Plus Jakarta Sans',
      )..addFont(rootBundle.load('assets/fonts/jakarta.ttf'))).load();
      t.view.devicePixelRatio = 1;
      addTearDown(t.view.reset);
      for (final size in [
        const Size(390, 844),
        const Size(421, 937),
        const Size(320, 480),
      ]) {
        t.view.physicalSize = size;
        await t.pumpWidget(
          UncontrolledProviderScope(
            container: scope,
            child: MaterialApp(
              builder: (context, child) => Theme(
                data: V4.theme(context, brightness: brightness),
                child: child!,
              ),
              home: MediaQuery(
                data: MediaQueryData(
                  size: size,
                  textScaler: TextScaler.linear(size.width == 320 ? 2 : 1),
                  disableAnimations: true,
                ),
                child: Scaffold(
                  body: AccountOverview(null, key: ValueKey(size)),
                ),
              ),
            ),
          ),
        );
        await t.pumpAndSettle();
        for (final label in [
          'Jelajahi Kampus',
          'Agenda Kampus',
          'Lost & Found',
        ]) {
          final item = find.bySemanticsLabel(label);
          await t.scrollUntilVisible(item, 100);
          await t.pumpAndSettle();
          final rect = t.getRect(item);
          expect(rect.left, greaterThanOrEqualTo(20));
          expect(rect.right, lessThanOrEqualTo(size.width - 20));
          expect(rect.height, greaterThanOrEqualTo(48));
          if (size.width == 390) expect(rect.size, const Size(110, 148));
        }
        expect(t.takeException(), isNull);
      }
    });
  }
  for (final size in [
    const Size(390, 844),
    const Size(421, 937),
    const Size(320, 550),
  ]) {
    testWidgets('Profil mahasiswa, kontak dan mode tamu $size', (t) async {
      t.view.devicePixelRatio = 1;
      t.view.physicalSize = size;
      addTearDown(t.view.reset);
      if (size.width == 320) {
        t.platformDispatcher.textScaleFactorTestValue = 2;
        addTearDown(t.platformDispatcher.clearTextScaleFactorTestValue);
      }
      Widget shell(AuthUser? owner) => UncontrolledProviderScope(
        container: scope,
        child: MaterialApp(home: Scaffold(body: AccountOverview(owner))),
      );
      await t.pumpWidget(shell(student));
      await t.pumpAndSettle();
      expect(find.text('MAHASISWA'), findsOneWidget);
      await t.scrollUntilVisible(find.text('Data pribadi'), 160);
      await t.ensureVisible(find.text('Data pribadi'));
      await t.pumpAndSettle();
      await t.tap(find.text('Data pribadi'));
      await t.pumpAndSettle();
      expect(find.byType(TextField), findsOneWidget);
      await t.enterText(find.byType(TextField), '08123456789');
      await t.ensureVisible(find.text('Simpan nomor'));
      await t.pumpAndSettle();
      await t.tap(find.text('Simpan nomor'));
      await t.pumpAndSettle();
      expect(api.phone, '08123456789');
      await t.pageBack();
      await t.pumpAndSettle();
      (scope.read(authControllerProvider.notifier) as Session).switchTo(null);
      await t.pumpWidget(shell(null));
      await t.pumpAndSettle();
      expect(find.text(student.name), findsNothing);
      await t.scrollUntilVisible(find.text('Masuk'), 120, maxScrolls: 10);
      await t.pumpAndSettle();
      expect(find.text('Masuk').hitTestable(), findsOneWidget);
      expect(t.takeException(), isNull);
    });
  }
}
