import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/scanner_screen.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/sync_widgets.dart';
import '../data/patient_models.dart';

final patientQueryProvider = NotifierProvider<_Q, String>(_Q.new);

class _Q extends Notifier<String> {
  @override
  String build() => '';

  void set(String v) => state = v;
}

final searchResultsProvider = FutureProvider.autoDispose<List<MedicineHit>?>((ref) async {
  final q = ref.watch(patientQueryProvider).trim();
  if (q.length < 2) return null;
  return ref.read(patientRepositoryProvider).search(q);
});

/// "وين ألاقيه؟" — search by name, active ingredient or the box barcode.
class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  final _c = TextEditingController();
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    _c.text = ref.read(patientQueryProvider);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _c.dispose();
    super.dispose();
  }

  void _changed(String v) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () => ref.read(patientQueryProvider.notifier).set(v));
  }

  Future<void> _scan() async {
    final code = await scanBarcode(context);
    if (code == null) return;
    _c.text = code;
    ref.read(patientQueryProvider.notifier).set(code);
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final lang = Localizations.localeOf(context).languageCode;
    final res = ref.watch(searchResultsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.whereToFind)),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    key: const Key('patientSearch'),
                    controller: _c,
                    onChanged: _changed,
                    onSubmitted: ref.read(patientQueryProvider.notifier).set,
                    textInputAction: TextInputAction.search,
                    decoration: InputDecoration(hintText: t.searchMedicineHint, prefixIcon: const Icon(Icons.search_rounded)),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  tooltip: t.scanBarcode,
                  style: IconButton.styleFrom(minimumSize: const Size(56, 56)),
                  onPressed: _scan,
                  icon: const Icon(Icons.qr_code_scanner_rounded),
                ),
              ],
            ),
          ),
          Expanded(
            child: switch (res) {
              AsyncData(value: null) => EmptyView(icon: Icons.location_searching_rounded, message: t.searchIntro),
              AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.search_off_rounded, message: t.noResults),
              AsyncValue(:final value?) => ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: value.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (context, i) {
                  final m = value[i];
                  final n = m.pharmaciesCount ?? 0;
                  return Card(
                    child: ListTile(
                      key: Key('hit-${m.id}'),
                      onTap: () => context.push('/p/search/medicine/${m.id}'),
                      title: Text(m.title(lang), style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('${m.ingredientName(lang) ?? ''} · ${m.formLabel}'),
                      trailing: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Icon(n > 0 ? Icons.storefront_rounded : Icons.remove_shopping_cart_rounded, color: n > 0 ? AppTokens.success : AppTokens.availabilityNone),
                          Text(n > 0 ? t.inPharmacies(n) : t.notAvailable, style: TextStyle(fontSize: 12, color: n > 0 ? AppTokens.success : AppTokens.availabilityNone)),
                        ],
                      ),
                    ),
                  );
                },
              ),
              AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(searchResultsProvider)),
              _ => const LoadingList(),
            },
          ),
        ],
      ),
    );
  }
}
