import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/realtime/queue_live.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/doctor_repository.dart';

/// Spec §6: the doctor's screen — one big "Next" button. When a patient was called but has not come in yet,
/// the big button becomes "start visit" with "no-show" and "call again" next to it.
class DoctorQueueScreen extends ConsumerStatefulWidget {
  const DoctorQueueScreen({super.key});

  @override
  ConsumerState<DoctorQueueScreen> createState() => _DoctorQueueScreenState();
}

class _DoctorQueueScreenState extends ConsumerState<DoctorQueueScreen> {
  DoctorQueue? _q;
  Object? _error;
  bool _busy = false;
  QueueLive? _live;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _live?.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final q = await ref.read(doctorRepositoryProvider).queue();
      if (!mounted) return;
      setState(() {
        _q = q;
        _error = null;
      });
      _live ??= ref.read(queueLiveFactoryProvider)(q.channel, _load);
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  Future<void> _run(Future<DoctorQueue> Function(DoctorRepository r) action) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final q = await action(ref.read(doctorRepositoryProvider));
      if (mounted) setState(() => _q = q);
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(AppLocalizations.of(context), e))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final q = _q;
    return Scaffold(
      appBar: AppBar(title: Text(q?.doctorName ?? t.doctorQueue)),
      body: q == null
          ? (_error != null ? ErrorView(error: _error!, onRetry: _load) : const LoadingList(count: 3))
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _CurrentCard(q: q),
                  const SizedBox(height: 16),
                  if (q.current?.isCalled ?? false) ...[
                    SizedBox(
                      height: 72,
                      child: FilledButton.icon(
                        key: const Key('startButton'),
                        onPressed: _busy ? null : () => _run((r) => r.act(q.current!.id, 'start')),
                        icon: const Icon(Icons.play_arrow_rounded, size: 32),
                        label: Text(t.startVisit, style: const TextStyle(fontSize: 20)),
                      ),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _busy ? null : () => _run((r) => r.act(q.current!.id, 'recall')),
                            icon: const Icon(Icons.campaign_rounded),
                            label: Text(t.recall),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: OutlinedButton.icon(
                            key: const Key('noShowButton'),
                            style: OutlinedButton.styleFrom(foregroundColor: AppTokens.danger),
                            onPressed: _busy ? null : () => _run((r) => r.act(q.current!.id, 'skip')),
                            icon: const Icon(Icons.person_off_rounded),
                            label: Text(t.noShow),
                          ),
                        ),
                      ],
                    ),
                  ] else
                    SizedBox(
                      height: 96,
                      child: FilledButton.icon(
                        key: const Key('nextButton'),
                        style: FilledButton.styleFrom(textStyle: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700)),
                        onPressed: _busy ? null : () => _run((r) => r.next()),
                        icon: const Icon(Icons.skip_next_rounded, size: 40),
                        label: Text(t.next),
                      ),
                    ),
                  const SizedBox(height: 24),
                  Text(t.waiting(q.waiting.length), style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 8),
                  if (q.waiting.isEmpty) Text(t.nobodyWaiting),
                  for (final w in q.waiting)
                    ListTile(
                      leading: CircleAvatar(child: Text('${w.number}')),
                      title: Text(w.patientName ?? '—'),
                      subtitle: Text(w.appointmentTime != null ? t.appointmentAt(w.appointmentTime!) : t.walkIn),
                    ),
                  const SizedBox(height: 8),
                  Text('${t.doneToday(q.doneCount)} · ${t.avgVisit(q.avgVisit)}', style: Theme.of(context).textTheme.bodySmall),
                ],
              ),
            ),
    );
  }
}

class _CurrentCard extends StatelessWidget {
  const _CurrentCard({required this.q});

  final DoctorQueue q;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = q.current;
    final color = c == null ? AppTokens.muted : (c.isCalled ? AppTokens.queueCalled : AppTokens.queueServing);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            Text(t.current, style: Theme.of(context).textTheme.labelLarge),
            Text(
              c == null ? '—' : '${c.number}',
              key: const Key('currentNumber'),
              style: TextStyle(fontSize: 72, fontWeight: FontWeight.w700, color: color, height: 1.1),
            ),
            if (c != null) ...[
              Text(
                c.isCalled ? t.called : t.serving,
                style: TextStyle(color: color, fontWeight: FontWeight.w600),
              ),
              if (c.patientName != null) Text(c.patientName!, style: Theme.of(context).textTheme.titleMedium),
              if (!c.isCalled) const SizedBox(height: 4),
            ],
          ],
        ),
      ),
    );
  }
}
