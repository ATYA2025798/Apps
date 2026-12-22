import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:signature/signature.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/agent_providers.dart';
import 'video_recorder.dart';

/// Flow 4: video (≤3 min) → guardian signature → confirm. Works fully offline.
class DeliverFlowScreen extends ConsumerStatefulWidget {
  const DeliverFlowScreen({super.key, required this.paymentId});

  final int paymentId;

  @override
  ConsumerState<DeliverFlowScreen> createState() => _DeliverFlowScreenState();
}

class _DeliverFlowScreenState extends ConsumerState<DeliverFlowScreen> {
  int _step = 0;
  String? _videoPath;
  int _videoSeconds = 0;
  bool _saving = false;
  final _signature = SignatureController(penStrokeWidth: 3, penColor: const Color(0xFF14285A), exportBackgroundColor: Colors.white);

  @override
  void dispose() {
    _signature.dispose();
    super.dispose();
  }

  Future<void> _save(DuePayment due) async {
    final t = AppLocalizations.of(context);
    if (_videoPath == null) return _snack(t.videoRequired);
    if (_signature.isEmpty) return _snack(t.signatureRequired);
    setState(() => _saving = true);
    final repo = ref.read(agentRepositoryProvider);
    final png = await _signature.toPngBytes();
    final session = await repo.ensureSession(due.region);
    await repo.recordDelivery(due: due, session: session, signaturePng: png!, videoPath: _videoPath!);
    ref.invalidate(openSessionProvider);
    // fire-and-forget: the outbox/upload queue continue in the background
    ref.read(syncServiceProvider).run();
    if (!mounted) return;
    _snack(t.deliverySaved);
    context.go('/agent');
  }

  Future<void> _back() async {
    if (_step > 0) return setState(() => _step--);
    final t = AppLocalizations.of(context);
    final leave = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t.discardVideo),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, true), child: Text(t.discard)),
          FilledButton(onPressed: () => Navigator.pop(c, false), child: Text(t.stay)),
        ],
      ),
    );
    if (leave == true && mounted) context.go('/agent');
  }

  void _snack(String m) => ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(m)));

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final dues = ref.watch(dueProvider).value;
    final due = dues?.where((d) => d.paymentId == widget.paymentId).firstOrNull;
    if (dues == null) return const Scaffold(body: LoadingList());
    if (due == null) {
      return Scaffold(
        appBar: AppBar(),
        body: EmptyView(icon: Icons.task_alt_rounded, message: t.noDue),
      );
    }

    final rejected = ref.watch(rejectedProvider).value?[due.paymentId];
    // The back button steps back; leaving would lose a video that cannot be filmed twice.
    return PopScope(
      canPop: _step == 0 && _videoPath == null,
      onPopInvokedWithResult: (didPop, _) => didPop ? null : _back(),
      child: Scaffold(
        appBar: AppBar(title: TitleWithName(t.recordDelivery, due.orphanName)),
        body: SafeArea(
          child: Column(
            children: [
              _Steps(step: _step),
              if (rejected != null)
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  child: Notice(t.rejectedRedo(rejected), icon: Icons.replay_rounded, color: context.ui.bad),
                ),
              if (due.privacyLevel == 'hidden_face')
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  child: Notice(t.hiddenFaceHint, icon: Icons.face_retouching_off_rounded, color: context.ui.warn),
                ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: switch (_step) {
                    0 =>
                      _videoPath == null
                          ? VideoRecorder(
                              onRecorded: (path, s) => setState(() {
                                _videoPath = path;
                                _videoSeconds = s;
                                _step = 1;
                              }),
                            )
                          : Center(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(Icons.check_circle_rounded, color: context.ui.good, size: 48),
                                  const SizedBox(height: 8),
                                  Text(t.videoReady(_videoSeconds)),
                                  TextButton.icon(
                                    onPressed: () => setState(() => _videoPath = null),
                                    icon: const Icon(Icons.replay_rounded),
                                    label: Text(t.retake),
                                  ),
                                ],
                              ),
                            ),
                    1 => Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(t.signatureHint, style: Theme.of(context).textTheme.titleMedium),
                        const SizedBox(height: 8),
                        Expanded(
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(AppTheme.control),
                            child: Signature(controller: _signature, backgroundColor: Colors.white),
                          ),
                        ),
                        Align(
                          alignment: AlignmentDirectional.centerEnd,
                          child: TextButton.icon(
                            onPressed: _signature.clear,
                            icon: const Icon(Icons.backspace_outlined),
                            label: Text(t.clear),
                          ),
                        ),
                      ],
                    ),
                    _ => ListView(
                      children: [
                        Sheet(
                          children: [
                            Fact(t.month, due.periodLabel),
                            Fact(t.amount, due.amountIls),
                            Fact(t.guardian, due.guardianName),
                            Fact(t.phone, due.guardianPhone, ltr: true),
                            if (due.address != null) Fact(t.address, due.address!),
                            Fact(t.stepVideo, t.videoReady(_videoSeconds)),
                          ],
                        ),
                      ],
                    ),
                  },
                ),
              ),
            ],
          ),
        ),
        bottomNavigationBar: ActionDock(
          children: [
            if (_step > 0) OutlinedButton(onPressed: () => setState(() => _step--), child: Text(t.back)),
            FilledButton(
              onPressed: _saving
                  ? null
                  : switch (_step) {
                      0 => _videoPath == null ? null : () => setState(() => _step = 1),
                      1 => () => _signature.isEmpty ? _snack(t.signatureRequired) : setState(() => _step = 2),
                      _ => () => _save(due),
                    },
              child: _saving
                  ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(_step == 2 ? t.confirmDelivery : t.next),
            ),
          ],
        ),
      ),
    );
  }
}

/// Where the agent is in the delivery: the done part of the line is solid, the words sit under it.
class _Steps extends StatelessWidget {
  const _Steps({required this.step});

  final int step;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      child: Row(
        children: [
          for (final (i, label) in [t.stepVideo, t.stepSignature, t.stepConfirm].indexed)
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(height: 3, color: i <= step ? c.action : c.line),
                  const SizedBox(height: 6),
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: i == step ? FontWeight.w700 : FontWeight.w400,
                      color: i <= step ? c.ink : c.mute,
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
