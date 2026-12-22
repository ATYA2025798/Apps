import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/db/app_database.dart';
import '../../../core/providers.dart';
import 'agent_repository.dart';

final agentRepositoryProvider = Provider<AgentRepository>((ref) => AgentRepository(ref.watch(dbProvider)));

String currentMonth() {
  final n = DateTime.now();
  return '${n.year}-${n.month.toString().padLeft(2, '0')}';
}

final dueProvider = StreamProvider<List<DuePayment>>((ref) => ref.watch(dbProvider).watchDue(currentMonth()));

final rejectedProvider = StreamProvider<Map<int, String>>((ref) => ref.watch(dbProvider).watchRejected());

final openSessionProvider = FutureProvider<Session?>((ref) {
  ref.watch(pendingCountProvider); // refresh after local writes
  return ref.watch(agentRepositoryProvider).openSession();
});

final uploadsProvider = StreamProvider((ref) => ref.watch(agentRepositoryProvider).watchUploads());

final agentOrphansProvider = StreamProvider<List<Orphan>>((ref) => ref.watch(agentRepositoryProvider).watchOrphans());
