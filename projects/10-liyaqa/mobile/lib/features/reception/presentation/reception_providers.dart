import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/db/app_database.dart';
import '../../../core/providers.dart';

/// Scans made today on this device (counter + recent list).
final todayScansProvider = StreamProvider.autoDispose<List<CheckIn>>((ref) {
  final now = DateTime.now();
  return ref.watch(dbProvider).watchSince(DateTime(now.year, now.month, now.day));
});

final sectionsProvider = FutureProvider.autoDispose<List<Section>>((ref) => ref.watch(dbProvider).allSections());

final queueProvider = StreamProvider.autoDispose<List<CheckIn>>((ref) => ref.watch(dbProvider).watchQueue());
