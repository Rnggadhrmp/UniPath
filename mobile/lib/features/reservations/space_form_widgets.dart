import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

const spaceRoomAsset = 'assets/branding/smart-space.svg';

class SpaceHeading extends StatelessWidget {
  const SpaceHeading(this.title, [this.suffix = '', Key? key])
    : super(key: key);
  final String title, suffix;
  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 24, bottom: 14),
    child: Wrap(
      alignment: WrapAlignment.spaceBetween,
      crossAxisAlignment: WrapCrossAlignment.center,
      spacing: 8,
      children: [
        Semantics(
          header: true,
          child: Text(
            title,
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
          ),
        ),
        if (suffix.isNotEmpty)
          Text(
            suffix,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: Theme.of(context).colorScheme.primary,
            ),
          ),
      ],
    ),
  );
}

class SpaceSurface extends StatelessWidget {
  const SpaceSurface({super.key, required this.children});
  final List<Widget> children;
  @override
  Widget build(BuildContext context) {
    final c = Theme.of(context).colorScheme;
    return Material(
      color: c.surface,
      shape: RoundedRectangleBorder(
        side: BorderSide(color: c.outline.withValues(alpha: .75)),
        borderRadius: BorderRadius.circular(18),
      ),
      elevation: 2,
      shadowColor: const Color(0x29281860),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: children,
      ),
    );
  }
}

class SpaceStepper extends StatelessWidget {
  const SpaceStepper({
    super.key,
    required this.controller,
    required this.enabled,
    required this.onChange,
    this.participantLimit,
  });
  final TextEditingController controller;
  final bool enabled;
  final VoidCallback onChange;
  final int? participantLimit;
  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, c) {
      final primary = Theme.of(context).colorScheme.primary;
      final large =
          c.maxWidth < 335 || MediaQuery.textScalerOf(context).scale(14) > 15;
      final v = int.tryParse(controller.text);
      final participants = participantLimit != null;
      final max = participantLimit ?? 65535;
      void adjust(int step) {
        final next = (v ?? 0) + step;
        controller.text = next == 0 ? '' : next.toString();
        onChange();
      }

      final label = Row(
        children: [
          Icon(Icons.people_outline, color: primary, size: 20),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              participants ? 'Jumlah peserta' : 'Kapasitas min.',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      );
      final controls = Row(
        children: [
          IconButton(
            tooltip: participants ? 'Kurangi peserta' : 'Kurangi kapasitas',
            constraints: const BoxConstraints.tightFor(width: 48, height: 48),
            onPressed:
                enabled && v != null && v > (participants ? 1 : 0) && v <= max
                ? () => adjust(-1)
                : null,
            icon: const Icon(Icons.remove),
          ),
          Expanded(
            child: Semantics(
              label: participants
                  ? 'Jumlah peserta, 1 sampai $max'
                  : 'Kapasitas minimum (opsional)',
              child: TextField(
                controller: controller,
                enabled: enabled,
                keyboardType: TextInputType.number,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: primary,
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                ),
                decoration: InputDecoration(
                  hintText: '—',
                  fillColor: primary.withValues(alpha: .09),
                  contentPadding: const EdgeInsets.symmetric(vertical: 8),
                  enabledBorder: OutlineInputBorder(
                    borderSide: BorderSide.none,
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                onChanged: (_) => onChange(),
              ),
            ),
          ),
          IconButton(
            tooltip: participants ? 'Tambah peserta' : 'Tambah kapasitas',
            constraints: const BoxConstraints.tightFor(width: 48, height: 48),
            onPressed:
                enabled && (controller.text.isEmpty || (v != null && v < max))
                ? () => adjust(1)
                : null,
            icon: const Icon(Icons.add),
          ),
        ],
      );
      return Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 8, 8),
        child: large
            ? Column(children: [label, const SizedBox(height: 6), controls])
            : Row(
                children: [
                  Expanded(child: label),
                  SizedBox(width: 164, child: controls),
                ],
              ),
      );
    },
  );
}

class SpaceDateField extends StatelessWidget {
  const SpaceDateField({
    super.key,
    required this.value,
    required this.onTap,
    this.showLabel = true,
  });
  final bool showLabel;
  final DateTime value;
  final VoidCallback? onTap;
  @override
  Widget build(BuildContext context) => Semantics(
    button: true,
    child: InkWell(
      onTap: onTap,
      child: Padding(
        padding: EdgeInsets.symmetric(
          horizontal: 16,
          vertical: showLabel ? 9 : 18,
        ),
        child: Row(
          children: [
            Icon(
              Icons.calendar_month_outlined,
              color: Theme.of(context).colorScheme.primary,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (showLabel)
                    const Text('Tanggal (WIB)', style: TextStyle(fontSize: 12)),
                  Text(
                    spaceDateLabel(value),
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ],
              ),
            ),
            const Icon(Icons.expand_more),
          ],
        ),
      ),
    ),
  );
}

String spaceDateLabel(DateTime date) {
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

ButtonStyle spaceActionStyle(BuildContext context, bool loading) {
  final reduced = MediaQuery.disableAnimationsOf(context);
  final theme = Theme.of(context);
  final colors = theme.colorScheme;
  return FilledButton.styleFrom(
    minimumSize: const Size.fromHeight(56),
    animationDuration: reduced
        ? Duration.zero
        : const Duration(milliseconds: 120),
    backgroundColor: Colors.transparent,
    foregroundColor: Colors.white,
    overlayColor: const Color(0xff201147),
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.all(Radius.circular(16)),
    ),

    textStyle: theme.textTheme.labelLarge?.copyWith(
      fontWeight: FontWeight.w700,
    ),
    // An in-flight request needs readable status rather than disabled styling.
    disabledBackgroundColor: loading ? colors.surfaceContainerHigh : null,
    disabledForegroundColor: loading ? colors.onSurface : null,
  );
}

class SpaceGloss extends StatelessWidget {
  const SpaceGloss({required this.child, super.key});
  final Widget child;
  @override
  Widget build(BuildContext context) {
    final reduced = MediaQuery.disableAnimationsOf(context);
    return DecoratedBox(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [
          BoxShadow(
            color: Color(0x363E24A8),
            blurRadius: 13,
            offset: Offset(0, 5),
            spreadRadius: -3,
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(16),
        child: DecoratedBox(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: const Border(top: BorderSide(color: Color(0xffe7e2ff))),
            gradient: const LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [Color(0xff7767ee), Color(0xff614be4), Color(0xff4732c3)],
            ),
          ),
          child: Stack(
            fit: StackFit.passthrough,
            children: [
              if (!reduced)
                Positioned.fill(
                  child: IgnorePointer(
                    child: TweenAnimationBuilder<double>(
                      duration: const Duration(milliseconds: 480),
                      tween: Tween(begin: -1.8, end: 1.8),
                      builder: (_, value, child) =>
                          Align(alignment: Alignment(value, 0), child: child),
                      child: Transform.rotate(
                        angle: .4,
                        child: const SizedBox(
                          width: 52,
                          height: 100,
                          child: DecoratedBox(
                            decoration: BoxDecoration(
                              gradient: LinearGradient(
                                colors: [
                                  Colors.transparent,
                                  Color(0x40ffffff),
                                  Colors.transparent,
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              child,
            ],
          ),
        ),
      ),
    );
  }
}
