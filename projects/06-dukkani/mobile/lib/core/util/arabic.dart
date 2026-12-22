import 'package:drift/drift.dart';

const _fold = {'أ': 'ا', 'إ': 'ا', 'آ': 'ا', 'ة': 'ه', 'ى': 'ي'};

/// People type "ابو احمد" for "أبو أحمد" and "ه" for "ة": both sides of a search are folded to the same letters.
String foldArabic(String text) => _fold.entries.fold(text, (s, e) => s.replaceAll(e.key, e.value));

/// The same folding over a text column, inside the query.
Expression<String> foldedColumn(Expression<String> column) =>
    _fold.entries.fold(column, (c, e) => FunctionCallExpression('REPLACE', [c, Constant(e.key), Constant(e.value)]));
