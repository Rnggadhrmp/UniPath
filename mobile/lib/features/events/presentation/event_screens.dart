import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';
import '../application/event_providers.dart';
import '../domain/event_models.dart';
import '../domain/event_calendar_dates.dart';
import 'event_calendar_grid.dart';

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
    return Scaffold(
      appBar: AppBar(title: const Text('Kegiatan Kampus')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.x4,
              AppSpacing.x3,
              AppSpacing.x4,
              0,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SegmentedButton<bool>(
                  segments: const [
                    ButtonSegment(
                      value: false,
                      label: Text('Daftar'),
                      icon: Icon(Icons.list),
                    ),
                    ButtonSegment(
                      value: true,
                      label: Text('Kalender'),
                      icon: Icon(Icons.calendar_month_outlined),
                    ),
                  ],
                  selected: {_showCalendar},
                  onSelectionChanged: (selection) =>
                      setState(() => _showCalendar = selection.first),
                ),
                const SizedBox(height: AppSpacing.x2),
                if (!_showCalendar)
                  Wrap(
                    spacing: AppSpacing.x2,
                    children: [
                      _PeriodChip(
                        label: 'Semua',
                        value: null,
                        selected: _period,
                        onSelected: _selectPeriod,
                      ),
                      _PeriodChip(
                        label: 'Akan datang',
                        value: 'upcoming',
                        selected: _period,
                        onSelected: _selectPeriod,
                      ),
                      _PeriodChip(
                        label: 'Selesai',
                        value: 'past',
                        selected: _period,
                        onSelected: _selectPeriod,
                      ),
                    ],
                  ),
                categories.when(
                  loading: () => const Padding(
                    padding: EdgeInsets.all(AppSpacing.x2),
                    child: LinearProgressIndicator(),
                  ),
                  error: (_, _) => const SizedBox.shrink(),
                  data: (items) => items.isEmpty
                      ? const SizedBox.shrink()
                      : Padding(
                          padding: const EdgeInsets.only(top: AppSpacing.x2),
                          child: DropdownButtonFormField<String>(
                            initialValue: items.contains(_category)
                                ? _category
                                : null,
                            decoration: const InputDecoration(
                              labelText: 'Kategori',
                              border: OutlineInputBorder(),
                              isDense: true,
                            ),
                            items: [
                              const DropdownMenuItem(
                                value: null,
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
                              _category = value;
                              _page = 1;
                            }),
                          ),
                        ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.x2),
          Expanded(
            child: _showCalendar
                ? _calendar(context)
                : events!.when(
                    loading: () =>
                        const Center(child: CircularProgressIndicator()),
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
                              physics: const AlwaysScrollableScrollPhysics(),
                              children: [
                                const SizedBox(height: 90),
                                const Icon(
                                  Icons.event_busy_outlined,
                                  size: 42,
                                  color: AppColors.textMuted,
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
                                AppSpacing.x4,
                                AppSpacing.x2,
                                AppSpacing.x4,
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
                                    icon: const Icon(Icons.expand_less_rounded),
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
                                    icon: const Icon(Icons.expand_more_rounded),
                                    label: const Text('Halaman berikutnya'),
                                  );
                                }
                                final event = page.items[itemIndex];
                                return _EventCard(
                                  event: event,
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
    );
  }

  Widget _calendar(BuildContext context) {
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
          AppSpacing.x4,
          0,
          AppSpacing.x4,
          AppSpacing.x8,
        ),
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          EventCalendarGrid(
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
          const SizedBox(height: AppSpacing.x3),
          Text(
            MaterialLocalizations.of(context).formatFullDate(_selectedDay),
            style: Theme.of(context).textTheme.titleMedium,
          ),
          if (state.isLoading)
            const LinearProgressIndicator()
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
    return Scaffold(
      appBar: AppBar(title: const Text('Detail kegiatan')),
      body: result.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => _EventsError(
          error: error,
          onRetry: () => ref.invalidate(campusEventDetailProvider(eventId)),
          notFoundMessage:
              'Kegiatan ini tidak tersedia atau sudah tidak dipublikasikan.',
        ),
        data: (event) => ListView(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.x4,
            AppSpacing.x3,
            AppSpacing.x4,
            AppSpacing.x8,
          ),
          children: [
            if (event.posterUrl != null) ...[
              _EventPoster(url: event.posterUrl!, height: 220),
              const SizedBox(height: AppSpacing.x4),
            ],
            Text(
              event.title,
              style: Theme.of(context).textTheme.headlineSmall
                  ?.copyWith(fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: AppSpacing.x2),
            Wrap(
              spacing: AppSpacing.x2,
              runSpacing: AppSpacing.x2,
              children: [
                Chip(label: Text(event.category)),
                Chip(label: Text(event.organizer)),
              ],
            ),
            const SizedBox(height: AppSpacing.x3),
            _DetailLine(
              icon: Icons.schedule_outlined,
              label: 'Waktu (WIB)',
              value: '${event.startsAtWib} – ${event.endsAtWib}',
            ),
            _DetailLine(
              icon: Icons.place_outlined,
              label: 'Lokasi',
              value: event.location,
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
              style: Theme.of(context).textTheme.titleLarge
                  ?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: AppSpacing.x2),
            Text(event.description ?? 'Deskripsi belum tersedia.'),
            if (_validWebUrl(event.informationUrl)) ...[
              const SizedBox(height: AppSpacing.x4),
              FilledButton.icon(
                onPressed: () => _openExternal(context, event.informationUrl!),
                icon: const Icon(Icons.open_in_new_rounded),
                label: const Text('Buka informasi / pendaftaran'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _EventCard extends StatelessWidget {
  const _EventCard({required this.event, required this.onTap});
  final CampusEvent event;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Card(
    clipBehavior: Clip.antiAlias,
    child: InkWell(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (event.posterUrl != null)
            _EventPoster(url: event.posterUrl!, height: 170),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.x4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  event.title,
                  style: Theme.of(context).textTheme.titleMedium
                      ?.copyWith(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: AppSpacing.x2),
                Wrap(
                  spacing: AppSpacing.x2,
                  runSpacing: AppSpacing.x1,
                  children: [
                    Chip(label: Text(event.category)),
                    Text(
                      event.organizer,
                      style: const TextStyle(color: AppColors.textSecondary),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.x1),
                _DetailLine(
                  icon: Icons.schedule_outlined,
                  label: 'Waktu (WIB)',
                  value: '${event.startsAtWib} – ${event.endsAtWib}',
                ),
                _DetailLine(
                  icon: Icons.place_outlined,
                  label: 'Lokasi',
                  value: event.location,
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
}

class _EventPoster extends ConsumerWidget {
  const _EventPoster({required this.url, required this.height});
  final String url;
  final double height;

  @override
  Widget build(BuildContext context, WidgetRef ref) => SizedBox(
    width: double.infinity,
    height: height,
    child: ref
        .watch(campusEventPosterProvider(url))
        .when(
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (_, _) =>
              const _PosterFallback(label: 'Poster tidak dapat dimuat'),
          data: (bytes) => Image.memory(
            bytes,
            fit: BoxFit.cover,
            errorBuilder: (_, _, _) =>
                const _PosterFallback(label: 'Poster tidak dapat ditampilkan'),
          ),
        ),
  );
}

class _PosterFallback extends StatelessWidget {
  const _PosterFallback({required this.label});
  final String label;
  @override
  Widget build(BuildContext context) => Container(
    color: AppColors.brandTint,
    child: Column(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        const Icon(
          Icons.image_not_supported_outlined,
          color: AppColors.brandPrimary,
        ),
        const SizedBox(height: AppSpacing.x1),
        Text(label, style: const TextStyle(color: AppColors.textSecondary)),
      ],
    ),
  );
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
        Icon(icon, size: 19, color: AppColors.brandPrimary),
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
  Widget build(BuildContext context) => ChoiceChip(
    label: Text(label),
    selected: selected == value,
    onSelected: (_) => onSelected(value),
  );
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
        const SnackBar(
          content: Text('Tautan tidak dapat dibuka di perangkat ini.'),
        ),
      );
    }
  }
}
