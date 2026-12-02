import 'dart:async';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_tokens.dart';
import '../../auth/application/auth_controller.dart';
import '../application/lost_found_providers.dart';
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
    return Scaffold(
      appBar: AppBar(title: const Text('Barang Hilang dan Temuan')),
      floatingActionButton: FloatingActionButton.extended(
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
          if (signedIn)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
              child: SegmentedButton<int>(
                segments: const [
                  ButtonSegment(value: 0, label: Text('Jelajahi')),
                  ButtonSegment(value: 1, label: Text('Laporan saya')),
                  ButtonSegment(value: 2, label: Text('Klaim saya')),
                ],
                selected: {_tab},
                onSelectionChanged: (selection) => setState(() {
                  _tab = selection.first;
                  _page = 1;
                }),
              ),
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
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          child: TextField(
            controller: _search,
            onChanged: _searchChanged,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              labelText: 'Cari barang',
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
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: Row(
            children: [
              for (final option in <(String?, String)>[
                (null, 'Semua'),
                ('lost', 'Barang hilang'),
                ('found', 'Barang temuan'),
              ])
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 3),
                  child: ChoiceChip(
                    label: Text(option.$2),
                    selected: _type == option.$1,
                    onSelected: (_) => setState(() {
                      _type = option.$1;
                      _page = 1;
                    }),
                  ),
                ),
              categories.when(
                data: (values) => PopupMenuButton<String?>(
                  tooltip: 'Filter kategori',
                  initialValue: _category,
                  onSelected: (value) => setState(() {
                    _category = value;
                    _page = 1;
                  }),
                  itemBuilder: (_) => [
                    const PopupMenuItem(
                      value: null,
                      child: Text('Semua kategori'),
                    ),
                    for (final entry in values.entries)
                      PopupMenuItem(value: entry.key, child: Text(entry.value)),
                  ],
                  child: Padding(
                    padding: const EdgeInsets.all(8),
                    child: Chip(
                      label: Text(
                        _category == null
                            ? 'Kategori'
                            : values[_category] ?? 'Kategori',
                      ),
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
              ),
            ],
          ),
        ),
        Expanded(
          child: result.when(
            loading: () => const Center(child: CircularProgressIndicator()),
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
                      padding: const EdgeInsets.fromLTRB(16, 8, 16, 104),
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
                        return Card(
                          child: ListTile(
                            contentPadding: const EdgeInsets.all(12),
                            leading: CircleAvatar(
                              child: Icon(
                                item.type == 'lost'
                                    ? Icons.search
                                    : Icons.inventory_2_outlined,
                              ),
                            ),
                            title: Text(
                              item.title,
                              style: const TextStyle(
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            subtitle: Text(
                              '${item.typeLabel} · ${item.categoryLabel}\n${item.location} · ${_date(context, item.incidentDate)}',
                            ),
                            isThreeLine: true,
                            onTap: () => _openDetail(item, owned: false),
                          ),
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
    return Scaffold(
      appBar: AppBar(title: const Text('Detail barang')),
      body: latest.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => _LostFoundError(
          error: error,
          onRetry: () => ref.invalidate(publicLostFoundItemProvider(item.id)),
        ),
        data: (record) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Chip(
              avatar: const Icon(Icons.category_outlined),
              label: Text('${record.typeLabel} · ${record.categoryLabel}'),
            ),
            const SizedBox(height: 8),
            Text(
              record.title,
              style: Theme.of(context).textTheme.headlineSmall,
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
            Text(
              record.description ?? '',
              style: Theme.of(context).textTheme.bodyLarge,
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
              style: TextStyle(color: AppColors.textSecondary),
            ),
          ],
        ),
      ),
    );
  }
}

class LostFoundSubmitScreen extends ConsumerStatefulWidget {
  const LostFoundSubmitScreen({super.key});
  @override
  ConsumerState<LostFoundSubmitScreen> createState() =>
      _LostFoundSubmitScreenState();
}

class _LostFoundSubmitScreenState extends ConsumerState<LostFoundSubmitScreen> {
  final _form = GlobalKey<FormState>();
  final _title = TextEditingController(),
      _description = TextEditingController(),
      _location = TextEditingController();
  final _picker = ImagePicker();
  String _type = 'lost';
  String? _category, _fieldError;
  DateTime _incidentDate = DateTime.now();
  XFile? _photo;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _location.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto() async {
    try {
      final file = await _picker.pickImage(
        source: ImageSource.gallery,
        maxWidth: 4096,
        maxHeight: 4096,
      );
      if (file == null || !mounted) return;
      if (!_isAllowedPhoto(file)) {
        setState(() => _error = 'Gunakan foto JPG, PNG, atau WebP.');
        return;
      }
      final bytes = await file.readAsBytes();
      if (bytes.length > 5 * 1024 * 1024) {
        setState(() => _error = 'Ukuran foto maksimal 5 MB.');
        return;
      }
      setState(() {
        _photo = file;
        _error = null;
      });
    } on Exception {
      if (mounted) {
        setState(
          () => _error = 'Foto belum dapat dipilih. Periksa izin galeri.',
        );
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
            photo: _photo == null ? null : await _photo!.readAsBytes(),
            fileName: _photo?.name,
            contentType: _photo?.mimeType ?? _mime(_photo?.name),
          );
      if (!mounted) return;
      Navigator.of(context).pop(true);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Laporan diterima dengan status ${item.statusLabel ?? 'Diajukan'} dan menunggu tinjauan Admin.',
          ),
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
    return Scaffold(
      appBar: AppBar(title: const Text('Laporkan barang')),
      body: categories.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => _LostFoundError(
          error: error,
          onRetry: () => ref.invalidate(lostFoundCategoriesProvider),
        ),
        data: (values) => Form(
          key: _form,
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              const Text(
                'Pengajuan akan ditinjau Admin sebelum dapat dilihat oleh pengguna lain.',
              ),
              const SizedBox(height: 16),
              SegmentedButton<String>(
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
              TextFormField(
                controller: _location,
                maxLength: 255,
                decoration: const InputDecoration(
                  labelText: 'Lokasi kejadian atau penemuan',
                ),
                validator: (v) => (v?.trim().length ?? 0) < 3
                    ? 'Lokasi minimal 3 karakter.'
                    : null,
              ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Tanggal kejadian'),
                subtitle: Text(_date(context, _incidentDate)),
                trailing: const Icon(Icons.calendar_month_outlined),
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: _incidentDate,
                    firstDate: DateTime(1900),
                    lastDate: DateTime.now(),
                  );
                  if (picked != null) setState(() => _incidentDate = picked);
                },
              ),
              OutlinedButton.icon(
                onPressed: _busy ? null : _pickPhoto,
                icon: const Icon(Icons.photo_outlined),
                label: Text(_photo?.name ?? 'Tambah foto (opsional)'),
              ),
              if (_photo != null)
                TextButton(
                  onPressed: () => setState(() => _photo = null),
                  child: const Text('Hapus pilihan foto'),
                ),
              if (_error != null)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  child: Text(
                    _error!,
                    style: const TextStyle(color: AppColors.error),
                  ),
                ),
              const SizedBox(height: 12),
              FilledButton(
                onPressed: _busy ? null : _submit,
                child: _busy
                    ? const CircularProgressIndicator()
                    : const Text('Kirim untuk ditinjau'),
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
    Uint8List? bytes;
    if (_photo != null) {
      bytes = await _photo!.readAsBytes();
      if (bytes.length > 5 * 1024 * 1024) {
        setState(() => _error = 'Ukuran foto bukti maksimal 5 MB.');
        return;
      }
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final claim = await ref
          .read(lostFoundRepositoryProvider)
          .submitClaim(
            itemId: widget.item.id,
            evidenceDescription: _evidence.text,
            photo: bytes,
            fileName: _photo?.name,
            contentType: _photo?.mimeType ?? _mime(_photo?.name),
          );
      if (!mounted) return;
      Navigator.of(context).pop();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Klaim diajukan dengan status ${claim.statusLabel}. Persetujuan dan serah terima ditetapkan Admin.',
          ),
        ),
      );
    } on ApiException catch (error) {
      if (mounted) {
        setState(
          () => _error = error.failure == ApiFailure.connection
              ? 'Hasil pengiriman belum dapat dipastikan. Periksa Klaim Saya sebelum mengirim ulang.'
              : _apiMessage(error),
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
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Ajukan klaim barang')),
    body: Form(
      key: _form,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            widget.item.title,
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          const Text(
            'Admin akan meninjau bukti. Pengajuan ini belum menyatakan bahwa klaim disetujui atau barang telah diserahkan.',
          ),
          const SizedBox(height: 16),
          TextFormField(
            controller: _evidence,
            minLines: 4,
            maxLines: 8,
            maxLength: 3000,
            decoration: const InputDecoration(
              labelText: 'Keterangan bukti kepemilikan',
            ),
            validator: (v) => (v?.trim().length ?? 0) < 20
                ? 'Jelaskan bukti minimal 20 karakter.'
                : null,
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
          if (_error != null)
            Padding(
              padding: const EdgeInsets.all(8),
              child: Text(
                _error!,
                style: const TextStyle(color: AppColors.error),
              ),
            ),
          const SizedBox(height: 12),
          FilledButton(
            onPressed: _busy ? null : _submit,
            child: _busy
                ? const CircularProgressIndicator()
                : const Text('Kirim klaim untuk ditinjau'),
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
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => _LostFoundError(
        error: e,
        onRetry: () => ref.invalidate(myLostFoundItemsProvider(_page)),
      ),
      data: (page) => page.items.isEmpty
          ? const _EmptyMessage(
              icon: Icons.inventory_2_outlined,
              title: 'Belum ada laporan barang',
              message: 'Laporan yang Anda ajukan akan tercatat di sini.',
            )
          : RefreshIndicator(
              onRefresh: () async {
                setState(() => _page = 1);
                ref.invalidate(myLostFoundItemsProvider);
              },
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  for (final item in page.items)
                    Card(
                      child: ListTile(
                        title: Text(item.title),
                        subtitle: Text('${item.typeLabel} · ${item.location}'),
                        trailing: _StatusPill(
                          item.statusLabel ?? 'Status diperbarui',
                        ),
                        onTap: () => widget.onOpen(item),
                      ),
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
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => _LostFoundError(
        error: e,
        onRetry: () => ref.invalidate(myLostFoundClaimsProvider(_page)),
      ),
      data: (page) => page.items.isEmpty
          ? const _EmptyMessage(
              icon: Icons.fact_check_outlined,
              title: 'Belum ada klaim',
              message: 'Klaim yang Anda ajukan akan tercatat di sini.',
            )
          : RefreshIndicator(
              onRefresh: () async {
                setState(() => _page = 1);
                ref.invalidate(myLostFoundClaimsProvider);
              },
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  for (final claim in page.items)
                    Card(
                      child: ListTile(
                        title: Text(
                          claim.item?.title ?? 'Barang tidak tersedia',
                        ),
                        subtitle: Text(
                          claim.item?.location ?? 'Lokasi tidak tersedia',
                        ),
                        trailing: _StatusPill(claim.statusLabel),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute(
                            builder: (_) =>
                                MyLostFoundClaimDetailScreen(id: claim.id),
                          ),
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
    return Scaffold(
      appBar: AppBar(title: const Text('Laporan barang saya')),
      body: data.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => _LostFoundError(
          error: e,
          onRetry: () => ref.invalidate(myLostFoundItemProvider(id)),
        ),
        data: (item) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(item.title, style: Theme.of(context).textTheme.headlineSmall),
            _DetailLine(
              label: 'Status',
              value: item.statusLabel ?? 'Status diperbarui',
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
              style: Theme.of(context).textTheme.titleLarge,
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
    return Scaffold(
      appBar: AppBar(title: const Text('Detail klaim')),
      body: data.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => _LostFoundError(
          error: e,
          onRetry: () => ref.invalidate(myLostFoundClaimProvider(id)),
        ),
        data: (claim) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(
              claim.item?.title ?? 'Barang tidak tersedia',
              style: Theme.of(context).textTheme.headlineSmall,
            ),
            _DetailLine(label: 'Status klaim', value: claim.statusLabel),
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
              style: Theme.of(context).textTheme.titleLarge,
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
      loading: () => const Padding(
        padding: EdgeInsets.all(20),
        child: Center(child: CircularProgressIndicator()),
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
            child: Image.memory(
              image.bytes,
              fit: BoxFit.contain,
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
    leading: const Icon(
      Icons.check_circle_outline,
      color: AppColors.brandPrimary,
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
        Text(label, style: const TextStyle(color: AppColors.textMuted)),
        const SizedBox(height: 2),
        Text(value),
      ],
    ),
  );
}

class _StatusPill extends StatelessWidget {
  const _StatusPill(this.label);
  final String label;
  @override
  Widget build(BuildContext context) => ConstrainedBox(
    constraints: const BoxConstraints(maxWidth: 132),
    child: Chip(
      label: Text(label, maxLines: 2, overflow: TextOverflow.ellipsis),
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
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 104),
        children: [
          SizedBox(
            height: constraints.maxHeight > 112
                ? constraints.maxHeight - 112
                : 0,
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
          Icon(icon, size: 42, color: AppColors.textMuted),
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
            style: const TextStyle(color: AppColors.textSecondary),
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
  );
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
