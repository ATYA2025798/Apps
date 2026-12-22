import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/pack_scene.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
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
    final idle = ref.watch(patientQueryProvider).trim().length < 2;
    return Scaffold(
      body: LayoutBuilder(
        builder: (context, box) => Column(
          children: [
            Stage(
              title: t.whereToFind,
              note: idle ? t.searchIntro : null,
              scene: idle && box.maxHeight > 560 ? const PackScene.strip() : null,
              sceneHeight: 210,
            ),
            const OfflineBanner(),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 12),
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
                    style: IconButton.styleFrom(
                      minimumSize: const Size(56, 56),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(AppTheme.control)),
                    ),
                    onPressed: _scan,
                    icon: const Icon(Icons.qr_code_scanner_rounded),
                  ),
                ],
              ),
            ),
            Expanded(
              child: switch (res) {
                AsyncData(value: null) => const SizedBox.shrink(),
                AsyncValue(:final value?) when value.isEmpty => EmptyView(icon: Icons.search_off_rounded, message: t.noResults),
                AsyncValue(:final value?) => ListView(
                  padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                  children: [
                    Sheet(
                      children: [
                        for (final m in value)
                          SheetRow(
                            key: Key('hit-${m.id}'),
                            onTap: () => context.push('/p/search/medicine/${m.id}'),
                            title: dose(m.title(lang)),
                            facts: joinFacts('، ', [m.ingredientName(lang), m.formLabel]),
                            below: StateWord(
                              (m.pharmaciesCount ?? 0) > 0 ? t.inPharmacies(m.pharmaciesCount!) : t.notAvailable,
                              (m.pharmaciesCount ?? 0) > 0 ? context.ui.good : context.ui.line,
                            ),
                          ),
                      ],
                    ),
                  ],
                ),
                AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(searchResultsProvider)),
                _ => const LoadingList(),
              },
            ),
          ],
        ),
      ),
    );
  }
}
