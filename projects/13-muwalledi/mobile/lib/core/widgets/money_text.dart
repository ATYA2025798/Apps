import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';
import '../util/money.dart';

/// A balance with the word that says which way it goes. A debt is ink; red is kept for more than one unpaid bill.
class BalanceText extends StatelessWidget {
  const BalanceText(this.minor, {super.key, this.style, this.openBills = 0, this.word = true});

  final int minor;
  final TextStyle? style;
  final int openBills;
  final bool word;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final late = minor > 0 && openBills > 1;
    final color = late ? c.bad : (minor < 0 ? c.good : c.ink);
    return MergeSemantics(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.end,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            Money.format(minor.abs()),
            textDirection: TextDirection.ltr,
            style: MwType.amount.merge(style).copyWith(color: color),
          ),
          if (word)
            Text(
              late ? t.openBills(openBills) : (minor > 0 ? t.owes : (minor < 0 ? t.inCredit : t.settled)),
              style: MwType.label.copyWith(color: late ? c.bad : c.mute),
            ),
        ],
      ),
    );
  }
}
