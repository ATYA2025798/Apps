import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/labels.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/access_rules.dart';
import '../data/reception_repository.dart';
import 'scan_result_card.dart';

/// Manual check-in (no card / camera broken): search the local member mirror, tap "تسجيل دخول".
/// The same door rule runs, so a denied member gets the same red verdict as with a scan.
class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  final _q = TextEditingController();
  List<Member> _results = const [];

  @override
  void dispose() {
    _q.dispose();
    super.dispose();
  }

  Future<void> _search(String v) async {
    final r = v.trim().length < 2 ? <Member>[] : await ref.read(dbProvider).searchMembers(v);
    if (mounted) setState(() => _results = r);
  }

  Future<void> _checkIn(Member m) async {
    final outcome = await ref.read(receptionRepositoryProvider).checkInMember(m.id);
    unawaited(ref.read(pushNowProvider)());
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
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search_rounded), hintText: t.searchHint),
            ),
          ),
          Expanded(
            child: _results.isEmpty
                ? (_q.text.trim().length >= 2
                      ? EmptyView(icon: Icons.person_search_rounded, message: t.noResults)
                      : const SizedBox.shrink())
                : ColoredBox(
                    color: context.ui.card,
                    child: ListView.separated(
                      itemCount: _results.length,
                      padding: const EdgeInsets.only(bottom: 24),
                      separatorBuilder: (_, _) => const Divider(height: 1),
                      itemBuilder: (_, i) {
                        final m = _results[i];
                        final subs = ReceptionRepository.subscriptionsOf(m)..sort((a, b) => b.endDate.compareTo(a.endDate));
                        final last = subs.where((s) => s.status != 'cancelled').firstOrNull;
                        // The mirror may still say "active" for a subscription that ended since the last sync.
                        final status = last == null ? null : (last.endDate.compareTo(ymd(DateTime.now())) < 0 ? 'expired' : last.status);
                        return SheetRow(
                          title: m.name,
                          facts: joinFacts('، ', [t.membershipNo(ltr(m.membershipNo)), ltr(m.phone)]),
                          below: status == null ? null : StateWord(subStatusLabel(t, status), subStatusColor(context, status)),
                          trailing: FilledButton(
                            key: Key('checkin-${m.id}'),
                            style: FilledButton.styleFrom(minimumSize: const Size(64, 48)),
                            onPressed: () => _checkIn(m),
                            child: Text(t.checkIn),
                          ),
                        );
                      },
                    ),
                  ),
          ),
        ],
      ),
    );
  }
}
