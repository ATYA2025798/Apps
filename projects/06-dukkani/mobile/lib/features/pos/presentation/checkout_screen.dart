import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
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
              Text(t.overLimitBody(Money.format(_customer!.creditLimitMinor ?? 0))),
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

    return Scaffold(
      appBar: AppBar(title: Text(t.checkout)),
      body: cart.isEmpty
          ? EmptyView(icon: Icons.shopping_basket_outlined, message: t.cartEmpty)
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Center(child: Text(t.total, style: Theme.of(context).textTheme.titleMedium)),
                Center(child: MoneyText(cart.totalMinor, style: Theme.of(context).textTheme.displaySmall)),
                if (cart.discountMinor > 0) Center(child: Text('${t.discount}: ${Money.format(cart.discountMinor)}')),
                const SizedBox(height: 16),
                GridView.count(
                  crossAxisCount: 2,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  mainAxisSpacing: 8,
                  crossAxisSpacing: 8,
                  childAspectRatio: 2.4,
                  children: [
                    for (final (m, icon, label) in [
                      (PayMethod.cash, Icons.payments_rounded, t.payCash),
                      (PayMethod.debt, Icons.menu_book_rounded, t.payDebt),
                      (PayMethod.mixed, Icons.call_split_rounded, t.payMixed),
                      (PayMethod.app, Icons.phone_iphone_rounded, t.payApp),
                    ])
                      _MethodButton(
                        key: Key('method-${m.name}'),
                        icon: icon,
                        label: label,
                        selected: _method == m,
                        onTap: () => setState(() => _method = m),
                      ),
                  ],
                ),
                const SizedBox(height: 16),
                Card(
                  child: ListTile(
                    key: const Key('chooseCustomer'),
                    leading: const Icon(Icons.person_rounded),
                    title: Text(_customer?.name ?? (needsCustomer ? t.chooseCustomerRequired : t.chooseCustomerOptional)),
                    subtitle: _customer == null
                        ? null
                        : Text(
                            '${t.balance}: ${Money.format(_customerBalance)}${_customer!.creditLimitMinor == null ? '' : ' · ${t.limit}: ${Money.format(_customer!.creditLimitMinor!)}'}',
                          ),
                    trailing: _customer == null
                        ? const Icon(Icons.chevron_left_rounded)
                        : IconButton(onPressed: () => setState(() => _customer = null), icon: const Icon(Icons.close_rounded)),
                    onTap: _chooseCustomer,
                  ),
                ),
                if (_method == PayMethod.mixed) ...[
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(child: _amountField(const Key('mixedCash'), _cash, t.cashPart)),
                      const SizedBox(width: 8),
                      Expanded(child: _amountField(const Key('mixedApp'), _app, t.appPart)),
                    ],
                  ),
                  if (split != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text('${t.debtPart}: ${Money.format(split.debtMinor)}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    ),
                ],
                if (_method == PayMethod.cash && rate != null) ...[
                  SwitchListTile(
                    key: const Key('usdSwitch'),
                    contentPadding: EdgeInsets.zero,
                    value: _usd,
                    title: Text(t.payInUsd),
                    subtitle: Text(
                      '1 \$ = ${rate.toStringAsFixed(2)} ₪ · ${Money.format(Money.ilsToUsdCeil(cart.totalMinor, rate), symbol: '\$')}',
                      textDirection: TextDirection.ltr,
                      textAlign: TextAlign.end,
                    ),
                    onChanged: (v) => setState(() => _usd = v),
                  ),
                  if (_usd) _UsdChange(totalMinor: cart.totalMinor, rate: rate, controller: _tendered, onChanged: () => setState(() {})),
                ],
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      _error!,
                      style: TextStyle(color: Theme.of(context).colorScheme.error, fontWeight: FontWeight.w700),
                    ),
                  ),
                const SizedBox(height: 20),
                FilledButton.icon(
                  key: const Key('confirmSale'),
                  onPressed: _busy ? null : _confirm,
                  icon: _busy
                      ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2))
                      : const Icon(Icons.check_circle_rounded),
                  label: Text(t.confirmSale, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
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
    final s = Theme.of(context).colorScheme;
    return Material(
      color: selected ? s.primary : s.surfaceContainerHighest,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: selected ? s.onPrimary : s.onSurface),
            const SizedBox(width: 8),
            Text(
              label,
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: selected ? s.onPrimary : s.onSurface),
            ),
          ],
        ),
      ),
    );
  }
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
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextField(
          key: const Key('usdTendered'),
          controller: controller,
          textDirection: TextDirection.ltr,
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(labelText: t.usdTendered, suffixText: '\$'),
          onChanged: (_) => onChanged(),
        ),
        if (change != null)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(
              change >= 0 ? '${t.changeDue}: ${Money.format(change)}' : t.notEnough,
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
          ),
      ],
    );
  }
}
