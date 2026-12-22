import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_providers.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/widgets/care_v4.dart';
import '../../auth/application/auth_controller.dart';
import '../../reservations/space_form_widgets.dart';
import '../application/event_providers.dart';
import '../../../core/widgets/service_feedback.dart';
import '../domain/event_models.dart';

typedef _Json = Map<String, dynamic>;
String _key() {
  final random = Random.secure();
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replaceAllMapped(
    RegExp('[xy]'),
    (m) => (m[0] == 'y' ? 8 + random.nextInt(4) : random.nextInt(16))
        .toRadixString(16),
  );
}

String _wib(String value) {
  final d = DateTime.parse(value).toUtc().add(const Duration(hours: 7));
  String two(int i) => i.toString().padLeft(2, '0');
  return '${d.day}/${d.month}/${d.year} · ${two(d.hour)}.${two(d.minute)} WIB';
}

final _history = FutureProvider.autoDispose.family<_Json, int>((
  ref,
  page,
) async {
  final owner = ref.watch(authControllerProvider).user;
  final api = ref.watch(jsonApiProvider);
  final token = await ref.watch(tokenStorageProvider).readToken();
  if (owner?.isStudent != true || token == null || token.isEmpty) {
    throw const ApiException(failure: ApiFailure.unauthenticated);
  }
  return api.request(
    method: 'GET',
    path: '/me/event-registrations?page=$page',
    bearerToken: token,
  );
});

final myEventStatus = FutureProvider.autoDispose.family<String?, String>((
  ref,
  id,
) async {
  final owner = ref.watch(authControllerProvider).user;
  final api = ref.watch(jsonApiProvider);
  final token = await ref.watch(tokenStorageProvider).readToken();
  if (owner?.isStudent != true || token == null || token.isEmpty) {
    throw const ApiException(failure: ApiFailure.unauthenticated);
  }
  final result = await api.request(
    method: 'GET',
    path: '/events/$id/my-registration',
    bearerToken: token,
  );
  return result['data']['registration']?['status'] as String?;
});

class EventSignup extends ConsumerWidget {
  const EventSignup({required this.event, super.key});
  final CampusEvent event;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final r = event.registration!;
    final student = ref.watch(authControllerProvider).user?.isStudent == true;
    final state = r['state'];
    final mine = student ? ref.watch(myEventStatus(event.id)) : null;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Divider(height: 32),
        Text(
          "${r['remaining']} dari ${r['quota']} tempat tersisa",
          style: TextStyle(
            fontWeight: FontWeight.w800,
            color: state == 'open'
                ? (Theme.of(context).brightness == Brightness.dark
                      ? const Color(0xff88dfc6)
                      : const Color(0xff11694e))
                : Theme.of(context).colorScheme.onSurface,
          ),
        ),
        const SizedBox(height: 6),
        const Text('Gratis untuk mahasiswa aktif'),
        const SizedBox(height: 12),
        Text("Dibuka ${_wib(r['opens_at'])}\nDitutup ${_wib(r['closes_at'])}"),
        Text(
          r['allow_cancel'] == true
              ? 'Pembatalan dan daftar ulang selama periode dibuka, sesuai sisa kuota.'
              : 'Pembatalan mandiri tidak diizinkan.',
        ),
        const SizedBox(height: 16),
        if (mine?.isLoading == true)
          const LinearProgressIndicator()
        else if (mine?.hasError == true)
          TextButton(
            onPressed: () => ref.invalidate(myEventStatus(event.id)),
            child: const Text('Periksa kembali status pendaftaran'),
          )
        else if (mine?.value == 'registered')
          const Text('Anda sudah terdaftar.')
        else if (state == 'open' && student)
          _Action(id: event.id, title: event.title, schedule: event.startsAtWib)
        else
          Text(switch (state) {
            'early' => 'Pendaftaran belum dibuka',
            'full' => 'Kuota penuh',
            'open' => 'Masuk sebagai mahasiswa aktif untuk mendaftar.',
            _ => 'Pendaftaran ditutup',
          }),
        if (student)
          TextButton(
            onPressed: () => Navigator.push(
              context,
              MaterialPageRoute<void>(builder: (_) => const MyEvents()),
            ),
            child: const Text('Event Saya'),
          ),
      ],
    );
  }
}

class _Action extends ConsumerStatefulWidget {
  const _Action({
    required this.id,
    required this.title,
    required this.schedule,
    this.cancel = false,
    super.key,
  });
  final String id, title, schedule;
  final bool cancel;
  @override
  ConsumerState<_Action> createState() => _ActionState();
}

class _ActionState extends ConsumerState<_Action> {
  bool busy = false;
  String? request;
  Future<void> submit() async {
    final user = ref.read(authControllerProvider).user;
    if (user == null || !user.isStudent || busy) return;
    final cancel = widget.cancel;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        scrollable: true,
        title: Text(
          cancel ? 'Batalkan pendaftaran?' : 'Konfirmasi pendaftaran',
        ),
        content: Text(
          '${widget.title}\n${widget.schedule}\n\n${user.name}\n${cancel ? "Tempat Anda akan dilepas." : "Pengelola dapat melihat nama akun Anda."}',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Kembali'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(cancel ? 'Ya, batalkan' : 'Konfirmasi'),
          ),
        ],
      ),
    );
    if (confirmed != true ||
        !mounted ||
        ref.read(authControllerProvider).user != user) {
      return;
    }
    setState(() => busy = true);
    try {
      final token = await ref.read(tokenStorageProvider).readToken();
      if (!mounted ||
          ref.read(authControllerProvider).user != user ||
          token == null) {
        return;
      }
      final result = await ref
          .read(jsonApiProvider)
          .request(
            method: 'POST',
            path: cancel
                ? '/me/event-registrations/${widget.id}/cancel'
                : '/events/${widget.id}/registrations',
            bearerToken: token,
            body: {'request_id': request ??= _key(), 'confirm': true},
          );
      if (!mounted || ref.read(authControllerProvider).user != user) return;
      request = null;
      final row = result['data'];
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(context, row['label'], FeedbackTone.success),
      );
      ref.invalidate(_history);
      ref.invalidate(myEventStatus(row['event_id']));
      ref.invalidate(campusEventDetailProvider(row['event_id']));
    } on ApiException catch (e) {
      if (!mounted || ref.read(authControllerProvider).user != user) return;
      final rejected = e.failure == ApiFailure.validation;
      if (rejected) request = null;
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(
          context,
          rejected
              ? 'Periksa kembali periode dan kuota pendaftaran.'
              : 'Status belum dapat dikonfirmasi. Periksa Event Saya.',
          FeedbackTone.error,
        ),
      );
      if (rejected && !cancel) {
        ref.invalidate(campusEventDetailProvider(widget.id));
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (widget.cancel) {
      return TextButton(
        onPressed: busy ? null : submit,
        style: TextButton.styleFrom(
          foregroundColor: Theme.of(context).colorScheme.error,
        ),
        child: Text(busy ? 'Memproses…' : 'Batalkan pendaftaran'),
      );
    }
    return SpaceGloss(
      child: TextButton(
        style:
            TextButton.styleFrom(
              foregroundColor: Colors.white,
              disabledForegroundColor: Theme.of(context).colorScheme.onSurface,
              disabledBackgroundColor: Theme.of(context).colorScheme.surface,
              // Keep the white lettering readable as the specular highlight passes.
              backgroundColor: const Color(0x38211735),
              overlayColor: const Color(0xff211735),
              shape: const RoundedRectangleBorder(
                borderRadius: BorderRadius.all(Radius.circular(16)),
              ),
              minimumSize: const Size(48, 50),
            ).copyWith(
              side: WidgetStateProperty.resolveWith((states) {
                final colors = Theme.of(context).colorScheme;
                if (states.contains(WidgetState.disabled)) {
                  return BorderSide(color: colors.onSurfaceVariant);
                }
                if (states.contains(WidgetState.focused)) {
                  return const BorderSide(color: Colors.white, width: 2);
                }
                return colors.brightness == Brightness.dark
                    ? BorderSide(color: colors.primary)
                    : BorderSide.none;
              }),
            ),
        onPressed: busy ? null : submit,
        child: Text(busy ? 'Memproses…' : 'Daftar Event'),
      ),
    );
  }
}

class MyEvents extends ConsumerStatefulWidget {
  const MyEvents({super.key});
  @override
  ConsumerState<MyEvents> createState() => _MyEventsState();
}

class _MyEventsState extends ConsumerState<MyEvents> {
  int page = 1;
  @override
  Widget build(BuildContext context) {
    final provider = _history(page);
    final student = ref.watch(authControllerProvider).user;
    return CarePage(
      title: 'Event Saya',
      body: student?.isStudent != true
          ? const Center(child: Text('Masuk sebagai mahasiswa.'))
          : ref
                .watch(provider)
                .when(
                  loading: () =>
                      const Center(child: CircularProgressIndicator()),
                  error: (_, _) => Center(
                    child: TextButton(
                      onPressed: () => ref.invalidate(provider),
                      child: const Text('Gagal memuat. Coba lagi'),
                    ),
                  ),
                  data: (result) => RefreshIndicator(
                    onRefresh: () async {
                      await ref.refresh(provider.future).then<void>((_) {});
                    },
                    // Resolve text against the local V4 surface, not the outer route.
                    child: Builder(
                      builder: (context) => ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.all(20),
                        children: [
                          if ((result['data'] as List).isEmpty)
                            const Text('Anda belum mendaftar kegiatan.'),
                          for (final r in result['data']) ...[
                            Text(
                              r['label'],
                              style: TextStyle(
                                color: Theme.of(context).colorScheme.primary,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            Text(
                              r['title'],
                              style: Theme.of(context).textTheme.titleLarge,
                            ),
                            Text(_wib(r['starts_at'])),
                            Text(r['location']),
                            ExpansionTile(
                              tilePadding: EdgeInsets.zero,
                              title: const Text('Detail pendaftaran'),
                              children: [
                                SelectableText(
                                  "Kode pendaftaran · ${r['id']}\nTerdaftar ${_wib(r['registered_at'])}",
                                ),
                                if (r['reason'] != null) Text(r['reason']),
                                if (r['can_cancel'] == true ||
                                    r['can_register'] == true)
                                  _Action(
                                    key: ValueKey((
                                      student!.id,
                                      r['id'],
                                      r['status'],
                                    )),
                                    id: r['can_cancel'] == true
                                        ? r['id']
                                        : r['event_id'],
                                    cancel: r['can_cancel'] == true,
                                    title: r['title'],
                                    schedule: _wib(r['starts_at']),
                                  ),
                              ],
                            ),
                            const SizedBox(height: 24),
                          ],
                          Wrap(
                            children: [
                              if (page > 1)
                                TextButton(
                                  onPressed: () => setState(() => page--),
                                  child: const Text('Sebelumnya'),
                                ),
                              if (page < result['meta']['last_page'])
                                TextButton(
                                  onPressed: () => setState(() => page++),
                                  child: const Text('Selanjutnya'),
                                ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
    );
  }
}
