import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/device_scene.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/state_views.dart';
import '../data/models.dart';
import 'widgets.dart';

class StatusChoice {
  const StatusChoice(this.status, {this.note, this.isPublic = true});

  final String status;
  final String? note;
  final bool isPublic;
}

/// Only the moves the server allows for this technician (allowed_next) are offered.
class StatusSheet extends StatefulWidget {
  const StatusSheet({super.key, required this.options, this.type = 'phone'});

  final List<Labeled> options;
  final String type;

  @override
  State<StatusSheet> createState() => _StatusSheetState();
}

class _StatusSheetState extends State<StatusSheet> {
  String? _selected;
  bool _public = true;
  final _note = TextEditingController();

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          DrawerTitle(t.changeStatus),
          Flexible(
            child: SingleChildScrollView(
              child: Sheet(
                children: [
                  for (final o in widget.options)
                    Semantics(
                      selected: _selected == o.value,
                      child: Material(
                        color: _selected == o.value ? context.ui.select : Colors.transparent,
                        child: SheetRow(
                          key: Key('status-${o.value}'),
                          leading: DeviceGlyph(BenchDevice(lookOf(o.value), widget.type), height: 40),
                          title: o.label,
                          trailing: _selected == o.value ? Icon(Icons.check_rounded, color: context.ui.link) : null,
                          onTap: () => setState(() => _selected = o.value),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          TextField(
            key: const Key('statusNote'),
            controller: _note,
            maxLength: 1000,
            maxLines: 2,
            decoration: InputDecoration(labelText: t.note),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            value: _public,
            onChanged: (v) => setState(() => _public = v),
            title: Text(t.noteVisibleToCustomer),
          ),
          FilledButton(
            key: const Key('saveStatus'),
            onPressed: _selected == null
                ? null
                : () => Navigator.pop(context, StatusChoice(_selected!, note: _note.text, isPublic: _public)),
            child: Text(t.save),
          ),
        ],
      ),
    );
  }
}

class QuoteDraft {
  const QuoteDraft(this.items, this.note);

  final List<QuoteLine> items;
  final String? note;
}

/// Price offer lines (description, qty, price in ₪). The customer answers on the tracking page.
class QuoteSheet extends StatefulWidget {
  const QuoteSheet({super.key, this.initial = const [], this.currency = 'ILS'});

  final List<QuoteLine> initial;
  final String currency;

  @override
  State<QuoteSheet> createState() => _QuoteSheetState();
}

class _Line {
  _Line([QuoteLine? l])
    : desc = TextEditingController(text: l?.description),
      qty = TextEditingController(text: '${l?.qty ?? 1}'),
      price = TextEditingController(
        text: l == null ? '' : (l.unitPrice % 100 == 0 ? '${l.unitPrice ~/ 100}' : (l.unitPrice / 100).toStringAsFixed(2)),
      );

  final TextEditingController desc;
  final TextEditingController qty;
  final TextEditingController price;

  void dispose() {
    desc.dispose();
    qty.dispose();
    price.dispose();
  }
}

class _QuoteSheetState extends State<QuoteSheet> {
  final _form = GlobalKey<FormState>();
  late final List<_Line> _lines = widget.initial.isEmpty ? [_Line()] : widget.initial.map(_Line.new).toList();
  final _note = TextEditingController();

  @override
  void dispose() {
    for (final l in _lines) {
      l.dispose();
    }
    _note.dispose();
    super.dispose();
  }

  int get _total => _lines.fold(0, (s, l) => s + (int.tryParse(l.qty.text) ?? 1) * (parseMoney(l.price.text) ?? 0));

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.viewInsetsOf(context).bottom),
      child: Form(
        key: _form,
        onChanged: () => setState(() {}),
        child: ListView(
          shrinkWrap: true,
          children: [
            DrawerTitle(t.sendQuote),
            for (var i = 0; i < _lines.length; i++)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      flex: 5,
                      child: TextFormField(
                        key: Key('qDesc$i'),
                        controller: _lines[i].desc,
                        decoration: InputDecoration(labelText: t.item),
                        validator: (v) => (v ?? '').trim().isEmpty ? t.requiredField : null,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      flex: 2,
                      child: TextFormField(
                        key: Key('qQty$i'),
                        controller: _lines[i].qty,
                        keyboardType: TextInputType.number,
                        textDirection: TextDirection.ltr,
                        decoration: InputDecoration(labelText: t.qty),
                        validator: (v) {
                          final n = int.tryParse(v ?? '');
                          return n == null || n < 1 || n > 20 ? '1–20' : null;
                        },
                      ),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      flex: 3,
                      child: TextFormField(
                        key: Key('qPrice$i'),
                        controller: _lines[i].price,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        textDirection: TextDirection.ltr,
                        decoration: InputDecoration(labelText: t.priceShekel),
                        validator: (v) => parseMoney(v ?? '') == null ? t.invalidAmount : null,
                      ),
                    ),
                    IconButton(
                      tooltip: t.remove,
                      onPressed: _lines.length == 1 ? null : () => setState(() => _lines.removeAt(i).dispose()),
                      icon: const Icon(Icons.close_rounded),
                    ),
                  ],
                ),
              ),
            TextButton.icon(
              key: const Key('addLine'),
              onPressed: _lines.length >= 20 ? null : () => setState(() => _lines.add(_Line())),
              icon: const Icon(Icons.add_rounded),
              label: Text(t.addLine),
            ),
            TextField(
              controller: _note,
              maxLength: 500,
              decoration: InputDecoration(labelText: t.note),
            ),
            Row(
              children: [
                Text(t.total, style: Theme.of(context).textTheme.titleMedium),
                const Spacer(),
                Text(
                  formatMoney(_total, widget.currency),
                  key: const Key('quoteTotal'),
                  textDirection: TextDirection.ltr,
                  style: UiType.figure.copyWith(fontSize: 24, color: context.ui.ink),
                ),
              ],
            ),
            const SizedBox(height: 12),
            FilledButton(
              key: const Key('submitQuote'),
              onPressed: () {
                if (!_form.currentState!.validate()) return;
                Navigator.pop(
                  context,
                  QuoteDraft([
                    for (final l in _lines) QuoteLine(l.desc.text.trim(), int.parse(l.qty.text), parseMoney(l.price.text)!),
                  ], _note.text),
                );
              },
              child: Text(t.sendToCustomer),
            ),
          ],
        ),
      ),
    );
  }
}

class PartChoice {
  const PartChoice(this.part, this.quantity, this.clientUuid);

  final SparePart part;
  final int quantity;
  final String clientUuid;
}

/// Search the spare parts in stock; parts compatible with the device model come first.
class PartPickerSheet extends ConsumerStatefulWidget {
  const PartPickerSheet({super.key, required this.model});

  final String model;

  @override
  ConsumerState<PartPickerSheet> createState() => _PartPickerSheetState();
}

class _PartPickerSheetState extends ConsumerState<PartPickerSheet> {
  final _search = TextEditingController();
  Timer? _debounce;
  List<SparePart>? _parts;
  Object? _error;
  SparePart? _selected;
  int _qty = 1;

  /// Generated once per sheet: a resend after a timeout returns the same line instead of a duplicate.
  late final String _uuid = ref.read(ticketRepositoryProvider).newUuid();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final r = await ref.read(ticketRepositoryProvider).searchParts(search: _search.text, model: widget.model);
      if (mounted) {
        setState(() {
          _parts = r;
          _error = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return SizedBox(
      height: MediaQuery.sizeOf(context).height * .8,
      child: Padding(
        padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.viewInsetsOf(context).bottom),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            DrawerTitle(t.addPart),
            TextField(
              key: const Key('partSearch'),
              controller: _search,
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search_rounded), hintText: t.searchParts),
              onChanged: (_) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 350), _load);
              },
            ),
            const SizedBox(height: 8),
            Expanded(
              child: _error != null && _parts == null
                  ? ErrorView(error: _error!, onRetry: _load)
                  : _parts == null
                  ? const LoadingList(count: 3)
                  : _parts!.isEmpty
                  ? EmptyView(icon: Icons.memory_rounded, message: t.noPartsFound)
                  : RadioGroup<int>(
                      groupValue: _selected?.id,
                      onChanged: (id) => setState(() {
                        _selected = _parts!.firstWhere((p) => p.id == id);
                        _qty = 1;
                      }),
                      child: ListView(
                        children: [
                          for (final p in _parts!)
                            RadioListTile<int>(
                              key: Key('part-${p.id}'),
                              value: p.id,
                              title: Text(p.name),
                              subtitle: Text(
                                '${ltr(formatMoney(p.sellPrice))}، ${t.inStock(p.quantity)}',
                                style: TextStyle(color: p.isLow ? context.ui.warn : context.ui.mute),
                              ),
                              secondary: p.compatibleModels.contains(widget.model)
                                  ? Text(
                                      t.fits,
                                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: context.ui.good),
                                    )
                                  : null,
                            ),
                        ],
                      ),
                    ),
            ),
            if (_selected != null)
              Row(
                children: [
                  Text(t.qty),
                  IconButton(onPressed: _qty > 1 ? () => setState(() => _qty--) : null, icon: const Icon(Icons.remove_rounded)),
                  Text('$_qty', style: Theme.of(context).textTheme.titleMedium),
                  IconButton(
                    onPressed: _qty < _selected!.quantity && _qty < 20 ? () => setState(() => _qty++) : null,
                    icon: const Icon(Icons.add_rounded),
                  ),
                  const Spacer(),
                  Text(
                    formatMoney(_qty * _selected!.sellPrice),
                    textDirection: TextDirection.ltr,
                    style: UiType.amount.copyWith(fontSize: 19, color: context.ui.ink),
                  ),
                ],
              ),
            FilledButton(
              key: const Key('confirmPart'),
              onPressed: _selected == null ? null : () => Navigator.pop(context, PartChoice(_selected!, _qty, _uuid)),
              child: Text(t.add),
            ),
          ],
        ),
      ),
    );
  }
}
