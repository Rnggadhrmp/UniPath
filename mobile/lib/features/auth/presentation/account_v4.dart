import 'intro_v4.dart';

import 'dart:convert';
import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/display_preferences.dart';
import '../../../core/theme/v4.dart';
import '../../../core/widgets/care_v4.dart';
import '../../events/presentation/event_screens.dart';
import '../../lost_found/presentation/lost_found_screens.dart';
import '../../navigation/presentation/navigation_discovery_screen.dart';
import '../../reporting/presentation/reporting_screens.dart';
import '../../reservations/reservation_screens.dart';
import '../application/auth_controller.dart';
import '../data/student_account.dart';
import '../domain/auth_user.dart';
import '../../../core/widgets/service_feedback.dart';
import 'auth_messages.dart';

String _failure(Object e) {
  if (e is ApiException) {
    if (e.errors.isNotEmpty) return e.errors.values.first;
    if (e.statusCode == 429) {
      return 'Terlalu banyak percobaan. Coba lagi dalam satu menit.';
    }
    if (e.statusCode == 403) return 'Akun ini tidak memiliki akses.';
    if (e.statusCode == 404) return 'Layanan belum tersedia.';
  }
  return 'Tidak dapat memuat atau menyimpan data. Periksa koneksi lalu coba lagi.';
}

class AccountAvatar extends ConsumerWidget {
  const AccountAvatar(this.user, {this.size = 56, super.key});
  final AuthUser user;
  final double size;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final initials = user.name
        .trim()
        .split(RegExp(r'\s+'))
        .where((x) => x.isNotEmpty)
        .take(2)
        .map((x) => x.characters.first)
        .join()
        .toUpperCase();
    final bytes = user.isStudent
        ? ref.watch(avatarProvider(user)).asData?.value
        : null;
    final fallback = ColoredBox(
      color: const Color(0xffe2dfff),
      child: Padding(
        padding: EdgeInsets.all(size * .16),
        child: FittedBox(
          fit: BoxFit.scaleDown,
          child: Text(
            initials.isEmpty ? 'U' : initials,
            style: TextStyle(
              fontSize: size * .36,
              fontWeight: FontWeight.w800,
              color: const Color(0xff372d72),
            ),
          ),
        ),
      ),
    );
    return ExcludeSemantics(
      child: ClipOval(
        child: SizedBox.square(
          dimension: size,
          child: bytes == null ? fallback : _PrivateImage(bytes, fallback),
        ),
      ),
    );
  }
}

// Remove decoded private images when no longer displayed, including on logout.
class _PrivateImage extends StatefulWidget {
  const _PrivateImage(this.bytes, this.fallback);
  final Uint8List bytes;
  final Widget fallback;
  @override
  State<_PrivateImage> createState() => _PrivateImageState();
}

class _PrivateImageState extends State<_PrivateImage> {
  ResizeImage _bounded(Uint8List bytes) => ResizeImage(
    MemoryImage(bytes),
    width: 512,
    height: 512,
    policy: ResizeImagePolicy.fit,
  );
  @override
  void didUpdateWidget(_PrivateImage old) {
    super.didUpdateWidget(old);
    if (old.bytes != widget.bytes) _bounded(old.bytes).evict();
  }

  @override
  void dispose() {
    _bounded(widget.bytes).evict();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Image(
    image: _bounded(widget.bytes),
    fit: BoxFit.cover,
    errorBuilder: (_, _, _) => widget.fallback,
  );
}

Future<bool> _confirm(
  BuildContext context,
  String title,
  String note,
  String action,
) async =>
    await showDialog<bool>(
      context: context,
      builder: (ctx) => Theme(
        data: V4.theme(
          context,
          brightness: MediaQuery.platformBrightnessOf(context),
        ),
        child: Builder(
          builder: (ctx) => AlertDialog(
            scrollable: true,
            title: Text(title),
            content: Text(note),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(ctx, false),
                child: const Text('Batal'),
              ),
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: Theme.of(ctx).colorScheme.error,
                  foregroundColor: Theme.of(ctx).colorScheme.onError,
                ),
                onPressed: () => Navigator.pop(ctx, true),
                child: Text(action),
              ),
            ],
          ),
        ),
      ),
    ) ??
    false;

class _GuestServices extends StatelessWidget {
  const _GuestServices(this.open);
  final ValueChanged<Widget> open;

  // Geometri asli Figma 2165:6351 dan 2165:6773, viewBox 84 x 44.
  static const services = [
    (
      'Jelajahi Kampus',
      'M2 40H82M6 36H78M10 35V18H74V36M7 18L42 3L77 18ZM17 22V34M25 22V34M59 22V34M67 22V34M36 36V24H48V36M42 24V36M39 13H45',
      NavigationDiscoveryScreen(),
    ),
    (
      'Agenda Kampus',
      'M3 40H81M13 40V13Q13 8 18 8H66Q71 8 71 13V40M13 18H71M25 3V12M59 3V12M22 25H28M34 25H40M46 25H52M58 25H63M22 32H28M34 32H40M46 32H52',
      CampusEventsScreen(),
    ),
    (
      'Lost & Found',
      'M4 40H80M19 40V20Q19 15 24 15H60Q65 15 65 20V40M33 15V10Q33 5 38 5H46Q51 5 51 10V15M19 22L42 30L65 22M40 27H44V33H40Z',
      LostFoundScreen(),
    ),
  ];

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final reduced = MediaQuery.disableAnimationsOf(context);
    final accent = dark ? const Color(0xffc2b6ff) : const Color(0xff4338ca);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 20),
      child: LayoutBuilder(
        builder: (context, constraints) {
          final stacked =
              constraints.maxWidth < 280 ||
              MediaQuery.textScalerOf(context).scale(15) > 17;
          Widget tile(int index) {
            final (label, path, page) = services[index];
            final art = ExcludeSemantics(
              child: SvgPicture.string(
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 84 44"><path d="$path" stroke="#000" stroke-width="1.55" stroke-linejoin="round" fill="none"/></svg>',
                width: stacked ? 60 : 84,
                height: 44,
                colorFilter: ColorFilter.mode(accent, BlendMode.srcIn),
              ),
            );
            final title = Text(
              stacked
                  ? label
                  : label
                        .replaceFirst(' Kampus', '\nKampus')
                        .replaceFirst('& ', '&\n'),
              textAlign: stacked ? TextAlign.start : TextAlign.center,
              style: TextStyle(
                fontSize: 15,
                height: 1.4,
                fontWeight: FontWeight.w700,
                color: dark ? const Color(0xfff5f1ff) : const Color(0xff261d42),
              ),
            );
            return Semantics(
              button: true,
              label: label,
              excludeSemantics: true,
              onTap: () => open(page),
              child: TextButton(
                onPressed: () => open(page),
                style: TextButton.styleFrom(
                  foregroundColor: accent,
                  backgroundColor: dark
                      ? const Color(0xff242038)
                      : const Color(0xfff0eff6),
                  side: BorderSide(
                    color: dark
                        ? const Color(0xff3d3652)
                        : const Color(0xffe3e0ed),
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  padding: stacked
                      ? const EdgeInsets.all(16)
                      : const EdgeInsets.symmetric(horizontal: 4, vertical: 12),
                  minimumSize: Size(0, stacked ? 76 : 148),
                  splashFactory: NoSplash.splashFactory,
                  animationDuration: reduced
                      ? Duration.zero
                      : const Duration(milliseconds: 120),
                ),
                child: stacked
                    ? Row(
                        children: [
                          art,
                          const SizedBox(width: 16),
                          Expanded(child: title),
                        ],
                      )
                    : Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          art,
                          const SizedBox(height: 19),
                          title,
                          const SizedBox(height: 4),
                        ],
                      ),
              ),
            );
          }

          if (stacked) {
            return Column(spacing: 10, children: List.generate(3, tile));
          }
          return Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 386),
              child: IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  spacing: 10,
                  children: [
                    for (int i = 0; i < 3; i++) Expanded(child: tile(i)),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}

class AccountOverview extends ConsumerWidget {
  const AccountOverview(this.user, {super.key});
  final AuthUser? user;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final owner = user;
    final auth = ref.watch(authControllerProvider);
    final c = Theme.of(context).colorScheme;
    final narrow =
        MediaQuery.textScalerOf(context).scale(16) > 21 ||
        MediaQuery.sizeOf(context).width < 360;
    void open(Widget page) =>
        Navigator.push(context, MaterialPageRoute<void>(builder: (_) => page));
    Widget heading(String title) => Padding(
      padding: const EdgeInsets.only(top: 24, bottom: 6),
      child: Text(
        title,
        style: TextStyle(
          fontSize: 12,
          color: c.onSurfaceVariant,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
    Widget row(
      IconData icon,
      String title, {
      String? value,
      VoidCallback? tap,
      bool danger = false,
    }) {
      final color = danger ? c.error : c.onSurface;
      return DecoratedBox(
        decoration: BoxDecoration(
          border: Border(bottom: BorderSide(color: c.outlineVariant)),
        ),
        child: InkWell(
          onTap: tap,
          child: Container(
            constraints: const BoxConstraints(minHeight: 52),
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Row(
              children: [
                Icon(icon, size: 21, color: danger ? color : c.primary),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    title,
                    style: TextStyle(
                      color: color,
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                if (value != null) ...[
                  const SizedBox(width: 8),
                  Flexible(
                    child: Text(
                      value,
                      textAlign: TextAlign.end,
                      style: TextStyle(color: c.onSurfaceVariant),
                    ),
                  ),
                ],
                if (tap != null)
                  Icon(Icons.chevron_right_rounded, color: c.onSurfaceVariant),
              ],
            ),
          ),
        ),
      );
    }

    final list = ListView(
      key: ObjectKey(owner),
      padding: const EdgeInsets.fromLTRB(20, 18, 20, 32),
      children: [
        Text(
          owner == null ? 'Akun' : 'Akun saya',
          style: TextStyle(
            color: c.onSurface,
            fontSize: 24,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 24),
        if (owner == null) ...[
          const CareBanner(
            'identity',
            'UniPath',
            'Jelajahi UniPath',
            'Masuk untuk mengakses layanan pribadi kampus.',
          ),
          FilledButton.icon(
            onPressed: ref
                .read(authControllerProvider.notifier)
                .continueToLogin,
            icon: const Icon(Icons.lock_outline),
            label: const Text('Masuk'),
          ),
          heading('AKSES TANPA AKUN'),
          _GuestServices(open),
        ] else ...[
          Container(
            padding: const EdgeInsets.fromLTRB(20, 20, 16, 12),
            decoration: BoxDecoration(
              color: const Color(0xff302457),
              borderRadius: BorderRadius.circular(22),
              boxShadow: const [
                BoxShadow(
                  color: Color(0x21302457),
                  blurRadius: 16,
                  offset: Offset(0, 6),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    AccountAvatar(owner, size: narrow ? 42 : 56),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            owner.isStudent ? 'MAHASISWA' : 'DOSEN',
                            style: const TextStyle(
                              color: Color(0xffd2c8ff),
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            owner.name,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const Divider(height: 28, color: Color(0xff595078)),
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            owner.isStudent ? 'NIM' : 'NIP',
                            style: const TextStyle(
                              color: Color(0xffcdc4f6),
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          Text(
                            owner.loginId,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (!narrow) const CareArt('identity', size: 106),
                  ],
                ),
              ],
            ),
          ),
          if ((owner.program ?? '').trim().isNotEmpty ||
              (owner.className ?? '').trim().isNotEmpty)
            heading('INFORMASI AKADEMIK'),
          if ((owner.program ?? '').trim().isNotEmpty)
            row(
              Icons.menu_book_outlined,
              'Program studi',
              value: owner.program,
            ),
          if ((owner.className ?? '').trim().isNotEmpty)
            row(Icons.groups_outlined, 'Kelas', value: owner.className),
          heading('AKTIVITAS SAYA'),
          row(
            Icons.event_outlined,
            'Reservasi saya',
            tap: () => open(const ReservationsScreen()),
          ),
          row(
            Icons.assignment_outlined,
            'Laporan saya',
            tap: () => open(const MyReportsScreen()),
          ),
          row(
            Icons.search,
            'Laporan dan klaim Lost & Found',
            tap: () => open(const LostFoundScreen()),
          ),
          if (owner.isStudent) ...[
            heading('KELOLA AKUN'),
            for (final page in _Page.values)
              row(
                page.icon,
                page.title,
                tap: () => open(_AccountEditor(owner, page)),
              ),
          ],
        ],
        row(
          Icons.brightness_6_outlined,
          'Tampilan aplikasi',
          tap: () => open(const DisplaySettings()),
        ),
        if (owner != null) ...[
          if (auth.error != null) V4Feedback(authErrorMessage(auth.error)),
          if (auth.isSigningOut)
            const LinearProgressIndicator()
          else
            Tooltip(
              message: 'Keluar dari akun',
              child: row(
                Icons.logout,
                'Keluar dari akun',
                danger: true,
                tap: () async {
                  if (await _confirm(
                        context,
                        'Keluar dari akun?',
                        'Anda masih bisa menjelajahi layanan publik sebagai tamu.',
                        'Keluar',
                      ) &&
                      context.mounted &&
                      identical(ref.read(authControllerProvider).user, owner)) {
                    await ref.read(authControllerProvider.notifier).signOut();
                  }
                },
              ),
            ),
        ],
      ],
    );
    return Theme(
      data: V4.theme(context),
      child: SafeArea(
        bottom: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 620),
            child: owner?.isStudent == true
                ? RefreshIndicator(
                    onRefresh: () async {
                      try {
                        await ref
                            .refresh(profileProvider(owner!).future)
                            .then<void>((_) {});
                      } catch (e) {
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            serviceFeedback(
                              context,
                              _failure(e),
                              FeedbackTone.error,
                            ),
                          );
                        }
                      }
                    },
                    child: list,
                  )
                : list,
          ),
        ),
      ),
    );
  }
}

class DisplaySettings extends ConsumerStatefulWidget {
  const DisplaySettings({super.key});
  @override
  ConsumerState<DisplaySettings> createState() => _DisplaySettingsState();
}

class _DisplaySettingsState extends ConsumerState<DisplaySettings> {
  bool busy = false, failed = false;
  Future<void> save(DisplayOptions value) async {
    if (busy) return;
    setState(() {
      busy = true;
      failed = false;
    });
    try {
      await ref.read(displayProvider.notifier).update(value);
    } catch (_) {
      failed = true;
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final options = ref.watch(displayProvider);
    return CarePage(
      title: 'Tampilan aplikasi',
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const CareBanner(
            'identity',
            'Pengaturan perangkat',
            'Tema aplikasi',
            'Pilihan ini tetap berlaku setelah keluar dari akun.',
          ),
          for (final mode in ThemeMode.values)
            ListTile(
              contentPadding: EdgeInsets.zero,
              selected: mode == options.theme,
              leading: Icon(switch (mode) {
                ThemeMode.system => Icons.brightness_auto,
                ThemeMode.light => Icons.light_mode_outlined,
                ThemeMode.dark => Icons.dark_mode_outlined,
              }),
              title: Text(switch (mode) {
                ThemeMode.system => 'Ikuti perangkat',
                ThemeMode.light => 'Terang',
                ThemeMode.dark => 'Gelap',
              }),
              trailing: mode == options.theme ? const Icon(Icons.check) : null,
              onTap: busy
                  ? null
                  : () => save((theme: mode, reduced: options.reduced)),
            ),
          const Divider(),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Kurangi gerakan'),
            subtitle: const Text(
              'Setelan aksesibilitas Android tetap berlaku.',
            ),
            value: options.reduced,
            onChanged: busy
                ? null
                : (v) => save((theme: options.theme, reduced: v)),
          ),
          ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.explore_outlined),
            title: const Text('Lihat pengenalan aplikasi'),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute<void>(
                builder: (ctx) => OnboardingV4(
                  onDone: () async {
                    Navigator.pop(ctx);
                  },
                ),
              ),
            ),
          ),
          if (failed)
            const V4Feedback('Pengaturan belum tersimpan. Coba lagi.'),
        ],
      ),
    );
  }
}

enum _Page {
  contact('Data pribadi', Icons.person_outline),
  photo('Foto profil', Icons.photo_camera_outlined),
  password('Ubah kata sandi', Icons.lock_outline);

  const _Page(this.title, this.icon);
  final String title;
  final IconData icon;
}

class _AccountEditor extends ConsumerStatefulWidget {
  const _AccountEditor(this.user, this.page);
  final AuthUser user;
  final _Page page;
  @override
  ConsumerState<_AccountEditor> createState() => _AccountEditorState();
}

class _AccountEditorState extends ConsumerState<_AccountEditor> {
  final phone = TextEditingController();
  final passwords = List.generate(3, (_) => TextEditingController());
  final hidden = [true, true, true];
  bool initialized = false, busy = false, success = false, png = false;
  Uint8List? preview;
  String? message;
  @override
  void dispose() {
    for (final field in [phone, ...passwords]) {
      field.dispose();
    }
    super.dispose();
  }

  void feedback(String text, {bool ok = false}) {
    if (mounted) {
      setState(() {
        success = ok;
        message = text;
      });
    }
  }

  Future<void> run(Future<void> Function(StudentAccountApi) action) async {
    if (busy) return;
    FocusScope.of(context).unfocus();
    setState(() {
      busy = true;
      message = null;
    });
    try {
      await action(ref.read(accountApiProvider(widget.user)));
    } catch (e) {
      feedback(_failure(e));
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<void> choose() async {
    final image = await ImagePicker().pickImage(
      source: ImageSource.gallery,
      requestFullMetadata: false,
    );
    if (image == null || !mounted) return;
    if (await image.length() > 2097152) {
      feedback('Ukuran foto maksimal 2 MB.');
      return;
    }
    final bytes = await image.readAsBytes();
    final isPng =
        bytes.length >= 8 &&
        bytes[0] == 137 &&
        bytes[1] == 80 &&
        bytes[2] == 78 &&
        bytes[3] == 71;
    if (!isPng &&
        (bytes.length < 3 ||
            bytes[0] != 255 ||
            bytes[1] != 216 ||
            bytes[2] != 255)) {
      feedback('Pilih foto JPG atau PNG.');
      return;
    }
    final buffer = await ui.ImmutableBuffer.fromUint8List(bytes);
    try {
      final d = await ui.ImageDescriptor.encoded(buffer);
      try {
        if (d.width > 4096 || d.height > 4096) {
          feedback('Foto maksimal 4096 × 4096 piksel.');
          return;
        }
      } finally {
        d.dispose();
      }
    } catch (_) {
      feedback('Gambar tidak dapat dibaca.');
      return;
    } finally {
      buffer.dispose();
    }
    if (mounted) {
      setState(() {
        preview = bytes;
        png = isPng;
      });
    }
  }

  Future<void> savePassword(StudentAccountApi api) async {
    final [current, next, confirm] = passwords.map((c) => c.text).toList();
    if (current.isEmpty) {
      feedback('Masukkan kata sandi saat ini.');
      return;
    }
    if (next.runes.length < 12 || utf8.encode(next).length > 72) {
      feedback('Gunakan minimal 12 karakter dan maksimal 72 byte.');
      return;
    }
    if (current == next) {
      feedback('Gunakan kata sandi yang berbeda.');
      return;
    }
    if (next != confirm) {
      feedback('Konfirmasi kata sandi tidak cocok.');
      return;
    }
    await api.password(current, next, confirm);
  }

  @override
  Widget build(BuildContext context) {
    final user = widget.user;
    if (!identical(
      ref.watch(authControllerProvider.select((s) => s.user)),
      user,
    )) {
      return const SizedBox.shrink();
    }
    ref.watch(accountApiProvider(user));
    final profile = profileProvider(user);
    final editorTheme = V4.theme(
      context,
      brightness: MediaQuery.platformBrightnessOf(context),
    );
    Widget button(String title, VoidCallback action) => Padding(
      padding: const EdgeInsets.only(top: 16),
      child: FilledButton(
        style: FilledButton.styleFrom(minimumSize: const Size(48, 52)),
        onPressed: busy ? null : action,
        child: Text(title),
      ),
    );
    List<Widget> content(Map<String, dynamic> data) {
      if (!initialized) {
        phone.text = data['phone'] as String? ?? '';
        initialized = true;
      }
      if (widget.page == _Page.contact) {
        return [
          const Text(
            'Identitas akademik',
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
          ),
          for (final item in const {
            'name': 'Nama lengkap',
            'login_id': 'NIM',
            'program': 'Program studi',
            'class': 'Kelas',
            'email': 'Email',
          }.entries) ...[
            const SizedBox(height: 16),
            Text(
              item.value,
              style: editorTheme.textTheme.labelMedium?.copyWith(
                color: editorTheme.colorScheme.onSurfaceVariant,
              ),
            ),
            Text(
              (data[item.key] as String?)?.trim().isNotEmpty == true
                  ? data[item.key] as String
                  : 'Belum tercatat',
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
            ),
          ],
          const SizedBox(height: 24),
          TextField(
            controller: phone,
            enabled: !busy,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(
              labelText: 'Nomor telepon (opsional)',
              helperText:
                  '7–15 angka, boleh diawali +. Kosongkan untuk menghapus.',
              helperMaxLines: 6,
              prefixIcon: Icon(Icons.phone_outlined),
            ),
          ),
          button(
            'Simpan nomor',
            () => run((api) async {
              final number = phone.text.trim();
              if (number.isNotEmpty &&
                  !RegExp(r'^\+?[0-9]{7,15}$').hasMatch(number)) {
                feedback('Gunakan 7–15 angka tanpa spasi.');
                return;
              }
              await api.contact(number);
              if (!mounted) return;
              ref.invalidate(profile);
              feedback('Nomor telepon diperbarui.', ok: true);
            }),
          ),
        ];
      }
      final has = data['has_photo'] == true;
      return [
        Container(
          decoration: BoxDecoration(
            color: const Color(0xff302457),
            borderRadius: BorderRadius.circular(20),
          ),
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              if (preview == null)
                AccountAvatar(user, size: 172)
              else
                ClipOval(
                  child: SizedBox.square(
                    dimension: 172,
                    child: _PrivateImage(
                      preview!,
                      const Icon(Icons.broken_image, color: Colors.white),
                    ),
                  ),
                ),
              const SizedBox(height: 16),
              Text(
                user.name,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        const Text(
          'Foto pribadi hanya dapat dilihat oleh pemilik akun. JPG atau PNG, maksimal 2 MB dan 4096 × 4096 piksel.',
        ),
        if (has && ref.watch(avatarProvider(user)).hasError)
          TextButton(
            onPressed: () => ref.invalidate(avatarProvider(user)),
            child: const Text('Muat ulang foto'),
          ),
        if (preview != null) ...[
          button(
            'Simpan foto',
            () => run((api) async {
              await api.upload(preview!, png);
              if (!mounted) return;
              preview = null;
              ref.invalidate(profile);
              feedback('Foto profil disimpan.', ok: true);
            }),
          ),
          TextButton(
            onPressed: busy ? null : () => setState(() => preview = null),
            child: const Text('Batal'),
          ),
        ] else ...[
          button(has ? 'Ganti foto' : 'Pilih foto', () => run((_) => choose())),
          if (has)
            TextButton(
              style: TextButton.styleFrom(
                foregroundColor: editorTheme.colorScheme.error,
              ),
              onPressed: busy
                  ? null
                  : () async {
                      if (await _confirm(
                            context,
                            'Hapus foto?',
                            'Inisial Anda akan digunakan kembali.',
                            'Hapus foto',
                          ) &&
                          mounted) {
                        await run((api) async {
                          await api.remove();
                          if (!mounted) return;
                          ref.invalidate(profile);
                          feedback('Foto profil dihapus.', ok: true);
                        });
                      }
                    },
              child: const Text('Hapus foto'),
            ),
        ],
      ];
    }

    return CarePage(
      title: widget.page.title,
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 16, 20, 36),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (widget.page == _Page.password) ...[
              const CareBanner(
                'kunci',
                'Keamanan akun',
                'Ubah kata sandi',
                'Setelah berhasil, masuk kembali dengan kata sandi baru.',
              ),
              for (int i = 0; i < 3; i++) ...[
                TextField(
                  controller: passwords[i],
                  enabled: !busy,
                  obscureText: hidden[i],
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: InputDecoration(
                    labelText: const [
                      'Kata sandi saat ini',
                      'Kata sandi baru',
                      'Konfirmasi kata sandi baru',
                    ][i],
                    suffixIcon: IconButton(
                      tooltip: hidden[i]
                          ? 'Tampilkan kata sandi'
                          : 'Sembunyikan kata sandi',
                      onPressed: () => setState(() => hidden[i] = !hidden[i]),
                      icon: Icon(
                        hidden[i]
                            ? Icons.visibility_outlined
                            : Icons.visibility_off_outlined,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                if (i == 1)
                  const Padding(
                    padding: EdgeInsets.only(bottom: 20),
                    child: Text(
                      'Minimal 12 karakter, maksimal 72 byte, dan berbeda dari kata sandi saat ini.',
                    ),
                  ),
              ],
              button('Ubah kata sandi', () => run(savePassword)),
            ] else
              ref
                  .watch(profile)
                  .when(
                    skipLoadingOnRefresh: false,
                    loading: () => const LinearProgressIndicator(),
                    error: (e, _) => Column(
                      children: [
                        V4Feedback(_failure(e)),
                        TextButton(
                          onPressed: () => ref.invalidate(profile),
                          child: const Text('Coba lagi'),
                        ),
                      ],
                    ),
                    data: (data) => Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: content(data),
                    ),
                  ),
            if (busy)
              const LinearProgressIndicator(
                semanticsLabel: 'Memproses perubahan…',
              ),
            if (message != null)
              Padding(
                padding: const EdgeInsets.only(top: 16),
                child: V4Feedback(message!, success: success),
              ),
          ],
        ),
      ),
    );
  }
}
