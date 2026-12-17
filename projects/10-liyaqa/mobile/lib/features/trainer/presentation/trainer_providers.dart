import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../data/trainer_repository.dart';

final traineesProvider = FutureProvider.autoDispose<List<Json>>((ref) => ref.read(trainerRepositoryProvider).members());

final traineeProvider = FutureProvider.autoDispose.family<Json, int>((ref, id) => ref.read(trainerRepositoryProvider).member(id));

class SessionDay extends Notifier<DateTime> {
  @override
  DateTime build() {
    final n = DateTime.now();
    return DateTime(n.year, n.month, n.day);
  }

  void shift(int days) => state = state.add(Duration(days: days));

  void today() => state = build();
}

final sessionDayProvider = NotifierProvider<SessionDay, DateTime>(SessionDay.new);

String ymdOf(DateTime d) => '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

final trainerSessionsProvider = FutureProvider.autoDispose<List<Json>>(
  (ref) => ref.read(trainerRepositoryProvider).sessions(ymdOf(ref.watch(sessionDayProvider))),
);
