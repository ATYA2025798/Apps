import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/surfaces.dart';
import 'subscriber_screen.dart';

/// «تحصيل دفعة»: partial payments allowed; the server applies them to the oldest bill.
class PaymentScreen extends ConsumerStatefulWidget {
  const PaymentScreen({super.key, required this.subscriberId});

  final int subscriberId;

  @override
  ConsumerState<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends ConsumerState<PaymentScreen> {
  final _form = GlobalKey<FormState>();
  final _amount = TextEditingController();
  final _reference = TextEditingController();
  String _method = 'cash';
  bool _busy = false;

  @override
  void dispose() {
    _amount.dispose();
    _reference.dispose();
    super.dispose();
  }

  /// A slipped zero is the costliest mistake at the door: anything above the balance needs a second look.
  Future<bool> _confirmExtra(int amount, int balance) async {
    final owed = balance > 0 ? balance : 0;
    if (amount <= owed) return true;
    final t = AppLocalizations.of(context);
    return await showDialog<bool>(
          context: context,
          builder: (c) => AlertDialog(
            title: Text(t.payTooMuch),
            content: Text(t.payTooMuchBody(Money.format(owed), Money.format(amount), Money.format(amount - owed))),
            actions: [
              TextButton(key: const Key('payExtraYes'), onPressed: () => Navigator.pop(c, true), child: Text(t.payTooMuchYes)),
              FilledButton(key: const Key('payExtraEdit'), onPressed: () => Navigator.pop(c, false), child: Text(t.payTooMuchEdit)),
            ],
          ),
        ) ??
        false;
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    final row = ref.read(subscriberProvider(widget.subscriberId)).value;
    final sub = row?.$1;
    if (sub == null || !await _confirmExtra(Money.parse(_amount.text)!, row!.$2) || !mounted) return;
    setState(() => _busy = true);
    final uuid = await ref
        .read(collectorRepositoryProvider)
        .recordPayment(
          subscriber: sub,
          amountMinor: Money.parse(_amount.text)!,
          method: _method,
          reference: _method == 'cash' || _reference.text.trim().isEmpty ? null : _reference.text.trim(),
        );
    unawaited(ref.read(syncNowProvider)());
    if (mounted) context.go('/c/route/receipt/$uuid');
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final row = ref.watch(subscriberProvider(widget.subscriberId)).value;
    final balance = row?.$2 ?? 0;
    final rtl = Directionality.of(context) == TextDirection.rtl;
    final c = context.mw;
    return Scaffold(
      appBar: AppBar(title: TitleWithName(t.paymentTitle, row?.$1.name)),
      bottomNavigationBar: ActionDock(
        children: [FilledButton(key: const Key('confirmPayment'), onPressed: _busy ? null : _save, child: Text(t.confirmPayment))],
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Sheet(
              children: [
                Padding(
                  padding: const EdgeInsetsDirectional.fromSTEB(16, 8, 8, 8),
                  child: Row(
                    children: [
                      Expanded(
                        child: Wrap(
                          crossAxisAlignment: WrapCrossAlignment.center,
                          spacing: 8,
                          children: [
                            Text(balance < 0 ? t.credit : t.balance, style: TextStyle(color: c.mute)),
                            BalanceText(balance, word: false),
                          ],
                        ),
                      ),
                      if (balance > 0)
                        TextButton(
                          key: const Key('payFull'),
                          onPressed: () => setState(() => _amount.text = (balance / 100).toStringAsFixed(2)),
                          child: Text(t.payFull),
                        )
                      else
                        const SizedBox(height: 48),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            TextFormField(
              key: const Key('amount'),
              controller: _amount,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              textDirection: TextDirection.ltr,
              // The symbol stays to the right of the digits, as in every other amount.
              textAlign: rtl ? TextAlign.right : TextAlign.left,
              style: MwType.figure.copyWith(fontSize: 30, color: c.ink),
              decoration: InputDecoration(labelText: t.amount, prefixText: rtl ? '₪  ' : null, suffixText: rtl ? null : '  ₪'),
              validator: (v) {
                if (v == null || v.trim().isEmpty) return t.required;
                final m = Money.parse(v);
                return m == null || m <= 0 ? t.invalidAmount : null;
              },
            ),
            const SizedBox(height: 20),
            Text(
              t.method,
              style: TextStyle(color: c.ink, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              showSelectedIcon: false,
              expandedInsets: EdgeInsets.zero,
              segments: [
                for (final m in ['cash', 'transfer', 'wallet']) ButtonSegment(value: m, label: Text(t.methodName(m))),
              ],
              selected: {_method},
              onSelectionChanged: (s) => setState(() => _method = s.first),
            ),
            if (_method != 'cash') ...[
              const SizedBox(height: 16),
              TextFormField(
                controller: _reference,
                decoration: InputDecoration(labelText: t.reference),
                textDirection: TextDirection.ltr,
              ),
            ],
          ],
        ),
      ),
    );
  }
}
