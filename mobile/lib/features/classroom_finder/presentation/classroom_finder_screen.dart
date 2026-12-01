import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';
import '../../reservations/reservation_repository.dart';
import '../../reservations/reservation_screens.dart';
import '../application/classroom_finder_providers.dart';
import '../domain/availability_models.dart';

class ClassroomFinderScreen extends ConsumerStatefulWidget {
  const ClassroomFinderScreen({this.onLogin, super.key});

  final VoidCallback? onLogin;

  @override
  ConsumerState<ClassroomFinderScreen> createState() =>
      _ClassroomFinderScreenState();
}

class _ClassroomFinderScreenState extends ConsumerState<ClassroomFinderScreen> {
  final _capacityController = TextEditingController();
  DateTime _date = _jakartaToday();
  TimeOfDay? _startTime;
  TimeOfDay? _endTime;
  String? _buildingId;
  AvailabilityResult? _result;
  ClassroomSearch? _searchedWith;
  Object? _error;
  Map<String, String> _fieldErrors = const {};
  bool _searching = false;

  @override
  void dispose() {
    _capacityController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final buildings = ref.watch(classroomBuildingsProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Cari Kelas Kosong')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.x4,
            AppSpacing.x3,
            AppSpacing.x4,
            AppSpacing.x8,
          ),
          children: [
            Text(
              'Cari ruang kelas tanpa bentrok pada jadwal yang tercatat.',
              style: Theme.of(context).textTheme.bodyLarge
                  ?.copyWith(color: AppColors.textSecondary),
            ),
            const SizedBox(height: AppSpacing.x2),
            const _Notice(
              icon: Icons.info_outline_rounded,
              text: 'Semua waktu menggunakan WIB. Hasil menunjukkan jadwal yang tercatat dan bukan kepastian bahwa ruangan secara fisik sedang kosong.',
            ),
            const SizedBox(height: AppSpacing.x4),
            _DateField(value: _date, onTap: _chooseDate),
            const SizedBox(height: AppSpacing.x3),
            Row(
              children: [
                Expanded(
                  child: _TimeField(
                    label: 'Mulai (WIB)',
                    value: _startTime,
                    error: _fieldErrors['start_time'],
                    onTap: () => _chooseTime(isStart: true),
                  ),
                ),
                const SizedBox(width: AppSpacing.x3),
                Expanded(
                  child: _TimeField(
                    label: 'Selesai (WIB)',
                    value: _endTime,
                    error: _fieldErrors['end_time'],
                    onTap: () => _chooseTime(isStart: false),
                  ),
                ),
              ],
            ),
            if (_fieldErrors['time_range'] != null) ...[
              const SizedBox(height: AppSpacing.x1),
              Text(
                _fieldErrors['time_range']!,
                style: const TextStyle(color: AppColors.error, fontSize: 12),
              ),
            ],
            const SizedBox(height: AppSpacing.x3),
            buildings.when(
              loading: () => const InputDecorator(
                decoration: InputDecoration(
                  labelText: 'Gedung',
                  border: OutlineInputBorder(),
                ),
                child: LinearProgressIndicator(),
              ),
              error: (_, _) => Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Daftar gedung tidak dapat dimuat. Pencarian tanpa filter gedung tetap tersedia.',
                    style: TextStyle(color: AppColors.textSecondary),
                  ),
                  TextButton(
                    onPressed: () => ref.invalidate(classroomBuildingsProvider),
                    child: const Text('Muat ulang daftar gedung'),
                  ),
                ],
              ),
              data: (items) => DropdownButtonFormField<String>(
                initialValue: _buildingId,
                decoration: const InputDecoration(
                  labelText: 'Gedung (opsional)',
                  border: OutlineInputBorder(),
                ),
                items: [
                  const DropdownMenuItem<String>(
                    child: Text('Semua gedung yang memenuhi syarat'),
                  ),
                  ...items.map(
                    (building) => DropdownMenuItem<String>(
                      value: building.id,
                      child: Text(
                        building.name,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ),
                ],
                onChanged: _searching
                    ? null
                    : (value) => setState(() {
                        _buildingId = value;
                        _clearResult();
                      }),
              ),
            ),
            const SizedBox(height: AppSpacing.x3),
            TextField(
              controller: _capacityController,
              enabled: !_searching,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              decoration: InputDecoration(
                labelText: 'Kapasitas minimum (opsional)',
                helperText: 'Masukkan jumlah orang minimum.',
                errorText: _fieldErrors['min_capacity'],
                border: const OutlineInputBorder(),
              ),
              onChanged: (_) => setState(_clearResult),
            ),
            const SizedBox(height: AppSpacing.x4),
            FilledButton.icon(
              onPressed: _searching ? null : _search,
              icon: _searching
                  ? const SizedBox.square(
                      dimension: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Icon(Icons.search_rounded),
              label: Text(_searching ? 'Mencari…' : 'Cari ruang kelas'),
            ),
            if (_error != null) ...[
              const SizedBox(height: AppSpacing.x3),
              _ErrorPanel(
                error: _error!,
                onLogin: widget.onLogin,
                onRetry: _searching ? null : _search,
              ),
            ],
            if (_result != null) ...[
              const SizedBox(height: AppSpacing.x6),
              _ResultsPanel(result: _result!, search: _searchedWith!),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _chooseDate() async {
    final today = _jakartaToday();
    final selected = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: DateTime(2000),
      lastDate: DateTime(2100),
      helpText: 'Pilih tanggal pencarian (WIB)',
      cancelText: 'Batal',
      confirmText: 'Pilih',
      currentDate: today,
    );
    if (selected != null && mounted) {
      setState(() {
        _date = DateTime(selected.year, selected.month, selected.day);
        _clearResult();
      });
    }
  }

  Future<void> _chooseTime({required bool isStart}) async {
    final selected = await showTimePicker(
      context: context,
      initialTime:
          (isStart ? _startTime : _endTime) ??
          const TimeOfDay(hour: 8, minute: 0),
      helpText: isStart
          ? 'Pilih waktu mulai (WIB)'
          : 'Pilih waktu selesai (WIB)',
      cancelText: 'Batal',
      confirmText: 'Pilih',
    );
    if (selected != null && mounted) {
      setState(() {
        if (isStart) {
          _startTime = selected;
        } else {
          _endTime = selected;
        }
        _fieldErrors = const {};
        _clearResult();
      });
    }
  }

  Future<void> _search() async {
    if (_searching) return;
    FocusManager.instance.primaryFocus?.unfocus();
    final errors = <String, String>{};
    if (_startTime == null) errors['start_time'] = 'Pilih waktu mulai.';
    if (_endTime == null) errors['end_time'] = 'Pilih waktu selesai.';
    if (_startTime != null &&
        _endTime != null &&
        _minutes(_endTime!) <= _minutes(_startTime!)) {
      errors['time_range'] = 'Waktu selesai harus setelah waktu mulai.';
    }
    final capacityText = _capacityController.text.trim();
    final capacity = capacityText.isEmpty ? null : int.tryParse(capacityText);
    if (capacityText.isNotEmpty &&
        (capacity == null || capacity < 1 || capacity > 65535)) {
      errors['min_capacity'] = 'Masukkan kapasitas antara 1 dan 65.535.';
    }
    if (errors.isNotEmpty) {
      setState(() {
        _fieldErrors = errors;
        _error = null;
        _result = null;
      });
      return;
    }

    final search = ClassroomSearch(
      date: _date,
      startTime: _timeText(_startTime!),
      endTime: _timeText(_endTime!),
      buildingId: _buildingId,
      minCapacity: capacity,
    );
    setState(() {
      _searching = true;
      _error = null;
      _result = null;
      _fieldErrors = const {};
    });
    try {
      final result = await ref
          .read(classroomAvailabilityRepositoryProvider)
          .search(search);
      if (!mounted) return;
      setState(() {
        _result = result;
        _searchedWith = search;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _error = error);
    } finally {
      if (mounted) setState(() => _searching = false);
    }
  }

  void _clearResult() {
    _result = null;
    _searchedWith = null;
    _error = null;
  }
}

class _DateField extends StatelessWidget {
  const _DateField({required this.value, required this.onTap});
  final DateTime value;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    label: 'Tanggal pencarian ${_dateLabel(value)} WIB',
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(AppRadius.control),
      child: InputDecorator(
        decoration: const InputDecoration(
          labelText: 'Tanggal (WIB)',
          border: OutlineInputBorder(),
          suffixIcon: Icon(Icons.calendar_month_outlined),
        ),
        child: Text(_dateLabel(value)),
      ),
    ),
  );
}

class _TimeField extends StatelessWidget {
  const _TimeField({
    required this.label,
    required this.value,
    required this.onTap,
    this.error,
  });
  final String label;
  final TimeOfDay? value;
  final VoidCallback onTap;
  final String? error;

  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    label:
        '$label${value == null ? ', belum dipilih' : ', ${_timeText(value!)}'}',
    child: InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(AppRadius.control),
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: label,
          errorText: error,
          border: const OutlineInputBorder(),
          suffixIcon: const Icon(Icons.access_time_rounded),
        ),
        child: Text(value == null ? 'Pilih waktu' : _timeText(value!)),
      ),
    ),
  );
}

class _Notice extends StatelessWidget {
  const _Notice({required this.icon, required this.text});
  final IconData icon;
  final String text;
  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.all(AppSpacing.x3),
    decoration: BoxDecoration(
      color: AppColors.brandTint,
      borderRadius: BorderRadius.circular(AppRadius.control),
    ),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 20, color: AppColors.brandDeep),
        const SizedBox(width: AppSpacing.x2),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(color: AppColors.textPrimary),
          ),
        ),
      ],
    ),
  );
}

class _ResultsPanel extends ConsumerWidget {
  const _ResultsPanel({required this.result, required this.search});
  final AvailabilityResult result;
  final ClassroomSearch search;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final date = search.dateQuery;
    final rooms = result.items.isEmpty
        ? null
        : ref.watch(reservableRooms(date)).asData?.value;
    final eligibleIds = rooms?.map((room) => room['id']).toSet() ?? {};
    final coverage = result.coverage;
    final noEligible = coverage.eligible == 0;
    final noCoverage = coverage.eligible > 0 && coverage.withSchedule == 0;
    final noCandidates = result.items.isEmpty && !noEligible && !noCoverage;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Hasil pencarian',
          style: Theme.of(context).textTheme.titleLarge
              ?.copyWith(fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: AppSpacing.x1),
        Text(
          '${_dateLabel(search.date)} · ${search.startTime}–${search.endTime} WIB',
          style: const TextStyle(color: AppColors.textSecondary),
        ),
        const SizedBox(height: AppSpacing.x3),
        _Notice(
          icon: coverage.completenessVerified
              ? Icons.verified_outlined
              : Icons.info_outline_rounded,
          text: coverage.completenessVerified
              ? 'Cakupan jadwal dinyatakan lengkap oleh layanan untuk periode ini. Hasil tetap berdasarkan jadwal, bukan kondisi fisik ruang.'
              : 'Kelengkapan jadwal belum terverifikasi. Hasil hanya mencerminkan jadwal yang tercatat; ketiadaan bentrok bukan kepastian ruang kosong.',
        ),
        const SizedBox(height: AppSpacing.x3),
        Text(
          'Cakupan: ${coverage.withSchedule} dari ${coverage.eligible} ruang memenuhi syarat memiliki jadwal terkait.',
          style: const TextStyle(color: AppColors.textSecondary),
        ),
        const SizedBox(height: AppSpacing.x3),
        TextButton(
          onPressed: () => Navigator.push<void>(
            context,
            MaterialPageRoute(builder: (_) => const ReservationsScreen()),
          ),
          child: const Text('Buka Reservasi Ruangan'),
        ),
        if (noEligible)
          _EmptyResult(
            icon: Icons.meeting_room_outlined,
            text:
                'Belum ada ruang kelas yang memenuhi syarat untuk filter ini.',
          )
        else if (noCoverage)
          _EmptyResult(
            icon: Icons.event_busy_outlined,
            text: 'Data jadwal untuk periode ini belum tersedia pada ruang yang memenuhi syarat.',
          )
        else if (noCandidates)
          _EmptyResult(icon: Icons.search_off_rounded, text: result.message)
        else ...[
          for (final room in result.items) ...[
            _RoomResultTile(room: room),
            if (eligibleIds.contains(room.id))
              TextButton(
                onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => ReservationForm(
                      initialRoom: room.id,
                      initialDate: search.date,
                      initialStart: search.startTime,
                      initialEnd: search.endTime,
                    ),
                  ),
                ),
                child: const Text('Periksa pilihan reservasi'),
              ),
            const SizedBox(height: AppSpacing.x2),
          ],
        ],
      ],
    );
  }
}

class _RoomResultTile extends StatelessWidget {
  const _RoomResultTile({required this.room});
  final AvailableClassroom room;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            room.name,
            style: Theme.of(context).textTheme.titleMedium
                ?.copyWith(fontWeight: FontWeight.w800),
          ),
          if (room.code != null) ...[
            const SizedBox(height: AppSpacing.x1),
            Text(
              room.code!,
              style: const TextStyle(color: AppColors.textSecondary),
            ),
          ],
          const SizedBox(height: AppSpacing.x2),
          Text('${room.building} · ${room.floor}'),
          const SizedBox(height: AppSpacing.x2),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                Icons.info_outline,
                size: 18,
                color: AppColors.warning,
              ),
              const SizedBox(width: AppSpacing.x2),
              Expanded(
                child: Text(
                  room.status,
                  style: const TextStyle(
                    color: AppColors.textPrimary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    ),
  );
}

class _EmptyResult extends StatelessWidget {
  const _EmptyResult({required this.icon, required this.text});
  final IconData icon;
  final String text;
  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x5),
      child: Column(
        children: [
          Icon(icon, color: AppColors.textMuted, size: 30),
          const SizedBox(height: AppSpacing.x2),
          Text(text, textAlign: TextAlign.center),
        ],
      ),
    ),
  );
}

class _ErrorPanel extends StatelessWidget {
  const _ErrorPanel({required this.error, required this.onRetry, this.onLogin});
  final Object error;
  final VoidCallback? onRetry;
  final VoidCallback? onLogin;
  @override
  Widget build(BuildContext context) {
    final apiError = error is ApiException ? error as ApiException : null;
    final message = switch (apiError?.failure) {
      ApiFailure.unauthenticated =>
        'Sesi masuk telah berakhir. Masuk kembali untuk mencari ruang.',
      ApiFailure.accessDenied =>
        'Akun ini tidak memiliki akses ke pencarian ruang.',
      ApiFailure.validation => _validationMessage(apiError!),
      ApiFailure.rateLimited =>
        'Terlalu banyak pencarian. Tunggu sebentar lalu coba lagi.',
      ApiFailure.connection =>
        'Tidak dapat terhubung ke UniPath. Periksa jaringan Anda.',
      ApiFailure.server => 'Layanan pencarian ruang sedang mengalami kendala.',
      _ => 'Pencarian ruang gagal dimuat. Periksa informasi lalu coba lagi.',
    };
    final needsLogin = apiError?.failure == ApiFailure.unauthenticated;
    return Container(
      padding: const EdgeInsets.all(AppSpacing.x4),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF7ED),
        border: Border.all(color: AppColors.warning),
        borderRadius: BorderRadius.circular(AppRadius.card),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(message),
          if (needsLogin && onLogin != null)
            TextButton(onPressed: onLogin, child: const Text('Masuk kembali'))
          else if (onRetry != null)
            TextButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh_rounded),
              label: const Text('Coba lagi'),
            ),
        ],
      ),
    );
  }
}

String _validationMessage(ApiException error) {
  final messages = error.errors.values
      .where((value) => value.isNotEmpty)
      .toList();
  if (messages.isNotEmpty) return messages.join('\n');
  return error.message ??
      'Periksa kembali tanggal dan rentang waktu pencarian.';
}

DateTime _jakartaToday() {
  final now = DateTime.now().toUtc().add(const Duration(hours: 7));
  return DateTime(now.year, now.month, now.day);
}

int _minutes(TimeOfDay time) => time.hour * 60 + time.minute;

String _timeText(TimeOfDay time) =>
    '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';

String _dateLabel(DateTime date) {
  const months = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
  ];
  const weekdays = [
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
    'Minggu',
  ];
  return '${weekdays[date.weekday - 1]}, ${date.day} ${months[date.month - 1]} ${date.year}';
}
