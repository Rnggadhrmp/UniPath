import '../navigation/presentation/building_navigation_screen.dart';

import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/widgets/campus_service_page.dart';
import 'reservation_repository.dart';
import 'smart_spaces_widgets.dart';
import '../../core/widgets/service_feedback.dart';
import 'space_form_widgets.dart';

String _two(int n) => n.toString().padLeft(2, '0');
String _day(DateTime d) => '${d.year}-${_two(d.month)}-${_two(d.day)}';
String _date(DateTime d) => '${_two(d.day)}/${_two(d.month)}/${d.year}';
DateTime _now() => DateTime.now().toUtc().add(const Duration(hours: 7));
DateTime _wib(String iso) =>
    DateTime.parse(iso).toUtc().add(const Duration(hours: 7));
String _clock(DateTime d) => '${_two(d.hour)}:${_two(d.minute)}';
String _interval(Reservation r) {
  final start = _wib(r.start);
  return '${_date(start)} · ${_clock(start)}–${_clock(_wib(r.end))} WIB';
}

class _ReservationActionLabel extends StatelessWidget {
  const _ReservationActionLabel(this.label, this.busyLabel, this.busy);

  final String label, busyLabel;
  final bool busy;

  @override
  Widget build(BuildContext context) => IndexedStack(
    index: busy ? 1 : 0,
    alignment: Alignment.center,
    children: [
      Text(label, textAlign: TextAlign.center),
      // Keep the busy label measured while the action is idle, without
      // ticking the hidden spinner.
      TickerMode(enabled: busy, child: ServiceProgress(busyLabel)),
    ],
  );
}

Widget _retry(Object error, VoidCallback action) => Column(
  crossAxisAlignment: CrossAxisAlignment.stretch,
  children: [
    SpacesFeedback(reservationError(error), error: true),
    TextButton(
      style: TextButton.styleFrom(minimumSize: const Size.square(48)),
      onPressed: action,
      child: const Text('Coba lagi'),
    ),
  ],
);

class _DateTile extends StatelessWidget {
  const _DateTile(this.day);
  final DateTime day;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    const months = [
      'JAN',
      'FEB',
      'MAR',
      'APR',
      'MEI',
      'JUN',
      'JUL',
      'AGU',
      'SEP',
      'OKT',
      'NOV',
      'DES',
    ];
    return ExcludeSemantics(
      child: Container(
        width: 54,
        height: 56,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(12),
          color: c.primaryContainer,
        ),
        child: FittedBox(
          fit: BoxFit.scaleDown,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                _two(day.day),
                style: TextStyle(
                  color: c.onPrimaryContainer,
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                ),
              ),
              Text(
                months[day.month - 1],
                style: TextStyle(
                  color: c.onPrimaryContainer,
                  fontWeight: FontWeight.w700,
                  fontSize: 11,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ReservationStatus extends StatelessWidget {
  const _ReservationStatus(this.label);

  final String label;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final dark = colors.brightness == Brightness.dark;
    final (icon, ink) = switch (label) {
      'Disetujui' => (
        Icons.check_circle_outline,
        dark ? const Color(0xff76e3be) : const Color(0xff096850),
      ),
      'Ditolak' => (Icons.cancel_outlined, colors.error),
      'Ditinjau' => (
        Icons.manage_search,
        dark ? const Color(0xffffd08c) : const Color(0xff945000),
      ),
      'Diajukan' => (Icons.schedule, colors.primary),
      'Dibatalkan' => (Icons.block_outlined, colors.onSurfaceVariant),
      _ => (Icons.info_outline, colors.onSurfaceVariant),
    };
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 18, color: ink),
          const SizedBox(width: AppSpacing.x2),
          Flexible(
            child: Text(
              label,
              style: TextStyle(color: ink, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }
}

class ReservationsScreen extends ConsumerStatefulWidget {
  const ReservationsScreen({super.key});
  @override
  ConsumerState<ReservationsScreen> createState() => _ReservationsState();
}

class _ReservationsState extends ConsumerState<ReservationsScreen> {
  int page = 1;
  @override
  Widget build(BuildContext context) {
    final provider = reservationsPage(page);
    return SmartSpacesPage(
      title: 'Reservasi Saya',
      bottomAction: FilledButton.icon(
        icon: const Icon(Icons.add),
        label: const Text('Ajukan Reservasi'),
        onPressed: () async {
          final created = await Navigator.push<bool>(
            context,
            MaterialPageRoute(builder: (_) => const ReservationForm()),
          );
          if (mounted && created == true) {
            setState(() => page = 1);
            ref.invalidate(reservationsPage);
          }
        },
      ),

      actions: [
        IconButton(
          tooltip: 'Muat ulang',
          onPressed: () => ref.invalidate(provider),
          icon: const Icon(Icons.refresh),
        ),
      ],
      children: [
        const Text(
          'Riwayat pengajuan',
          style: TextStyle(fontSize: 23, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 6),
        const Text('Semua jadwal dalam WIB'),
        const SizedBox(height: 16),
        const SizedBox(height: AppSpacing.x4),
        ref
            .watch(provider)
            .when(
              skipLoadingOnRefresh: false,
              loading: () => const LinearProgressIndicator(
                semanticsLabel: 'Memuat riwayat reservasi',
              ),
              error: (e, _) => _retry(e, () => ref.invalidate(provider)),
              data: (data) => Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (data.items.isEmpty)
                    Column(
                      children: [
                        const SizedBox(height: 36),
                        SvgPicture.asset(
                          'assets/home_v4/calendar.svg',
                          width: 132,
                          excludeFromSemantics: true,
                        ),
                        const SizedBox(height: 20),
                        const Text(
                          'Belum ada pengajuan reservasi.',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 10),
                        const Text(
                          'Jadwal dan status pengajuan Anda akan muncul di sini.',
                          textAlign: TextAlign.center,
                        ),
                      ],
                    ),
                  for (final r in data.items) ...[
                    ListTile(
                      contentPadding: const EdgeInsets.symmetric(vertical: 8),
                      leading: MediaQuery.textScalerOf(context).scale(14) > 19
                          ? null
                          : _DateTile(_wib(r.start)),
                      title: Text(
                        r.room.isEmpty ? 'Ruang tidak tersedia' : r.room,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      subtitle: Padding(
                        padding: const EdgeInsets.only(top: AppSpacing.x2),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(_interval(r)),
                            const SizedBox(height: AppSpacing.x1),
                            Text(r.purpose),
                            const SizedBox(height: AppSpacing.x2),
                            _ReservationStatus(r.status),
                          ],
                        ),
                      ),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (_) => ReservationDetailScreen(id: r.id),
                        ),
                      ),
                    ),
                    const Divider(height: 1),
                  ],
                  if (data.last > 1) ...[
                    Text(
                      'Halaman $page dari ${data.last}',
                      textAlign: TextAlign.center,
                    ),
                    Wrap(
                      alignment: WrapAlignment.center,
                      spacing: AppSpacing.x2,
                      children: [
                        TextButton(
                          style: TextButton.styleFrom(
                            minimumSize: const Size.square(48),
                          ),
                          onPressed: page > 1
                              ? () => setState(() => page--)
                              : null,
                          child: const Text('Sebelumnya'),
                        ),
                        TextButton(
                          style: TextButton.styleFrom(
                            minimumSize: const Size.square(48),
                          ),
                          onPressed: page < data.last
                              ? () => setState(() => page++)
                              : null,
                          child: const Text('Berikutnya'),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
      ],
    );
  }
}

class ReservationDetailScreen extends ConsumerStatefulWidget {
  const ReservationDetailScreen({required this.id, super.key});
  final String id;
  @override
  ConsumerState<ReservationDetailScreen> createState() => _DetailState();
}

class _DetailState extends ConsumerState<ReservationDetailScreen> {
  bool busy = false;
  String? error;
  Future<void> cancel() async {
    if (busy) return;
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => Theme(
        data: SmartSpacesPage.themeOf(ctx),
        child: AlertDialog(
          scrollable: true,
          title: const Text('Batalkan pengajuan ini?'),
          content: const Text(
            'Pengajuan yang dibatalkan tetap tercatat dalam riwayat.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('Kembali'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, true),
              style: FilledButton.styleFrom(
                backgroundColor: SmartSpacesPage.themeOf(ctx).colorScheme.error,
                foregroundColor: SmartSpacesPage.themeOf(ctx)
                    .colorScheme
                    .onError,
              ),
              child: const Text('Batalkan pengajuan'),
            ),
          ],
        ),
      ),
    );
    if (yes != true || !mounted || busy) return;
    setState(() {
      busy = true;
      error = null;
    });
    try {
      await ref.read(reservationRepo).cancel(widget.id);
    } catch (e) {
      if (mounted) error = reservationError(e);
    } finally {
      if (mounted) {
        ref.invalidate(reservationDetail(widget.id));
        ref.invalidate(reservationsPage);
        setState(() => busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = reservationDetail(widget.id);
    return SmartSpacesPage(
      title: 'Detail reservasi',
      children: [
        if (error != null) ...[
          SpacesFeedback(error!, error: true),
          const SizedBox(height: AppSpacing.x3),
        ],
        ref
            .watch(p)
            .when(
              skipLoadingOnRefresh: false,
              loading: () => const LinearProgressIndicator(
                semanticsLabel: 'Memuat detail reservasi',
              ),
              error: (e, _) => _retry(e, () => ref.invalidate(p)),
              data: (r) => Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SpacesIntro(
                    title: r.room.isEmpty ? 'Ruang tidak tersedia' : r.room,
                    text: _interval(r),
                  ),
                  const SizedBox(height: 16),
                  ExhibitionRoomLink(
                    id: r.roomId,
                    name: r.roomName,
                    building: r.building,
                  ),
                  Card(
                    margin: EdgeInsets.zero,
                    elevation: 1,
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          _ReservationStatus(r.status),
                          const Divider(height: 24),
                          Text(
                            r.purpose,
                            style: const TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text('${r.count} peserta'),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.x4),
                  SpacesSection(
                    title: 'Riwayat keputusan',
                    children: [
                      if (r.history.isEmpty)
                        const Text(
                          'Belum ada rincian riwayat keputusan untuk reservasi ini.',
                        ),
                      for (final h in r.history)
                        ListTile(
                          contentPadding: EdgeInsets.zero,
                          title: Text(
                            statuses[h['status']] ?? 'Status belum dikenal',
                          ),
                          subtitle: Text(_historyText(h)),
                        ),
                    ],
                  ),
                  if (r.canCancel) ...[
                    const SizedBox(height: AppSpacing.x4),
                    OutlinedButton(
                      onPressed: busy ? null : cancel,
                      style: busy
                          ? OutlinedButton.styleFrom(
                              disabledBackgroundColor: SmartSpacesPage.themeOf(
                                context,
                              ).colorScheme.surfaceContainerHigh,
                            )
                          : OutlinedButton.styleFrom(
                              foregroundColor: SmartSpacesPage.themeOf(context)
                                  .colorScheme
                                  .error,
                              backgroundColor: SmartSpacesPage.themeOf(context)
                                  .colorScheme
                                  .errorContainer,
                              side: BorderSide.none,
                            ),
                      child: _ReservationActionLabel(
                        'Batalkan pengajuan',
                        'Membatalkan pengajuan…',
                        busy,
                      ),
                    ),
                  ],
                ],
              ),
            ),
      ],
    );
  }

  String _historyText(Payload h) {
    final raw = h['created_at']?.toString().replaceFirst(' ', 'T') ?? '';
    final hasOffset = RegExp(
      r'(Z|[+-]\d{2}:?\d{2})$',
      caseSensitive: false,
    ).hasMatch(raw);
    final parsed = DateTime.tryParse(hasOffset ? raw : '${raw}Z');
    final d = parsed?.toUtc().add(const Duration(hours: 7));
    return [
      if (d != null) '${_date(d)} · ${_clock(d)} WIB',
      if (h['reason'] != null) h['reason'],
    ].join('\n');
  }
}

class ReservationForm extends ConsumerStatefulWidget {
  const ReservationForm({
    this.initialRoom,
    this.initialDate,
    this.initialStart,
    this.initialEnd,
    super.key,
  });
  final String? initialRoom, initialStart, initialEnd;
  final DateTime? initialDate;
  @override
  ConsumerState<ReservationForm> createState() => _FormState();
}

class _FormState extends ConsumerState<ReservationForm> {
  late DateTime date = widget.initialDate ?? _now();
  late String? room = widget.initialRoom,
      start = widget.initialStart,
      end = widget.initialEnd;
  String? purpose, error;
  final participants = TextEditingController();
  bool busy = false;
  bool outcomeUnknown = false;
  @override
  void dispose() {
    participants.dispose();
    super.dispose();
  }

  Future<void> pickDay() async {
    final now = _now(), today = DateTime(now.year, now.month, now.day);
    final picked = await showDatePicker(
      context: context,
      helpText: 'Pilih tanggal reservasi (WIB)',
      cancelText: 'Batal',
      confirmText: 'Pilih',
      builder: spacesPickerTheme,
      initialDate: date.isBefore(today) ? today : date,
      firstDate: today,
      lastDate: DateTime(9999),
    );
    if (picked != null && mounted) {
      setState(() {
        date = picked;
        room = null;
        purpose = null;
        error = null;
      });
    }
  }

  Future<void> pickTime(bool first) async {
    final old = first ? start : end;
    final now = _now();
    final picked = await showTimePicker(
      helpText: first ? 'Waktu mulai (WIB)' : 'Waktu selesai (WIB)',
      cancelText: 'Batal',
      confirmText: 'Pilih',
      context: context,
      builder: spacesPickerTheme,
      initialTime: old == null
          ? TimeOfDay(hour: now.hour, minute: now.minute)
          : TimeOfDay(
              hour: int.parse(old.substring(0, 2)),
              minute: int.parse(old.substring(3)),
            ),
    );
    if (picked != null && mounted) {
      setState(() {
        final t = '${_two(picked.hour)}:${_two(picked.minute)}';
        if (first) {
          start = t;
        } else {
          end = t;
        }
      });
    }
  }

  Future<void> submit(Payload option) async {
    if (busy || outcomeUnknown) return;
    FocusScope.of(context).unfocus();
    final count = int.tryParse(participants.text.trim());
    if (start == null || end == null || end!.compareTo(start!) <= 0) {
      setState(() => error = 'Pilih waktu selesai setelah waktu mulai.');
      return;
    }
    if (!DateTime.parse('${_day(date)}T$start:00+07:00')
        .isAfter(DateTime.now())) {
      setState(() => error = 'Pilih waktu mulai yang akan datang.');
      return;
    }
    if (count == null || count < 1 || count > (option['capacity'] as int)) {
      setState(
        () =>
            error = 'Jumlah peserta harus antara 1 dan ${option["capacity"]}.',
      );
      return;
    }
    final hours = option['hours'] as Map;
    if (start!.compareTo(hours['open'] as String) < 0 ||
        end!.compareTo(hours['close'] as String) > 0) {
      setState(() => error = 'Pilih waktu dalam jam operasional ruang.');
      return;
    }
    if (!(option['purposes'] as Map).containsKey(purpose)) {
      setState(() => error = 'Pilih tujuan reservasi.');
      return;
    }
    setState(() {
      busy = true;
      error = null;
    });
    try {
      // One immutable payload per submission. An ambiguous response locks this form.
      final random = Random.secure();
      final requestId = List.generate(
        16,
        (_) => random.nextInt(256).toRadixString(16).padLeft(2, '0'),
      ).join();
      final r = await ref.read(reservationRepo).submit({
        'request_id': requestId,
        'room_id': int.parse(option['id']),
        'date': _day(date),
        'start_time': start,
        'end_time': end,
        'purpose': purpose,
        'participant_count': count,
      });
      if (!mounted) return;
      ref.invalidate(reservationsPage);
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(
          context,
          'Pengajuan #${r.id} tersimpan · ${r.status}',
          FeedbackTone.success,
        ),
      );
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        final status = e is ApiException ? e.statusCode : null;
        final uncertain = status == null || status >= 500;
        if (uncertain) ref.invalidate(reservationsPage);
        setState(() {
          outcomeUnknown = uncertain;
          error = uncertain
              ? 'Hasil pengajuan belum dapat dipastikan. Kembali ke Reservasi Saya dan periksa riwayat sebelum mengirim lagi.'
              : reservationError(e);
        });
      }
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final provider = reservableRooms(_day(date));
    final rooms = ref.watch(provider);
    final options = rooms.asData?.value;
    final selected = options?.where((item) => item['id'] == room).firstOrNull;
    final purposes = (selected?['purposes'] as Map?)?.cast<String, String>();
    final locked = busy || outcomeUnknown;
    final color = SmartSpacesPage.themeOf(context).colorScheme;
    void changeRoom(String? id) {
      if (id == null || busy) return;
      setState(() {
        room = id;
        purpose = null;
      });
    }

    final dateField = SpaceDateField(
      value: date,
      onTap: busy ? null : pickDay,
      showLabel: false,
    );
    return SmartSpacesPage(
      title: 'Ajukan Reservasi',
      children: [
        if (selected != null)
          _RoomSelector(
            selected: selected,
            options: options!,
            onChange: busy ? null : changeRoom,
          ),
        const SpaceHeading('Waktu penggunaan', 'WIB'),
        SpaceSurface(
          children: [
            dateField,
            if (selected != null) ...[
              const Divider(height: 1, indent: 16, endIndent: 16),
              LayoutBuilder(
                builder: (context, constraints) {
                  Widget time(bool first) => _Slot(
                    first: first,
                    time: first ? start : end,
                    onTap: busy ? null : () => pickTime(first),
                  );
                  if (constraints.maxWidth < 324 ||
                      MediaQuery.textScalerOf(context).scale(14) > 18) {
                    return Column(children: [time(true), time(false)]);
                  }
                  return Row(
                    children: [
                      Expanded(child: time(true)),
                      Container(width: 1, height: 48, color: color.outline),
                      Expanded(child: time(false)),
                    ],
                  );
                },
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(18, 0, 18, 14),
                child: Text(
                  'Jam operasional ${selected["hours"]["open"]}–${selected["hours"]["close"]} WIB',
                  style: TextStyle(color: color.onSurfaceVariant, fontSize: 13),
                ),
              ),
            ],
          ],
        ),
        if (selected == null) ...[
          const SizedBox(height: 16),
          rooms.when(
            skipLoadingOnRefresh: false,
            loading: () => const LinearProgressIndicator(
              semanticsLabel: 'Memuat pilihan ruang',
            ),
            error: (e, _) => _retry(e, () => ref.invalidate(provider)),
            data: (items) => items.isEmpty
                ? const SpacesFeedback(
                    'Belum ada ruang yang dapat diajukan pada tanggal ini.',
                  )
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (room != null)
                        const SpacesFeedback(
                          'Ruang dari pencarian tidak memenuhi kebijakan reservasi untuk tanggal ini.',
                        ),
                      _RoomSelector(
                        options: items,
                        onChange: busy ? null : changeRoom,
                      ),
                    ],
                  ),
          ),
        ] else ...[
          const SpaceHeading('Detail pengajuan'),
          SpaceSurface(
            children: [
              Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 6,
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.menu_book_outlined,
                      color: color.primary,
                      size: 20,
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Tujuan reservasi',
                            style: TextStyle(
                              color: color.onSurfaceVariant,
                              fontSize: 12,
                            ),
                          ),
                          DropdownButtonHideUnderline(
                            child: DropdownButton<String>(
                              isExpanded: true,
                              itemHeight: null,
                              borderRadius: BorderRadius.circular(16),
                              value: purposes!.containsKey(purpose)
                                  ? purpose
                                  : null,
                              hint: Text(
                                'Pilih tujuan',
                                style: TextStyle(
                                  color: color.primary,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              items: [
                                for (final entry in purposes.entries)
                                  DropdownMenuItem(
                                    value: entry.key,
                                    child: ConstrainedBox(
                                      constraints: const BoxConstraints(
                                        minHeight: 48,
                                      ),
                                      child: Align(
                                        alignment: Alignment.centerLeft,
                                        child: Text(
                                          entry.value,
                                          style: const TextStyle(
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                              ],
                              onChanged: busy
                                  ? null
                                  : (value) => setState(() => purpose = value),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const Divider(indent: 16, endIndent: 16, height: 1),
              SpaceStepper(
                controller: participants,
                enabled: !busy,
                participantLimit: min(65535, selected['capacity'] as int),
                onChange: () => setState(() {}),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.info_outline, size: 18, color: color.onSurfaceVariant),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Reservasi memerlukan persetujuan Admin. Ketersediaan ruang dapat berubah.',
                  style: TextStyle(fontSize: 13, color: color.onSurfaceVariant),
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),
          if (error != null) ...[
            SpacesFeedback(error!, error: true),
            const SizedBox(height: 12),
          ],
          Builder(
            builder: (context) {
              final button = FilledButton(
                onPressed: locked ? null : () => submit(selected),
                style: spaceActionStyle(context, locked),
                child: IndexedStack(
                  index: busy ? 1 : 0,
                  alignment: Alignment.center,
                  children: [
                    const Wrap(
                      alignment: WrapAlignment.center,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      spacing: 8,
                      children: [
                        Text('Kirim pengajuan', textAlign: TextAlign.center),
                        Icon(Icons.chevron_right, size: 20),
                      ],
                    ),
                    TickerMode(
                      enabled: busy,
                      child: const ServiceProgress('Mengirim pengajuan…'),
                    ),
                  ],
                ),
              );
              return locked ? button : SpaceGloss(child: button);
            },
          ),
        ],
      ],
    );
  }
}

class _Slot extends StatelessWidget {
  const _Slot({required this.first, required this.time, required this.onTap});
  final bool first;
  final String? time;
  final VoidCallback? onTap;
  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    return Semantics(
      button: true,
      excludeSemantics: true,
      onTap: onTap,
      enabled: onTap != null,
      label:
          'Waktu ${first ? "mulai" : "selesai"} · ${time ?? "Pilih waktu"} WIB',
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      first ? 'Mulai' : 'Selesai',
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 13,
                      ),
                    ),
                    Text(
                      time ?? 'Pilih waktu',
                      style: TextStyle(
                        fontSize: time == null ? 16 : 21,
                        color: colors.primary,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
              ),
              Icon(Icons.access_time, color: colors.primary, size: 18),
            ],
          ),
        ),
      ),
    );
  }
}

class _RoomSelector extends StatelessWidget {
  const _RoomSelector({
    this.selected,
    required this.options,
    required this.onChange,
  });
  final Payload? selected;
  final List<Payload> options;
  final ValueChanged<String?>? onChange;

  Future<void> _pick(BuildContext context) async {
    FocusScope.of(context).unfocus();
    final result = await showModalBottomSheet<String>(
      context: context,
      useSafeArea: true,
      showDragHandle: true,
      builder: (context) => SafeArea(
        child: ListView.builder(
          shrinkWrap: true,
          itemCount: options.length + 1,
          itemBuilder: (context, i) {
            if (i == 0) {
              return const Padding(
                padding: EdgeInsets.all(20),
                child: Text(
                  'Pilih ruangan',
                  style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
                ),
              );
            }
            final item = options[i - 1];
            return ListTile(
              title: Text('${item["code"]} · ${item["name"]}'),
              subtitle: Text(item["building"] as String),
              selected: selected?['id'] == item['id'],
              onTap: () => Navigator.pop(context, item['id'] as String),
            );
          },
        ),
      ),
    );
    if (context.mounted && result != null) onChange?.call(result);
  }

  @override
  Widget build(BuildContext context) {
    final item = selected;
    final onTap = onChange == null ? null : () => _pick(context);
    if (item == null) {
      return SpaceSurface(
        children: [
          ListTile(
            leading: const Icon(Icons.apartment),
            title: const Text('Pilih ruangan'),
            trailing: const Icon(Icons.expand_more),
            onTap: onTap,
          ),
        ],
      );
    }
    return Semantics(
      button: true,
      label: 'Pilih ruangan',
      child: Material(
        color: const Color(0xff302454),
        clipBehavior: Clip.antiAlias,
        borderRadius: BorderRadius.circular(21),
        child: InkWell(
          onTap: onTap,
          child: LayoutBuilder(
            builder: (context, c) {
              const pale = Color(0xffded6ff);
              final compact =
                  c.maxWidth < 330 ||
                  MediaQuery.textScalerOf(context).scale(16) > 18;
              final summary = Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item['code'] as String,
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: pale,
                    ),
                  ),
                  const SizedBox(height: 5),
                  Text(
                    item['name'] as String,
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 21,
                      color: Colors.white,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    item['building'] as String,
                    style: const TextStyle(fontSize: 13, color: Colors.white),
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      const Icon(Icons.people_outline, color: pale, size: 18),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          'Maks. ${item["capacity"]} orang',
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              );
              return Stack(
                children: [
                  Container(
                    constraints: const BoxConstraints(minHeight: 151),
                    padding: const EdgeInsets.fromLTRB(18, 16, 12, 16),
                    child: Row(
                      children: [
                        Expanded(child: summary),
                        if (!compact)
                          SvgPicture.asset(
                            spaceRoomAsset,
                            width: 144,
                            excludeFromSemantics: true,
                          )
                        else
                          const SizedBox(width: 24),
                      ],
                    ),
                  ),
                  if (onTap != null)
                    const Positioned(
                      right: 14,
                      top: 6,
                      child: Icon(Icons.expand_more, color: pale, size: 18),
                    ),
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}
