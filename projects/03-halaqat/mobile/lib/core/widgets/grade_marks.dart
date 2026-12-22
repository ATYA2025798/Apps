import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';

const knownGreen = Color(0xFF2B8A50);
const weakRed = Color(0xFFC43A2F);

/// A grade out of five as marks and its number. Two or less turns the pages weak, so it is drawn in the weak colour.
class GradeMarks extends StatelessWidget {
  const GradeMarks(this.grade, {super.key});

  final int grade;

  @override
  Widget build(BuildContext context) => Semantics(
    label: AppLocalizations.of(context).gradeOf(grade),
    excludeSemantics: true,
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (var i = 1; i <= 5; i++)
          Container(
            width: 6,
            height: 14,
            margin: const EdgeInsetsDirectional.only(end: 3),
            decoration: BoxDecoration(
              color: i > grade
                  ? context.ui.line
                  : grade <= 2
                  ? weakRed
                  : knownGreen,
              borderRadius: BorderRadius.circular(1),
            ),
          ),
        const SizedBox(width: 4),
        Text(
          '$grade/5',
          textDirection: TextDirection.ltr,
          style: TextStyle(fontSize: 13, color: context.ui.text),
        ),
      ],
    ),
  );
}
