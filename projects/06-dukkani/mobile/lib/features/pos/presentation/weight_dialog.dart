import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/money.dart';

/// Asks the weight (kg, up to 3 decimals) of a weighed product; shows the line price live.
Future<int?> showWeightDialog(BuildContext context, Product p, {int? initialMilli}) => showDialog<int>(
  context: context,
  builder: (_) => _WeightDialog(product: p, initial: initialMilli),
);

class _WeightDialog extends StatefulWidget {
  const _WeightDialog({required this.product, this.initial});

  final Product product;
  final int? initial;

  @override
  State<_WeightDialog> createState() => _WeightDialogState();
}

class _WeightDialogState extends State<_WeightDialog> {
  late final _c = TextEditingController(text: widget.initial == null ? '' : Qty.display(widget.initial!));
  int? _milli;

  @override
  void initState() {
    super.initState();
    _milli = widget.initial;
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final ok = _milli != null && _milli! > 0;
    return AlertDialog(
      title: Text(widget.product.name),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          TextField(
            key: const Key('weightField'),
            controller: _c,
            autofocus: true,
            textDirection: TextDirection.ltr,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: InputDecoration(labelText: t.weightKg, suffixText: t.kg),
            onChanged: (v) => setState(() => _milli = Qty.parse(v)),
            onSubmitted: (_) => ok ? Navigator.pop(context, _milli) : null,
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              for (final g in const [250, 500, 1000, 2000])
                ActionChip(
                  label: Text('${Qty.display(g)} ${t.kg}'),
                  onPressed: () => setState(() {
                    _milli = g;
                    _c.text = Qty.display(g);
                  }),
                ),
            ],
          ),
          if (ok)
            Padding(
              padding: const EdgeInsets.only(top: 12),
              child: Text(
                Money.format(Money.lineTotal(_milli!, widget.product.priceMinor)),
                textDirection: TextDirection.ltr,
                style: UiType.figure.copyWith(fontSize: 26, color: context.ui.ink),
              ),
            ),
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(t.cancel)),
        FilledButton(key: const Key('weightOk'), onPressed: ok ? () => Navigator.pop(context, _milli) : null, child: Text(t.add)),
      ],
    );
  }
}
