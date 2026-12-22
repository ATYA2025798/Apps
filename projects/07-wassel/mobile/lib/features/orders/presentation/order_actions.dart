import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/driver_order.dart';

/// Records a step on the device, then tries to send it right away (offline → stays in the outbox).
Future<void> performStep(
  BuildContext context,
  WidgetRef ref,
  DriverOrder order,
  OrderStatus to, {
  Map<String, dynamic> payload = const {},
  String? photoPath,
}) async {
  final t = AppLocalizations.of(context);
  final messenger = ScaffoldMessenger.of(context);
  await ref.read(ordersRepositoryProvider).act(order, to, payload: payload, photoPath: photoPath, statusLabel: statusLabel(t, to));
  final online = ref.read(connectivityProvider).value ?? true;
  // Online the status chip already shows the change; offline, say clearly that it is saved on the device.
  // Floating + short so it never sits on top of the next-step button for long.
  messenger.hideCurrentSnackBar();
  if (!online) {
    messenger.showSnackBar(
      SnackBar(content: Text(t.savedOffline), duration: const Duration(milliseconds: 1500), behavior: SnackBarBehavior.floating),
    );
  }
  unawaited(ref.read(syncNowProvider)());
}

/// Bottom sheet: reason from the list (+ note, required for "other").
Future<void> showFailSheet(BuildContext context, WidgetRef ref, DriverOrder order) async {
  final result = await showModalBottomSheet<(String, String)>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (_) => _FailSheet(order: order),
  );
  if (result == null || !context.mounted) return;
  await performStep(context, ref, order, OrderStatus.failed, payload: {'reason': result.$1, if (result.$2.isNotEmpty) 'note': result.$2});
}

class _FailSheet extends StatefulWidget {
  const _FailSheet({required this.order});

  final DriverOrder order;

  @override
  State<_FailSheet> createState() => _FailSheetState();
}

class _FailSheetState extends State<_FailSheet> {
  String? _reason;
  final _note = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Padding(
      padding: EdgeInsets.only(left: 16, right: 16, bottom: MediaQuery.viewInsetsOf(context).bottom + 16),
      child: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              t.failTitle,
              style: TextStyle(fontSize: 20, height: 1.4, fontWeight: FontWeight.w700, color: context.ui.ink),
            ),
            if (widget.order.attempts >= 1)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Notice(t.secondAttemptWarning, icon: Icons.undo_rounded, color: context.ui.warn),
              ),
            const SizedBox(height: 8),
            RadioGroup<String>(
              groupValue: _reason,
              onChanged: (v) => setState(() => _reason = v),
              child: Column(
                children: [
                  for (final r in failureReasons)
                    RadioListTile<String>(key: Key('reason-$r'), value: r, title: Text(reasonLabel(t, r)), contentPadding: EdgeInsets.zero),
                ],
              ),
            ),
            TextField(
              key: const Key('failNote'),
              controller: _note,
              maxLength: 500,
              decoration: InputDecoration(labelText: t.note, errorText: _error),
            ),
            const SizedBox(height: 8),
            FilledButton(
              key: const Key('confirmFail'),
              onPressed: _reason == null
                  ? null
                  : () {
                      if (_reason == 'other' && _note.text.trim().isEmpty) {
                        setState(() => _error = t.failNoteRequired);
                        return;
                      }
                      Navigator.pop(context, (_reason!, _note.text.trim()));
                    },
              child: Text(t.confirmFail),
            ),
          ],
        ),
      ),
    );
  }
}
