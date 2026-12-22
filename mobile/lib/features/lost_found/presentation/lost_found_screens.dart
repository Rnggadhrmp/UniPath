import '../../../core/network/api_providers.dart';

import 'package:flutter/services.dart';

import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/widgets/campus_service_page.dart';
import '../../../core/widgets/care_v4.dart';
import '../../auth/application/auth_controller.dart';
import '../application/lost_found_providers.dart';
import '../../../core/widgets/service_feedback.dart';
import '../domain/lost_found_models.dart';

class LostFoundScreen extends ConsumerStatefulWidget {
  const LostFoundScreen({this.requireLogin, super.key});

  final VoidCallback? requireLogin;

  @override
  ConsumerState<LostFoundScreen> createState() => _LostFoundScreenState();
}

class _LostFoundScreenState extends ConsumerState<LostFoundScreen> {
  final _search = TextEditingController();
  Timer? _debounce;
  int _tab = 0, _page = 1;
  String? _type, _category, _query;

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _searchChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      if (!mounted) return;
      setState(() {
        _query = value.trim().isEmpty ? null : value.trim();
        _page = 1;
      });
    });
  }

  void _openDetail(LostFoundItem item, {required bool owned}) {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => owned
            ? MyLostFoundItemDetailScreen(id: item.id)
            : LostFoundItemDetailScreen(
                item: item,
                requireLogin: widget.requireLogin,
              ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final signedIn = ref.watch(
      authControllerProvider.select((s) => s.user != null),
    );
    if (!signedIn && _tab > 0) _tab = 0;
    return CarePage(
      title: 'Barang Hilang dan Temuan',
      action: FilledButton.icon(
        onPressed: signedIn
            ? () async {
                final created = await Navigator.of(context).push<bool>(
                  MaterialPageRoute(
                    builder: (_) => const LostFoundSubmitScreen(),
                  ),
                );
                if (created == true && mounted) {
                  ref.invalidate(myLostFoundItemsProvider);
                  setState(() => _tab = 1);
                }
              }
            : widget.requireLogin,
        icon: const Icon(Icons.add_rounded),
        label: const Text('Laporkan barang'),
      ),
      body: Column(
        children: [
          if (signedIn && MediaQuery.viewInsetsOf(context).bottom == 0)
            LayoutBuilder(
              builder: (context, box) {
                final wide =
                    box.maxWidth >= MediaQuery.textScalerOf(context).scale(365);
                final links = [
                  for (final (i, label) in const [
                    'Jelajahi',
                    'Laporan saya',
                    'Klaim saya',
                  ].indexed)
                    Semantics(
                      selected: _tab == i,
                      child: Container(
                        decoration: BoxDecoration(
                          border: Border(
                            bottom: BorderSide(
                              width: 3,
                              color: _tab == i
                                  ? Theme.of(context).colorScheme.primary
                                  : Colors.transparent,
                            ),
                          ),
                        ),
                        child: TextButton(
                          style: TextButton.styleFrom(
                            foregroundColor: _tab == i
                                ? Theme.of(context).colorScheme.primary
                                : Theme.of(context)
                                      .colorScheme
                                      .onSurfaceVariant,
                            padding: const EdgeInsets.symmetric(horizontal: 8),
                            textStyle: const TextStyle(
                              fontFamily: 'Plus Jakarta Sans',
                              fontWeight: FontWeight.w700,
                              fontSize: 13,
                            ),
                          ),
                          onPressed: () => setState(() {
                            _tab = i;
                            _page = 1;
                          }),
                          child: Text(label),
                        ),
                      ),
                    ),
                ];
                return wide
                    ? Row(
                        children: [
                          for (final link in links) Expanded(child: link),
                        ],
                      )
                    : SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(children: links),
                      );
              },
            ),
          Expanded(
            child: switch (_tab) {
              1 => _MyItemsList(
                onOpen: (item) => _openDetail(item, owned: true),
              ),
              2 => _MyClaimsList(),
              _ => _browseContent(),
            },
          ),
        ],
      ),
    );
  }

  Widget _browseContent() {
    final categories = ref.watch(lostFoundCategoriesProvider);
    final filter = (
      page: _page,
      type: _type,
      category: _category,
      query: _query,
    );
    final result = ref.watch(lostFoundBrowseProvider(filter));
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 4),
          child: TextField(
            controller: _search,
            onChanged: _searchChanged,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              labelText: 'Cari barang',
              hintText: 'Nama barang atau kata kunci',
              prefixIcon: const Icon(Icons.search),
              suffixIcon: _search.text.isEmpty
                  ? null
                  : IconButton(
                      tooltip: 'Hapus pencarian',
                      onPressed: () {
                        _search.clear();
                        _searchChanged('');
                      },
                      icon: const Icon(Icons.close),
                    ),
            ),
          ),
        ),
        if (MediaQuery.viewInsetsOf(context).bottom == 0)
          Builder(
            builder: (context) {
              final colors = Theme.of(context).colorScheme;
              final compact =
                  MediaQuery.sizeOf(context).height < 600 ||
                  MediaQuery.textScalerOf(context).scale(14) > 18;
              final filters = [
                for (final option in const <(String?, String)>[
                  (null, 'Semua'),
                  ('lost', 'Barang hilang'),
                  ('found', 'Barang temuan'),
                ])
                  Semantics(
                    selected: _type == option.$1,
                    child: TextButton(
                      style: TextButton.styleFrom(
                        minimumSize: const Size(48, 48),
                        padding: const EdgeInsets.symmetric(horizontal: 6),
                        backgroundColor: _type == option.$1
                            ? colors.surface
                            : Colors.transparent,
                        foregroundColor: _type == option.$1
                            ? colors.primary
                            : colors.onSurfaceVariant,
                        textStyle: const TextStyle(
                          fontFamily: 'Plus Jakarta Sans',
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      onPressed: () => setState(() {
                        _type = option.$1;
                        _page = 1;
                      }),
                      child: Text(option.$2),
                    ),
                  ),
              ];
              final category = categories.when(
                data: (values) => PopupMenuButton<String?>(
                  tooltip: 'Filter kategori',
                  initialValue: _category,
                  onSelected: (value) => setState(() {
                    _category = value == '' ? null : value;
                    _page = 1;
                  }),
                  itemBuilder: (_) => [
                    const PopupMenuItem(
                      value: '',
                      child: Text('Semua kategori'),
                    ),
                    for (final entry in values.entries)
                      PopupMenuItem(value: entry.key, child: Text(entry.value)),
                  ],

                  child: ConstrainedBox(
                    constraints: const BoxConstraints(minHeight: 48),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          values[_category] ?? 'Kategori',
                          style: TextStyle(
                            color: colors.primary,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                        Icon(Icons.expand_more, color: colors.primary),
                      ],
                    ),
                  ),
                ),
                loading: () => const Padding(
                  padding: EdgeInsets.all(12),
                  child: SizedBox.square(
                    dimension: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  ),
                ),
                error: (_, _) => TextButton(
                  onPressed: () => ref.invalidate(lostFoundCategoriesProvider),
                  child: const Text('Muat kategori'),
                ),
              );
              return Padding(
                padding: const EdgeInsets.fromLTRB(20, 8, 20, 0),
                child: compact
                    ? SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(children: [...filters, category]),
                      )
                    : Column(
                        children: [
                          DecoratedBox(
                            decoration: BoxDecoration(
                              color: colors.primary.withValues(alpha: .09),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Padding(
                              padding: const EdgeInsets.all(3),
                              child: Row(
                                children: [
                                  for (final f in filters) Expanded(child: f),
                                ],
                              ),
                            ),
                          ),
                          Row(
                            children: [
                              const Expanded(
                                child: Text(
                                  'Daftar barang',
                                  style: TextStyle(
                                    fontSize: 17,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                              category,
                            ],
                          ),
                        ],
                      ),
              );
            },
          ),
        Expanded(
          child: result.when(
            loading: () => const Center(child: ServiceProgress('Memuat data…')),
            error: (error, _) => _LostFoundError(
              error: error,
              onRetry: () => ref.invalidate(lostFoundBrowseProvider(filter)),
            ),
            data: (page) => page.items.isEmpty
                ? _RefreshableEmptyMessage(
                    onRefresh: () async {
                      try {
                        await ref
                            .refresh(lostFoundBrowseProvider(filter).future)
                            .then<void>((_) {});
                      } catch (_) {
                        // Provider state renders the localized retry message.
                      }
                    },
                  )
                : RefreshIndicator(
                    onRefresh: () async {
                      try {
                        await ref
                            .refresh(lostFoundBrowseProvider(filter).future)
                            .then<void>((_) {});
                      } catch (_) {
                        // Provider state renders the localized retry message.
                      }
                    },
                    child: ListView.separated(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
                      itemCount:
                          page.items.length +
                          (page.currentPage < page.lastPage ? 1 : 0),
                      separatorBuilder: (_, _) => const SizedBox(height: 8),
                      itemBuilder: (context, index) {
                        if (index == page.items.length) {
                          return OutlinedButton(
                            onPressed: () =>
                                setState(() => _page = page.currentPage + 1),
                            child: const Text('Muat barang berikutnya'),
                          );
                        }
                        final item = page.items[index];
                        return CareRow(
                          thumbnail: _itemThumbnail(ref, item),
                          art: careArt(item.categoryLabel),
                          title: item.title,
                          type: item.typeLabel,
                          category: item.categoryLabel,
                          info:
                              '${item.location} · ${_date(context, item.incidentDate)}',
                          onTap: () => _openDetail(item, owned: false),
                        );
                      },
                    ),
                  ),
          ),
        ),
      ],
    );
  }
}

class LostFoundItemDetailScreen extends ConsumerWidget {
  const LostFoundItemDetailScreen({
    required this.item,
    this.requireLogin,
    super.key,
  });
  final LostFoundItem item;
  final VoidCallback? requireLogin;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final latest = ref.watch(publicLostFoundItemProvider(item.id));
    return CarePage(
      title: 'Detail barang',
      body: latest.when(
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (error, _) => _LostFoundError(
          error: error,
          onRetry: () => ref.invalidate(publicLostFoundItemProvider(item.id)),
        ),
        data: (record) => Consumer(
          builder: (context, ref, _) => ListView(
            padding: const EdgeInsets.all(20),
            children: [
              if (record.images.isNotEmpty)
                _ItemGallery(record, key: ValueKey(record.images.join()))
              else
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(20),
                    color: careColor(
                      context,
                      record.typeLabel,
                    ).withValues(alpha: .10),
                  ),
                  child: Column(
                    children: [
                      CareArt(careArt(record.categoryLabel), size: 150),
                      const Text(
                        'Ilustrasi kategori',
                        style: TextStyle(fontSize: 12),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 20),
              Text(
                '${record.typeLabel} · ${record.categoryLabel}',
                style: TextStyle(
                  fontWeight: FontWeight.w800,
                  color: careColor(context, record.typeLabel),
                ),
              ),
              const SizedBox(height: 8),
              Text(
                record.title,
                style: const TextStyle(
                  fontSize: 23,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 12),
              _DetailLine(
                label: 'Tanggal kejadian',
                value: _date(context, record.incidentDate),
              ),
              _DetailLine(
                label: 'Lokasi yang dilaporkan',
                value: record.location,
              ),
              const Divider(height: 28),
              for (final entry in _traitLabels.entries)
                if (record.traits[entry.key] case final String value)
                  _DetailLine(label: entry.value, value: value),
              Text(
                record.description ?? '',
                style: const TextStyle(fontSize: 16, height: 1.45),
              ),
              if (record.type == 'found') ...[
                const SizedBox(height: 24),
                const Text(
                  'Kelayakan, kepemilikan pelapor, dan klaim ganda diperiksa server saat pengajuan. Admin tetap meninjau bukti Anda.',
                ),
                const SizedBox(height: 8),
                FilledButton.icon(
                  onPressed: ref.watch(authControllerProvider).user == null
                      ? requireLogin
                      : () => Navigator.of(context).push<void>(
                          MaterialPageRoute(
                            builder: (_) => LostFoundClaimScreen(item: record),
                          ),
                        ),
                  icon: const Icon(Icons.fact_check_outlined),
                  label: const Text('Ajukan klaim'),
                ),
              ],
              const SizedBox(height: 12),
              const Text(
                'Informasi peninjauan barang ditampilkan berdasarkan data yang dipublikasikan Admin.',
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class LostFoundSubmitScreen extends ConsumerStatefulWidget {
  const LostFoundSubmitScreen({super.key, this.picker});
  final ImagePicker? picker;
  @override
  ConsumerState<LostFoundSubmitScreen> createState() =>
      _LostFoundSubmitScreenState();
}

class _LostFoundSubmitScreenState extends ConsumerState<LostFoundSubmitScreen> {
  final _form = GlobalKey<FormState>();
  final _title = TextEditingController(),
      _description = TextEditingController(),
      _location = TextEditingController();
  late final _picker = widget.picker ?? ImagePicker();
  String _type = 'lost';
  String? _category, _fieldError;
  DateTime _incidentDate = DateTime.now();
  final _photos = <XFile>[];
  final _traits = {
    for (final key in _traitLabels.keys) key: TextEditingController(),
  };
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    for (final controller in _traits.values) {
      controller.dispose();
    }
    _title.dispose();
    _description.dispose();
    _location.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto(ImageSource source, {int? replace}) async {
    if (_busy) return;
    try {
      final batch = <XFile>[];
      if (source == ImageSource.gallery &&
          replace == null &&
          _photos.length < 2) {
        batch.addAll(
          await _picker.pickMultiImage(
            requestFullMetadata: false,
            limit: 3 - _photos.length,
          ),
        );
      } else {
        final file = await _picker.pickImage(
          source: source,
          requestFullMetadata: false,
        );
        if (file != null) batch.add(file);
      }
      if (!mounted || batch.isEmpty) return;
      if (replace == null && _photos.length + batch.length > 3) {
        setState(() => _error = 'Pilih maksimal tiga foto.');
        return;
      }
      for (final f in batch) {
        if (!_isAllowedPhoto(f) ||
            _mime(f.name) == null ||
            await f.length() > 5242880) {
          if (mounted) {
            setState(
              () => _error = 'Gunakan JPG, PNG atau WebP hingga 5 MB per foto.',
            );
          }
          return;
        }
      }
      if (mounted) {
        setState(() {
          if (replace == null) {
            _photos.addAll(batch);
          } else {
            _photos[replace] = batch.single;
          }
          _error = null;
        });
      }
    } on PlatformException {
      if (mounted) {
        setState(
          () => _error = source == ImageSource.camera
              ? 'Kamera tidak tersedia. Periksa izin kamera atau pilih dari galeri.'
              : 'Galeri tidak dapat dibuka. Periksa izin foto.',
        );
      }
    } catch (_) {
      if (mounted) {
        setState(() => _error = 'Foto belum dapat dibaca. Pilih kembali.');
      }
    }
  }

  Future<void> _submit() async {
    if (_busy || !_form.currentState!.validate()) return;
    if (_category == null) {
      setState(() => _fieldError = 'Pilih kategori barang.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
      _fieldError = null;
    });
    try {
      final item = await ref
          .read(lostFoundRepositoryProvider)
          .submitItem(
            type: _type,
            category: _category!,
            title: _title.text,
            description: _description.text,
            location: _location.text,
            incidentDate: _incidentDate.toIso8601String().substring(0, 10),
            photos: [
              for (final file in _photos)
                (
                  bytes: await file.readAsBytes(),
                  name: file.name,
                  mime: _mime(file.name)!,
                ),
            ],
            traits: {for (final e in _traits.entries) e.key: e.value.text},
          );
      if (!mounted) return;
      Navigator.of(context).pop(true);
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(
          context,
          'Laporan diterima dengan status ${item.statusLabel ?? 'Diajukan'} dan menunggu tinjauan Admin.',
          FeedbackTone.success,
        ),
      );
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _fieldError = error.errors.values.firstOrNull;
        _error = error.failure == ApiFailure.connection
            ? 'Hasil pengiriman belum dapat dipastikan. Periksa Laporan Saya sebelum mengirim ulang.'
            : _apiMessage(error);
      });
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'Hasil pengiriman belum dapat dipastikan. Periksa Laporan Saya sebelum mengirim ulang.',
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final categories = ref.watch(lostFoundCategoriesProvider);
    return CarePage(
      title: 'Laporkan barang',
      body: categories.when(
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (error, _) => _LostFoundError(
          error: error,
          onRetry: () => ref.invalidate(lostFoundCategoriesProvider),
        ),
        data: (values) => Form(
          key: _form,
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              SegmentedButton<String>(
                showSelectedIcon: false,
                style: SegmentedButton.styleFrom(
                  minimumSize: const Size(48, 52),
                ),
                segments: const [
                  ButtonSegment(value: 'lost', label: Text('Barang hilang')),
                  ButtonSegment(value: 'found', label: Text('Barang temuan')),
                ],
                selected: {_type},
                onSelectionChanged: (v) => setState(() => _type = v.first),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: _category,
                isExpanded: true,
                decoration: InputDecoration(
                  labelText: 'Kategori',
                  errorText: _fieldError,
                ),
                items: values.entries
                    .map(
                      (e) =>
                          DropdownMenuItem(value: e.key, child: Text(e.value)),
                    )
                    .toList(),
                onChanged: (v) => setState(() {
                  _category = v;
                  _fieldError = null;
                }),
                validator: (v) => v == null ? 'Pilih kategori barang.' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _title,
                maxLength: 160,
                decoration: const InputDecoration(labelText: 'Nama barang'),
                validator: (v) => (v?.trim().length ?? 0) < 4
                    ? 'Nama barang minimal 4 karakter.'
                    : null,
              ),
              _ReportField(
                label: _type == 'lost'
                    ? 'Lokasi barang hilang'
                    : 'Lokasi barang ditemukan',
                field: TextFormField(
                  controller: _location,
                  maxLength: 255,
                  validator: (v) => (v?.trim().length ?? 0) < 3
                      ? 'Lokasi minimal 3 karakter.'
                      : null,
                ),
              ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Tanggal kejadian'),
                subtitle: Text(_date(context, _incidentDate)),
                trailing: const Icon(Icons.calendar_month_outlined),
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    builder: (_, child) => Theme(
                      data: CampusServicePage.themeOf(context),
                      child: child!,
                    ),
                    initialDate: _incidentDate,
                    firstDate: DateTime(1900),
                    lastDate: DateTime.now(),
                  );
                  if (picked != null) setState(() => _incidentDate = picked);
                },
              ),
              TextFormField(
                controller: _description,
                minLines: 3,
                maxLines: 6,
                maxLength: 5000,
                decoration: const InputDecoration(labelText: 'Deskripsi'),
                validator: (v) => (v?.trim().length ?? 0) < 10
                    ? 'Deskripsi minimal 10 karakter.'
                    : null,
              ),
              for (final entry in _traitLabels.entries)
                TextFormField(
                  controller: _traits[entry.key],
                  maxLength: const {
                    'brand': 80,
                    'color': 60,
                    'features': 300,
                  }[entry.key],
                  decoration: InputDecoration(
                    labelText: '${entry.value} (opsional)',
                  ),
                ),
              const ServiceGuidance(
                'Pengajuan akan ditinjau Admin sebelum dapat dilihat oleh pengguna lain. Hindari nomor telepon dan data pribadi dalam deskripsi.',
                icon: Icons.visibility_outlined,
              ),
              const SizedBox(height: 16),
              Text(
                'Foto barang (opsional) · ${_photos.length}/3',
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const Text(
                'JPG, PNG atau WebP hingga 5 MB dan 4096 × 4096 piksel. Tutupi identitas, wajah, alamat dan bukti kepemilikan. Hanya foto pilihan Admin yang dapat diterbitkan.',
              ),
              if (_photos.length < 3)
                Wrap(
                  spacing: 8,
                  children: [
                    OutlinedButton.icon(
                      onPressed: _busy
                          ? null
                          : () => _pickPhoto(ImageSource.camera),
                      icon: const Icon(Icons.camera_alt_outlined),
                      label: const Text('Ambil foto'),
                    ),
                    OutlinedButton.icon(
                      onPressed: _busy
                          ? null
                          : () => _pickPhoto(ImageSource.gallery),
                      icon: const Icon(Icons.photo_library_outlined),
                      label: const Text('Pilih foto'),
                    ),
                  ],
                ),
              for (int i = 0; i < _photos.length; i++) ...[
                _SelectedPhoto(photo: _photos[i]),
                Wrap(
                  children: [
                    TextButton(
                      onPressed: _busy
                          ? null
                          : () => _pickPhoto(ImageSource.gallery, replace: i),
                      child: Text('Ganti foto ${i + 1}'),
                    ),
                    TextButton(
                      onPressed: _busy
                          ? null
                          : () => setState(() => _photos.removeAt(i)),
                      child: const Text('Hapus'),
                    ),
                  ],
                ),
              ],
              if (_error != null)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  child: Text(
                    _error!,
                    style: TextStyle(
                      color: CampusServicePage.themeOf(context)
                          .colorScheme
                          .error,
                    ),
                  ),
                ),
              const SizedBox(height: 12),
              ServiceSubmit(
                busy: _busy,
                onPressed: _submit,
                label: 'Kirim untuk ditinjau',
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class LostFoundClaimScreen extends ConsumerStatefulWidget {
  const LostFoundClaimScreen({required this.item, super.key});
  final LostFoundItem item;
  @override
  ConsumerState<LostFoundClaimScreen> createState() =>
      _LostFoundClaimScreenState();
}

class _LostFoundClaimScreenState extends ConsumerState<LostFoundClaimScreen> {
  final _form = GlobalKey<FormState>(), _evidence = TextEditingController();
  final _picker = ImagePicker();
  XFile? _photo;
  bool _busy = false;
  String? _error;
  @override
  void dispose() {
    _evidence.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy || !_form.currentState!.validate()) return;
    final photo = _photo;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final bytes = await photo?.readAsBytes();
      if (!mounted) return;
      if (bytes != null && bytes.length > 5 * 1024 * 1024) {
        setState(() => _error = 'Ukuran foto bukti maksimal 5 MB.');
        return;
      }
      final claim = await ref
          .read(lostFoundRepositoryProvider)
          .submitClaim(
            itemId: widget.item.id,
            evidenceDescription: _evidence.text,
            photo: bytes,
            fileName: photo?.name,
            contentType: photo?.mimeType ?? _mime(photo?.name),
          );
      if (!mounted) return;
      Navigator.of(context).pop();
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(
          context,
          'Klaim diajukan dengan status ${claim.statusLabel}. Persetujuan dan serah terima ditetapkan Admin.',
          FeedbackTone.success,
        ),
      );
    } on ApiException catch (error) {
      if (mounted) {
        setState(
          () => _error = error.failure == ApiFailure.connection
              ? 'Hasil pengiriman belum dapat dipastikan. Periksa Klaim Saya sebelum mengirim ulang.'
              : _claimValidationMessage(error) ?? _apiMessage(error),
        );
      }
    } catch (_) {
      if (mounted) {
        setState(
          () => _error = 'Hasil pengiriman belum dapat dipastikan. Periksa Klaim Saya sebelum mengirim ulang.',
        );
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => CarePage(
    title: 'Ajukan klaim barang',
    body: Form(
      key: _form,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          CareBanner(
            careArt(widget.item.categoryLabel),
            widget.item.typeLabel,
            widget.item.title,
            widget.item.location,
          ),
          const Text(
            'Bukti kepemilikan',
            style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          const ServiceGuidance(
            icon: Icons.verified_user_outlined,
            'Admin akan meninjau bukti. Pengajuan ini belum menyatakan bahwa klaim disetujui atau barang telah diserahkan.',
          ),
          const SizedBox(height: 16),
          _ReportField(
            label: 'Keterangan bukti kepemilikan',
            guidance: 'Jelaskan ciri khusus yang dapat membantu petugas memverifikasi kepemilikan.',
            field: TextFormField(
              controller: _evidence,
              minLines: 3,
              maxLines: 8,
              maxLength: 3000,
              validator: (v) => (v?.trim().length ?? 0) < 20
                  ? 'Jelaskan bukti minimal 20 karakter.'
                  : null,
            ),
          ),
          OutlinedButton.icon(
            onPressed: _busy
                ? null
                : () async {
                    try {
                      final picked = await _picker.pickImage(
                        source: ImageSource.gallery,
                        maxWidth: 4096,
                        maxHeight: 4096,
                      );
                      if (picked != null && mounted) {
                        if (!_isAllowedPhoto(picked)) {
                          setState(
                            () => _error = 'Gunakan foto JPG, PNG, atau WebP.',
                          );
                        } else {
                          final bytes = await picked.readAsBytes();
                          if (bytes.length > 5 * 1024 * 1024) {
                            setState(
                              () => _error = 'Ukuran foto bukti maksimal 5 MB.',
                            );
                          } else {
                            setState(() {
                              _photo = picked;
                              _error = null;
                            });
                          }
                        }
                      }
                    } on Exception {
                      if (mounted) {
                        setState(
                          () => _error = 'Foto bukti belum dapat dipilih.',
                        );
                      }
                    }
                  },
            icon: const Icon(Icons.photo_outlined),
            label: Text(_photo?.name ?? 'Tambah foto bukti (opsional)'),
          ),
          if (_photo != null) ...[
            _SelectedPhoto(photo: _photo!),
            TextButton(
              onPressed: _busy ? null : () => setState(() => _photo = null),
              child: const Text('Hapus pilihan foto'),
            ),
          ],
          if (_error != null)
            Padding(
              padding: const EdgeInsets.all(8),
              child: Text(
                _error!,
                style: TextStyle(
                  color: CampusServicePage.themeOf(context).colorScheme.error,
                ),
              ),
            ),
          const SizedBox(height: 12),
          ServiceSubmit(
            busy: _busy,
            onPressed: _submit,
            label: 'Kirim klaim untuk ditinjau',
          ),
        ],
      ),
    ),
  );
}

class _MyItemsList extends ConsumerStatefulWidget {
  const _MyItemsList({required this.onOpen});
  final ValueChanged<LostFoundItem> onOpen;

  @override
  ConsumerState<_MyItemsList> createState() => _MyItemsListState();
}

class _MyItemsListState extends ConsumerState<_MyItemsList> {
  int _page = 1;

  @override
  Widget build(BuildContext context) {
    final result = ref.watch(myLostFoundItemsProvider(_page));
    return result.when(
      skipLoadingOnRefresh: false,
      loading: () => const Center(child: ServiceProgress('Memuat data…')),
      error: (e, _) => _LostFoundError(
        error: e,
        onRetry: () => ref.invalidate(myLostFoundItemsProvider(_page)),
      ),
      data: (page) => page.items.isEmpty
          ? const SingleChildScrollView(
              child: _EmptyMessage(
                icon: Icons.inventory_2_outlined,
                title: 'Belum ada laporan barang',
                message: 'Laporan yang Anda ajukan akan tercatat di sini.',
              ),
            )
          : RefreshIndicator(
              onRefresh: () async {
                setState(() => _page = 1);
                ref.invalidate(myLostFoundItemsProvider);
              },
              child: ListView(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
                children: [
                  const CareBanner(
                    'tas',
                    'Laporan saya',
                    'Barang saya',
                    'Lihat status peninjauan dan keputusan Admin.',
                  ),
                  const Text(
                    'Riwayat laporan',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                  ),
                  for (final item in page.items)
                    CareRow(
                      thumbnail: _itemThumbnail(ref, item),
                      art: careArt(item.categoryLabel),
                      title: item.title,
                      info: '${item.typeLabel} · ${item.location}',
                      status: item.statusLabel ?? 'Status diperbarui',
                      onTap: () => widget.onOpen(item),
                    ),
                  if (page.currentPage < page.lastPage)
                    OutlinedButton(
                      onPressed: () =>
                          setState(() => _page = page.currentPage + 1),
                      child: const Text('Muat laporan berikutnya'),
                    ),
                ],
              ),
            ),
    );
  }
}

class _MyClaimsList extends ConsumerStatefulWidget {
  @override
  ConsumerState<_MyClaimsList> createState() => _MyClaimsListState();
}

class _MyClaimsListState extends ConsumerState<_MyClaimsList> {
  int _page = 1;

  @override
  Widget build(BuildContext context) {
    final result = ref.watch(myLostFoundClaimsProvider(_page));
    return result.when(
      skipLoadingOnRefresh: false,
      loading: () => const Center(child: ServiceProgress('Memuat data…')),
      error: (e, _) => _LostFoundError(
        error: e,
        onRetry: () => ref.invalidate(myLostFoundClaimsProvider(_page)),
      ),
      data: (page) => page.items.isEmpty
          ? const SingleChildScrollView(
              child: _EmptyMessage(
                icon: Icons.fact_check_outlined,
                title: 'Belum ada klaim',
                message: 'Klaim yang Anda ajukan akan tercatat di sini.',
              ),
            )
          : RefreshIndicator(
              onRefresh: () async {
                setState(() => _page = 1);
                ref.invalidate(myLostFoundClaimsProvider);
              },
              child: ListView(
                padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
                children: [
                  const CareBanner(
                    'kunci',
                    'Klaim saya',
                    'Bukti dan status',
                    'Buka klaim untuk melihat keputusan Admin.',
                  ),
                  const Text(
                    'Riwayat klaim',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                  ),
                  for (final claim in page.items)
                    CareRow(
                      art: careArt(claim.item?.categoryLabel),
                      title: claim.item?.title ?? 'Barang tidak tersedia',
                      info: claim.item?.location ?? 'Lokasi tidak tersedia',
                      status: claim.statusLabel,
                      onTap: () => Navigator.of(context).push<void>(
                        MaterialPageRoute(
                          builder: (_) =>
                              MyLostFoundClaimDetailScreen(id: claim.id),
                        ),
                      ),
                    ),
                  if (page.currentPage < page.lastPage)
                    OutlinedButton(
                      onPressed: () =>
                          setState(() => _page = page.currentPage + 1),
                      child: const Text('Muat klaim berikutnya'),
                    ),
                ],
              ),
            ),
    );
  }
}

class MyLostFoundItemDetailScreen extends ConsumerWidget {
  const MyLostFoundItemDetailScreen({required this.id, super.key});
  final String id;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(myLostFoundItemProvider(id));
    return CarePage(
      title: 'Laporan barang saya',
      body: data.when(
        skipLoadingOnRefresh: false,
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (e, _) => _LostFoundError(
          error: e,
          onRetry: () => ref.invalidate(myLostFoundItemProvider(id)),
        ),
        data: (item) => ListView(
          padding: const EdgeInsets.all(20),
          children: [
            CareBanner(
              careArt(item.categoryLabel),
              'Laporan saya',
              item.title,
              item.statusLabel ?? 'Status diperbarui',
            ),
            _DetailLine(
              label: 'Jenis dan kategori',
              value: '${item.typeLabel} · ${item.categoryLabel}',
            ),
            _DetailLine(label: 'Lokasi', value: item.location),
            _DetailLine(
              label: 'Tanggal kejadian',
              value: _date(context, item.incidentDate),
            ),
            for (final entry in _traitLabels.entries)
              if (item.traits[entry.key] case final String value)
                _DetailLine(label: entry.value, value: value),
            if (item.images.isNotEmpty)
              _ItemGallery(item, key: ValueKey(item.images.join())),
            if (item.photoStatus != null)
              _DetailLine(label: 'Foto barang', value: item.photoStatus!),
            if (item.description != null) Text(item.description!),
            if (item.rejectionReason != null)
              _DetailLine(
                label: 'Alasan penolakan',
                value: item.rejectionReason!,
              ),
            if (item.resolutionNote != null)
              _DetailLine(
                label: 'Catatan penyelesaian',
                value: item.resolutionNote!,
              ),
            if (item.photoUrl != null) _PrivateImage(id: id),
            const SizedBox(height: 20),
            Text(
              'Riwayat status',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            if (item.timeline.isEmpty)
              const Text('Belum ada riwayat status yang tersedia.'),
            for (final entry in item.timeline) _Timeline(entry: entry),
          ],
        ),
      ),
    );
  }
}

class MyLostFoundClaimDetailScreen extends ConsumerWidget {
  const MyLostFoundClaimDetailScreen({required this.id, super.key});
  final String id;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(myLostFoundClaimProvider(id));
    return CarePage(
      title: 'Detail klaim',
      body: data.when(
        skipLoadingOnRefresh: false,
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (e, _) => _LostFoundError(
          error: e,
          onRetry: () => ref.invalidate(myLostFoundClaimProvider(id)),
        ),
        data: (claim) => ListView(
          padding: const EdgeInsets.all(20),
          children: [
            CareBanner(
              careArt(claim.item?.categoryLabel),
              'Klaim saya',
              claim.item?.title ?? 'Barang tidak tersedia',
              claim.statusLabel,
            ),
            if (claim.evidenceDescription != null)
              _DetailLine(
                label: 'Keterangan bukti',
                value: claim.evidenceDescription!,
              ),
            if (claim.rejectionReason != null)
              _DetailLine(
                label: 'Alasan penolakan',
                value: claim.rejectionReason!,
              ),
            if (claim.evidenceUrl != null) _PrivateImage(id: id, claim: true),
            const SizedBox(height: 20),
            Text(
              'Riwayat keputusan',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            if (claim.timeline.isEmpty)
              const Text('Belum ada riwayat keputusan yang tersedia.'),
            for (final entry in claim.timeline) _Timeline(entry: entry),
          ],
        ),
      ),
    );
  }
}

class _ReportField extends StatelessWidget {
  const _ReportField({required this.label, required this.field, this.guidance});

  final String label;
  final Widget field;
  final String? guidance;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      ExcludeSemantics(
        child: Text(label, style: Theme.of(context).textTheme.titleSmall),
      ),
      if (guidance case final message?) ...[
        const SizedBox(height: 4),
        Text(message),
      ],
      const SizedBox(height: 8),
      MergeSemantics(
        child: Semantics(label: label, child: field),
      ),
    ],
  );
}

class _SelectedPhoto extends StatelessWidget {
  const _SelectedPhoto({required this.photo});
  final XFile photo;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 8),
    child: CarePhoto(
      FileImage(File(photo.path)),
      height: 160,

      semanticLabel: 'Pratinjau foto pilihan',
      errorBuilder: (_, _, _) => const ListTile(
        leading: Icon(Icons.broken_image_outlined),
        title: Text('Pratinjau foto tidak tersedia.'),
      ),
    ),
  );
}

class _PrivateImage extends ConsumerWidget {
  const _PrivateImage({required this.id, this.claim = false});
  final String id;
  final bool claim;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = claim
        ? ref.watch(myLostFoundClaimEvidenceProvider(id))
        : ref.watch(myLostFoundItemPhotoProvider(id));
    return state.when(
      skipLoadingOnRefresh: false,
      loading: () => const Padding(
        padding: EdgeInsets.all(20),
        child: Center(child: ServiceProgress('Memuat foto…')),
      ),
      error: (_, _) => const ListTile(
        leading: Icon(Icons.lock_outline),
        title: Text('Foto privat tidak dapat dimuat'),
      ),
      data: (image) {
        final mediaType = image.contentType
            .split(';')
            .first
            .toLowerCase()
            .trim();
        if (!const {
              'image/jpeg',
              'image/png',
              'image/webp',
            }.contains(mediaType) ||
            image.bytes.isEmpty) {
          return const ListTile(
            leading: Icon(Icons.broken_image_outlined),
            title: Text('Format foto ini tidak dapat ditampilkan.'),
          );
        }
        return Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(16),
            child: CarePhoto(
              MemoryImage(image.bytes),
              errorBuilder: (_, _, _) =>
                  const ListTile(title: Text('Foto tidak dapat ditampilkan.')),
            ),
          ),
        );
      },
    );
  }
}

class _Timeline extends StatelessWidget {
  const _Timeline({required this.entry});
  final LostFoundTimelineEntry entry;
  @override
  Widget build(BuildContext context) => ListTile(
    contentPadding: EdgeInsets.zero,
    leading: Icon(
      Icons.check_circle_outline,
      color: Theme.of(context).colorScheme.primary,
    ),
    title: Text(entry.statusLabel),
    subtitle: entry.at == null ? null : Text(_date(context, entry.at)),
  );
}

class _DetailLine extends StatelessWidget {
  const _DetailLine({required this.label, required this.value});
  final String label, value;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 7),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: Theme.of(context).textTheme.labelLarge),
        const SizedBox(height: 2),
        Text(value),
      ],
    ),
  );
}

class _RefreshableEmptyMessage extends StatelessWidget {
  const _RefreshableEmptyMessage({required this.onRefresh});

  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) => RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
        children: [
          ConstrainedBox(
            constraints: BoxConstraints(
              minHeight: constraints.maxHeight > 112
                  ? constraints.maxHeight - 112
                  : 0,
            ),
            child: const _EmptyMessage(
              icon: Icons.search_off_rounded,
              title: 'Belum ada barang yang dipublikasikan',
              message: 'Coba ubah kata kunci atau filter. Barang tampil setelah ditinjau Admin.',
            ),
          ),
        ],
      ),
    ),
  );
}

class _EmptyMessage extends StatelessWidget {
  const _EmptyMessage({
    required this.icon,
    required this.title,
    required this.message,
  });
  final IconData icon;
  final String title, message;
  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          CareArt(title.contains('klaim') ? 'kunci' : 'tas', size: 104),
          const SizedBox(height: 12),
          Text(
            title,
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 6),
          Text(
            message,
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.bodyMedium,
          ),
        ],
      ),
    ),
  );
}

class _LostFoundError extends StatelessWidget {
  const _LostFoundError({required this.error, required this.onRetry});
  final Object error;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => Center(
    child: SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.cloud_off_outlined, size: 38),
            const SizedBox(height: 12),
            Text(_apiMessage(error), textAlign: TextAlign.center),
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh),
              label: const Text('Coba lagi'),
            ),
          ],
        ),
      ),
    ),
  );
}

String? _claimValidationMessage(ApiException error) {
  if (error.statusCode != 422 || error.code != 'VALIDATION_FAILED') return null;
  // Laravel puts claim eligibility failures in errors.item, beneath the generic message.
  for (final field in ['item', 'evidence_description', 'evidence_photo']) {
    final detail = error.errors[field]?.trim();
    if (detail != null && detail.isNotEmpty) return detail;
  }
  return null;
}

String _apiMessage(Object error) {
  if (error is ApiException) {
    if (error.statusCode == 401 ||
        error.failure == ApiFailure.unauthenticated) {
      return 'Sesi berakhir. Silakan masuk kembali.';
    }
    if (error.statusCode == 403) {
      return 'Akun ini tidak memiliki akses ke fitur tersebut.';
    }
    if (error.statusCode == 404) {
      return 'Barang atau klaim sudah tidak tersedia.';
    }
    if (error.statusCode == 409) {
      return 'Data berubah. Muat ulang sebelum melanjutkan.';
    }
    if (error.statusCode == 422) {
      return error.message ??
          error.errors.values.firstOrNull ??
          'Periksa kembali data yang dimasukkan.';
    }
    if (error.statusCode == 429) {
      return 'Terlalu banyak pengajuan. Tunggu sebentar sebelum mencoba lagi.';
    }
    if (error.failure == ApiFailure.connection) {
      return 'Tidak dapat terhubung. Periksa koneksi lalu coba kembali.';
    }
  }
  return 'Informasi belum dapat dimuat. Coba kembali.';
}

String _date(BuildContext context, DateTime? value) {
  if (value == null) return 'Tidak tersedia';
  final wib = value.toUtc().add(const Duration(hours: 7));
  return MaterialLocalizations.of(context).formatMediumDate(wib);
}

String? _mime(String? name) {
  final lower = name?.toLowerCase() ?? '';
  if (lower.endsWith('.png')) return 'image/png';
  if (lower.endsWith('.webp')) return 'image/webp';
  if (lower.endsWith('.jpg') || lower.endsWith('.jpeg')) return 'image/jpeg';
  return null;
}

bool _isAllowedPhoto(XFile file) {
  final mime = file.mimeType?.toLowerCase();
  if (mime != null && mime.isNotEmpty) {
    return const {'image/jpeg', 'image/png', 'image/webp'}.contains(mime);
  }
  final name = file.name.toLowerCase();
  return name.endsWith('.jpg') ||
      name.endsWith('.jpeg') ||
      name.endsWith('.png') ||
      name.endsWith('.webp');
}

const _traitLabels = {
  'brand': 'Merek',
  'color': 'Warna',
  'features': 'Ciri-ciri khusus',
};
Widget? _itemThumbnail(WidgetRef ref, LostFoundItem item) => item.images.isEmpty
    ? null
    : ClipRRect(
        borderRadius: BorderRadius.circular(14),
        child: Image.network(
          _imageUrl(ref, item, 0, thumb: true),
          width: 56,
          height: 56,
          fit: BoxFit.cover,
          cacheWidth: 180,
          errorBuilder: (_, _, _) =>
              CareArt(careArt(item.categoryLabel), size: 56),
        ),
      );

String _imageUrl(
  WidgetRef ref,
  LostFoundItem item,
  int i, {
  bool thumb = false,
}) => ref
    .watch(apiConfigProvider)
    .endpoint(
      '/lost-found/items/${Uri.encodeComponent(item.id)}/images/${item.images[i]}${thumb ? '?thumb=1' : ''}${ref.watch(demoSessionProvider) ? (thumb ? '&demo=public' : '?demo=public') : ''}',
    )
    .toString();

class _ItemGallery extends ConsumerStatefulWidget {
  const _ItemGallery(this.item, {super.key});
  final LostFoundItem item;
  @override
  ConsumerState<_ItemGallery> createState() => _GalleryState();
}

class _GalleryState extends ConsumerState<_ItemGallery> {
  final pages = PageController();
  int current = 0;
  @override
  void dispose() {
    pages.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final item = widget.item;
    final urls = [
      for (int i = 0; i < item.images.length; i++) _imageUrl(ref, item, i),
    ];
    Widget photo(int i) => Image.network(
      urls[i],
      fit: BoxFit.contain,
      semanticLabel: 'Foto barang ${i + 1}',
      errorBuilder: (_, _, _) => Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CareArt(careArt(item.categoryLabel), size: 84),
            const Text('Foto tidak tersedia · Ilustrasi kategori'),
          ],
        ),
      ),
    );
    return Column(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(18),
          child: AspectRatio(
            aspectRatio: 1.35,
            child: PageView.builder(
              controller: pages,
              itemCount: urls.length,
              onPageChanged: (i) => setState(() => current = i),
              itemBuilder: (context, i) => InkWell(
                onTap: () => Navigator.push(
                  context,
                  MaterialPageRoute<void>(
                    fullscreenDialog: true,
                    builder: (_) => Scaffold(
                      appBar: AppBar(title: Text(item.title)),
                      body: PageView(
                        controller: PageController(initialPage: i),
                        children: [
                          for (int j = 0; j < urls.length; j++)
                            InteractiveViewer(maxScale: 5, child: photo(j)),
                        ],
                      ),
                    ),
                  ),
                ),
                child: photo(i),
              ),
            ),
          ),
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 8,
          children: [
            for (int i = 0; i < urls.length; i++)
              InkWell(
                onTap: () => pages.jumpToPage(i),
                child: Container(
                  padding: const EdgeInsets.all(3),
                  decoration: BoxDecoration(
                    border: Border.all(
                      color: current == i
                          ? Theme.of(context).colorScheme.primary
                          : Colors.transparent,
                      width: 2,
                    ),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Image.network(
                      _imageUrl(ref, item, i, thumb: true),
                      width: 56,
                      height: 56,
                      cacheWidth: (56 * MediaQuery.devicePixelRatioOf(context))
                          .ceil()
                          .clamp(1, 360),
                      fit: BoxFit.cover,
                      semanticLabel: 'Pilih foto ${i + 1}',
                      errorBuilder: (_, _, _) =>
                          const Icon(Icons.broken_image_outlined),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ],
    );
  }
}
