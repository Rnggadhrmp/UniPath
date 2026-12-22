import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/network/api_exception.dart';
import '../../core/theme/app_tokens.dart';
import '../events/presentation/event_screens.dart';
import '../navigation/presentation/navigation_components.dart';
import '../navigation/application/navigation_providers.dart';
import '../navigation/presentation/building_navigation_screen.dart';

import '../../core/widgets/service_feedback.dart';
import 'campus_search_provider.dart';

class CampusSearchScreen extends ConsumerStatefulWidget {
  const CampusSearchScreen({super.key});

  @override
  ConsumerState<CampusSearchScreen> createState() => _CampusSearchState();
}

class _CampusSearchState extends ConsumerState<CampusSearchScreen> {
  final _input = TextEditingController();
  Timer? _timer;
  String _term = '';
  CampusSearchKind? _kind;
  int _eventPage = 1;
  bool _opening = false;

  void _change(String raw, {bool immediate = false}) {
    _timer?.cancel();
    final term = raw.trim();
    if (immediate || term.runes.length < 2) {
      _commit(term);
    } else {
      setState(() {});
      _timer = Timer(const Duration(milliseconds: 350), () => _commit(term));
    }
  }

  void _commit(String term) {
    if (!mounted) return;
    setState(() {
      if (_term != term) _eventPage = 1;
      _term = term;
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    _input.dispose();
    super.dispose();
  }

  Future<void> _open(CampusSearchItem item) async {
    if (_opening) return;
    final building = item.buildingId;
    final node = item.destinationNodeId;
    if (item.kind == CampusSearchKind.room &&
        building != null &&
        node != null) {
      setState(() => _opening = true);
      try {
        final graph = await ref
            .refresh(navigationGraphProvider(building).future)
            .then((value) => value);
        if (!mounted) return;
        if (!graph.destinations.any(
          (target) => target.roomId == item.id && target.nodeId == node,
        )) {
          ScaffoldMessenger.of(context).showSnackBar(
            serviceFeedback(
              context,
              'Tujuan ini sudah tidak tersedia pada peta kampus.',
              FeedbackTone.error,
            ),
          );
          return;
        }
      } catch (_) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            serviceFeedback(
              context,
              'Tujuan belum dapat diperiksa. Coba kembali.',
              FeedbackTone.error,
            ),
          );
        }
        return;
      } finally {
        if (mounted) setState(() => _opening = false);
      }
    }
    if (!mounted) return;
    final Widget? screen = switch (item.kind) {
      CampusSearchKind.event => CampusEventDetailScreen(eventId: item.id),
      CampusSearchKind.building when building != null =>
        BuildingNavigationScreen(buildingId: building),
      CampusSearchKind.room when building != null && node != null => RoomPage(
        buildingId: building,
        roomId: item.id,
      ),
      _ => null,
    };
    if (screen == null) return;
    FocusScope.of(context).unfocus();
    Navigator.of(context).push<void>(MaterialPageRoute(builder: (_) => screen));
  }

  @override
  Widget build(BuildContext context) {
    final kinds = _kind == null ? CampusSearchKind.values : [_kind!];
    final pending = _input.text.trim() != _term;
    final canSearch = _term.runes.length >= 2 && !pending;
    final sections = <CampusSearchQuery, AsyncValue<CampusSearchPage>>{};
    if (canSearch) {
      for (final kind in kinds) {
        final query = (
          term: _term,
          kind: kind,
          page: kind == CampusSearchKind.event ? _eventPage : 1,
        );
        sections[query] = ref.watch(campusSearchProvider(query));
      }
    }
    final allEmpty =
        sections.isNotEmpty &&
        sections.values.every(
          (state) =>
              !state.isLoading &&
              !state.hasError &&
              state.asData?.value.items.isEmpty == true,
        );

    return ExplorerSurface(
      child: Scaffold(
        appBar: AppBar(title: const Text('Pencarian Kampus')),
        body: SafeArea(
          child: ListView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.all(AppSpacing.x4),
            children: [
              TextField(
                controller: _input,
                textInputAction: TextInputAction.search,
                inputFormatters: [LengthLimitingTextInputFormatter(120)],
                onChanged: _change,
                onSubmitted: (value) => _change(value, immediate: true),
                decoration: InputDecoration(
                  labelText: 'Cari gedung, ruang, atau kegiatan',
                  prefixIcon: const Icon(Icons.search),
                  suffixIcon: _input.text.isEmpty
                      ? null
                      : IconButton(
                          tooltip: 'Hapus kata kunci',
                          onPressed: () {
                            _input.clear();
                            _change('', immediate: true);
                          },
                          icon: const Icon(Icons.clear),
                        ),
                ),
              ),
              const SizedBox(height: AppSpacing.x3),
              if (_opening)
                const LinearProgressIndicator(
                  semanticsLabel: 'Memeriksa tujuan',
                ),
              Wrap(
                spacing: AppSpacing.x2,
                children: [
                  for (final kind in <CampusSearchKind?>[
                    null,
                    ...CampusSearchKind.values,
                  ])
                    ChoiceChip(
                      label: Text(kind?.label ?? 'Semua'),
                      selected: kind == _kind,
                      onSelected: (_) => setState(() => _kind = kind),
                    ),
                ],
              ),
              const SizedBox(height: AppSpacing.x3),
              if (_input.text.trim().runes.length < 2)
                const Text('Masukkan minimal dua karakter untuk mencari.')
              else if (pending)
                const LinearProgressIndicator(
                  semanticsLabel: 'Menyiapkan pencarian',
                )
              else if (allEmpty)
                const Text('Belum ada hasil pencarian yang tersedia.')
              else
                for (final entry in sections.entries)
                  _section(context, entry.key, entry.value),
            ],
          ),
        ),
      ),
    );
  }

  Widget _section(
    BuildContext context,
    CampusSearchQuery query,
    AsyncValue<CampusSearchPage> state,
  ) {
    if (state.isLoading) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: AppSpacing.x2),
        child: LinearProgressIndicator(
          semanticsLabel: 'Memuat ${query.kind.label}',
        ),
      );
    }
    if (state.hasError) {
      final offline =
          state.error is ApiException &&
          (state.error as ApiException).failure == ApiFailure.connection;
      return ListTile(
        title: Text(query.kind.label),
        subtitle: Text(
          offline
              ? 'Tidak dapat terhubung. Periksa koneksi.'
              : 'Hasil belum dapat dimuat.',
        ),
        trailing: TextButton(
          onPressed: () => ref.invalidate(campusSearchProvider(query)),
          child: const Text('Coba lagi'),
        ),
      );
    }
    final page = state.requireValue;
    if (page.items.isEmpty && query.page == 1) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(vertical: AppSpacing.x2),
          child: Text(
            query.kind.label,
            style: Theme.of(context).textTheme.titleMedium,
          ),
        ),
        for (final item in page.items)
          Card(
            child: ListTile(
              leading:
                  item.kind == CampusSearchKind.room &&
                      RoomPhoto.idFor(item.title) == item.id
                  ? RoomPhoto(id: item.id, label: item.title)
                  : null,
              title: Text(item.title),
              subtitle:
                  item.kind == CampusSearchKind.room &&
                      RoomPhoto.idFor(item.title) == item.id
                  ? Text('${item.subtitle} · ${RoomPhoto.captionFor(item.id)}')
                  : item.subtitle.isEmpty
                  ? null
                  : Text(item.subtitle),
              trailing: const Icon(Icons.chevron_right),
              onTap:
                  !_opening &&
                      (item.kind != CampusSearchKind.room ||
                          (item.buildingId != null &&
                              item.destinationNodeId != null))
                  ? () => _open(item)
                  : null,
            ),
          ),
        if (page.atLimit)
          const Text(
            'Maksimal 20 hasil lokasi. Persempit kata kunci untuk hasil lain.',
          ),
        if (query.page > 1 || page.lastPage > query.page)
          Wrap(
            children: [
              TextButton(
                onPressed: query.page > 1
                    ? () => setState(() => _eventPage--)
                    : null,
                child: const Text('Sebelumnya'),
              ),
              TextButton(
                onPressed: query.page < page.lastPage
                    ? () => setState(() => _eventPage++)
                    : null,
                child: const Text('Berikutnya'),
              ),
            ],
          ),
      ],
    );
  }
}
