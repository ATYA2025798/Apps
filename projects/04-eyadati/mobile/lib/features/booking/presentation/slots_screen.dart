import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/models.dart';
import 'booking_providers.dart';

/// Step 2 + 3: available slots for a day, then confirm (spec §6).
class SlotsScreen extends ConsumerStatefulWidget {
  const SlotsScreen({super.key, required this.doctor, this.today});

  final Doctor doctor;

  /// Injected in tests; defaults to the device date.
  final DateTime? today;

  @override
  ConsumerState<SlotsScreen> createState() => _SlotsScreenState();
}

class _SlotsScreenState extends ConsumerState<SlotsScreen> {
  late final DateTime _today = DateUtils.dateOnly(widget.today ?? DateTime.now());
  late DateTime _day = _today;
  String? _requestId;
  bool _busy = false;

  String get _date => DateFormat('yyyy-MM-dd').format(_day);

  Future<void> _confirm(Slot slot) async {
    final t = AppLocalizations.of(context);
    final ok = await showModalBottomSheet<bool>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (c) => SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(t.confirmBooking, style: Theme.of(c).textTheme.titleLarge),
              const SizedBox(height: 12),
              Sheet(
                children: [
                  Fact(t.doctor, widget.doctor.name),
                  Fact(t.date, _date, ltr: true),
                  Fact(t.time, slot.time, ltr: true),
                  Fact(t.fee, widget.doctor.feeLabel),
                ],
              ),
              const SizedBox(height: 12),
              Text(t.noMedicalNote, style: UiType.label.copyWith(color: c.ui.mute)),
              const SizedBox(height: 16),
              FilledButton(key: const Key('confirmBooking'), onPressed: () => Navigator.pop(c, true), child: Text(t.confirm)),
              TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
            ],
          ),
        ),
      ),
    );
    if (ok != true || !mounted) return;

    setState(() => _busy = true);
    final repo = ref.read(bookingRepositoryProvider);
    // Same request id across retries of this choice → the server never books twice.
    _requestId ??= repo.newRequestId();
    try {
      await repo.book(doctorId: widget.doctor.id, date: _date, time: slot.time, requestId: _requestId!);
      if (!mounted) return;
      ref.invalidate(appointmentsProvider);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.booked), duration: const Duration(seconds: 5)));
      context.go('/patient/appointments');
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
      _requestId = null;
      ref.invalidate(slotsProvider((widget.doctor.id, _date)));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final locale = Localizations.localeOf(context).languageCode;
    final slots = ref.watch(slotsProvider((widget.doctor.id, _date)));
    return Scaffold(
      appBar: AppBar(title: TitleWithName(t.chooseTime, widget.doctor.name)),
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            height: MediaQuery.textScalerOf(context).scale(56) + 28,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
              itemCount: 14,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (_, i) {
                final d = _today.add(Duration(days: i));
                return _DayButton(
                  name: i == 0 ? t.today : (i == 1 ? t.tomorrow : DateFormat('EEEE', locale).format(d)),
                  day: '${d.day}/${d.month}',
                  selected: DateUtils.isSameDay(d, _day),
                  onTap: () => setState(() {
                    _day = d;
                    _requestId = null;
                  }),
                );
              },
            ),
          ),
          Expanded(
            child: switch (slots) {
              AsyncData(value: final list) when list.where((s) => s.available).isEmpty => EmptyView(
                icon: Icons.event_busy_rounded,
                message: t.noSlots,
              ),
              AsyncData(value: final list) => ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  for (final (name, part) in [
                    (t.morning, list.where((s) => s.available && s.time.compareTo('12:00') < 0).toList()),
                    (t.afternoon, list.where((s) => s.available && s.time.compareTo('12:00') >= 0).toList()),
                  ])
                    if (part.isNotEmpty) ...[
                      Text(name, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 10),
                      GridView.count(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        crossAxisCount: 4,
                        mainAxisSpacing: 8,
                        crossAxisSpacing: 8,
                        childAspectRatio: 1.6,
                        children: [for (final s in part) _slot(s)],
                      ),
                      const SizedBox(height: 24),
                    ],
                ],
              ),
              AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(slotsProvider((widget.doctor.id, _date)))),
              _ => const LoadingList(count: 3),
            },
          ),
        ],
      ),
    );
  }

  // Four tiles on a 360dp phone are ~74dp wide: the default side padding would wrap "10:20" onto two lines.
  // Tight padding + scale-down keeps one line.
  Widget _slot(Slot s) => OutlinedButton(
    key: Key('slot-${s.time}'),
    style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 4), backgroundColor: context.ui.card),
    onPressed: _busy ? null : () => _confirm(s),
    child: FittedBox(
      fit: BoxFit.scaleDown,
      child: Text(s.time, textDirection: TextDirection.ltr, maxLines: 1, softWrap: false),
    ),
  );
}

class _DayButton extends StatelessWidget {
  const _DayButton({required this.name, required this.day, required this.selected, required this.onTap});

  final String name, day;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return Semantics(
      button: true,
      selected: selected,
      child: Material(
        color: selected ? c.action : c.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.control),
          side: BorderSide(color: selected ? c.action : c.line),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: ConstrainedBox(
            constraints: const BoxConstraints(minWidth: 72),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(name, style: UiType.label.copyWith(height: 1.35, color: selected ? c.onAction : c.mute)),
                  Text(
                    day,
                    textDirection: TextDirection.ltr,
                    style: UiType.amount.copyWith(fontSize: 17, height: 1.35, color: selected ? c.onAction : c.ink),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
