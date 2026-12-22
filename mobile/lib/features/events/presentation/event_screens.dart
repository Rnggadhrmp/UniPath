import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/widgets/care_v4.dart';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/campus_service_page.dart';
import '../application/event_providers.dart';
import '../domain/event_models.dart';
import '../domain/event_calendar_dates.dart';
import 'event_calendar_grid.dart';
import '../../auth/application/auth_controller.dart';
import '../../../core/widgets/service_feedback.dart';
import 'event_registration.dart';

class CampusEventsScreen extends ConsumerStatefulWidget {
  const CampusEventsScreen({super.key});

  @override
  ConsumerState<CampusEventsScreen> createState() => _CampusEventsScreenState();
}

class _CampusEventsScreenState extends ConsumerState<CampusEventsScreen> {
  String? _category;
  String? _period = 'upcoming';
  int _page = 1;
  bool _showCalendar = false;
  DateTime _selectedDay = jakartaCalendarDay(DateTime.now());

  EventListFilter get _filter =>
      (category: _category, period: _period, page: _page);

  @override
  Widget build(BuildContext context) {
    final events = _showCalendar
        ? null
        : ref.watch(campusEventsProvider(_filter));
    final categories = ref.watch(eventCategoriesProvider);
    return CarePage(
      title: 'Agenda kampus',
      body: LayoutBuilder(
        builder: (context, constraints) => Column(
          children: [
            ConstrainedBox(
              constraints: BoxConstraints(maxHeight: constraints.maxHeight / 2),
              child: SingleChildScrollView(
                primary: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(
                    AppSpacing.x5,
                    AppSpacing.x3,
                    AppSpacing.x5,
                    0,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (ref.watch(authControllerProvider).user?.isStudent ==
                          true)
                        Align(
                          alignment: Alignment.centerRight,
                          child: TextButton.icon(
                            onPressed: () => Navigator.push(
                              context,
                              MaterialPageRoute<void>(
                                builder: (_) => const MyEvents(),
                              ),
                            ),
                            icon: const Icon(Icons.event_available_outlined),
                            label: const Text('Event Saya'),
                          ),
                        ),
                      _ViewSelector(
                        calendar: _showCalendar,
                        onChanged: (v) => setState(() => _showCalendar = v),
                      ),
                      const SizedBox(height: AppSpacing.x2),
                      if (!_showCalendar)
                        Row(
                          children: [
                            Expanded(
                              child: _PeriodChip(
                                label: 'Semua',
                                value: null,
                                selected: _period,
                                onSelected: _selectPeriod,
                              ),
                            ),
                            Expanded(
                              child: _PeriodChip(
                                label: 'Akan datang',
                                value: 'upcoming',
                                selected: _period,
                                onSelected: _selectPeriod,
                              ),
                            ),
                            Expanded(
                              child: _PeriodChip(
                                label: 'Selesai',
                                value: 'past',
                                selected: _period,
                                onSelected: _selectPeriod,
                              ),
                            ),
                          ],
                        ),
                      categories.when(
                        loading: () => const Padding(
                          padding: EdgeInsets.all(AppSpacing.x2),
                          child: ServiceProgress('Memuat kategori…'),
                        ),
                        error: (_, _) => OutlinedButton(
                          onPressed: () =>
                              ref.invalidate(eventCategoriesProvider),
                          child: const Text('Muat ulang kategori'),
                        ),
                        data: (items) => items.isEmpty
                            ? const SizedBox.shrink()
                            : Padding(
                                padding: const EdgeInsets.only(
                                  top: AppSpacing.x2,
                                ),
                                child: DropdownButtonFormField<String>(
                                  key: ValueKey(_category),
                                  isExpanded: true,
                                  itemHeight: null,
                                  initialValue: items.contains(_category)
                                      ? _category
                                      : '',
                                  decoration: const InputDecoration(
                                    labelText: 'Kategori',
                                    prefixIcon: Icon(Icons.category_outlined),
                                  ),
                                  items: [
                                    const DropdownMenuItem(
                                      value: '',
                                      child: Text('Semua kategori'),
                                    ),
                                    ...items.map(
                                      (item) => DropdownMenuItem(
                                        value: item,
                                        child: Text(item),
                                      ),
                                    ),
                                  ],
                                  onChanged: (value) => setState(() {
                                    _category = value == '' ? null : value;
                                    _page = 1;
                                  }),
                                ),
                              ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.x2),
            Expanded(
              child: _showCalendar
                  ? Consumer(
                      builder: (context, ref, _) => _calendar(context, ref),
                    )
                  : events!.when(
                      loading: () => const Center(
                        child: ServiceProgress('Memuat kegiatan…'),
                      ),
                      error: (error, _) => _EventsError(
                        error: error,
                        onRetry: () =>
                            ref.invalidate(campusEventsProvider(_filter)),
                      ),
                      data: (page) => page.items.isEmpty
                          ? RefreshIndicator(
                              onRefresh: () async =>
                                  ref.invalidate(campusEventsProvider(_filter)),
                              child: ListView(
                                padding: const EdgeInsets.all(16),
                                physics: const AlwaysScrollableScrollPhysics(),
                                children: [
                                  const SizedBox(height: 24),
                                  SvgPicture.asset(
                                    'assets/home_v4/calendar.svg',
                                    height: 148,
                                    excludeFromSemantics: true,
                                  ),
                                  const SizedBox(height: AppSpacing.x3),
                                  Center(
                                    child: Text(
                                      page.publishedTotal == 0
                                          ? 'Belum ada kegiatan yang dipublikasikan.'
                                          : 'Tidak ada kegiatan yang sesuai dengan pilihan waktu atau kategori.',
                                      textAlign: TextAlign.center,
                                    ),
                                  ),
                                  if (page.publishedTotal > 0 &&
                                      (_period != null || _category != null))
                                    Center(
                                      child: TextButton(
                                        onPressed: () => setState(() {
                                          _period = null;
                                          _category = null;
                                          _page = 1;
                                        }),
                                        child: const Text(
                                          'Tampilkan semua kegiatan',
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                            )
                          : RefreshIndicator(
                              onRefresh: () async =>
                                  ref.invalidate(campusEventsProvider(_filter)),
                              child: ListView.separated(
                                padding: const EdgeInsets.fromLTRB(
                                  AppSpacing.x5,
                                  AppSpacing.x2,
                                  AppSpacing.x5,
                                  AppSpacing.x8,
                                ),
                                physics: const AlwaysScrollableScrollPhysics(),
                                itemCount:
                                    page.items.length +
                                    (page.currentPage > 1 ? 1 : 0) +
                                    (page.currentPage < page.lastPage ? 1 : 0),
                                separatorBuilder: (_, _) =>
                                    const SizedBox(height: AppSpacing.x3),
                                itemBuilder: (context, index) {
                                  if (page.currentPage > 1 && index == 0) {
                                    return OutlinedButton.icon(
                                      onPressed: () => setState(
                                        () => _page = page.currentPage - 1,
                                      ),
                                      icon: const Icon(
                                        Icons.expand_less_rounded,
                                      ),
                                      label: const Text('Halaman sebelumnya'),
                                    );
                                  }
                                  final itemIndex =
                                      index - (page.currentPage > 1 ? 1 : 0);
                                  if (itemIndex == page.items.length) {
                                    return OutlinedButton.icon(
                                      onPressed: () => setState(
                                        () => _page = page.currentPage + 1,
                                      ),
                                      icon: const Icon(
                                        Icons.expand_more_rounded,
                                      ),
                                      label: const Text('Halaman berikutnya'),
                                    );
                                  }
                                  final event = page.items[itemIndex];
                                  return _EventCard(
                                    event: event,
                                    lead: itemIndex == 0,
                                    onTap: () => Navigator.of(context).push(
                                      MaterialPageRoute<void>(
                                        builder: (_) => CampusEventDetailScreen(
                                          eventId: event.id,
                                        ),
                                      ),
                                    ),
                                  );
                                },
                              ),
                            ),
                    ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _calendar(BuildContext context, WidgetRef ref) {
    final provider = campusEventMonthProvider((
      month: eventMonthKey(_selectedDay),
      category: _category,
    ));
    final state = ref.watch(provider);
    final days = <int, List<CampusEvent>>{};
    if (state case AsyncData(:final value)) {
      final limit = DateUtils.getDaysInMonth(
        _selectedDay.year,
        _selectedDay.month,
      );
      for (var day = 1; day <= limit; day++) {
        final date = DateTime.utc(_selectedDay.year, _selectedDay.month, day);
        final matching = value
            .where(
              (event) => overlapsJakartaDay(event.startsAt, event.endsAt, date),
            )
            .toList();
        if (matching.isNotEmpty) days[day] = matching;
      }
    }

    return RefreshIndicator(
      onRefresh: () async {
        try {
          await ref.refresh(provider.future).then<void>((_) {});
        } catch (_) {
          // Kesalahan ditampilkan di bawah kalender.
        }
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.x5,
          0,
          AppSpacing.x5,
          AppSpacing.x8,
        ),
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          Material(
            color: Theme.of(context).colorScheme.surface,
            borderRadius: BorderRadius.circular(18),
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 8),
              child: EventCalendarGrid(
                selected: _selectedDay,
                eventDays: days.keys.toSet(),
                onSelected: (date) => setState(() => _selectedDay = date),
                onMonthChange: (offset) => setState(() {
                  _selectedDay = DateTime.utc(
                    _selectedDay.year,
                    _selectedDay.month + offset,
                  );
                }),
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.x3),
          Text(
            MaterialLocalizations.of(context).formatFullDate(_selectedDay),
            style: Theme.of(context).textTheme.titleMedium,
          ),
          if (state.isLoading)
            const ServiceProgress('Memuat kalender…')
          else if (state.hasError)
            _EventsError(
              error: state.error!,
              onRetry: () => ref.invalidate(provider),
            )
          else if (!days.containsKey(_selectedDay.day))
            const Padding(
              padding: EdgeInsets.symmetric(vertical: AppSpacing.x3),
              child: Text(
                'Tidak ada kegiatan yang dipublikasikan untuk tanggal dan kategori ini.',
              ),
            )
          else
            for (final event in days[_selectedDay.day]!)
              _EventCard(
                event: event,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => CampusEventDetailScreen(eventId: event.id),
                  ),
                ),
              ),
        ],
      ),
    );
  }

  void _selectPeriod(String? value) => setState(() {
    _period = value;
    _page = 1;
  });
}

class CampusEventDetailScreen extends ConsumerWidget {
  const CampusEventDetailScreen({required this.eventId, super.key});
  final String eventId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final result = ref.watch(campusEventDetailProvider(eventId));
    return CarePage(
      title: 'Detail kegiatan',
      body: result.when(
        loading: () => const Center(child: ServiceProgress('Memuat kegiatan…')),
        error: (error, _) => _EventsError(
          error: error,
          onRetry: () => ref.invalidate(campusEventDetailProvider(eventId)),
          notFoundMessage:
              'Kegiatan ini tidak tersedia atau sudah tidak dipublikasikan.',
        ),
        data: (event) => ListView(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.x5,
            AppSpacing.x3,
            AppSpacing.x5,
            AppSpacing.x8,
          ),
          children: [
            _PosterPanel(event: event, height: 236),
            const SizedBox(height: 20),
            _EventMeta(event),
            const SizedBox(height: 12),
            Text(
              event.title,
              style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 20),
            if (event.organizer.trim().isNotEmpty)
              _DetailLine(
                icon: Icons.groups_outlined,
                label: 'Penyelenggara',
                value: event.organizer,
              ),
            _DetailLine(
              icon: Icons.schedule_outlined,
              label: 'Waktu (WIB)',
              value: '${event.startsAtWib} – ${event.endsAtWib}',
            ),
            _DetailLine(
              icon: Icons.place_outlined,
              label: 'Lokasi',
              value: event.location.trim().isEmpty
                  ? 'Lokasi belum tersedia'
                  : event.location,
            ),
            if (event.building != null)
              _DetailLine(
                icon: Icons.account_balance_outlined,
                label: 'Gedung',
                value: event.building!.name,
              ),
            const Divider(height: AppSpacing.x8),
            Text(
              'Tentang kegiatan',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: AppSpacing.x2),
            Text(event.description ?? 'Deskripsi belum tersedia.'),
            if (event.registration case final rules?) ...[
              if (rules['mode'] == 'internal') EventSignup(event: event),
              if (rules['mode'] == 'external' &&
                  rules['external_url'] is String &&
                  _validWebUrl(rules['external_url']) &&
                  (rules['external_url'] as String).startsWith('https://')) ...[
                const Text(
                  'Pendaftaran dan konfirmasi dikelola penyelenggara di luar UniPath.',
                ),
                FilledButton.icon(
                  onPressed: () =>
                      _openExternal(context, rules['external_url']),
                  icon: const Icon(Icons.open_in_new),
                  label: const Text('Buka pendaftaran resmi'),
                ),
              ],
            ],
            if (_validWebUrl(event.informationUrl)) ...[
              const SizedBox(height: AppSpacing.x4),
              FilledButton.icon(
                onPressed: () => _openExternal(context, event.informationUrl!),
                icon: const Icon(Icons.open_in_new_rounded),
                label: Text(
                  event.registration == null
                      ? 'Buka informasi / pendaftaran'
                      : 'Buka informasi',
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _ViewSelector extends StatelessWidget {
  const _ViewSelector({required this.calendar, required this.onChanged});
  final bool calendar;
  final ValueChanged<bool> onChanged;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    return Container(
      decoration: BoxDecoration(
        color: c.primary.withValues(alpha: .10),
        borderRadius: BorderRadius.circular(14),
      ),
      padding: const EdgeInsets.all(2),
      child: Row(
        children: [
          for (final v in [false, true])
            Expanded(
              child: Semantics(
                selected: v == calendar,
                child: TextButton(
                  style: TextButton.styleFrom(
                    backgroundColor: v == calendar
                        ? c.surface
                        : Colors.transparent,
                    foregroundColor: v == calendar
                        ? c.primary
                        : c.onSurfaceVariant,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  onPressed: () => onChanged(v),
                  child: Text(v ? 'Kalender' : 'Daftar'),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

String eventPhase(CampusEvent event, DateTime now) {
  if (now.isAfter(event.endsAt)) return 'Selesai';
  return now.isBefore(event.startsAt) ? 'Akan datang' : 'Berlangsung';
}

class _EventMeta extends StatelessWidget {
  const _EventMeta(this.event);
  final CampusEvent event;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    final phase = eventPhase(event, DateTime.now());
    final color = switch (phase) {
      'Selesai' => c.onSurfaceVariant,
      'Berlangsung' => careColor(context, 'Disetujui'),
      _ => c.primary,
    };
    return Wrap(
      spacing: 12,
      runSpacing: 4,
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              phase == 'Selesai' ? Icons.done : Icons.schedule,
              size: 16,
              color: color,
            ),
            const SizedBox(width: 4),
            Flexible(
              child: Text(
                phase,
                style: TextStyle(
                  color: color,
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ],
        ),
        Text(
          event.category,
          style: TextStyle(
            color: c.onSurfaceVariant,
            fontSize: 12,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }
}

class _EventCard extends StatelessWidget {
  const _EventCard({
    required this.event,
    required this.onTap,
    this.lead = false,
  });
  final CampusEvent event;
  final VoidCallback onTap;
  final bool lead;
  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final c = theme.colorScheme;
    final date = jakartaCalendarDay(event.startsAt);
    final end = jakartaCalendarDay(event.endsAt);
    String hm(DateTime d) {
      final local = d.toUtc().add(const Duration(hours: 7));
      return '${local.hour.toString().padLeft(2, '0')}:${local.minute.toString().padLeft(2, '0')}';
    }

    final schedule = date == end
        ? '${hm(event.startsAt)}–${hm(event.endsAt)} WIB'
        : '${event.startsAtWib} – ${event.endsAtWib}';
    final wide =
        MediaQuery.textScalerOf(context).scale(14) <= 19 &&
        MediaQuery.sizeOf(context).width >= 360;
    final info = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _EventMeta(event),
        const SizedBox(height: 8),
        Text(
          event.title,
          style: TextStyle(
            fontSize: lead ? 19 : 16,
            fontWeight: FontWeight.w800,
            height: 1.28,
          ),
        ),
        const SizedBox(height: 8),
        if (lead || !wide)
          Text(
            MaterialLocalizations.of(context).formatMediumDate(date),
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
        Text(
          schedule,
          style: TextStyle(fontSize: 13, color: c.onSurfaceVariant),
        ),
        const SizedBox(height: 4),
        Text(
          event.location.trim().isEmpty
              ? 'Lokasi belum tersedia'
              : event.location,
          style: TextStyle(fontSize: 13, color: c.onSurfaceVariant),
        ),
      ],
    );
    final visual = lead
        ? _PosterPanel(event: event, height: wide ? 180 : 146)
        : Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                '${date.day}',
                style: TextStyle(
                  color: c.primary,
                  fontWeight: FontWeight.w800,
                  fontSize: 24,
                ),
              ),
              Text(
                const [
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
                ][date.month - 1],
                style: TextStyle(
                  fontSize: 12,
                  color: c.onSurfaceVariant,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          );
    return Material(
      color: lead ? c.surface : Colors.transparent,
      elevation: lead ? 2 : 0,
      shadowColor: const Color(0x40261D42),
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: onTap,
        child: Container(
          decoration: lead
              ? null
              : BoxDecoration(
                  border: Border(
                    bottom: BorderSide(color: c.outline.withValues(alpha: .55)),
                  ),
                ),
          padding: EdgeInsets.symmetric(
            vertical: 14,
            horizontal: lead ? 12 : 0,
          ),
          child: wide
              ? Row(
                  children: [
                    SizedBox(width: lead ? 124 : 48, child: visual),
                    const SizedBox(width: 12),
                    Expanded(child: info),
                    const Icon(Icons.chevron_right, size: 18),
                  ],
                )
              : Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (lead) ...[visual, const SizedBox(height: 12)],
                    info,
                  ],
                ),
        ),
      ),
    );
  }
}

class _PosterPanel extends ConsumerWidget {
  const _PosterPanel({required this.event, required this.height});
  final CampusEvent event;
  final double height;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final url = event.posterUrl;
    Widget fallback(String label) => Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        SvgPicture.asset(
          event.category.toLowerCase().contains('seminar') ||
                  event.category.toLowerCase().contains('diskusi')
              ? 'assets/care_v4/mic.svg'
              : 'assets/home_v4/calendar.svg',
          height: height * .66,
          excludeFromSemantics: true,
        ),
        Text(
          label,
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 12),
        ),
      ],
    );
    return Container(
      alignment: Alignment.center,
      padding: const EdgeInsets.all(8),
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.primary.withValues(alpha: .09),
        borderRadius: BorderRadius.circular(16),
      ),
      child: url == null
          ? fallback('Ilustrasi kegiatan')
          : ref
                .watch(campusEventPosterProvider(url))
                .when(
                  loading: () => const ServiceProgress('Memuat poster…'),
                  error: (_, _) => fallback('Poster tidak dapat dimuat'),
                  data: (bytes) => Image(
                    image: ResizeImage(
                      MemoryImage(bytes),
                      width: 1024,
                      height: (height * MediaQuery.devicePixelRatioOf(context))
                          .ceil()
                          .clamp(1, 1280),
                      policy: ResizeImagePolicy.fit,
                    ),
                    height: height,
                    fit: BoxFit.contain,
                    semanticLabel: 'Poster ${event.title}',
                    errorBuilder: (_, _, _) =>
                        fallback('Poster tidak dapat ditampilkan'),
                  ),
                ),
    );
  }
}

class _DetailLine extends StatelessWidget {
  const _DetailLine({
    required this.icon,
    required this.label,
    required this.value,
  });
  final IconData icon;
  final String label;
  final String value;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: AppSpacing.x1),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 19, color: Theme.of(context).colorScheme.primary),
        const SizedBox(width: AppSpacing.x2),
        Expanded(child: Text('$label: $value')),
      ],
    ),
  );
}

class _PeriodChip extends StatelessWidget {
  const _PeriodChip({
    required this.label,
    required this.value,
    required this.selected,
    required this.onSelected,
  });
  final String label;
  final String? value;
  final String? selected;
  final ValueChanged<String?> onSelected;
  @override
  Widget build(BuildContext context) {
    final active = selected == value;
    final c = Theme.of(context).colorScheme;
    return Semantics(
      selected: active,
      child: DecoratedBox(
        decoration: BoxDecoration(
          border: Border(
            bottom: BorderSide(
              width: 3,
              color: active ? c.primary : Colors.transparent,
            ),
          ),
        ),
        child: TextButton(
          style: TextButton.styleFrom(
            padding: const EdgeInsets.symmetric(horizontal: 2),
            foregroundColor: active ? c.primary : c.onSurfaceVariant,
          ),
          onPressed: () => onSelected(value),
          child: Text(
            label,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 13),
          ),
        ),
      ),
    );
  }
}

class _EventsError extends StatelessWidget {
  const _EventsError({
    required this.error,
    required this.onRetry,
    this.notFoundMessage,
  });
  final Object error;
  final VoidCallback onRetry;
  final String? notFoundMessage;
  @override
  Widget build(BuildContext context) {
    final message =
        error is ApiException && (error as ApiException).statusCode == 404
        ? notFoundMessage ?? 'Kegiatan tidak ditemukan.'
        : error is ApiException &&
              (error as ApiException).failure == ApiFailure.connection
        ? 'Tidak dapat terhubung. Periksa jaringan lalu coba lagi.'
        : error is ApiException &&
              (error as ApiException).failure == ApiFailure.server
        ? 'Layanan kegiatan sedang mengalami kendala.'
        : 'Kegiatan belum dapat dimuat. Coba lagi.';
    return Center(
      child: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.x6),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(message, textAlign: TextAlign.center),
              const SizedBox(height: AppSpacing.x3),
              OutlinedButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh_rounded),
                label: const Text('Coba lagi'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

bool _validWebUrl(String? value) {
  final uri = value == null ? null : Uri.tryParse(value);
  return uri != null &&
      (uri.scheme == 'https' || uri.scheme == 'http') &&
      uri.host.isNotEmpty;
}

const _externalLinkChannel = MethodChannel('id.ac.unp.unipath/external_links');

Future<void> _openExternal(BuildContext context, String value) async {
  try {
    await _externalLinkChannel.invokeMethod<void>('openUrl', value);
  } on PlatformException {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(
          context,
          'Tautan tidak dapat dibuka di perangkat ini.',
          FeedbackTone.error,
        ),
      );
    }
  }
}
