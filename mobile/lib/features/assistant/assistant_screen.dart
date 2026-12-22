import '../navigation/presentation/building_navigation_screen.dart';

import 'package:flutter_svg/flutter_svg.dart';

import '../../core/theme/v4.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/network/api_providers.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/widgets/campus_service_page.dart';
import '../auth/application/auth_controller.dart';

class AssistantScreen extends ConsumerStatefulWidget {
  const AssistantScreen({required this.onLogin, this.onBack, super.key});

  final VoidCallback onLogin;
  final VoidCallback? onBack;

  @override
  ConsumerState<AssistantScreen> createState() => _AssistantScreenState();
}

class _AssistantScreenState extends ConsumerState<AssistantScreen> {
  final _input = TextEditingController();
  final _composerFocus = FocusNode();
  final _scroll = ScrollController();
  final _messages = <({String text, bool user, Map<String, dynamic>? reply})>[];
  Map<String, dynamic>? _pending;
  String? _pendingQuestion;
  String? _error;
  bool _busy = false;
  bool _expired = false;

  @override
  void dispose() {
    _scroll.dispose();
    _composerFocus.dispose();
    _input.dispose();
    super.dispose();
  }

  Future<void> _request(
    String action, {
    Map<String, Object?>? body,
    String? question,
  }) async {
    final user = ref.read(authControllerProvider).user;
    if (_busy || _expired || user == null) return;
    final api = ref.read(jsonApiProvider);
    final storage = ref.read(tokenStorageProvider);
    final draft = _pendingQuestion;
    setState(() {
      _busy = true;
      _error = null;
      // A failed confirmation may have consumed its one-time permit.
      if (action == 'confirm') _pending = null;
    });
    try {
      final token = await storage.readToken();
      if (!mounted || ref.read(authControllerProvider).user?.id != user.id) {
        return;
      }
      if (token == null || token.isEmpty) {
        throw const ApiException(failure: ApiFailure.unauthenticated);
      }
      final response = await api.request(
        method: action == 'conversation' ? 'DELETE' : 'POST',
        path: 'assistant/$action',
        bearerToken: token,
        body: body,
      );
      if (!mounted || ref.read(authControllerProvider).user?.id != user.id) {
        return;
      }
      final reply = response['data'];
      if (response['success'] != true ||
          (action != 'conversation' &&
              (reply is! Map<String, dynamic> ||
                  reply['message'] is! String))) {
        throw const ApiException(failure: ApiFailure.unexpected);
      }
      setState(() {
        if (action == 'conversation') {
          _messages.clear();
          _input.clear();
        } else if (reply is Map<String, dynamic>) {
          if (question != null) {
            _messages.add((text: question, user: true, reply: null));
            _input.clear();
          }
          _messages.add((
            text: reply['message'] as String,
            user: false,
            reply: reply,
          ));
          if (_messages.length > 40) {
            _messages.removeRange(0, _messages.length - 40);
          }
        }
        final pending = reply is Map<String, dynamic> ? reply['pending'] : null;
        _pending = pending is Map<String, dynamic> && pending['token'] is String
            ? pending
            : null;
        _pendingQuestion = _pending == null ? null : question;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _expired = error.failure == ApiFailure.unauthenticated;
        if (_expired) {
          _messages.clear();
          _pending = null;
          _pendingQuestion = null;
          _input.clear();
        } else if (action == 'confirm' && draft != null) {
          _input.text = draft;
        }
        _error = switch (error.failure) {
          ApiFailure.unauthenticated => 'Sesi berakhir. Silakan masuk kembali.',
          ApiFailure.connection =>
            'Koneksi terputus. Periksa jaringan lalu kirim kembali pertanyaan.',
          ApiFailure.rateLimited =>
            error.message ?? 'Terlalu banyak permintaan. Coba lagi nanti.',
          ApiFailure.accessDenied =>
            error.message ??
                'Akun ini tidak dapat menjalankan pencarian tersebut.',
          _ when error.code == 'ASSISTANT_UNAVAILABLE' => error.message,
          _ => 'Asisten belum dapat memproses permintaan. Coba lagi nanti.',
        };
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          if (action == 'confirm' && draft != null) _input.text = draft;
          _error = 'Asisten belum dapat dihubungi. Coba lagi nanti.';
        });
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted && _pending == null && _scroll.hasClients) {
            _scroll.jumpTo(_scroll.position.maxScrollExtent);
          }
        });
      }
    }
  }

  void _send() {
    final question = _input.text.trim();
    if (_pending != null || question.length < 3) return;
    _composerFocus.unfocus();
    _request('ask', body: {'question': question}, question: question);
  }

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(
      authControllerProvider.select((state) => state.user),
    );
    final available = user != null && !_expired;
    final screen = SafeArea(
      bottom:
          widget.onBack == null || MediaQuery.viewInsetsOf(context).bottom > 0,
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 680),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.x5),
            child: LayoutBuilder(
              builder: (context, viewport) {
                final theme = V4.theme(
                  context,
                  brightness: MediaQuery.platformBrightnessOf(context),
                );
                final colors = theme.colorScheme;
                return Theme(
                  data: theme,
                  child: DefaultTextStyle(
                    style: theme.textTheme.bodyMedium!,
                    child: Column(
                      children: [
                        SizedBox(
                          height: AppSizes.touchTarget,
                          key: const ValueKey('assistant-header'),
                          child: Row(
                            children: [
                              if (widget.onBack case final onBack?)
                                IconButton(
                                  tooltip: 'Kembali ke Beranda',
                                  onPressed: onBack,
                                  icon: const Icon(Icons.arrow_back_rounded),
                                ),
                              Expanded(
                                child: Text(
                                  'Asisten Kampus',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: theme.textTheme.titleMedium?.copyWith(
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                              if (available)
                                IconButton(
                                  tooltip: 'Pengaturan asisten',
                                  icon: const Icon(Icons.tune_rounded),
                                  onPressed: _busy ? null : _settings,
                                ),
                              if (available)
                                SizedBox(
                                  width:
                                      MediaQuery.textScalerOf(context)
                                              .scale(14) >
                                          19
                                      ? 48
                                      : 88,
                                  height: AppSizes.touchTarget,
                                  child:
                                      MediaQuery.textScalerOf(context)
                                              .scale(14) <=
                                          19
                                      ? TextButton.icon(
                                          onPressed: _busy
                                              ? null
                                              : () => _request('conversation'),
                                          icon: const Icon(Icons.add, size: 18),
                                          label: const Text('Baru'),
                                          style: TextButton.styleFrom(
                                            padding: EdgeInsets.zero,
                                          ),
                                        )
                                      : IconButton(
                                          tooltip: 'Percakapan baru',
                                          onPressed: _busy
                                              ? null
                                              : () => _request('conversation'),
                                          icon: const Icon(
                                            Icons.add_comment_outlined,
                                          ),
                                        ),
                                ),
                            ],
                          ),
                        ),
                        if (available && _pending != null)
                          Expanded(
                            child: Center(
                              child: ConstrainedBox(
                                constraints: const BoxConstraints(
                                  maxHeight: 456,
                                  maxWidth: 440,
                                ),
                                child: Semantics(
                                  container: true,
                                  label:
                                      'Dialog persetujuan pemrosesan eksternal',
                                  child: _consent(theme, _pending!),
                                ),
                              ),
                            ),
                          )
                        else
                          Expanded(
                            child: ListView(
                              controller: _scroll,
                              keyboardDismissBehavior:
                                  ScrollViewKeyboardDismissBehavior.onDrag,
                              padding: const EdgeInsets.symmetric(
                                vertical: AppSpacing.x3,
                              ),
                              children: [
                                if (_messages.isEmpty || !available) ...[
                                  _welcome(theme, available),
                                  const SizedBox(height: AppSpacing.x3),
                                  if (available)
                                    _prompts(theme, user.role == 'student')
                                  else
                                    Align(
                                      alignment:
                                          AlignmentDirectional.centerStart,
                                      child: FilledButton(
                                        onPressed: widget.onLogin,
                                        child: const Text('Masuk'),
                                      ),
                                    ),
                                ],
                                if (available)
                                  for (final message in _messages)
                                    _message(theme, message),
                                if (_busy)
                                  const ServiceProgress(
                                    'Sedang memproses pertanyaan…',
                                  ),
                                if (_error case final error?)
                                  Semantics(
                                    liveRegion: true,
                                    child: Text(
                                      error,
                                      style: TextStyle(color: colors.error),
                                    ),
                                  ),
                              ],
                            ),
                          ),
                        if (available &&
                            (_pending == null || viewport.maxHeight >= 360))
                          _composer(
                            colors,
                            shortViewport:
                                viewport.maxHeight < 360 || _pending != null,
                          ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ),
      ),
    );

    return CampusRouteSurface(
      child: widget.onBack == null
          ? Scaffold(body: screen)
          : Builder(
              builder: (context) => Material(
                color: Theme.of(context).scaffoldBackgroundColor,
                child: screen,
              ),
            ),
    );
  }

  Widget _logo() => Container(
    width: 32,
    height: 32,
    padding: const EdgeInsets.all(6),
    decoration: const BoxDecoration(
      color: Color(0xff4338ca),
      shape: BoxShape.circle,
    ),
    child: Image.asset(
      'assets/branding/unipath-symbol.png',
      excludeFromSemantics: true,
    ),
  );

  Widget _welcome(ThemeData theme, bool available) {
    final compact =
        MediaQuery.textScalerOf(context).scale(14) > 19 ||
        MediaQuery.sizeOf(context).width < 350;
    return Container(
      key: const ValueKey('assistant-welcome'),
      constraints: const BoxConstraints(minHeight: 132),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: const Color(0xff302457),
        borderRadius: BorderRadius.circular(24),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        KeyedSubtree(
                          key: const ValueKey('assistant-emblem'),
                          child: _logo(),
                        ),
                        const SizedBox(width: 10),
                        const Flexible(
                          child: Text(
                            'UNIPATH',
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 11,
                              color: Color(0xffe4deff),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Mau cari apa\ndi kampus?',
                      style: TextStyle(
                        fontSize: 25,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                        height: 1.3,
                      ),
                    ),
                  ],
                ),
              ),
              if (!compact)
                SvgPicture.asset(
                  'assets/care_v4/building.svg',
                  width: 112,
                  excludeFromSemantics: true,
                ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            !available
                ? 'Masuk untuk menggunakan Asisten Kampus.'
                : ref.read(authControllerProvider).user?.role == 'student'
                ? 'Lokasi, agenda, dan ruang kelas.'
                : 'Lokasi dan agenda kampus.',
            style: const TextStyle(color: Color(0xffeee9ff), fontSize: 13),
          ),
        ],
      ),
    );
  }

  Future<void> _choose(BuildContext ctx, String question) async {
    final old = _input.text;
    if (old.trim().isNotEmpty && old != question) {
      final replace = await showDialog<bool>(
        context: ctx,
        builder: (d) => AlertDialog(
          scrollable: true,
          title: const Text('Ganti draf pertanyaan?'),
          content: const Text(
            'Teks yang belum dikirim akan diganti dengan saran ini.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(d, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(d, true),
              child: const Text('Ganti draf'),
            ),
          ],
        ),
      );
      if (!mounted || replace != true || old != _input.text) return;
    }
    if (_busy || _pending != null || _expired) return;
    _input.value = TextEditingValue(
      text: question,
      selection: TextSelection.collapsed(offset: question.length),
    );
    _composerFocus.requestFocus();
  }

  Widget _prompts(ThemeData theme, bool student) {
    final c = theme.colorScheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SizedBox(height: 16),
        const Text(
          'Mulai dengan pertanyaan',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        const Text('Ketuk untuk mengisi kolom pesan.'),
        const SizedBox(height: 24),
        ValueListenableBuilder(
          valueListenable: _input,
          builder: (ctx, value, _) => Wrap(
            spacing: 8,
            runSpacing: 12,
            children: [
              for (final (icon, label, q) in [
                (
                  Icons.location_on_outlined,
                  'Cari lokasi kampus',
                  'Di mana Laboratorium Multimedia?',
                ),
                (
                  Icons.calendar_today_outlined,
                  'Ada agenda besok?',
                  'Cari agenda besok',
                ),
                if (student)
                  (
                    Icons.search,
                    'Cari ruang kosong',
                    'Cari ruang besok pukul 10.00 WIB selama 1 jam untuk 8 orang',
                  ),
              ])
                Semantics(
                  selected: value.text == q,
                  hint: 'Isi draf: $q',
                  child: OutlinedButton.icon(
                    onPressed: _busy ? null : () => _choose(ctx, q),
                    icon: Icon(icon, size: 18),
                    label: Text(label),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(48, 50),
                      shape: const StadiumBorder(),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 10,
                      ),
                      textStyle: const TextStyle(
                        fontFamily: 'Plus Jakarta Sans',
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                      ),
                      elevation: value.text == q ? 3 : 1,
                      shadowColor: c.primary.withValues(alpha: .22),
                      foregroundColor: value.text == q
                          ? c.primary
                          : c.onSurface,
                      iconColor: c.primary,
                      side: BorderSide(
                        color: value.text == q
                            ? c.primary
                            : c.primary.withValues(alpha: .26),
                      ),
                      backgroundColor: value.text == q
                          ? Color.alphaBlend(
                              c.primary.withValues(alpha: .1),
                              c.surface,
                            )
                          : c.surface,
                    ),
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: 30),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(Icons.lock_outline, size: 18, color: c.onSurfaceVariant),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                'AI eksternal hanya digunakan setelah kamu menyetujui pengiriman pertanyaan.',
                style: TextStyle(fontSize: 13, color: c.onSurfaceVariant),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _message(
    ThemeData theme,
    ({String text, bool user, Map<String, dynamic>? reply}) message,
  ) {
    final colors = theme.colorScheme;
    final reply = message.reply;
    final rawItems = reply?['items'];
    final items = rawItems is List
        ? rawItems.whereType<Map<String, dynamic>>().toList()
        : const <Map<String, dynamic>>[];
    if (message.user) {
      return Align(
        alignment: AlignmentDirectional.centerEnd,
        child: Container(
          margin: const EdgeInsetsDirectional.only(
            start: AppSpacing.x8,
            bottom: AppSpacing.x3,
          ),
          padding: const EdgeInsets.all(AppSpacing.x3),
          decoration: BoxDecoration(
            color: colors.primaryContainer,
            borderRadius: BorderRadius.circular(AppRadius.card),
          ),
          child: Text(
            message.text,
            style: TextStyle(color: colors.onPrimaryContainer),
          ),
        ),
      );
    }
    return Padding(
      padding: const EdgeInsets.only(bottom: 20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              _logo(),
              const SizedBox(width: 10),
              const Flexible(
                child: Text(
                  'UniPath',
                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            message.text,
            style: const TextStyle(fontSize: 16, height: 1.45),
          ),
          if (reply?['source'] == 'provider_intent')
            const Text(
              'Maksud dibaca penyedia eksternal. Hasil pencarian berasal dari UniPath.',
            ),
          for (final item in items) ...[
            const SizedBox(height: 12),
            _assistantCard(
              colors,
              key: item == items.first
                  ? const ValueKey('assistant-result-card')
                  : null,
              child: Row(
                children: [
                  if (MediaQuery.textScalerOf(context).scale(14) < 20) ...[
                    if (item['room_id'] is String &&
                        RoomPhoto.idFor(item['title'].toString()) ==
                            item['room_id'])
                      RoomPhoto(
                        id: item['room_id'] as String,
                        label: item['title'].toString(),
                      )
                    else
                      SvgPicture.asset(
                        switch (item['label']) {
                          'Agenda' => 'assets/home_v4/calendar.svg',
                          'Gedung' => 'assets/care_v4/building.svg',
                          _ => 'assets/home_v4/desk.svg',
                        },
                        width: 60,
                        excludeFromSemantics: true,
                      ),
                    const SizedBox(width: 12),
                  ],
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (item['room_id'] is String &&
                            RoomPhoto.idFor(item['title'].toString()) ==
                                item['room_id'])
                          Text(
                            RoomPhoto.captionFor(item['room_id'] as String),
                            style: Theme.of(context).textTheme.labelSmall,
                          ),
                        if (item['label'] case final String label)
                          Text(
                            label,
                            style: TextStyle(
                              fontSize: 12,
                              color: colors.primary,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        if (item['title'] case final String title)
                          Text(
                            title,
                            style: const TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        if (item['detail'] case final String detail)
                          Text(
                            detail,
                            style: TextStyle(
                              color: colors.onSurfaceVariant,
                              height: 1.45,
                              fontSize: 13,
                            ),
                          ),
                        if (item['room_id'] is String &&
                            item['building_id'] is String)
                          TextButton(
                            onPressed: () => Navigator.push(
                              context,
                              MaterialPageRoute<void>(
                                builder: (_) => RoomPage(
                                  buildingId: item['building_id'] as String,
                                  roomId: item['room_id'] as String,
                                ),
                              ),
                            ),
                            child: const Text('Lihat detail ruangan'),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
          if (reply?['notice'] case final String notice) ...[
            const SizedBox(height: 12),
            Text(notice, style: TextStyle(color: colors.onSurfaceVariant)),
          ],
        ],
      ),
    );
  }

  Widget _assistantCard(
    ColorScheme colors, {
    Key? key,
    Color? borderColor,
    required Widget child,
  }) => Container(
    key: key,
    padding: const EdgeInsets.all(AppSpacing.x4),
    decoration: BoxDecoration(
      color: colors.surface,
      borderRadius: BorderRadius.circular(AppRadius.card),
      border: Border.all(color: borderColor ?? colors.outlineVariant),
    ),
    child: child,
  );

  Widget _composer(
    ColorScheme colors, {
    required bool shortViewport,
  }) => Padding(
    padding: const EdgeInsets.symmetric(vertical: AppSpacing.x2),
    child: DecoratedBox(
      key: const ValueKey('assistant-composer'),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(AppRadius.card),
        border: Border.all(color: colors.outlineVariant),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          Expanded(
            child: TextField(
              controller: _input,
              focusNode: _composerFocus,
              enabled: !_busy && _pending == null,
              minLines: 1,
              maxLines: shortViewport
                  ? (MediaQuery.textScalerOf(context).scale(14) > 20 ? 1 : 2)
                  : 4,
              maxLength: 500,
              style: const TextStyle(fontSize: 14, height: 1.4),
              buildCounter: (
                _, {
                required currentLength,
                required isFocused,
                maxLength,
              }) => null,
              decoration: InputDecoration(
                hintText: _pending == null
                    ? 'Tulis pertanyaan'
                    : 'Menunggu persetujuan',
                hintMaxLines: 1,
                floatingLabelBehavior: FloatingLabelBehavior.never,
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: AppSpacing.x3,
                  vertical: AppSpacing.x2,
                ),
                filled: false,
                border: InputBorder.none,
                enabledBorder: InputBorder.none,
                focusedBorder: const OutlineInputBorder(
                  borderRadius: BorderRadius.all(
                    Radius.circular(AppRadius.card),
                  ),
                ),
                disabledBorder: InputBorder.none,
              ),
            ),
          ),
          ValueListenableBuilder<TextEditingValue>(
            valueListenable: _input,
            builder: (context, value, _) => IconButton(
              tooltip: 'Kirim pertanyaan',
              constraints: const BoxConstraints.tightFor(
                width: AppSizes.touchTarget,
                height: AppSizes.touchTarget,
              ),
              onPressed:
                  _busy || _pending != null || value.text.trim().length < 3
                  ? null
                  : _send,
              style: IconButton.styleFrom(
                backgroundColor: colors.primary,
                foregroundColor: colors.onPrimary,
                disabledBackgroundColor: colors.primary.withValues(alpha: .10),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(15),
                ),
              ),
              icon: const Icon(Icons.send_outlined),
            ),
          ),
        ],
      ),
    ),
  );
  Future<void> _settings() async {
    final revoke = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        scrollable: true,
        title: const Text('Pengaturan asisten'),
        content: const Text(
          'Pencarian lokal selalu didahulukan. Cabut izin agar Gemini harus meminta persetujuan lagi di Web dan Android untuk akun ini.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Tutup'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Cabut izin Gemini'),
          ),
        ],
      ),
    );
    if (mounted && revoke == true) await _request('revoke');
  }

  Widget _consent(ThemeData theme, Map<String, dynamic> pending) {
    final gemini = pending['provider'] == 'gemini';
    final provider = gemini ? 'Google Gemini' : 'Anthropic';
    final c = theme.colorScheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: DecoratedBox(
        decoration: BoxDecoration(
          color: c.surface,
          border: Border.all(color: c.outline),
          borderRadius: BorderRadius.circular(20),
        ),
        child: LayoutBuilder(
          builder: (context, box) {
            final small =
                box.maxHeight < 400 ||
                MediaQuery.textScalerOf(context).scale(14) > 20;
            final h = small ? 6.0 : 18.0;
            return Padding(
              padding: EdgeInsets.all(h),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(
                    child: Scrollbar(
                      child: SingleChildScrollView(
                        key: const ValueKey('consent-information'),
                        padding: const EdgeInsets.all(6),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (!small) ...[
                              Row(
                                children: [
                                  Icon(
                                    Icons.lock_outline,
                                    size: 18,
                                    color: c.primary,
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      'PERSETUJUAN EKSTERNAL',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w800,
                                        color: c.primary,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 22),
                            ],
                            Semantics(
                              container: true,
                              header: true,
                              liveRegion: true,
                              child: Text(
                                'Kirim pertanyaan ini ke $provider?',
                                style: theme.textTheme.titleMedium?.copyWith(
                                  fontSize: small ? 16 : 20,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              _pendingQuestion ?? '',
                              style: TextStyle(
                                color: c.primary,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              gemini
                                  ? 'Setujui untuk mengirim pertanyaan ini dan pertanyaan berikutnya hanya jika pencarian lokal belum memahaminya. Izin berlaku untuk akun ini di Web dan Android sampai dicabut di Pengaturan asisten. Jangan sertakan data pribadi atau rahasia.'
                                  : 'Dengan persetujuanmu, hanya pertanyaan di atas yang dikirim untuk mengenali maksud pencarian. Hindari informasi pribadi atau rahasia. Persetujuan berlaku sekali.',
                            ),
                            if (gemini) const SizedBox(height: AppSpacing.x2),
                            if (gemini)
                              const Text(
                                'Pada layanan gratis, Google dapat memakai masukan untuk peningkatan produk dan masukan dapat ditinjau manusia.',
                              ),
                            const SizedBox(height: AppSpacing.x2),
                          ],
                        ),
                      ),
                    ),
                  ),
                  FilledButton(
                    onPressed: () => _request(
                      'confirm',
                      body: {
                        'pending': pending['token'],
                        'consent': true,
                        if (gemini) 'remember': true,
                      },
                    ),
                    style: FilledButton.styleFrom(
                      minimumSize: const Size(0, 48),
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                    ),
                    child: Text(
                      'Setujui dan kirim',
                      style: TextStyle(fontSize: small ? 12 : 14),
                    ),
                  ),
                  TextButton(
                    onPressed: () => _request(
                      'confirm',
                      body: {'pending': pending['token'], 'cancel': '1'},
                    ),
                    style: TextButton.styleFrom(
                      minimumSize: const Size(0, 48),
                      padding: const EdgeInsets.symmetric(horizontal: 2),
                    ),
                    child: Text(
                      'Batalkan pengiriman',
                      style: TextStyle(fontSize: small ? 12 : 14),
                    ),
                  ),
                ],
              ),
            );
          },
        ),
      ),
    );
  }
}
