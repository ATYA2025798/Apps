import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/db/app_database.dart';
import '../../../core/providers.dart';

/// Scans made today on this device (counter + recent list).
final todayScansProvider = StreamProvider.autoDispose<List<CheckIn>>((ref) {
  final now = DateTime.now();
  // The device stays on at the door overnight: start a new count after midnight.
  final timer = Timer(DateTime(now.year, now.month, now.day + 1).difference(now) + const Duration(seconds: 1), ref.invalidateSelf);
  ref.onDispose(timer.cancel);
  return ref.watch(dbProvider).watchSince(DateTime(now.year, now.month, now.day));
});

final sectionsProvider = FutureProvider.autoDispose<List<Section>>((ref) => ref.watch(dbProvider).allSections());

final queueProvider = StreamProvider.autoDispose<List<CheckIn>>((ref) => ref.watch(dbProvider).watchQueue());
