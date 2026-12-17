import 'package:material_ui/material_ui.dart';

import '../theme/app_tokens.dart';
import '../util/money.dart';

/// A balance: red when owed, green when zero/credit (always with the amount, never colour alone).
class BalanceText extends StatelessWidget {
  const BalanceText(this.minor, {super.key, this.style});

  final int minor;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) => Text(
    Money.format(minor),
    textDirection: TextDirection.ltr,
    style: (style ?? const TextStyle(fontWeight: FontWeight.w800)).copyWith(color: minor > 0 ? AppTokens.danger : AppTokens.success),
  );
}
