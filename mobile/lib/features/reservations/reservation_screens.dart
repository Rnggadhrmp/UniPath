import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../../core/widgets/campus_service_page.dart';
import 'reservation_repository.dart';
import 'smart_spaces_widgets.dart';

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
        SnackBar(content: Text('Pengajuan #${r.id} tersimpan · ${r.status}')),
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
    return SmartSpacesPage(
      title: 'Ajukan Reservasi',
      children: [
        SpacesSection(
          title: '',
          children: [
            OutlinedButton.icon(
              icon: const Icon(Icons.calendar_month_outlined),
              onPressed: busy ? null : pickDay,
              label: Text(
                'Tanggal (WIB) · ${_date(date)}',
                textAlign: TextAlign.center,
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.x3),
        ref
            .watch(provider)
            .when(
              skipLoadingOnRefresh: false,
              loading: () => const LinearProgressIndicator(
                semanticsLabel: 'Memuat pilihan ruang',
              ),
              error: (e, _) => _retry(e, () => ref.invalidate(provider)),
              data: (options) {
                if (options.isEmpty) {
                  return const SpacesFeedback(
                    'Belum ada ruang yang dapat diajukan pada tanggal ini.',
                  );
                }
                final selected = options
                    .where((r) => r['id'] == room)
                    .firstOrNull;
                final purposes = (selected?['purposes'] as Map?)
                    ?.cast<String, String>();
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    SpacesSection(
                      title: '',
                      children: [
                        if (room != null && selected == null)
                          const SpacesFeedback(
                            'Ruang dari pencarian tidak memenuhi kebijakan reservasi untuk tanggal ini.',
                          ),
                        _ReservationChoice(
                          label: 'Ruangan',
                          value: selected?['id'],
                          choices: {
                            for (final option in options)
                              option['id'] as String:
                                  '${option["building"]} · ${option["code"]} · ${option["name"]}',
                          },
                          onChanged: busy
                              ? null
                              : (value) => setState(() {
                                  room = value;
                                  purpose = null;
                                }),
                        ),
                        if (selected != null) ...[
                          Text(
                            'Jam operasional ${selected["hours"]["open"]}–${selected["hours"]["close"]} WIB · kapasitas ${selected["capacity"]}',
                          ),
                          LayoutBuilder(
                            builder: (context, limits) {
                              Widget time(bool first) => OutlinedButton(
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 6,
                                    vertical: 10,
                                  ),
                                  textStyle: const TextStyle(
                                    fontFamily: 'Plus Jakarta Sans',
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                onPressed: busy ? null : () => pickTime(first),
                                child: Text(
                                  'Waktu ${first ? "mulai" : "selesai"} \u00b7 ${(first ? start : end) ?? "Pilih waktu"} WIB',
                                  textAlign: TextAlign.center,
                                ),
                              );
                              if (limits.maxWidth < 332 ||
                                  MediaQuery.textScalerOf(context).scale(14) >
                                      18) {
                                return Column(
                                  crossAxisAlignment:
                                      CrossAxisAlignment.stretch,
                                  children: [
                                    time(true),
                                    const SizedBox(height: 12),
                                    time(false),
                                  ],
                                );
                              }
                              return Row(
                                children: [
                                  Expanded(child: time(true)),
                                  const SizedBox(width: 12),
                                  Expanded(child: time(false)),
                                ],
                              );
                            },
                          ),
                        ],
                      ],
                    ),
                    if (selected != null) ...[
                      const SizedBox(height: AppSpacing.x3),
                      SpacesSection(
                        title: '',
                        children: [
                          _ReservationChoice(
                            label: 'Tujuan reservasi',
                            value: purposes!.containsKey(purpose)
                                ? purpose
                                : null,
                            choices: purposes,
                            onChanged: busy
                                ? null
                                : (value) => setState(() => purpose = value),
                          ),
                          TextField(
                            controller: participants,
                            enabled: !busy,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              prefixIcon: Icon(Icons.people_outline),
                              labelText: 'Jumlah peserta',
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.x3),
                      const Text(
                        'Reservasi memerlukan persetujuan Admin. Ketersediaan ruang dapat berubah.',
                      ),
                      const SizedBox(height: 16),
                      if (error != null) ...[
                        SpacesFeedback(error!, error: true),
                        const SizedBox(height: AppSpacing.x3),
                      ],
                      FilledButton(
                        onPressed: busy || outcomeUnknown
                            ? null
                            : () => submit(selected),
                        style: busy
                            ? FilledButton.styleFrom(
                                disabledBackgroundColor:
                                    SmartSpacesPage.themeOf(context)
                                        .colorScheme
                                        .surfaceContainerHigh,
                              )
                            : null,
                        child: _ReservationActionLabel(
                          'Kirim pengajuan',
                          'Mengirim pengajuan…',
                          busy,
                        ),
                      ),
                    ],
                  ],
                );
              },
            ),
      ],
    );
  }
}

class _ReservationChoice extends StatelessWidget {
  const _ReservationChoice({
    required this.label,
    required this.value,
    required this.choices,
    required this.onChanged,
  });

  final String label;
  final String? value;
  final Map<String, String> choices;
  final ValueChanged<String?>? onChanged;

  @override
  Widget build(BuildContext context) => InputDecorator(
    decoration: InputDecoration(
      prefixIcon: Icon(
        label == 'Ruangan' ? Icons.apartment : Icons.menu_book_outlined,
      ),
      labelText: label,
      enabled: onChanged != null,
    ),
    child: DropdownButtonHideUnderline(
      child: DropdownButton<String>(
        value: value,
        isExpanded: true,
        itemHeight: null,
        hint: const Text('Pilih'),
        items: [
          for (final entry in choices.entries)
            DropdownMenuItem(
              value: entry.key,
              child: ConstrainedBox(
                constraints: const BoxConstraints(minHeight: 48),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: AppSpacing.x2),
                  child: Text(entry.value),
                ),
              ),
            ),
        ],
        onChanged: onChanged,
      ),
    ),
  );
}
