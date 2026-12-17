import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/db/app_database.dart';
import '../../../core/providers.dart';
import '../data/circle.dart';
import '../data/teacher_repository.dart';

final circleProvider = FutureProvider.autoDispose<CircleData>(retry: noAutoRetry, (ref) {
  ref.watch(dataVersionProvider);
  return ref.read(teacherRepositoryProvider).circle();
});

/// Today's marks made on this device (pending or synced): studentId → outbox row.
final todayMarksProvider = StreamProvider.autoDispose<Map<int, OutboxData>>((ref) {
  return ref.read(dbProvider).watchAttendance(localDate()).map((rows) => {for (final r in rows) r.studentId: r});
});
