import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/hall_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/models.dart';
import 'booking_providers.dart';

/// Spec §6 "مواعيدي": upcoming and past appointments, cancel while still booked.
class AppointmentsScreen extends StatelessWidget {
  const AppointmentsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: Text(t.myAppointments),
          bottom: TabBar(
            tabs: [
              Tab(text: t.upcoming),
              Tab(text: t.past),
            ],
          ),
        ),
        body: const TabBarView(
          children: [
            _List(scope: 'upcoming'),
            _List(scope: 'past'),
          ],
        ),
      ),
    );
  }
}

class _List extends ConsumerWidget {
  const _List({required this.scope});

  final String scope;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return switch (ref.watch(appointmentsProvider(scope))) {
      AsyncData(value: (final list, _)) when list.isEmpty => EmptyView(
        icon: Icons.event_note_rounded,
        message: t.noAppointments,
        action: scope == 'upcoming' ? FilledButton(onPressed: () => context.go('/patient/book'), child: Text(t.bookNow)) : null,
      ),
      AsyncData(value: (final list, final stale)) => Column(
        children: [
          if (stale) const StaleNote(),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ref.refresh(appointmentsProvider(scope).future),
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Sheet(children: [for (final a in list) _AppointmentRow(a: a)]),
                ],
              ),
            ),
          ),
        ],
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(appointmentsProvider(scope))),
      _ => const LoadingList(),
    };
  }
}

class _AppointmentRow extends ConsumerWidget {
  const _AppointmentRow({required this.a});

  final Appointment a;

  Color _color(UiColors c) => switch (a.status) {
    'booked' || 'checked_in' || 'in_progress' => c.action,
    'done' => c.good,
    'no_show' => c.bad,
    _ => c.mute,
  };

  Future<void> _cancel(BuildContext context, WidgetRef ref) async {
    final t = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t.cancelConfirm),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.close)),
          FilledButton(
            onPressed: () => Navigator.pop(c, true),
            style: FilledButton.styleFrom(backgroundColor: context.ui.bad),
            child: Text(t.cancelAppointment),
          ),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ref.read(bookingRepositoryProvider).cancel(a.id);
      ref.invalidate(appointmentsProvider);
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.cancelled)));
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return SheetRow(
      title: a.doctorName,
      facts: joinFacts('، ', [ltr('${a.date} ${a.time}'), a.clinicName]),
      trailing: a.ticketNumber == null ? null : SeatNumber(a.ticketNumber!),
      below: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(child: StateWord(a.statusLabel, _color(context.ui))),
              if (a.canCancel && a.clinicPhone != null)
                IconButton(
                  tooltip: t.callClinic,
                  onPressed: () => launchUrl(Uri(scheme: 'tel', path: a.clinicPhone)),
                  icon: const Icon(Icons.phone_rounded, size: 20),
                ),
              if (a.canCancel)
                TextButton(
                  style: TextButton.styleFrom(foregroundColor: context.ui.bad),
                  onPressed: () => _cancel(context, ref),
                  child: Text(t.cancelAppointment),
                ),
            ],
          ),
          if (a.notice != null) Notice(a.notice!, icon: Icons.event_busy_rounded, color: context.ui.warn),
        ],
      ),
    );
  }
}
