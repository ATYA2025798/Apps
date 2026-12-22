import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';

/// One white sheet holding rows split by hairlines: the building block of every list in the app.
class Sheet extends StatelessWidget {
  const Sheet({super.key, this.title, this.trailing, required this.children, this.divided = true});

  final String? title;
  final Widget? trailing;
  final List<Widget> children;
  final bool divided;

  @override
  Widget build(BuildContext context) {
    final c = context.mw;
    return Material(
      color: c.card,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppTheme.card),
        side: BorderSide(color: c.line),
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (title != null) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              child: Row(
                children: [
                  Expanded(child: Text(title!, style: Theme.of(context).textTheme.titleMedium)),
                  ?trailing,
                ],
              ),
            ),
            Divider(color: c.line),
          ],
          for (final (i, w) in children.indexed) ...[if (divided && i > 0) const Divider(), w],
        ],
      ),
    );
  }
}

/// A label with its value on the opposite edge, like a line on a statement.
class Fact extends StatelessWidget {
  const Fact(this.label, this.value, {super.key, this.ltr = false, this.trailing, this.style});

  final String label;
  final String value;
  final bool ltr;
  final Widget? trailing;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) {
    final c = context.mw;
    return MergeSemantics(
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 48),
        child: Padding(
          padding: const EdgeInsetsDirectional.fromSTEB(16, 10, 16, 10),
          child: Row(
            children: [
              Text(label, style: TextStyle(color: c.mute, fontSize: 14)),
              const SizedBox(width: 16),
              Expanded(
                child: Text(
                  value,
                  // The far edge of the row, whatever direction the value itself reads.
                  textAlign: Directionality.of(context) == TextDirection.rtl ? TextAlign.left : TextAlign.right,
                  textDirection: ltr ? TextDirection.ltr : null,
                  style: MwType.amount.copyWith(fontSize: 15, color: c.ink).merge(style),
                ),
              ),
              if (trailing != null) ...[const SizedBox(width: 8), trailing!],
            ],
          ),
        ),
      ),
    );
  }
}

/// State as a coloured dot next to its word. Colour never carries the meaning alone.
class StateWord extends StatelessWidget {
  const StateWord(this.text, this.color, {super.key, this.onNight = false});

  final String text;
  final Color color;
  final bool onNight;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      Container(
        width: 8,
        height: 8,
        decoration: BoxDecoration(color: color, shape: BoxShape.circle),
      ),
      const SizedBox(width: 6),
      Flexible(
        child: Text(
          text,
          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: onNight ? Colors.white : context.mw.text),
        ),
      ),
    ],
  );
}

/// The screen's main actions, always under the thumb and above the keyboard.
class ActionDock extends StatelessWidget {
  const ActionDock({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    final c = context.mw;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: c.card,
        border: Border(top: BorderSide(color: c.line)),
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Row(
            children: [
              for (final (i, w) in children.indexed) ...[if (i > 0) const SizedBox(width: 12), Expanded(child: w)],
            ],
          ),
        ),
      ),
    );
  }
}

/// App-bar title for a step taken for one subscriber: the task, then whose it is.
class TitleWithName extends StatelessWidget {
  const TitleWithName(this.title, this.name, {super.key});

  final String title;
  final String? name;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    mainAxisSize: MainAxisSize.min,
    children: [
      Text(title, style: const TextStyle(fontSize: 17, height: 1.3)),
      if (name != null)
        Text(
          name!,
          style: TextStyle(fontSize: 13, height: 1.3, fontWeight: FontWeight.w400, color: context.mw.mute),
        ),
    ],
  );
}
