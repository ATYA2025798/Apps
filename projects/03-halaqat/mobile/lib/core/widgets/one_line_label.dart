import 'package:material_ui/material_ui.dart';

/// A label that never wraps: on narrow buttons (e.g. four segments on a 360dp phone)
/// it shrinks to fit instead of breaking «معذور» onto two lines.
class OneLineLabel extends StatelessWidget {
  const OneLineLabel(this.text, {super.key, this.style, this.icon, this.iconSize = 16});

  final String text;
  final TextStyle? style;
  final IconData? icon;
  final double iconSize;

  @override
  Widget build(BuildContext context) {
    final label = FittedBox(
      fit: BoxFit.scaleDown,
      child: Text(text, style: style, maxLines: 1, softWrap: false),
    );
    if (icon == null) return label;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: iconSize),
        const SizedBox(width: 4),
        Flexible(child: label),
      ],
    );
  }
}
