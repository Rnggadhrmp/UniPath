import '../../navigation/presentation/building_navigation_screen.dart';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';
import '../../reservations/reservation_repository.dart';
import '../../reservations/reservation_screens.dart';
import '../../reservations/smart_spaces_widgets.dart';
import '../../reservations/space_form_widgets.dart';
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
    return SmartSpacesPage(
      title: 'Cari ruang',
      children: [
        if (MediaQuery.textScalerOf(context).scale(16) < 26) const _RoomHero(),
        const SpaceHeading('Waktu penggunaan', 'WIB'),
        SpaceSurface(
          children: [
            SpaceDateField(
              value: _date,
              onTap: _searching ? null : _chooseDate,
            ),
            const Divider(height: 1, indent: 16, endIndent: 16),
            LayoutBuilder(
              builder: (context, constraints) {
                final start = _TimeField(
                  label: 'Mulai (WIB)',
                  value: _startTime,
                  error: _fieldErrors['start_time'],
                  onTap: _searching ? null : () => _chooseTime(isStart: true),
                );
                final end = _TimeField(
                  label: 'Selesai (WIB)',
                  value: _endTime,
                  error: _fieldErrors['end_time'],
                  onTap: _searching ? null : () => _chooseTime(isStart: false),
                );
                if (constraints.maxWidth < 324 ||
                    MediaQuery.textScalerOf(context).scale(14) > 18) {
                  return Column(
                    children: [
                      start,
                      const SizedBox(height: AppSpacing.x3),
                      end,
                    ],
                  );
                }
                return Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(child: start),
                    Container(
                      width: 1,
                      height: 60,
                      color: Theme.of(context).colorScheme.outline,
                    ),
                    Expanded(child: end),
                  ],
                );
              },
            ),
            if (_fieldErrors['time_range'] != null) ...[
              const SizedBox(height: AppSpacing.x1),
              SpacesFeedback(_fieldErrors['time_range']!, error: true),
            ],
          ],
        ),
        const SpaceHeading('Kebutuhan ruang', 'Opsional'),
        SpaceSurface(
          children: [
            SpaceStepper(
              controller: _capacityController,
              enabled: !_searching,
              onChange: () => setState(() {
                _clearResult();
                _fieldErrors = {..._fieldErrors}..remove('min_capacity');
              }),
            ),
            if (_fieldErrors['min_capacity'] case final error?)
              SpacesFeedback(error, error: true),
            const Divider(height: 1, indent: 16, endIndent: 16),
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
                  Text(
                    'Daftar gedung tidak dapat dimuat. Pencarian tanpa filter gedung tetap tersedia.',
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.onSurfaceVariant,
                    ),
                  ),
                  TextButton(
                    onPressed: () => ref.invalidate(classroomBuildingsProvider),
                    child: const Text('Muat ulang daftar gedung'),
                  ),
                ],
              ),
              data: (items) => DropdownButtonFormField<String>(
                isExpanded: true,
                initialValue: _buildingId,
                itemHeight: null,
                decoration: const InputDecoration(
                  prefixIcon: Icon(Icons.apartment_rounded),
                  border: InputBorder.none,
                  enabledBorder: InputBorder.none,
                  disabledBorder: InputBorder.none,
                  contentPadding: EdgeInsets.fromLTRB(0, 16, 16, 16),
                ),
                items: [
                  const DropdownMenuItem<String>(child: Text('Semua gedung')),
                  ...items.map(
                    (building) => DropdownMenuItem<String>(
                      value: building.id,
                      child: Text(building.name, softWrap: true),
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
          ],
        ),
        const SizedBox(height: AppSpacing.x4),
        const Padding(
          padding: EdgeInsets.symmetric(vertical: 8),
          child: Row(
            children: [
              Icon(Icons.info_outline, size: 18),
              SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Ketersediaan fisik perlu dicek di lokasi.',
                  style: TextStyle(fontSize: 13),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        _SearchAction(searching: _searching, onSearch: _search),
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
    );
  }

  Future<void> _chooseDate() async {
    final today = _jakartaToday();
    final selected = await showDatePicker(
      context: context,
      builder: spacesPickerTheme,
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
      builder: spacesPickerTheme,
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

class _SearchAction extends StatelessWidget {
  const _SearchAction({required this.searching, required this.onSearch});

  final bool searching;
  final VoidCallback onSearch;
  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final button = FilledButton.icon(
      style: spaceActionStyle(context, searching),
      onPressed: searching ? null : onSearch,
      icon: SizedBox.square(
        dimension: 24,
        child: searching
            ? Center(
                child: SizedBox.square(
                  dimension: 18,
                  child: CircularProgressIndicator(
                    color: colors.onSurface,
                    strokeWidth: 2,
                  ),
                ),
              )
            : const Icon(Icons.search_rounded),
      ),
      label: Stack(
        alignment: Alignment.center,
        children: [
          Visibility(
            visible: !searching,
            maintainSize: true,
            maintainAnimation: true,
            maintainState: true,
            child: const Text('Cari ruang kelas', textAlign: TextAlign.center),
          ),
          if (searching)
            Text('Mencari…', style: TextStyle(color: colors.onSurface)),
        ],
      ),
    );
    return Semantics(
      liveRegion: searching,
      label: searching ? 'Pencarian ruang sedang berlangsung' : null,
      child: searching
          ? ExcludeSemantics(child: button)
          : SpaceGloss(child: button),
    );
  }
}

class _RoomHero extends StatelessWidget {
  const _RoomHero();
  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, c) {
      final stack =
          c.maxWidth < 330 || MediaQuery.textScalerOf(context).scale(16) > 17;
      final art = SvgPicture.asset(
        spaceRoomAsset,
        width: stack ? 130 : 166,
        excludeFromSemantics: true,
      );
      const copy = Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            'RUANG KELAS',
            style: TextStyle(
              color: Color(0xffcbc3ff),
              fontSize: 11,
              fontWeight: FontWeight.w800,
            ),
          ),
          SizedBox(height: 10),
          Text(
            'Pilih waktumu',
            style: TextStyle(
              color: Colors.white,
              fontSize: 21,
              fontWeight: FontWeight.w800,
            ),
          ),
          SizedBox(height: 8),
          Text(
            'Cari ruang berdasarkan jadwal yang tercatat.',
            style: TextStyle(color: Color(0xffe9e4ff), fontSize: 13),
          ),
        ],
      );
      return Container(
        constraints: const BoxConstraints(minHeight: 156),
        padding: const EdgeInsets.fromLTRB(18, 6, 6, 6),
        decoration: BoxDecoration(
          color: const Color(0xff302454),
          borderRadius: BorderRadius.circular(22),
        ),
        child: stack
            ? Column(children: [art, copy, const SizedBox(height: 12)])
            : Row(
                children: [
                  const Expanded(child: copy),
                  art,
                ],
              ),
      );
    },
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
  final VoidCallback? onTap;
  final String? error;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    return Semantics(
      button: true,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(fontSize: 13, color: c.onSurfaceVariant),
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      value == null ? 'Pilih waktu' : _timeText(value!),
                      style: TextStyle(
                        color: c.primary,
                        fontSize: value == null ? 16 : 22,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  Icon(Icons.access_time, size: 18, color: c.primary),
                ],
              ),
              if (error != null) Text(error!, style: TextStyle(color: c.error)),
            ],
          ),
        ),
      ),
    );
  }
}

class _ResultsPanel extends ConsumerWidget {
  const _ResultsPanel({required this.result, required this.search});
  final AvailabilityResult result;
  final ClassroomSearch search;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final date = search.dateQuery;
    final choices = result.items.isEmpty
        ? null
        : ref.watch(reservableRooms(date));
    final rooms = choices?.asData?.value;
    final optionsById = {
      for (final room in rooms ?? <Payload>[]) room['id']: room,
    };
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
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: const Color(0xff302454),
            borderRadius: BorderRadius.circular(18),
          ),
          child: Row(
            children: [
              const Icon(
                Icons.calendar_month_outlined,
                color: Color(0xffdcd5ff),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      spaceDateLabel(search.date),
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      '${search.startTime}–${search.endTime} WIB${search.minCapacity == null ? '' : ' · Min. ${search.minCapacity} orang'}',
                      style: const TextStyle(
                        color: Color(0xffe8e4ff),
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.x3),
        SpacesFeedback(
          coverage.completenessVerified
              ? 'Cakupan jadwal dinyatakan lengkap oleh layanan untuk periode ini. Hasil tetap berdasarkan jadwal, bukan kondisi fisik ruang.'
              : 'Kelengkapan jadwal belum terverifikasi. Hasil hanya mencerminkan jadwal yang tercatat; ketiadaan bentrok bukan kepastian ruang kosong.',
        ),
        const SizedBox(height: AppSpacing.x3),
        Text(
          'Cakupan: ${coverage.withSchedule} dari ${coverage.eligible} ruang memenuhi syarat memiliki jadwal terkait.',
          style: TextStyle(
            color: Theme.of(context).colorScheme.onSurfaceVariant,
          ),
        ),
        const SizedBox(height: AppSpacing.x3),
        TextButton(
          onPressed: () => Navigator.push<void>(
            context,
            MaterialPageRoute(builder: (_) => const ReservationsScreen()),
          ),
          child: const Text('Buka Reservasi Ruangan'),
        ),
        if (choices?.isLoading == true)
          const LinearProgressIndicator(
            semanticsLabel: 'Memeriksa pilihan reservasi',
          ),
        if (choices?.hasError == true) ...[
          const SpacesFeedback(
            'Pilihan reservasi belum dapat dimuat.',
            error: true,
          ),
          TextButton(
            onPressed: () => ref.invalidate(reservableRooms(date)),
            child: const Text('Muat ulang pilihan reservasi'),
          ),
        ],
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
            _RoomResultTile(
              checked: choices?.hasValue == true,
              room: room,
              capacity: optionsById[room.id]?['capacity'] as int?,
              onReserve: optionsById.containsKey(room.id)
                  ? () => Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => ReservationForm(
                          initialRoom: room.id,
                          initialDate: search.date,
                          initialStart: search.startTime,
                          initialEnd: search.endTime,
                        ),
                      ),
                    )
                  : null,
            ),
            const SizedBox(height: AppSpacing.x2),
          ],
        ],
      ],
    );
  }
}

class _RoomResultTile extends StatelessWidget {
  const _RoomResultTile({
    required this.checked,
    required this.room,
    this.capacity,
    this.onReserve,
  });
  final bool checked;
  final AvailableClassroom room;
  final int? capacity;
  final VoidCallback? onReserve;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Divider(height: 24),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (room.code != null) ...[
              Container(
                width: 60,
                padding: const EdgeInsets.symmetric(
                  vertical: 14,
                  horizontal: 4,
                ),
                decoration: BoxDecoration(
                  color: c.primary.withValues(alpha: .1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  room.code!,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: c.onPrimaryContainer,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              const SizedBox(width: 12),
            ],
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    room.name,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text('${room.building} \u00b7 ${room.floor}'),
                  ExhibitionRoomLink(
                    id: room.id,
                    name: room.name,
                    building: room.building,
                  ),
                  if (capacity != null)
                    Text(
                      'Kapasitas $capacity orang',
                      style: TextStyle(color: c.onSurfaceVariant, fontSize: 13),
                    ),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Text(
          room.status,
          style: TextStyle(
            color: c.brightness == Brightness.dark
                ? const Color(0xff76e3be)
                : const Color(0xff096850),
            fontWeight: FontWeight.w600,
          ),
        ),
        if (checked && onReserve == null)
          const Padding(
            padding: EdgeInsets.only(top: 12),
            child: Text("Tidak tersedia untuk pengajuan"),
          ),
        if (onReserve != null)
          TextButton(
            onPressed: onReserve,
            child: const Row(
              children: [
                Expanded(child: Text('Periksa pilihan reservasi')),
                Icon(Icons.chevron_right),
              ],
            ),
          ),
      ],
    );
  }
}

class _EmptyResult extends StatelessWidget {
  const _EmptyResult({required this.icon, required this.text});
  final IconData icon;
  final String text;
  @override
  Widget build(BuildContext context) => Column(
    children: [
      SvgPicture.asset(spaceRoomAsset, width: 178, excludeFromSemantics: true),
      const SizedBox(height: 16),
      Icon(icon, size: 20, color: Theme.of(context).colorScheme.primary),
      Text(
        text,
        textAlign: TextAlign.center,
        style: Theme.of(context).textTheme.titleMedium,
      ),
    ],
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
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SpacesFeedback(message, error: true),
        if (needsLogin && onLogin != null)
          TextButton(
            style: TextButton.styleFrom(minimumSize: const Size.square(48)),
            onPressed: onLogin,
            child: const Text('Masuk kembali'),
          )
        else if (onRetry != null)
          TextButton.icon(
            style: TextButton.styleFrom(minimumSize: const Size.square(48)),
            onPressed: onRetry,
            icon: const Icon(Icons.refresh_rounded),
            label: const Text('Coba lagi'),
          ),
      ],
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
