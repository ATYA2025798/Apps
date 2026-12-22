import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/realtime/queue_live.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/hall_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/doctor_repository.dart';

/// Spec §6: the doctor's screen: one big "Next" button. When a patient was called but has not come in yet,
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
    if (q == null) {
      return Scaffold(
        appBar: AppBar(title: Text(t.doctorQueue)),
        body: _error != null ? ErrorView(error: _error!, onRetry: _load) : const LoadingList(count: 3),
      );
    }
    final c = q.current;
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            Stage(
              title: q.doctorName,
              scene: HallScene(number: c?.number, called: c?.isCalled ?? false, seats: [for (final w in q.waiting) (number: w.number)]),
              sceneHeight: 248,
              footer: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  _Current(c),
                  const Divider(color: UiColors.nightLine),
                  StageFigures([StageFigure('${q.doneCount}', t.doneToday), StageFigure(t.minutes(q.avgVisit), t.avgVisit)]),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Sheet(
                title: t.waiting(q.waiting.length),
                children: [
                  if (q.waiting.isEmpty)
                    Padding(
                      padding: const EdgeInsets.all(16),
                      child: Text(t.nobodyWaiting, style: TextStyle(fontSize: 15, color: context.ui.text)),
                    ),
                  for (final w in q.waiting)
                    SheetRow(
                      leading: SeatNumber(w.number),
                      title: w.patientName ?? t.unnamedPatient,
                      facts: w.appointmentTime != null ? t.appointmentAt(w.appointmentTime!) : t.walkIn,
                    ),
                ],
              ),
            ),
            if (q.skipped.isNotEmpty)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                child: Sheet(
                  title: t.skippedList(q.skipped.length),
                  children: [
                    for (final w in q.skipped)
                      SheetRow(
                        leading: SeatNumber(w.number),
                        title: w.patientName ?? t.unnamedPatient,
                        facts: w.appointmentTime != null ? t.appointmentAt(w.appointmentTime!) : t.walkIn,
                        trailing: OutlinedButton(
                          key: Key('restore-${w.id}'),
                          onPressed: _busy ? null : () => _run((r) => r.act(w.id, 'restore')),
                          child: Text(t.restore),
                        ),
                      ),
                  ],
                ),
              ),
          ],
        ),
      ),
      bottomNavigationBar: ActionDock(
        children: [
          if (c?.isCalled ?? false)
            Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: [
                FilledButton(
                  key: const Key('startButton'),
                  style: _big,
                  onPressed: _busy ? null : () => _run((r) => r.act(c!.id, 'start')),
                  child: Text(t.startVisit),
                ),
                Row(
                  spacing: 10,
                  children: [
                    Expanded(
                      child: OutlinedButton(onPressed: _busy ? null : () => _run((r) => r.act(c!.id, 'recall')), child: Text(t.recall)),
                    ),
                    Expanded(
                      child: OutlinedButton(
                        key: const Key('noShowButton'),
                        style: OutlinedButton.styleFrom(foregroundColor: context.ui.bad),
                        onPressed: _busy ? null : () => _run((r) => r.act(c!.id, 'skip')),
                        child: Text(t.noShow),
                      ),
                    ),
                  ],
                ),
              ],
            )
          else
            Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              spacing: 10,
              children: [
                FilledButton(
                  key: const Key('nextButton'),
                  style: _big,
                  onPressed: _busy ? null : () => _run((r) => r.next()),
                  child: Text(t.next),
                ),
                // A break: end this visit without calling anyone, or the next patient is skipped while the doctor is away.
                if (c != null)
                  OutlinedButton(
                    key: const Key('finishButton'),
                    onPressed: _busy ? null : () => _run((r) => r.act(c.id, 'finish')),
                    child: Text(t.finishVisit),
                  ),
              ],
            ),
        ],
      ),
    );
  }

  static final _big = FilledButton.styleFrom(
    minimumSize: const Size.fromHeight(68),
    textStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 22, fontWeight: FontWeight.w700),
  );
}

/// Who is at the door. Coral until they come in.
class _Current extends StatelessWidget {
  const _Current(this.c);

  final CurrentTicket? c;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = this.c;
    final called = c?.isCalled ?? false;
    final ink = called ? const Color(0xFF2A0D02) : Colors.white;
    return ColoredBox(
      color: called ? UiColors.called : UiColors.night,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    c == null ? t.current : (called ? t.called : t.serving),
                    style: TextStyle(fontSize: 15, color: called ? ink : UiColors.nightText),
                  ),
                  if (c != null)
                    Text(
                      c.patientName ?? t.unnamedPatient,
                      style: TextStyle(fontSize: 19, height: 1.45, fontWeight: FontWeight.w700, color: ink),
                    ),
                ],
              ),
            ),
            const SizedBox(width: 16),
            Text(
              c == null ? t.none : '${c.number}',
              key: const Key('currentNumber'),
              style: UiType.figure.copyWith(fontSize: c == null ? 22 : 64, height: 1.05, color: ink),
            ),
          ],
        ),
      ),
    );
  }
}
