import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/agent_providers.dart';

/// Offline-capable orphan update (academic / health / general), queued in the outbox.
class OrphanUpdateScreen extends ConsumerStatefulWidget {
  const OrphanUpdateScreen({super.key, required this.orphanId, this.orphanName});

  final int orphanId;
  final String? orphanName;

  @override
  ConsumerState<OrphanUpdateScreen> createState() => _OrphanUpdateScreenState();
}

class _OrphanUpdateScreenState extends ConsumerState<OrphanUpdateScreen> {
  final _form = GlobalKey<FormState>();
  final _body = TextEditingController();
  String _type = 'general';
  bool _visible = true;

  @override
  void dispose() {
    _body.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    await ref
        .read(agentRepositoryProvider)
        .addOrphanUpdate(orphanId: widget.orphanId, type: _type, body: _body.text.trim(), visibleToSponsor: _visible);
    ref.read(syncServiceProvider).run();
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).saved)));
    context.pop();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: TitleWithName(t.orphanUpdate, widget.orphanName)),
      bottomNavigationBar: ActionDock(
        children: [FilledButton(onPressed: _submit, child: Text(t.save))],
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(t.updateType, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              showSelectedIcon: false,
              segments: [
                ButtonSegment(value: 'academic', label: Text(t.typeAcademic)),
                ButtonSegment(value: 'health', label: Text(t.typeHealth)),
                ButtonSegment(value: 'general', label: Text(t.typeGeneral)),
              ],
              selected: {_type},
              onSelectionChanged: (s) => setState(() => _type = s.first),
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _body,
              minLines: 4,
              maxLines: 8,
              maxLength: 2000,
              decoration: InputDecoration(labelText: t.updateBody),
              validator: (v) => (v == null || v.trim().length < 3) ? t.requiredField : null,
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _visible,
              onChanged: (v) => setState(() => _visible = v),
              title: Text(t.visibleToSponsor),
            ),
          ],
        ),
      ),
    );
  }
}
