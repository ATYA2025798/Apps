import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../data/models.dart';
import '../data/ticket_repository.dart';

/// "Open only" filter on my tickets.
class OpenOnlyNotifier extends Notifier<bool> {
  @override
  bool build() => true;

  void set(bool v) => state = v;
}

final openOnlyProvider = NotifierProvider<OpenOnlyNotifier, bool>(OpenOnlyNotifier.new);

final myTicketsProvider = FutureProvider.autoDispose<TicketList>(
  (ref) => ref.read(ticketRepositoryProvider).myTickets(openOnly: ref.watch(openOnlyProvider)),
  retry: noAutoRetry,
);

final ticketProvider = FutureProvider.autoDispose.family<({TicketDetail ticket, bool stale}), int>(
  (ref, id) => ref.read(ticketRepositoryProvider).ticket(id),
  retry: noAutoRetry,
);
