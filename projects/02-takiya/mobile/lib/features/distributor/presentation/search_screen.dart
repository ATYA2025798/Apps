import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/distributor_repository.dart';
import 'scan_result_card.dart';
import 'session.dart';

/// Manual search by name or card number (lost card, broken camera). Same local rules as the scanner.
class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  final _q = TextEditingController();
  List<Household> _results = const [];

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  Future<void> _search(String q) async {
    final r = await ref.read(distributorRepositoryProvider).search(q);
    if (mounted) setState(() => _results = r);
  }

  Future<void> _serve(Household h) async {
    final t = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t.confirmClaim(h.headName)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
          FilledButton(key: const Key('confirmServe'), onPressed: () => Navigator.pop(c, true), child: Text(t.confirm)),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    final outcome = await ref.read(distributorRepositoryProvider).claimHousehold(h);
    if (outcome is ScanAccepted) ref.read(sessionProvider.notifier).add(outcome.portions);
    if (!mounted) return;
    await showDialog<void>(
      context: context,
      builder: (c) => Dialog(
        backgroundColor: Colors.transparent,
        child: GestureDetector(
          onTap: () => Navigator.pop(c),
          child: ScanResultCard(outcome: outcome),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.manualSearch)),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: TextField(
              key: const Key('searchField'),
              controller: _q,
              autofocus: true,
              onChanged: _search,
              decoration: InputDecoration(hintText: t.searchHint, prefixIcon: const Icon(Icons.search_rounded)),
            ),
          ),
          Expanded(
            child: _q.text.trim().isNotEmpty && _results.isEmpty
                ? EmptyView(icon: Icons.person_search_rounded, message: t.searchEmpty)
                : ListView.separated(
                    itemCount: _results.length,
                    separatorBuilder: (_, _) => const Divider(height: 1),
                    itemBuilder: (_, i) {
                      final h = _results[i];
                      final suspended = h.status != 'active';
                      return ListTile(
                        minTileHeight: 64,
                        leading: CircleAvatar(
                          backgroundColor: suspended ? AppTokens.danger : AppTokens.primary,
                          foregroundColor: Colors.white,
                          child: Text('${h.membersCount}'),
                        ),
                        title: Text(h.headName),
                        subtitle: Text('${t.cardNo(h.cardNumber)} · ${t.membersCount(h.membersCount)}'),
                        trailing: const Icon(Icons.chevron_left_rounded),
                        onTap: () => _serve(h),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}
