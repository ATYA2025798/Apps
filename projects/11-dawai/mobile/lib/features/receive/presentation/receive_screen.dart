import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/scanner_screen.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../../auth/data/app_user.dart';

/// Goods receipt: medicine (search or scan) + batch number + expiry + quantity + prices. Queued (works offline).
class ReceiveScreen extends ConsumerStatefulWidget {
  const ReceiveScreen({super.key});

  @override
  ConsumerState<ReceiveScreen> createState() => _ReceiveScreenState();
}

class _ReceiveScreenState extends ConsumerState<ReceiveScreen> {
  final _form = GlobalKey<FormState>();
  final _batch = TextEditingController();
  final _qty = TextEditingController();
  final _cost = TextEditingController();
  final _price = TextEditingController();
  final _supplier = TextEditingController();
  Medicine? _medicine;
  DateTime? _expiry;
  bool _busy = false;

  @override
  void dispose() {
    for (final c in [_batch, _qty, _cost, _price, _supplier]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickMedicine() async {
    final m = await showSearch<Medicine?>(context: context, delegate: _MedicineSearch(ref.read(dbProvider), AppLocalizations.of(context)));
    if (m != null) setState(() => _medicine = m);
  }

  Future<void> _scan() async {
    final t = AppLocalizations.of(context);
    final code = await scanBarcode(context);
    if (code == null || !mounted) return;
    final m = await ref.read(dbProvider).medicineByBarcode(code);
    if (!mounted) return;
    if (m == null) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.barcodeUnknown(code))));
    } else {
      setState(() => _medicine = m);
    }
  }

  Future<void> _pickExpiry() async {
    final now = today();
    final d = await showDatePicker(
      context: context,
      firstDate: now,
      lastDate: DateTime(now.year + 10),
      initialDate: _expiry ?? DateTime(now.year + 1, now.month, 1),
    );
    if (d != null) setState(() => _expiry = d);
  }

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    if (_medicine == null || _expiry == null) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.requiredField)));
      return;
    }
    setState(() => _busy = true);
    await ref
        .read(receiveRepositoryProvider)
        .enqueue(
          medicine: _medicine!,
          batchNo: _batch.text,
          expiryDate: ymd(_expiry!),
          quantity: int.parse(normalizeDigits(_qty.text)),
          purchasePriceMinor: Money.parse(_cost.text)!,
          salePriceMinor: Money.parse(_price.text)!,
          supplier: _supplier.text,
          mayChangePrice: ref.read(currentUserProvider)?.role == UserRole.owner,
        );
    final online = ref.read(connectivityProvider).value ?? false;
    if (online) unawaited(ref.read(syncNowProvider)());
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(online ? t.receiptQueuedOnline : t.receiptQueuedOffline)));
    _form.currentState!.reset();
    for (final c in [_batch, _qty, _cost, _price]) {
      c.clear();
    }
    setState(() {
      _busy = false;
      _medicine = null;
      _expiry = null;
    });
  }

  String? _money(String? v, AppLocalizations t) => (v == null || Money.parse(v) == null) ? t.invalidAmount : null;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final m = _medicine;
    const gap = SizedBox(height: 14);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabReceive)),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: Form(
              key: _form,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Sheet(
                    children: [
                      SheetRow(
                        key: const Key('pickMedicine'),
                        title: m == null ? t.chooseMedicine : dose('${m.nameAr} ${m.strength}'),
                        facts: m == null ? null : joinFacts('، ', [m.ingredientNameAr, m.formLabel ?? m.form]),
                        onTap: _pickMedicine,
                        trailing: IconButton(
                          tooltip: t.scanBarcode,
                          onPressed: _scan,
                          icon: Icon(Icons.qr_code_scanner_rounded, color: c.link),
                        ),
                      ),
                      SheetRow(
                        key: const Key('pickExpiry'),
                        title: t.expiryDate,
                        // The life left shows at once, so a short-dated delivery is noticed before it is accepted.
                        below: _expiry == null ? null : LifeLine(ymd(_expiry!)),
                        onTap: _pickExpiry,
                        trailing: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Icon(Icons.edit_calendar_rounded, color: c.link),
                        ),
                      ),
                    ],
                  ),
                  gap,
                  TextFormField(
                    key: const Key('batchNo'),
                    controller: _batch,
                    textDirection: TextDirection.ltr,
                    decoration: InputDecoration(labelText: t.batchNo),
                    validator: (v) => (v == null || v.trim().isEmpty) ? t.requiredField : null,
                  ),
                  gap,
                  TextFormField(
                    key: const Key('qty'),
                    controller: _qty,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: t.quantityPacks),
                    validator: (v) => (int.tryParse(normalizeDigits(v ?? '')) ?? 0) < 1 ? t.invalidQuantity : null,
                  ),
                  gap,
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      for (final (i, (key, field, name)) in [('cost', _cost, t.purchasePrice), ('price', _price, t.salePrice)].indexed) ...[
                        if (i > 0) const SizedBox(width: 12),
                        Expanded(
                          child: TextFormField(
                            key: Key(key),
                            controller: field,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            decoration: InputDecoration(labelText: name, suffixText: '₪'),
                            validator: (v) => _money(v, t),
                          ),
                        ),
                      ],
                    ],
                  ),
                  gap,
                  TextFormField(
                    controller: _supplier,
                    decoration: InputDecoration(labelText: t.supplier),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: ActionDock(
        children: [FilledButton(key: const Key('saveReceipt'), onPressed: _busy ? null : _save, child: Text(t.saveReceipt))],
      ),
    );
  }
}

class _MedicineSearch extends SearchDelegate<Medicine?> {
  _MedicineSearch(this.db, this.t) : super(searchFieldLabel: t.searchMedicineHint);

  final AppDatabase db;
  final AppLocalizations t;

  @override
  List<Widget> buildActions(BuildContext context) => [
    IconButton(tooltip: t.clear, onPressed: () => query = '', icon: const Icon(Icons.clear_rounded)),
  ];

  @override
  Widget buildLeading(BuildContext context) =>
      IconButton(tooltip: t.back, onPressed: () => close(context, null), icon: const BackButtonIcon());

  @override
  Widget buildResults(BuildContext context) => buildSuggestions(context);

  @override
  Widget buildSuggestions(BuildContext context) => StreamBuilder<List<StockedMedicine>>(
    stream: db.watchStocked(query: query),
    builder: (context, snap) => ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Sheet(
          children: [
            for (final s in snap.data ?? const <StockedMedicine>[])
              SheetRow(
                title: dose('${s.medicine.nameAr} ${s.medicine.strength}'),
                facts: joinFacts('، ', [s.medicine.ingredientNameAr, s.medicine.formLabel ?? s.medicine.form]),
                onTap: () => close(context, s.medicine),
              ),
          ],
        ),
      ],
    ),
  );
}
