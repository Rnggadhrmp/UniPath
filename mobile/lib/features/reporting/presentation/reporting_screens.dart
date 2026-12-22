import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/widgets/campus_service_page.dart';
import '../../../core/widgets/care_v4.dart';
import '../../../core/theme/app_tokens.dart';
import '../application/report_providers.dart';
import '../../../core/widgets/service_feedback.dart';
import '../domain/report_models.dart';

class MyReportsScreen extends ConsumerStatefulWidget {
  const MyReportsScreen({super.key});
  @override
  ConsumerState<MyReportsScreen> createState() => _MyReportsScreenState();
}

class _MyReportsScreenState extends ConsumerState<MyReportsScreen> {
  int _page = 1;
  @override
  Widget build(BuildContext context) {
    final result = ref.watch(myReportsProvider(_page));
    return CarePage(
      title: 'Laporan Saya',
      action: FilledButton.icon(
        onPressed: () async {
          final created = await Navigator.of(context).push<bool>(
            MaterialPageRoute(builder: (_) => const CreateReportScreen()),
          );
          if (created == true && mounted) {
            setState(() => _page = 1);
            ref.invalidate(myReportsProvider);
          }
        },
        icon: const Icon(Icons.add_photo_alternate_outlined),
        label: const Text('Buat laporan'),
      ),
      body: result.when(
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (error, _) => _ErrorView(
          error: error,
          onRetry: () => ref.invalidate(myReportsProvider(_page)),
        ),
        data: (page) => page.items.isEmpty
            ? ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.all(24),
                children: const [
                  Center(child: CareArt('building', size: 176)),
                  SizedBox(height: 24),
                  Text(
                    'Belum ada laporan yang Anda ajukan.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 20),
                  ),
                  SizedBox(height: 12),
                  Text(
                    'Ada fasilitas yang perlu diperbaiki? Laporkan masalahnya dan pantau statusnya di sini.',
                    textAlign: TextAlign.center,
                  ),
                ],
              )
            : RefreshIndicator(
                onRefresh: () async => ref.invalidate(myReportsProvider(_page)),
                child: ListView.separated(
                  padding: const EdgeInsets.all(20),
                  itemCount:
                      1 +
                      page.items.length +
                      (page.lastPage > page.currentPage ? 1 : 0),
                  separatorBuilder: (_, _) =>
                      const SizedBox(height: AppSpacing.x3),
                  itemBuilder: (context, index) {
                    if (index == 0) {
                      return const Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          CareBanner(
                            'tool',
                            'Perawatan kampus',
                            'Laporan fasilitas',
                            'Buka laporan untuk melihat tanggapan petugas.',
                          ),
                          Text(
                            'Riwayat laporan',
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      );
                    }
                    index--;
                    if (index == page.items.length) {
                      return OutlinedButton(
                        onPressed: () =>
                            setState(() => _page = page.currentPage + 1),
                        child: const Text('Muat laporan berikutnya'),
                      );
                    }
                    final report = page.items[index];
                    return CareRow(
                      art: careArt(report.category, facility: true),
                      title: report.title,
                      info:
                          "${report.category ?? 'Kategori'} · ${_dateLabel(report.createdAt)}\n${reportLocationLabel(report.location)}",
                      status: reportStatusLabel(report.status),
                      onTap: () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) =>
                              ReportDetailScreen(reportId: report.id),
                        ),
                      ),
                    );
                  },
                ),
              ),
      ),
    );
  }
}

class CreateReportScreen extends ConsumerStatefulWidget {
  const CreateReportScreen({super.key});
  @override
  ConsumerState<CreateReportScreen> createState() => _CreateReportScreenState();
}

class _CreateReportScreenState extends ConsumerState<CreateReportScreen> {
  final _formKey = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _location = TextEditingController();
  final _picker = ImagePicker();
  ReportCategoryOption? _category;
  XFile? _photo;
  bool _submitting = false;
  String? _error;
  Map<String, String> _fieldErrors = {};

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _location.dispose();
    super.dispose();
  }

  Future<void> _choosePhoto() async {
    try {
      final photo = await _picker.pickImage(
        source: ImageSource.gallery,
        maxWidth: 4096,
        maxHeight: 4096,
        imageQuality: 88,
      );
      if (photo != null && mounted) setState(() => _photo = photo);
    } on Exception {
      if (mounted) {
        setState(
          () => _error =
              'Foto belum dapat dipilih. Periksa izin galeri lalu coba lagi.',
        );
      }
    }
  }

  Future<void> _submit() async {
    if (_submitting ||
        !_formKey.currentState!.validate() ||
        _category == null) {
      return;
    }
    setState(() {
      _submitting = true;
      _error = null;
      _fieldErrors = {};
    });
    try {
      await ref
          .read(reportRepositoryProvider)
          .createReport(
            title: _title.text,
            description: _description.text,
            categoryId: _category!.id,
            location: _location.text,
            photoBytes: _photo == null ? null : await _photo!.readAsBytes(),
            fileName: _photo?.name,
            contentType: _photo?.mimeType ?? _mimeFromName(_photo?.name),
          );
      if (!mounted) return;
      Navigator.of(context).pop(true);
      ScaffoldMessenger.of(context).showSnackBar(
        serviceFeedback(
          context,
          'Laporan berhasil diajukan.',
          FeedbackTone.success,
        ),
      );
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _fieldErrors = error.errors;
        _error = _apiMessage(error);
      });
    } catch (_) {
      if (mounted) {
        setState(
          () => _error =
              'Laporan belum dapat dikirim. Periksa koneksi lalu coba lagi.',
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final categories = ref.watch(reportCategoriesProvider);
    return CarePage(
      title: 'Buat Laporan',
      body: categories.when(
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (error, _) => _ErrorView(
          error: error,
          onRetry: () => ref.invalidate(reportCategoriesProvider),
        ),
        data: (items) => Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              const CareBanner(
                'kit',
                'Fasilitas kampus',
                'Apa kendalanya?',
                'Untuk kondisi darurat, hubungi layanan tanggap darurat.',
              ),
              DropdownButtonFormField<ReportCategoryOption>(
                initialValue: _category,
                isExpanded: true,
                decoration: _decoration(
                  'Kategori',
                  _fieldErrors['report_category_id'],
                ),
                items: items
                    .map(
                      (item) =>
                          DropdownMenuItem(value: item, child: Text(item.name)),
                    )
                    .toList(),
                onChanged: _submitting
                    ? null
                    : (value) => setState(() => _category = value),
                validator: (value) =>
                    value == null ? 'Pilih kategori laporan.' : null,
              ),
              const SizedBox(height: AppSpacing.x3),
              TextFormField(
                controller: _title,
                maxLength: 160,
                textInputAction: TextInputAction.next,
                decoration: _decoration('Judul laporan', _fieldErrors['title']),
                validator: (v) => (v?.trim().length ?? 0) < 5
                    ? 'Judul minimal 5 karakter.'
                    : null,
              ),
              const SizedBox(height: AppSpacing.x3),
              TextFormField(
                controller: _location,
                maxLength: 255,
                decoration:
                    _decoration(
                      'Lokasi',
                      _fieldErrors['location_detail'],
                    ).copyWith(
                      helperMaxLines: 4,
                      helperText: 'Tuliskan gedung, lantai, ruangan, atau patokan yang mudah dikenali.',
                    ),
                validator: (v) => (v?.trim().isEmpty ?? true)
                    ? 'Jelaskan lokasi laporan.'
                    : null,
              ),
              const SizedBox(height: AppSpacing.x3),
              TextFormField(
                controller: _description,
                minLines: 3,
                maxLines: 7,
                maxLength: 5000,
                decoration: _decoration(
                  'Deskripsi',
                  _fieldErrors['description'],
                ),
                validator: (v) => (v?.trim().length ?? 0) < 10
                    ? 'Deskripsi minimal 10 karakter.'
                    : null,
              ),
              const SizedBox(height: AppSpacing.x3),
              if (_photo != null) ...[
                ClipRRect(
                  borderRadius: BorderRadius.circular(AppRadius.card),
                  child: CarePhoto(
                    FileImage(File(_photo!.path)),
                    errorBuilder: (_, _, _) => const _AttachmentNotice(
                      message: 'Pratinjau foto tidak tersedia. Anda dapat memilih foto lain.',
                    ),
                    height: 190,
                  ),
                ),
                TextButton.icon(
                  onPressed: _submitting
                      ? null
                      : () => setState(() => _photo = null),
                  icon: const Icon(Icons.close),
                  label: const Text('Hapus foto pilihan'),
                ),
              ],
              OutlinedButton.icon(
                onPressed: _submitting ? null : _choosePhoto,
                icon: const Icon(Icons.photo_outlined),
                label: Text(
                  _photo == null ? 'Pilih foto (opsional)' : 'Ganti foto',
                ),
              ),
              const Padding(
                padding: EdgeInsets.only(top: 6),
                child: Text(
                  'JPG, PNG, atau WebP. Maksimal 5 MB dan 4.096 × 4.096 piksel.',
                ),
              ),
              if (_fieldErrors['photo'] != null)
                Text(
                  _fieldErrors['photo']!,
                  style: TextStyle(
                    color: CampusServicePage.themeOf(context).colorScheme.error,
                  ),
                ),
              if (_error != null)
                Padding(
                  padding: const EdgeInsets.only(top: AppSpacing.x3),
                  child: Text(
                    _error!,
                    style: TextStyle(
                      color: CampusServicePage.themeOf(context)
                          .colorScheme
                          .error,
                    ),
                  ),
                ),
              const SizedBox(height: AppSpacing.x5),
              ServiceSubmit(
                busy: _submitting,
                onPressed: items.isEmpty ? null : _submit,
                label: 'Kirim laporan',
              ),
              if (items.isEmpty)
                const Padding(
                  padding: EdgeInsets.only(top: 8),
                  child: Text('Kategori laporan belum tersedia.'),
                ),
              const SizedBox(height: AppSpacing.x8),
            ],
          ),
        ),
      ),
    );
  }
}

class ReportDetailScreen extends ConsumerWidget {
  const ReportDetailScreen({required this.reportId, super.key});
  final String reportId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final report = ref.watch(reportDetailProvider(reportId));
    return CarePage(
      title: 'Detail Laporan',
      body: report.when(
        skipLoadingOnRefresh: false,
        loading: () => const Center(child: ServiceProgress('Memuat data…')),
        error: (error, _) => _ErrorView(
          error: error,
          onRetry: () => ref.invalidate(reportDetailProvider(reportId)),
        ),
        data: (item) => ListView(
          padding: const EdgeInsets.all(AppSpacing.x5),
          children: [
            CareBanner(
              careArt(item.category, facility: true),
              item.category ?? 'Laporan fasilitas',
              item.title,
              reportStatusLabel(item.status),
            ),
            Text(
              '${_dateLabel(item.createdAt)} · ${reportLocationLabel(item.location)}',
            ),
            if (item.description case final String description
                when description.isNotEmpty) ...[
              const SizedBox(height: 20),
              const Text(
                'Deskripsi',
                style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 8),
              Text(description),
            ],
            const SizedBox(height: 12),
            if (item.attachments.isNotEmpty)
              const ServiceGuidance(
                'Foto bukti privat',
                icon: Icons.lock_outline,
              ),
            if (item.rejectionReason != null)
              _Note(title: 'Alasan penolakan', value: item.rejectionReason!),
            if (item.resolutionNote != null)
              _Note(title: 'Catatan penyelesaian', value: item.resolutionNote!),
            for (final attachment in item.attachments)
              _PrivateReportImage(url: attachment.url),
            const SizedBox(height: AppSpacing.x5),
            Text(
              'Riwayat status',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: AppSpacing.x2),
            for (final entry in item.timeline) _TimelineEntry(entry: entry),
          ],
        ),
      ),
    );
  }
}

class _PrivateReportImage extends ConsumerWidget {
  const _PrivateReportImage({required this.url});
  final String url;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final result = ref.watch(reportAttachmentProvider(url));
    return result.when(
      skipLoadingOnRefresh: false,
      loading: () => const Padding(
        padding: EdgeInsets.all(20),
        child: Center(child: ServiceProgress('Memuat foto…')),
      ),
      error: (_, _) => const ListTile(
        leading: Icon(Icons.lock_outline),
        title: Text('Foto tidak dapat dimuat'),
        subtitle: Text('Periksa koneksi atau masuk kembali ke akun Anda.'),
      ),
      data: (image) {
        final mediaType = image.contentType
            .split(';')
            .first
            .trim()
            .toLowerCase();
        if (!const {
          'image/jpeg',
          'image/png',
          'image/webp',
        }.contains(mediaType)) {
          return const _AttachmentNotice(
            message: 'Format lampiran ini belum didukung untuk ditampilkan.',
          );
        }

        return Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(AppRadius.card),
            child: CarePhoto(
              MemoryImage(image.bytes),
              errorBuilder: (_, _, _) => const _AttachmentNotice(
                message: 'Berkas lampiran tidak valid, sehingga foto ini tidak dapat ditampilkan.',
              ),
            ),
          ),
        );
      },
    );
  }
}

class _AttachmentNotice extends StatelessWidget {
  const _AttachmentNotice({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 12),
    child: ListTile(
      leading: const Icon(Icons.broken_image_outlined),
      title: Text(message),
    ),
  );
}

class _TimelineEntry extends StatelessWidget {
  const _TimelineEntry({required this.entry});
  final ReportHistoryEntry entry;
  @override
  Widget build(BuildContext context) => ListTile(
    leading: Icon(
      Icons.circle,
      size: 12,
      color: Theme.of(context).colorScheme.primary,
    ),
    title: Text(reportStatusLabel(entry.status)),
    subtitle: Text(
      '${_dateLabel(entry.at)}${entry.note == null ? '' : '\n${entry.note}'}',
    ),
  );
}

class _Note extends StatelessWidget {
  const _Note({required this.title, required this.value});
  final String title;
  final String value;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 8),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
        Text(value),
      ],
    ),
  );
}

class _ErrorView extends StatelessWidget {
  const _ErrorView({required this.error, required this.onRetry});
  final Object error;
  final VoidCallback onRetry;
  @override
  Widget build(BuildContext context) => SingleChildScrollView(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.x6),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(_apiMessage(error), textAlign: TextAlign.center),
          const SizedBox(height: AppSpacing.x3),
          OutlinedButton(onPressed: onRetry, child: const Text('Coba lagi')),
        ],
      ),
    ),
  );
}

InputDecoration _decoration(String label, String? error) => InputDecoration(
  labelText: label,
  errorText: error,
  border: const OutlineInputBorder(),
);

String _apiMessage(Object error) {
  if (error is ApiException) {
    return switch (error.failure) {
      ApiFailure.unauthenticated =>
        'Sesi berakhir. Masuk kembali untuk melanjutkan.',
      ApiFailure.accessDenied => 'Akun ini tidak memiliki akses ke laporan.',
      ApiFailure.validation =>
        error.message ?? 'Periksa kembali informasi laporan.',
      ApiFailure.rateLimited =>
        'Terlalu banyak pengajuan. Tunggu sebentar sebelum mencoba lagi.',
      ApiFailure.connection =>
        'Tidak dapat terhubung ke UniPath. Periksa jaringan Anda.',
      ApiFailure.server => 'Layanan sedang mengalami kendala. Coba lagi nanti.',
      _ => 'Laporan tidak dapat dimuat saat ini.',
    };
  }
  return 'Laporan tidak dapat dimuat saat ini.';
}

String _dateLabel(DateTime value) {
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
  final local = value.toLocal();
  final day = local.day.toString().padLeft(2, '0');
  final hour = local.hour.toString().padLeft(2, '0');
  final minute = local.minute.toString().padLeft(2, '0');
  return '$day ${months[local.month - 1]} ${local.year}, $hour:$minute';
}

String? _mimeFromName(String? name) {
  final ext = name?.split('.').last.toLowerCase();
  return switch (ext) {
    'jpg' || 'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    _ => null,
  };
}
