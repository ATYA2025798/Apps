import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import '../util/bidi.dart';
import '../util/money.dart';

/// An amount inside a sentence: keeps "-12.50 ₪" in order whatever the language around it.
String amountIn(int minor) => ltr(Money.format(minor));

/// An amount in ₪, always laid out LTR so "-12.50 ₪" never flips in RTL.
class MoneyText extends StatelessWidget {
  const MoneyText(this.minor, {super.key, this.style, this.colored = false});

  final int minor;
  final TextStyle? style;

  /// Debt (positive balance) red, credit green.
  final bool colored;

  @override
  Widget build(BuildContext context) {
    final color = !colored ? null : (minor > 0 ? context.ui.bad : (minor < 0 ? context.ui.good : null));
    return Text(
      Money.format(minor),
      textDirection: TextDirection.ltr,
      style: (style ?? const TextStyle()).copyWith(color: color ?? style?.color, fontFeatures: const [FontFeature.tabularFigures()]),
    );
  }
}
