import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:signature/signature.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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

    return Scaffold(
      appBar: AppBar(title: Text('${t.recordDelivery} · ${due.orphanName}')),
      body: SafeArea(
        child: Column(
          children: [
            _Steps(step: _step),
            if (due.privacyLevel == 'hidden_face')
              MaterialBanner(
                backgroundColor: AppTokens.warning.withValues(alpha: .12),
                leading: const Icon(Icons.face_retouching_off_rounded, color: AppTokens.warning),
                content: Text(t.hiddenFaceHint),
                actions: const [SizedBox.shrink()],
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
                                const Icon(Icons.check_circle_rounded, color: AppTokens.success, size: 64),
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
                          borderRadius: BorderRadius.circular(AppTokens.radiusMD),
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
                      _row(t.month, due.periodLabel),
                      _row(t.amount, due.amountIls),
                      _row(t.guardian, '${due.guardianName} · ${due.guardianPhone}'),
                      _row(t.stepVideo, t.videoReady(_videoSeconds)),
                    ],
                  ),
                },
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              child: Row(
                children: [
                  if (_step > 0)
                    Expanded(
                      child: OutlinedButton(onPressed: () => setState(() => _step--), child: Text(t.back)),
                    ),
                  if (_step > 0) const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: FilledButton(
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
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _row(String k, String v) => ListTile(title: Text(k), subtitle: Text(v), dense: true);
}

class _Steps extends StatelessWidget {
  const _Steps({required this.step});

  final int step;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final labels = [t.stepVideo, t.stepSignature, t.stepConfirm];
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: Row(
        children: [
          for (var i = 0; i < 3; i++)
            Expanded(
              child: Column(
                children: [
                  LinearProgressIndicator(value: i <= step ? 1 : 0, minHeight: 4, borderRadius: BorderRadius.circular(4)),
                  const SizedBox(height: 4),
                  Text(labels[i], style: TextStyle(fontWeight: i == step ? FontWeight.w700 : FontWeight.w400)),
                ],
              ),
            ),
        ].expand((w) => [w, const SizedBox(width: 8)]).toList()..removeLast(),
      ),
    );
  }
}
