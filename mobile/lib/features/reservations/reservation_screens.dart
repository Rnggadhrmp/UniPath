import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import 'reservation_repository.dart';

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

Widget _retry(Object e, VoidCallback action) => Column(
  mainAxisSize: MainAxisSize.min,
  children: [
    Text(reservationError(e)),
    TextButton(onPressed: action, child: const Text('Coba lagi')),
  ],
);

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
    return Scaffold(
      appBar: AppBar(
        title: const Text('Reservasi Saya'),
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            onPressed: () => ref.invalidate(provider),
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            FilledButton.icon(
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
            ref
                .watch(provider)
                .when(
                  loading: () =>
                      const Center(child: CircularProgressIndicator()),
                  error: (e, _) => _retry(e, () => ref.invalidate(provider)),
                  data: (data) => Column(
                    children: [
                      if (data.items.isEmpty)
                        const Padding(
                          padding: EdgeInsets.all(24),
                          child: Text('Belum ada pengajuan reservasi.'),
                        ),
                      for (final r in data.items)
                        Card(
                          child: ListTile(
                            title: Text(
                              r.room.isEmpty ? 'Ruang tidak tersedia' : r.room,
                            ),
                            subtitle: Text(
                              '${_interval(r)}\n${r.purpose} · ${r.status}',
                            ),
                            onTap: () => Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (_) =>
                                    ReservationDetailScreen(id: r.id),
                              ),
                            ),
                          ),
                        ),
                      if (data.last > 1)
                        Wrap(
                          children: [
                            TextButton(
                              onPressed: page > 1
                                  ? () => setState(() => page--)
                                  : null,
                              child: const Text('Sebelumnya'),
                            ),
                            Text('Halaman $page dari ${data.last}'),
                            TextButton(
                              onPressed: page < data.last
                                  ? () => setState(() => page++)
                                  : null,
                              child: const Text('Berikutnya'),
                            ),
                          ],
                        ),
                    ],
                  ),
                ),
          ],
        ),
      ),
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
      builder: (ctx) => AlertDialog(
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
            child: const Text('Batalkan pengajuan'),
          ),
        ],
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
    return Scaffold(
      appBar: AppBar(title: const Text('Detail reservasi')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (error != null) Text(error!),
            ref
                .watch(p)
                .when(
                  loading: () =>
                      const Center(child: CircularProgressIndicator()),
                  error: (e, _) => _retry(e, () => ref.invalidate(p)),
                  data: (r) => Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        r.room.isEmpty ? 'Ruang tidak tersedia' : r.room,
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                      Text(_interval(r)),
                      Text('${r.purpose} · ${r.count} peserta'),
                      Text('Status · ${r.status}'),
                      const Divider(),
                      Text(
                        'Riwayat keputusan',
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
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
                      if (r.canCancel)
                        OutlinedButton(
                          onPressed: busy ? null : cancel,
                          child: const Text('Batalkan pengajuan'),
                        ),
                    ],
                  ),
                ),
          ],
        ),
      ),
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
      context: context,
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
      final r = await ref.read(reservationRepo).submit({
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
    return Scaffold(
      appBar: AppBar(title: const Text('Ajukan Reservasi')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          children: [
            const Text(
              'Pengajuan perlu persetujuan admin. Jadwal tercatat belum menjamin ruang kosong.',
            ),
            OutlinedButton(
              onPressed: busy ? null : pickDay,
              child: Text('Tanggal (WIB) · ${_date(date)}'),
            ),
            ref
                .watch(provider)
                .when(
                  loading: () =>
                      const Center(child: CircularProgressIndicator()),
                  error: (e, _) => _retry(e, () => ref.invalidate(provider)),
                  data: (options) {
                    if (options.isEmpty) {
                      return const Text(
                        'Belum ada ruang yang dapat diajukan pada tanggal ini.',
                      );
                    }
                    final selected = options
                        .where((r) => r['id'] == room)
                        .firstOrNull;
                    return Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (room != null && selected == null)
                          const Text(
                            'Ruang dari pencarian tidak memenuhi kebijakan reservasi untuk tanggal ini.',
                          ),
                        DropdownButton<String>(
                          isExpanded: true,
                          value: selected?['id'],
                          hint: const Text('Pilih ruangan'),
                          items: options
                              .map(
                                (o) => DropdownMenuItem<String>(
                                  value: o['id'],
                                  child: Text(
                                    '${o["building"]} · ${o["code"]} · ${o["name"]}',
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              )
                              .toList(),
                          onChanged: busy
                              ? null
                              : (v) => setState(() {
                                  room = v;
                                  purpose = null;
                                }),
                        ),
                        if (selected != null) ...[
                          Text(
                            'Jam operasional ${selected["hours"]["open"]}–${selected["hours"]["close"]} WIB · kapasitas ${selected["capacity"]}',
                          ),
                          OutlinedButton(
                            onPressed: busy ? null : () => pickTime(true),
                            child: Text(
                              'Waktu mulai · ${start ?? "Pilih waktu"} WIB',
                            ),
                          ),
                          OutlinedButton(
                            onPressed: busy ? null : () => pickTime(false),
                            child: Text(
                              'Waktu selesai · ${end ?? "Pilih waktu"} WIB',
                            ),
                          ),
                          DropdownButton<String>(
                            isExpanded: true,
                            value:
                                (selected['purposes'] as Map).containsKey(
                                  purpose,
                                )
                                ? purpose
                                : null,
                            hint: const Text('Tujuan reservasi'),
                            items: (selected['purposes'] as Map).entries
                                .map(
                                  (e) => DropdownMenuItem<String>(
                                    value: e.key,
                                    child: Text(e.value),
                                  ),
                                )
                                .toList(),
                            onChanged: busy
                                ? null
                                : (v) => setState(() => purpose = v),
                          ),
                          TextField(
                            controller: participants,
                            enabled: !busy,
                            keyboardType: TextInputType.number,
                            decoration: const InputDecoration(
                              labelText: 'Jumlah peserta',
                            ),
                          ),
                          if (error != null)
                            Text(
                              error!,
                              style: TextStyle(
                                color: Theme.of(context).colorScheme.error,
                              ),
                            ),
                          FilledButton(
                            onPressed: busy || outcomeUnknown
                                ? null
                                : () => submit(selected),
                            child: Text(
                              busy ? 'Mengirim pengajuan…' : 'Kirim pengajuan',
                            ),
                          ),
                        ],
                      ],
                    );
                  },
                ),
          ],
        ),
      ),
    );
  }
}
