import 'package:unipath/core/widgets/unipath_brand.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:unipath/features/auth/application/auth_controller.dart';
import 'package:unipath/features/auth/application/auth_state.dart';
import 'package:unipath/features/auth/presentation/intro_v4.dart';
import 'package:unipath/features/auth/presentation/auth_gate.dart';
import 'package:unipath/features/auth/presentation/login_screen.dart';

class Session extends AuthController {
  @override
  AuthState build() => const AuthState();
  void set(AuthState next) => state = next;
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  const channel = MethodChannel('id.ac.unp.unipath/install');
  final messenger =
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger;
  setUp(() {
    FlutterSecureStorage.setMockInitialValues({});
    messenger.setMockMethodCallHandler(channel, (call) async => true);
  });
  tearDown(() => messenger.setMockMethodCallHandler(channel, null));
  test(
    'Pembaruan dan kegagalan pembacaan instalasi tidak memaksa pengenalan',
    () async {
      final store = IntroStorage();
      expect(await store.shouldIntroduce(), isTrue);
      messenger.setMockMethodCallHandler(channel, (call) async => false);
      expect(await store.shouldIntroduce(), isFalse);
      messenger.setMockMethodCallHandler(channel, null);
      expect(await store.shouldIntroduce(), isFalse);
    },
  );
  for (final skip in [true, false]) {
    testWidgets('Pengenalan pertama, simpan dan buka ulang · lewati $skip', (
      t,
    ) async {
      final store = IntroStorage();
      Future<void> start() async {
        final first = await store.shouldIntroduce();
        await t.pumpWidget(
          ProviderScope(
            key: UniqueKey(),
            overrides: [
              initialIntroProvider.overrideWithValue(first),
              authControllerProvider.overrideWith(Session.new),
            ],
            child: const MaterialApp(home: AuthGate()),
          ),
        );
        await t.pumpAndSettle();
      }

      await start();
      expect(find.text('Lewati'), findsOneWidget);
      if (!skip) {
        await t.fling(find.byType(PageView), const Offset(-500, 0), 1200);
        await t.pumpAndSettle();
        expect(find.byTooltip('Kembali'), findsOneWidget);
        await t.tap(find.byTooltip('Kembali'));
        await t.pumpAndSettle();
        for (int i = 0; i < 2; i++) {
          await t.tap(find.text('Lanjut'));
          await t.pumpAndSettle();
        }
      }
      await t.tap(find.text(skip ? 'Lewati' : 'Mulai sekarang'));
      await t.pumpAndSettle();
      expect(find.byType(LoginScreen), findsOneWidget);
      expect(await store.shouldIntroduce(), isFalse);
      await start();
      expect(find.byType(LoginScreen), findsOneWidget);
    });
  }
  for (final size in [
    const Size(320, 480),
    const Size(390, 844),
    const Size(421, 937),
  ]) {
    testWidgets('Onboarding responsif $size', (t) async {
      t.view.devicePixelRatio = 1;
      t.view.physicalSize = size;
      addTearDown(t.view.resetPhysicalSize);
      addTearDown(t.view.resetDevicePixelRatio);
      await t.pumpWidget(
        MaterialApp(
          home: MediaQuery(
            data: MediaQueryData(
              size: size,
              padding: const EdgeInsets.only(top: 26, bottom: 22),
              disableAnimations: true,
              platformBrightness: Brightness.dark,
              textScaler: TextScaler.linear(size.width == 320 ? 2 : 1),
            ),
            child: OnboardingV4(onDone: () async {}),
          ),
        ),
      );
      await t.pumpAndSettle();
      for (int i = 0; i < 2; i++) {
        await t.tap(find.text('Lanjut'));
        await t.pumpAndSettle();
      }
      expect(find.text('Mulai sekarang').hitTestable(), findsOneWidget);
      expect(t.takeException(), isNull);
    });
  }
  testWidgets('Gagal memulihkan sesi tetap menampilkan jalur pemulihan', (
    t,
  ) async {
    final session = Session();
    await t.pumpWidget(
      ProviderScope(
        overrides: [
          authControllerProvider.overrideWith(() => session),
          initialIntroProvider.overrideWithValue(true),
        ],
        child: const MaterialApp(home: AuthGate()),
      ),
    );
    session.set(const AuthState.checking());
    await t.pump();
    expect(find.byType(StartupIntro), findsOneWidget);
    session.set(const AuthState(sessionCheckFailed: true));
    await t.pumpAndSettle();
    expect(find.byType(StartupIntro), findsNothing);
    expect(find.byType(OnboardingV4), findsNothing);
  });
  testWidgets('Logo menunggu rute, kemudian judul muncul tanpa mengulang', (
    t,
  ) async {
    await t.pumpWidget(const MaterialApp(home: StartupIntro()));
    double opacity(Finder target) => t
        .widget<Opacity>(
          find.ancestor(of: target, matching: find.byType(Opacity)).first,
        )
        .opacity;
    final mark = find.byType(UniPathMark);
    final title = find.text('UniPath');
    expect(opacity(mark), 0);
    await t.pump(const Duration(milliseconds: 260));
    expect(opacity(mark), 0);
    await t.pump(const Duration(milliseconds: 130));
    expect(opacity(mark), closeTo(.5, .001));
    expect(opacity(title), 0);
    await t.pump(const Duration(milliseconds: 130));
    expect(opacity(mark), 1);
    expect(opacity(title), 0);
    await t.pump(const Duration(milliseconds: 260));
    expect(opacity(title), 1);
    expect(opacity(mark), 1);
  });
  for (final reduced in [false, true]) {
    testWidgets('Pembuka berhenti tanpa mengulang, kurangi gerakan $reduced', (
      t,
    ) async {
      await t.pumpWidget(
        MaterialApp(
          home: MediaQuery(
            data: MediaQueryData(disableAnimations: reduced),
            child: const StartupIntro(),
          ),
        ),
      );
      if (!reduced) expect(find.text('Memeriksa sesi...'), findsNothing);
      await t.pump(const Duration(milliseconds: 1001));
      expect(find.text('Memeriksa sesi...'), findsOneWidget);
      await t.pumpAndSettle();
      expect(t.binding.hasScheduledFrame, isFalse);
    });
  }
}
