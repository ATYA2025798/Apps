import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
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
            labelColor: Colors.white,
            unselectedLabelColor: Colors.white70,
            indicatorColor: AppTokens.accent,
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
              child: ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: list.length,
                separatorBuilder: (_, _) => const SizedBox(height: 10),
                itemBuilder: (_, i) => _AppointmentCard(a: list[i]),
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

class _AppointmentCard extends ConsumerWidget {
  const _AppointmentCard({required this.a});

  final Appointment a;

  Color _color() => switch (a.status) {
    'booked' => AppTokens.info,
    'checked_in' || 'in_progress' => AppTokens.primary,
    'done' => AppTokens.success,
    'no_show' => AppTokens.danger,
    _ => AppTokens.muted,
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
            style: FilledButton.styleFrom(backgroundColor: AppTokens.danger),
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
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(a.doctorName, style: Theme.of(context).textTheme.titleMedium)),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
                  decoration: BoxDecoration(color: _color().withValues(alpha: .12), borderRadius: BorderRadius.circular(99)),
                  child: Text(
                    a.statusLabel,
                    style: TextStyle(color: _color(), fontWeight: FontWeight.w600),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                const Icon(Icons.event_rounded, size: 18),
                const SizedBox(width: 6),
                Text('${a.date}  ${a.time}', textDirection: TextDirection.ltr),
                if (a.ticketNumber != null) ...[
                  const Spacer(),
                  Text('#${a.ticketNumber}', style: const TextStyle(fontWeight: FontWeight.w700)),
                ],
              ],
            ),
            if (a.clinicName != null) Text(a.clinicName!, style: Theme.of(context).textTheme.bodySmall),
            if (a.canCancel)
              Align(
                alignment: AlignmentDirectional.centerEnd,
                child: TextButton.icon(
                  onPressed: () => _cancel(context, ref),
                  icon: const Icon(Icons.event_busy_rounded, color: AppTokens.danger),
                  label: Text(t.cancelAppointment, style: const TextStyle(color: AppTokens.danger)),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
