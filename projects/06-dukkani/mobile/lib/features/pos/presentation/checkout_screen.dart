import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/book.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../debts/presentation/customer_picker.dart';
import '../data/cart.dart';

/// Payment: big buttons (cash / credit / mixed / app), optional customer, USD cash, credit-limit check with owner PIN.
class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key});

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  PayMethod _method = PayMethod.cash;
  Customer? _customer;
  int _customerBalance = 0;
  final _cash = TextEditingController();
  final _app = TextEditingController();
  bool _usd = false;
  final _tendered = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _cash.dispose();
    _app.dispose();
    _tendered.dispose();
    super.dispose();
  }

  PaymentSplit? _split(int total) => PaymentSplit.of(
    _method,
    total,
    cash: Money.parse(_cash.text.isEmpty ? '0' : _cash.text) ?? -1,
    app: Money.parse(_app.text.isEmpty ? '0' : _app.text) ?? -1,
  );

  Future<void> _chooseCustomer() async {
    final c = await pickCustomer(context);
    if (c == null) return;
    final bal = await ref.read(dbProvider).effectiveBalance(c);
    setState(() {
      _customer = c;
      _customerBalance = bal;
    });
  }

  Future<void> _confirm() async {
    final t = AppLocalizations.of(context);
    final cart = ref.read(cartProvider);
    final user = ref.read(currentUserProvider)!;
    final split = _split(cart.totalMinor);
    if (split == null) return setState(() => _error = t.badSplit);
    final rate = ref.read(prefsProvider).usdRate;
    if (_usd && _method == PayMethod.cash && rate != null && _tendered.text.trim().isNotEmpty) {
      final cents = Money.parse(_tendered.text);
      if (cents == null || Money.usdToIls(cents, rate) < cart.totalMinor) return setState(() => _error = t.notEnough);
    }
    final check = checkCredit(
      debtMinor: split.debtMinor,
      hasCustomer: _customer != null,
      balanceMinor: _customerBalance,
      limitMinor: _customer?.creditLimitMinor,
      isOwner: user.isOwner,
    );
    if (check == CreditCheck.needsCustomer) return setState(() => _error = t.debtNeedsCustomer);
    final online = ref.read(connectivityProvider).value ?? false;
    String? pin;
    if (check == CreditCheck.needsOwnerPin) {
      pin = await _askPin(t, online);
      if (pin == null) return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final usd = _usd && _method == PayMethod.cash && rate != null;
      final id = await ref
          .read(posRepositoryProvider)
          .recordSale(
            cart: cart,
            method: _method,
            split: split,
            customer: _customer,
            online: online,
            ownerPin: pin,
            currency: usd ? 'USD' : 'ILS',
            usdRate: usd ? rate : null,
            cashForeignMinor: usd ? (Money.parse(_tendered.text) ?? Money.ilsToUsdCeil(cart.totalMinor, rate)) : null,
          );
      ref.read(cartProvider.notifier).set(cart.clear());
      if (online) ref.read(syncNowProvider)();
      if (mounted) context.pushReplacement('/pos/receipt/$id');
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Online: the PIN is checked now. Offline: it travels with the sale and the server checks it at sync
  /// (a wrong PIN then flags the sale for the owner's review — the goods already left the shop).
  Future<String?> _askPin(AppLocalizations t, bool online) async {
    final c = TextEditingController();
    String? err;
    return showDialog<String>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setD) => AlertDialog(
          title: Text(t.overLimitTitle),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(t.overLimitBody(amountIn(_customer!.creditLimitMinor ?? 0))),
              const SizedBox(height: 12),
              TextField(
                key: const Key('pinField'),
                controller: c,
                autofocus: true,
                obscureText: true,
                textDirection: TextDirection.ltr,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(labelText: t.ownerPin, errorText: err),
              ),
              if (!online)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text(t.pinOfflineNote, style: Theme.of(ctx).textTheme.bodySmall),
                ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: Text(t.cancel)),
            FilledButton(
              key: const Key('pinOk'),
              onPressed: () async {
                final pin = normalizeDigits(c.text);
                if (pin.isEmpty) return;
                if (!online) return Navigator.pop(ctx, pin);
                try {
                  final ok = await ref.read(posRepositoryProvider).verifyPin(pin);
                  if (!ctx.mounted) return;
                  ok ? Navigator.pop(ctx, pin) : setD(() => err = t.wrongPin);
                } on ApiException catch (e) {
                  if (!ctx.mounted) return;
                  // network dropped while checking: accept and let the server verify at sync
                  e.kind == ApiErrorKind.network ? Navigator.pop(ctx, pin) : setD(() => err = errorMessage(t, e));
                }
              },
              child: Text(t.confirm),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final cart = ref.watch(cartProvider);
    final rate = ref.watch(prefsProvider).usdRate;
    final split = _split(cart.totalMinor);
    final needsCustomer = _method == PayMethod.debt || _method == PayMethod.mixed;

    final c = context.ui;
    final limit = _customer?.creditLimitMinor;

    return Scaffold(
      bottomNavigationBar: cart.isEmpty
          ? null
          : ActionDock(
              children: [
                FilledButton(
                  key: const Key('confirmSale'),
                  onPressed: _busy ? null : _confirm,
                  child: _busy
                      ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2))
                      : Text(t.confirmSale, style: const TextStyle(fontSize: 17)),
                ),
              ],
            ),
      body: Column(
        children: [
          Stage(
            back: true,
            title: t.checkout,
            footer: cart.isEmpty
                ? null
                : ColoredBox(
                    color: UiColors.stage,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(20, 2, 20, 18),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Expanded(
                            child: Text(
                              joinFacts('، ', [
                                t.itemsCount(cart.lines.length),
                                if (cart.discountMinor > 0) '${t.discount} ${amountIn(cart.discountMinor)}',
                              ]),
                              style: const TextStyle(fontSize: 14, height: 1.5, color: UiColors.nightText),
                            ),
                          ),
                          MoneyText(cart.totalMinor, style: UiType.figure.copyWith(fontSize: 38, height: 1.1, color: Colors.white)),
                        ],
                      ),
                    ),
                  ),
          ),
          Expanded(
            child: cart.isEmpty
                ? EmptyView(icon: Icons.shopping_basket_outlined, message: t.cartEmpty)
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Text(t.howToPay, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 10),
                      for (final pair in [
                        [(PayMethod.cash, Icons.payments_outlined, t.payCash), (PayMethod.debt, Icons.menu_book_outlined, t.payDebt)],
                        [(PayMethod.mixed, Icons.call_split_rounded, t.payMixed), (PayMethod.app, Icons.phone_iphone_rounded, t.payApp)],
                      ])
                        Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: Row(
                            children: [
                              for (final (i, (m, icon, label)) in pair.indexed) ...[
                                if (i > 0) const SizedBox(width: 10),
                                Expanded(
                                  child: _MethodButton(
                                    key: Key('method-${m.name}'),
                                    icon: icon,
                                    label: label,
                                    selected: _method == m,
                                    onTap: () => setState(() => _method = m),
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      const SizedBox(height: 6),
                      Sheet(
                        children: [
                          SheetRow(
                            key: const Key('chooseCustomer'),
                            title: _customer?.name ?? (needsCustomer ? t.chooseCustomerRequired : t.chooseCustomerOptional),
                            facts: _customer == null ? null : '${t.balance} ${amountIn(_customerBalance)}',
                            trailing: _customer == null
                                ? Icon(Icons.chevron_right_rounded, color: c.mute)
                                : IconButton(
                                    tooltip: t.remove,
                                    onPressed: () => setState(() => _customer = null),
                                    icon: const Icon(Icons.close_rounded, size: 20),
                                  ),
                            onTap: _chooseCustomer,
                          ),
                          if (_customer != null && limit != null)
                            Padding(
                              padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
                              child: CreditBar(balance: _customerBalance, limit: limit, adding: split?.debtMinor ?? 0),
                            ),
                        ],
                      ),
                      if (_method == PayMethod.mixed) ...[
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(child: _amountField(const Key('mixedCash'), _cash, t.cashPart)),
                            const SizedBox(width: 10),
                            Expanded(child: _amountField(const Key('mixedApp'), _app, t.appPart)),
                          ],
                        ),
                        if (split != null) _Result(t.debtPart, split.debtMinor),
                      ],
                      if (_method == PayMethod.cash && rate != null) ...[
                        const SizedBox(height: 16),
                        Sheet(
                          children: [
                            SwitchListTile(
                              key: const Key('usdSwitch'),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16),
                              value: _usd,
                              title: Text(t.payInUsd, style: UiType.row.copyWith(color: c.ink)),
                              subtitle: Text(
                                t.dollarRate(
                                  amountIn((rate * 100).round()),
                                  ltr(Money.format(Money.ilsToUsdCeil(cart.totalMinor, rate), symbol: '\$')),
                                ),
                                style: UiType.label.copyWith(color: c.mute),
                              ),
                              onChanged: (v) => setState(() => _usd = v),
                            ),
                          ],
                        ),
                        if (_usd)
                          Padding(
                            padding: const EdgeInsets.only(top: 14),
                            child: _UsdChange(
                              totalMinor: cart.totalMinor,
                              rate: rate,
                              controller: _tendered,
                              onChanged: () => setState(() {}),
                            ),
                          ),
                      ],
                      if (_error != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 16),
                          child: Notice(_error!, icon: Icons.error_outline_rounded, color: c.bad),
                        ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }

  Widget _amountField(Key key, TextEditingController c, String label) => TextField(
    key: key,
    controller: c,
    textDirection: TextDirection.ltr,
    keyboardType: const TextInputType.numberWithOptions(decimal: true),
    decoration: InputDecoration(labelText: label, suffixText: '₪'),
    onChanged: (_) => setState(() {}),
  );
}

class _MethodButton extends StatelessWidget {
  const _MethodButton({super.key, required this.icon, required this.label, required this.selected, required this.onTap});

  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return Semantics(
      button: true,
      selected: selected,
      child: Material(
        color: selected ? c.select : c.card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.control),
          side: BorderSide(color: selected ? c.action : c.edge, width: selected ? 2 : 1),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 17),
            child: Row(
              children: [
                Icon(icon, size: 22, color: selected ? c.link : c.mute),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    label,
                    style: UiType.row.copyWith(color: c.ink, fontWeight: selected ? FontWeight.w700 : FontWeight.w500),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// What the typed amounts come to.
class _Result extends StatelessWidget {
  const _Result(this.label, this.minor);

  final String label;
  final int minor;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 12),
    child: Row(
      children: [
        Expanded(
          child: Text(label, style: TextStyle(color: context.ui.mute)),
        ),
        MoneyText(minor, style: UiType.amount.copyWith(fontSize: 20, color: context.ui.ink)),
      ],
    ),
  );
}

/// Dollars handed over → change in shekels.
class _UsdChange extends StatelessWidget {
  const _UsdChange({required this.totalMinor, required this.rate, required this.controller, required this.onChanged});

  final int totalMinor;
  final double rate;
  final TextEditingController controller;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final cents = Money.parse(controller.text);
    final change = cents == null ? null : Money.usdToIls(cents, rate) - totalMinor;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        TextField(
          key: const Key('usdTendered'),
          controller: controller,
          textDirection: TextDirection.ltr,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(labelText: t.usdTendered, suffixText: '\$'),
          onChanged: (_) => onChanged(),
        ),
        if (change != null && change >= 0) _Result(t.changeDue, change),
        if (change != null && change < 0)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Text(
              t.notEnough,
              style: TextStyle(color: context.ui.bad, fontWeight: FontWeight.w600),
            ),
          ),
      ],
    );
  }
}
