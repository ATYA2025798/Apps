import 'package:flutter/services.dart';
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
    final c = context.ui;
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
    final c = context.ui;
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
                  style: UiType.amount.copyWith(fontSize: 15, color: c.ink).merge(style),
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
          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: onNight ? Colors.white : context.ui.text),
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
    final c = context.ui;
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

/// App-bar title for a step taken for one person: the task, then whose it is.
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
          style: TextStyle(fontSize: 13, height: 1.3, fontWeight: FontWeight.w400, color: context.ui.mute),
        ),
    ],
  );
}

/// The street at the top of a screen: open sky, the road, and what is happening on it now. Everything below it is a sheet.
class Stage extends StatelessWidget {
  const Stage({
    super.key,
    required this.title,
    this.note,
    this.scene,
    this.sceneHeight = 170,
    this.actions = const [],
    this.footer,
    this.back = false,
  });

  final String title;
  final String? note;
  final Widget? scene;
  final double sceneHeight;
  final List<Widget> actions;
  final Widget? footer;
  final bool back;

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final ink = dark ? Colors.white : const Color(0xFF1D2022);
    final soft = dark ? UiColors.nightText : const Color(0xFF3D4A51);
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: dark ? SystemUiOverlayStyle.light : SystemUiOverlayStyle.dark,
      child: ColoredBox(
        color: dark ? UiColors.dusk : UiColors.stage,
        child: SafeArea(
          bottom: false,
          child: IconButtonTheme(
            data: IconButtonThemeData(style: IconButton.styleFrom(foregroundColor: ink)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: EdgeInsetsDirectional.fromSTEB(back ? 4 : 16, 10, 8, 0),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (back) BackButton(color: ink),
                      Expanded(
                        child: Padding(
                          padding: const EdgeInsets.symmetric(vertical: 6),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                title,
                                style: TextStyle(fontSize: 22, height: 1.4, fontWeight: FontWeight.w700, color: ink),
                              ),
                              if (note != null) Text(note!, style: TextStyle(fontSize: 14, height: 1.5, color: soft)),
                            ],
                          ),
                        ),
                      ),
                      ...actions,
                    ],
                  ),
                ),
                if (scene != null) SizedBox(height: sceneHeight, child: scene),
                if (footer != null) ColoredBox(color: UiColors.night, child: footer),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// One number of the stage with its name under it.
class StageFigure extends StatelessWidget {
  const StageFigure(this.value, this.label, {super.key, this.color = Colors.white});

  final String value, label;
  final Color color;

  @override
  Widget build(BuildContext context) => MergeSemantics(
    child: Padding(
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            height: 32,
            child: FittedBox(
              fit: BoxFit.scaleDown,
              alignment: AlignmentDirectional.centerStart,
              child: Text(
                value,
                textDirection: TextDirection.ltr,
                style: UiType.figure.copyWith(fontSize: 22, color: color),
              ),
            ),
          ),
          Text(label, style: const TextStyle(fontSize: 13, height: 1.45, color: UiColors.nightText)),
        ],
      ),
    ),
  );
}

/// Figures side by side on the stage, split by hairlines.
class StageFigures extends StatelessWidget {
  const StageFigures(this.children, {super.key});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => IntrinsicHeight(
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (final (i, w) in children.indexed) ...[
          if (i > 0) const VerticalDivider(width: 1, thickness: 1, color: UiColors.nightLine),
          Expanded(child: w),
        ],
      ],
    ),
  );
}

/// A tappable line of a [Sheet]: who or what, its facts, and its value at the far edge.
class SheetRow extends StatelessWidget {
  const SheetRow({super.key, required this.title, this.facts, this.leading, this.trailing, this.below, this.onTap});

  final String title;
  final String? facts;
  final Widget? leading, trailing, below;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return InkWell(
      onTap: onTap,
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 64),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
          child: Row(
            children: [
              if (leading != null) ...[leading!, const SizedBox(width: 12)],
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(title, style: UiType.row.copyWith(color: c.ink)),
                    if (facts != null && facts!.isNotEmpty) Text(facts!, style: UiType.label.copyWith(color: c.mute)),
                    if (below != null) Padding(padding: const EdgeInsets.only(top: 4), child: below),
                  ],
                ),
              ),
              if (trailing != null) ...[const SizedBox(width: 12), trailing!],
            ],
          ),
        ),
      ),
    );
  }
}

/// A short instruction or problem that must be read before going on.
class Notice extends StatelessWidget {
  const Notice(this.text, {super.key, required this.icon, required this.color});

  final String text;
  final IconData icon;
  final Color color;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(color: color.withValues(alpha: .1), borderRadius: BorderRadius.circular(AppTheme.control)),
    child: Padding(
      padding: const EdgeInsets.all(12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 20, color: color),
          const SizedBox(width: 10),
          Expanded(
            child: Text(text, style: TextStyle(fontSize: 14, height: 1.5, color: context.ui.ink)),
          ),
        ],
      ),
    ),
  );
}
