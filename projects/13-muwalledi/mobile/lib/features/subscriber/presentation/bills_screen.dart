import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/widgets/state_views.dart';
import 'bill_card.dart';
import 'providers.dart';

class BillsScreen extends ConsumerWidget {
  const BillsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final bills = ref.watch(billsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.tabBills)),
      body: RefreshIndicator(
        onRefresh: () => ref.refresh(billsProvider.future),
        child: switch (bills) {
          AsyncData(:final value) when value.isEmpty => ListView(
            children: [
              const SizedBox(height: 80),
              EmptyView(icon: Icons.receipt_long_rounded, message: t.billsEmpty),
            ],
          ),
          AsyncData(:final value) => ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: value.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (_, i) => BillCard(bill: value[i]),
          ),
          AsyncError(:final error) => ListView(
            children: [
              const SizedBox(height: 60),
              ErrorView(error: error, onRetry: () => ref.invalidate(billsProvider)),
            ],
          ),
          _ => const LoadingList(),
        },
      ),
    );
  }
}
