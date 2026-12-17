import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/scanner_screen.dart';
import '../../../core/widgets/sync_widgets.dart';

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
    final d = await showDatePicker(context: context, firstDate: now, lastDate: DateTime(now.year + 10), initialDate: _expiry ?? DateTime(now.year + 1, now.month, 1));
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
    await ref.read(receiveRepositoryProvider).enqueue(
      medicine: _medicine!,
      batchNo: _batch.text,
      expiryDate: ymd(_expiry!),
      quantity: int.parse(normalizeDigits(_qty.text)),
      purchasePriceMinor: Money.parse(_cost.text)!,
      salePriceMinor: Money.parse(_price.text)!,
      supplier: _supplier.text,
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
    return Scaffold(
      appBar: AppBar(title: Text(t.tabReceive), actions: const [SyncBadge()]),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: Form(
              key: _form,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Card(
                    child: ListTile(
                      key: const Key('pickMedicine'),
                      leading: const Icon(Icons.medication_rounded, color: AppTokens.primary),
                      title: Text(_medicine == null ? t.chooseMedicine : '${_medicine!.nameAr} ${_medicine!.strength}'),
                      subtitle: _medicine == null ? null : Text('${_medicine!.ingredientNameAr ?? ''} · ${_medicine!.formLabel ?? _medicine!.form}'),
                      onTap: _pickMedicine,
                      trailing: IconButton(tooltip: t.scanBarcode, onPressed: _scan, icon: const Icon(Icons.qr_code_scanner_rounded)),
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    key: const Key('batchNo'),
                    controller: _batch,
                    textDirection: TextDirection.ltr,
                    decoration: InputDecoration(labelText: t.batchNo),
                    validator: (v) => (v == null || v.trim().isEmpty) ? t.requiredField : null,
                  ),
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                    key: const Key('pickExpiry'),
                    onPressed: _pickExpiry,
                    icon: const Icon(Icons.event_rounded),
                    label: Text(_expiry == null ? t.expiryDate : '${t.expiryDate}: ${ymd(_expiry!)}'),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    key: const Key('qty'),
                    controller: _qty,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: t.quantityPacks),
                    validator: (v) => (int.tryParse(normalizeDigits(v ?? '')) ?? 0) < 1 ? t.invalidQuantity : null,
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: TextFormField(
                          key: const Key('cost'),
                          controller: _cost,
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          decoration: InputDecoration(labelText: t.purchasePrice, suffixText: '₪'),
                          validator: (v) => _money(v, t),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: TextFormField(
                          key: const Key('price'),
                          controller: _price,
                          keyboardType: const TextInputType.numberWithOptions(decimal: true),
                          decoration: InputDecoration(labelText: t.salePrice, suffixText: '₪'),
                          validator: (v) => _money(v, t),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  TextFormField(controller: _supplier, decoration: InputDecoration(labelText: t.supplier)),
                ],
              ),
            ),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton.icon(key: const Key('saveReceipt'), onPressed: _busy ? null : _save, icon: const Icon(Icons.inventory_rounded), label: Text(t.saveReceipt)),
        ),
      ),
    );
  }
}

class _MedicineSearch extends SearchDelegate<Medicine?> {
  _MedicineSearch(this.db, this.t) : super(searchFieldLabel: t.searchMedicineHint);

  final AppDatabase db;
  final AppLocalizations t;

  @override
  List<Widget> buildActions(BuildContext context) => [IconButton(tooltip: t.clear, onPressed: () => query = '', icon: const Icon(Icons.clear_rounded))];

  @override
  Widget buildLeading(BuildContext context) => IconButton(tooltip: t.back, onPressed: () => close(context, null), icon: const BackButtonIcon());

  @override
  Widget buildResults(BuildContext context) => buildSuggestions(context);

  @override
  Widget buildSuggestions(BuildContext context) => StreamBuilder<List<StockedMedicine>>(
    stream: db.watchStocked(query: query),
    builder: (context, snap) => ListView(
      children: [
        for (final s in snap.data ?? const <StockedMedicine>[])
          ListTile(
            title: Text('${s.medicine.nameAr} ${s.medicine.strength}'),
            subtitle: Text('${s.medicine.ingredientNameAr ?? ''} · ${s.medicine.formLabel ?? s.medicine.form}'),
            onTap: () => close(context, s.medicine),
          ),
      ],
    ),
  );
}
