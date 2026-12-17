import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/db/app_database.dart';
import '../../../core/providers.dart';
import 'agent_repository.dart';

final agentRepositoryProvider = Provider<AgentRepository>((ref) => AgentRepository(ref.read(dbProvider)));

String currentMonth() {
  final n = DateTime.now();
  return '${n.year}-${n.month.toString().padLeft(2, '0')}';
}

final dueProvider = StreamProvider<List<DuePayment>>((ref) => ref.watch(dbProvider).watchDue(currentMonth()));

final openSessionProvider = FutureProvider<Session?>((ref) {
  ref.watch(pendingCountProvider); // refresh after local writes
  return ref.read(agentRepositoryProvider).openSession();
});

final uploadsProvider = StreamProvider((ref) => ref.watch(agentRepositoryProvider).watchUploads());

final agentOrphansProvider = StreamProvider<List<Orphan>>((ref) => ref.watch(agentRepositoryProvider).watchOrphans());
