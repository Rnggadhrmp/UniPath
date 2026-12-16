import 'package:flutter/material.dart';

import '../domain/event_calendar_dates.dart';

class EventCalendarGrid extends StatelessWidget {
  const EventCalendarGrid({
    super.key,
    required this.selected,
    required this.eventDays,
    required this.onSelected,
    required this.onMonthChange,
  });

  final DateTime selected;
  final Set<int> eventDays;
  final ValueChanged<DateTime> onSelected;
  final ValueChanged<int> onMonthChange;

  @override
  Widget build(BuildContext context) {
    final locale = MaterialLocalizations.of(context);
    final colors = Theme.of(context).colorScheme;
    final first = DateTime.utc(selected.year, selected.month);
    final offset = first.weekday - 1;
    final total = DateUtils.getDaysInMonth(selected.year, selected.month);

    const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    final style = DefaultTextStyle.of(context).style;
    final painter = TextPainter(
      textDirection: Directionality.of(context),
      textScaler: MediaQuery.textScalerOf(context),
      maxLines: 1,
    );
    // Use the same font and scaling as the visible headings.
    var columnWidth = 48.0;
    for (final label in [...weekdays, '28']) {
      painter.text = TextSpan(text: label, style: style);
      painter.layout();
      final paddedWidth = (painter.width + 8).ceilToDouble();
      if (paddedWidth > columnWidth) columnWidth = paddedWidth;
    }
    painter.dispose();
    final gridWidth = columnWidth * weekdays.length;

    return Column(
      children: [
        Row(
          children: [
            IconButton(
              tooltip: 'Bulan sebelumnya',
              onPressed: selected.year == 1000 && selected.month == 1
                  ? null
                  : () => onMonthChange(-1),
              icon: const Icon(Icons.chevron_left),
            ),
            Expanded(
              child: Text(
                locale.formatMonthYear(selected),
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.titleMedium,
              ),
            ),
            IconButton(
              tooltip: 'Bulan berikutnya',
              onPressed: selected.year == 9999 && selected.month == 12
                  ? null
                  : () => onMonthChange(1),
              icon: const Icon(Icons.chevron_right),
            ),
          ],
        ),
        LayoutBuilder(
          builder: (context, constraints) {
            final canScroll = gridWidth > constraints.maxWidth;
            final grid = SizedBox(
              width: canScroll ? gridWidth : constraints.maxWidth,
              child: Column(
                children: [
                  Row(
                    children: [
                      for (final day in weekdays)
                        Expanded(
                          child: Center(
                            child: Text(day, style: style, softWrap: false),
                          ),
                        ),
                    ],
                  ),
                  for (var row = 0; row < (offset + total + 6) ~/ 7; row++)
                    Row(
                      children: [
                        for (var column = 0; column < 7; column++)
                          Expanded(
                            child: _day(
                              context,
                              colors,
                              locale,
                              row * 7 + column - offset + 1,
                              total,
                            ),
                          ),
                      ],
                    ),
                ],
              ),
            );
            if (!canScroll) return grid;
            return Column(
              children: [
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 8),
                  child: Text(
                    'Geser untuk melihat hari lain',
                    textAlign: TextAlign.center,
                  ),
                ),
                SingleChildScrollView(
                  primary: false,
                  scrollDirection: Axis.horizontal,
                  child: grid,
                ),
              ],
            );
          },
        ),
      ],
    );
  }

  Widget _day(
    BuildContext context,
    ColorScheme colors,
    MaterialLocalizations locale,
    int day,
    int total,
  ) {
    if (day < 1 || day > total) return const SizedBox(height: 48);
    final date = DateTime.utc(selected.year, selected.month, day);
    final active = day == selected.day;
    final today = date == jakartaCalendarDay(DateTime.now());
    final hasEvent = eventDays.contains(day);
    final foreground = active ? colors.onPrimary : colors.onSurface;

    return Semantics(
      button: true,
      selected: active,
      label:
          '${locale.formatFullDate(date)}${today ? ', hari ini' : ''}${hasEvent ? ', ada kegiatan' : ''}',
      onTap: () => onSelected(date),
      excludeSemantics: true,
      child: InkWell(
        borderRadius: BorderRadius.circular(24),
        onTap: () => onSelected(date),
        child: Container(
          constraints: const BoxConstraints(minHeight: 48),
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: active ? colors.primary : null,
            border: today && !active ? Border.all(color: colors.primary) : null,
            borderRadius: BorderRadius.circular(24),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                '$day',
                style: TextStyle(
                  color: foreground,
                  fontWeight: active || today
                      ? FontWeight.w800
                      : FontWeight.w500,
                ),
              ),
              const SizedBox(height: 2),
              SizedBox(
                height: 5,
                width: 5,
                child: hasEvent
                    ? DecoratedBox(
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: active ? colors.onPrimary : colors.primary,
                        ),
                      )
                    : null,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
