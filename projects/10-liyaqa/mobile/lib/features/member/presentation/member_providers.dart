import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../data/member_repository.dart';

final membershipProvider = FutureProvider.autoDispose<(Json, bool)>((ref) => ref.read(memberRepositoryProvider).membership());

final progressProvider = FutureProvider.autoDispose<(Json, bool)>((ref) => ref.read(memberRepositoryProvider).progress());

/// Week shown in the classes screen: 0 = this week (from today), 1 = next 7 days after, …
class WeekOffset extends Notifier<int> {
  @override
  int build() => 0;

  void set(int v) => state = v < 0 ? 0 : v;
}

final weekOffsetProvider = NotifierProvider<WeekOffset, int>(WeekOffset.new);

final classesProvider = FutureProvider.autoDispose<List<Json>>((ref) {
  final offset = ref.watch(weekOffsetProvider);
  final from = DateTime.now().add(Duration(days: offset * 7));
  final to = from.add(const Duration(days: 6));
  String f(DateTime d) => '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
  return ref.read(memberRepositoryProvider).classes(f(from), f(to));
});

final bookingsProvider = FutureProvider.autoDispose.family<List<Json>, bool>(
  (ref, past) => ref.read(memberRepositoryProvider).bookings(past: past),
);
