import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../data/models.dart';
import 'booking_providers.dart';

/// Step 2 + 3: available slots for a day, then confirm (spec §6 "المواعيد المتاحة · تأكيد").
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
          padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(t.confirmBooking, style: Theme.of(c).textTheme.titleLarge),
              const SizedBox(height: 12),
              Text(t.bookingSummary(widget.doctor.name, _date, slot.time), style: Theme.of(c).textTheme.titleMedium),
              const SizedBox(height: 4),
              Text(t.fee(widget.doctor.feeLabel)),
              const SizedBox(height: 8),
              Text(t.noMedicalNote, style: Theme.of(c).textTheme.bodySmall),
              const SizedBox(height: 20),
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
      appBar: AppBar(title: Text(widget.doctor.name)),
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            height: 76,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.all(12),
              itemCount: 14,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (_, i) {
                final d = _today.add(Duration(days: i));
                final label = i == 0 ? t.today : (i == 1 ? t.tomorrow : DateFormat('EEE d/M', locale).format(d));
                return ChoiceChip(
                  label: Text(label),
                  selected: DateUtils.isSameDay(d, _day),
                  onSelected: (_) => setState(() {
                    _day = d;
                    _requestId = null;
                  }),
                );
              },
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Text(t.chooseTime, style: Theme.of(context).textTheme.titleMedium),
          ),
          Expanded(
            child: switch (slots) {
              AsyncData(value: final list) when list.where((s) => s.available).isEmpty => EmptyView(
                icon: Icons.event_busy_rounded,
                message: t.noSlots,
              ),
              AsyncData(value: final list) => GridView.count(
                padding: const EdgeInsets.all(16),
                crossAxisCount: 4,
                mainAxisSpacing: 10,
                crossAxisSpacing: 10,
                childAspectRatio: 1.7,
                children: [
                  for (final s in list.where((s) => s.available))
                    // Four tiles on a 360dp phone are ~74dp wide: the default 24dp side padding left
                    // ~26dp for "10:20", which wrapped onto two lines. Tight padding + scale-down keeps one line.
                    OutlinedButton(
                      key: Key('slot-${s.time}'),
                      style: OutlinedButton.styleFrom(padding: const EdgeInsets.symmetric(horizontal: 4)),
                      onPressed: _busy ? null : () => _confirm(s),
                      child: FittedBox(
                        fit: BoxFit.scaleDown,
                        child: Text(s.time, textDirection: TextDirection.ltr, maxLines: 1, softWrap: false),
                      ),
                    ),
                ],
              ),
              AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(slotsProvider((widget.doctor.id, _date)))),
              _ => const Center(child: CircularProgressIndicator()),
            },
          ),
        ],
      ),
    );
  }
}
