import 'package:flutter_test/flutter_test.dart';
import 'package:nabd/features/donor/data/blood.dart';

/// The display-only mirror must agree with the spec table (rows = donor, columns = recipient).
const matrix = {
  'O-': [1, 1, 1, 1, 1, 1, 1, 1],
  'O+': [0, 1, 0, 1, 0, 1, 0, 1],
  'A-': [0, 0, 1, 1, 0, 0, 1, 1],
  'A+': [0, 0, 0, 1, 0, 0, 0, 1],
  'B-': [0, 0, 0, 0, 1, 1, 1, 1],
  'B+': [0, 0, 0, 0, 0, 1, 0, 1],
  'AB-': [0, 0, 0, 0, 0, 0, 1, 1],
  'AB+': [0, 0, 0, 0, 0, 0, 0, 1],
};

void main() {
  test('red-cell mirror matches all 64 spec cases', () {
    var n = 0;
    matrix.forEach((donor, row) {
      for (var i = 0; i < bloodTypes.length; i++) {
        expect(canGiveRedCells(donor, bloodTypes[i]), row[i] == 1, reason: '$donor → ${bloodTypes[i]}');
        n++;
      }
    });
    expect(n, 64);
  });

  test('counts calendar days to the next eligible date', () {
    final today = DateTime(2026, 12, 17, 22, 30);
    expect(daysUntil(null, today), 0);
    expect(daysUntil(DateTime(2027, 2, 1), today), 46);
    expect(daysUntil(DateTime(2026, 12, 17), today), 0);
    expect(daysUntil(DateTime(2026, 12, 1), today), 0);
  });

  test('countdown progress', () {
    expect(waitingProgress(daysLeft: 0, total: 56), 1);
    expect(waitingProgress(daysLeft: 56, total: 56), 0);
    expect(waitingProgress(daysLeft: 14, total: 56), closeTo(.75, .001));
    expect(waitingProgress(daysLeft: 3, total: 0), 1);
  });

  test('blood groups inside RTL text are LTR-isolated so "O+" never shows as "+O"', () {
    expect(ltrIsolate('O+'), '\u2066O+\u2069');
    expect(isolateBloodTypes('مطلوب O+ — حرج'), 'مطلوب \u2066O+\u2069 — حرج');
    expect(isolateBloodTypes('AB- needed, then B+'), '\u2066AB-\u2069 needed, then \u2066B+\u2069');
    // Already isolated text is left as is (no double wrapping).
    expect(isolateBloodTypes('مطلوب \u2066A-\u2069'), 'مطلوب \u2066A-\u2069');
    expect(isolateBloodTypes('لا فصيلة هنا'), 'لا فصيلة هنا');
  });
}
