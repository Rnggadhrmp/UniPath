import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../theme/v4.dart';
import 'campus_service_page.dart';

class CarePage extends StatelessWidget {
  const CarePage({
    super.key,
    required this.title,
    required this.body,
    this.action,
    this.actions,
  });
  final String title;
  final Widget body;
  final Widget? action;
  final List<Widget>? actions;
  @override
  Widget build(BuildContext context) => CampusRouteSurface(
    child: Builder(
      builder: (context) {
        final theme = V4.theme(context);
        return Theme(
          data: theme.copyWith(
            appBarTheme: AppBarTheme(
              backgroundColor: theme.scaffoldBackgroundColor,
              surfaceTintColor: Colors.transparent,
              centerTitle: false,
            ),
          ),
          child: Scaffold(
            appBar: CampusPageBar(title: title, actions: actions),
            body: SafeArea(
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 620),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Expanded(child: body),
                      if (action != null &&
                          MediaQuery.viewInsetsOf(context).bottom == 0)
                        Padding(
                          padding: const EdgeInsets.fromLTRB(20, 8, 20, 12),
                          child: action,
                        ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    ),
  );
}

String careArt(String? category, {bool facility = false}) {
  final key = category?.toLowerCase() ?? '';
  if (facility) {
    return key.contains('listrik') || key.contains('lampu')
        ? 'lamp'
        : key.contains('bangunan')
        ? 'building'
        : 'kit';
  }
  return const [
    'tas',
    'kunci',
    'pakaian',
    'dokumen',
    'elektronik',
    'aksesori',
  ].firstWhere((s) => key.contains(s), orElse: () => 'lainnya');
}

class CareArt extends StatelessWidget {
  const CareArt(this.name, {super.key, this.size = 64});
  final String name;
  final double size;
  @override
  Widget build(BuildContext context) => SvgPicture.asset(
    'assets/care_v4/$name.svg',
    width: size,
    height: size,
    excludeFromSemantics: true,
  );
}

class CareBanner extends StatelessWidget {
  const CareBanner(this.art, this.caption, this.title, this.note, {super.key});
  final String art, caption, title, note;
  @override
  Widget build(BuildContext context) => Container(
    decoration: BoxDecoration(
      color: const Color(0xff302457),
      borderRadius: BorderRadius.circular(20),
      boxShadow: const [
        BoxShadow(
          color: Color(0x20302457),
          offset: Offset(0, 6),
          blurRadius: 14,
        ),
      ],
    ),
    padding: const EdgeInsets.fromLTRB(16, 16, 8, 16),
    margin: const EdgeInsets.only(bottom: 20),
    child: Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                caption.toUpperCase(),
                style: const TextStyle(
                  color: Color(0xffded6ff),
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                title,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 21,
                  height: 1.24,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                note,
                style: const TextStyle(color: Color(0xfff0ebff), fontSize: 13),
              ),
            ],
          ),
        ),
        if (MediaQuery.textScalerOf(context).scale(14) < 24)
          CareArt(art, size: MediaQuery.sizeOf(context).width < 360 ? 76 : 108),
      ],
    ),
  );
}

Color careColor(BuildContext context, String label) {
  final c = Theme.of(context).colorScheme;
  final dark = c.brightness == Brightness.dark;
  return switch (label.toLowerCase()) {
    'barang hilang' ||
    'hilang' ||
    'menunggu tinjauan' ||
    'ditinjau' => dark ? const Color(0xffffd08c) : const Color(0xff945000),
    'barang temuan' ||
    'temuan' ||
    'ditemukan' ||
    'barang ditemukan' ||
    'selesai' ||
    'dipublikasikan' ||
    'disetujui' ||
    'barang telah diserahkan' =>
      dark ? const Color(0xff76e3be) : const Color(0xff096850),
    'ditolak' => c.error,
    _ => c.primary,
  };
}

class CareStatus extends StatelessWidget {
  const CareStatus(this.label, {super.key});
  final String label;
  @override
  Widget build(BuildContext context) {
    final color = careColor(context, label);
    return Padding(
      padding: const EdgeInsets.only(top: 6),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            switch (label) {
              'Ditolak' => Icons.cancel_outlined,
              'Disetujui' ||
              'Selesai' ||
              'Dipublikasikan' ||
              'Barang telah diserahkan' => Icons.check_circle_outline,
              _ => Icons.schedule,
            },
            size: 16,
            color: color,
          ),
          const SizedBox(width: 6),
          Flexible(
            child: Text(
              label,
              style: TextStyle(
                fontSize: 13,
                color: color,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class CareRow extends StatelessWidget {
  final Widget? thumbnail;
  const CareRow({
    this.thumbnail,
    super.key,
    required this.art,
    required this.title,
    required this.info,
    required this.onTap,
    this.status,
    this.type,
    this.category,
  });
  final String art, title, info;
  final String? status, type, category;
  final VoidCallback onTap;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    final accent = careColor(context, type ?? '');
    return InkWell(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 16),
        decoration: BoxDecoration(
          border: Border(
            bottom: BorderSide(color: c.outline.withValues(alpha: .5)),
          ),
        ),
        child: Row(
          children: [
            thumbnail ??
                Container(
                  decoration: BoxDecoration(
                    color: accent.withValues(alpha: .11),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: CareArt(
                    art,
                    size: MediaQuery.sizeOf(context).width < 360 ? 48 : 64,
                  ),
                ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (type != null)
                    Text(
                      '$type · $category',
                      style: TextStyle(
                        color: accent,
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  Text(
                    title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    info,
                    style: TextStyle(fontSize: 13, color: c.onSurfaceVariant),
                  ),
                  if (status != null) CareStatus(status!),
                ],
              ),
            ),
            const Icon(Icons.chevron_right, size: 20),
          ],
        ),
      ),
    );
  }
}

/// Private previews use the authenticated bytes or picker file only for
/// this screen. Do not retain a decoded copy when the account leaves.
class CarePhoto extends StatefulWidget {
  const CarePhoto(
    this.source, {
    required this.errorBuilder,
    this.semanticLabel = 'Foto privat',
    this.height,
    super.key,
  });
  final ImageProvider source;
  final String semanticLabel;
  final double? height;
  final ImageErrorWidgetBuilder errorBuilder;
  @override
  State<CarePhoto> createState() => _CarePhotoState();
}

class _CarePhotoState extends State<CarePhoto> {
  ImageProvider get image => ResizeImage(
    widget.source,
    width: 840,
    height: 840,
    policy: ResizeImagePolicy.fit,
  );
  @override
  void didUpdateWidget(CarePhoto oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.source != widget.source) {
      ResizeImage(
        oldWidget.source,
        width: 840,
        height: 840,
        policy: ResizeImagePolicy.fit,
      ).evict();
    }
  }

  @override
  void dispose() {
    image.evict();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Image(
    image: image,
    semanticLabel: widget.semanticLabel,
    height: widget.height,
    fit: BoxFit.contain,
    errorBuilder: widget.errorBuilder,
  );
}
