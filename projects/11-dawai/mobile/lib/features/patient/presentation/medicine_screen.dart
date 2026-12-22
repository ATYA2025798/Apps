import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/chips.dart';
import '../../../core/widgets/state_views.dart';
import '../data/patient_models.dart';
import 'alerts_screen.dart';

typedef _Avail = ({MedicineHit medicine, List<PharmacyHit> pharmacies, bool located, List<MedicineHit> alternatives});

final medicineAvailabilityProvider = FutureProvider.autoDispose.family<_Avail, int>((ref, id) async {
  final repo = ref.read(patientRepositoryProvider);
  final pos = await ref.read(locationProvider).current();
  final (m, list) = await repo.availability(id, lat: pos?.$1, lng: pos?.$2, radiusKm: pos == null ? null : 15);
  final alts = await repo.alternatives(id);
  return (medicine: m, pharmacies: list, located: pos != null, alternatives: alts);
});

/// Pharmacies that have the medicine (nearest first), an indicator only, call / map buttons, alternatives,
/// and "notify me when available".
class MedicineScreen extends ConsumerWidget {
  const MedicineScreen({super.key, required this.id});

  final int id;

  Future<void> _alert(BuildContext context, WidgetRef ref, MedicineHit m, {bool byIngredient = false}) async {
    final t = AppLocalizations.of(context);
    if (ref.read(currentUserProvider) == null) {
      final go = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          content: Text(t.loginForAlerts),
          actions: [
            TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
            FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(t.login)),
          ],
        ),
      );
      if (go == true) await ref.read(authProvider.notifier).leaveGuest();
      return;
    }
    try {
      final pos = await ref.read(locationProvider).current();
      await ref
          .read(patientRepositoryProvider)
          .createAlert(
            medicineId: byIngredient ? null : m.id,
            ingredientId: byIngredient ? m.ingredientId : null,
            lat: pos?.$1,
            lng: pos?.$2,
          );
      ref.invalidate(alertsProvider);
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.alertCreated)));
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final lang = Localizations.localeOf(context).languageCode;
    final data = ref.watch(medicineAvailabilityProvider(id));
    return Scaffold(
      appBar: data.value == null ? AppBar(title: Text(t.whereToFind)) : null,
      body: switch (data) {
        AsyncValue(:final value?) => RefreshIndicator(
          onRefresh: () => ref.refresh(medicineAvailabilityProvider(id).future),
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              Stage(
                title: dose(value.medicine.title(lang)),
                note: joinFacts('، ', [
                  value.medicine.ingredientName(lang),
                  value.medicine.formLabel,
                  if (value.medicine.prescriptionOnly) t.prescriptionOnly,
                ]),
                back: true,
                footer: StageFigure('${value.pharmacies.length}', t.pharmaciesHaving),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (value.pharmacies.isEmpty)
                      _NotFound(
                        onAlert: (byIngredient) => _alert(context, ref, value.medicine, byIngredient: byIngredient),
                        anyBrand: value.medicine.ingredientId != null,
                      ),
                    if (value.pharmacies.isNotEmpty) Sheet(children: [for (final p in value.pharmacies) _PharmacyRow(p)]),
                    const SizedBox(height: 10),
                    Text(t.privacyNote, style: UiType.label.copyWith(color: context.ui.mute)),
                    if (!value.located && value.pharmacies.isNotEmpty)
                      Text(t.locationOff, style: UiType.label.copyWith(color: context.ui.mute)),
                    if (value.alternatives.isNotEmpty) ...[
                      const SizedBox(height: 20),
                      Sheet(
                        title: t.alternatives,
                        children: [
                          for (final a in value.alternatives)
                            SheetRow(
                              key: Key('alt-${a.id}'),
                              onTap: () => context.push('/p/search/medicine/${a.id}'),
                              title: dose(a.title(lang)),
                              facts: joinFacts('، ', [a.formLabel, if (a.sameForm == false) t.otherForm]),
                              below: StateWord(
                                (a.pharmaciesCount ?? 0) > 0 ? t.inPharmacies(a.pharmaciesCount!) : t.notAvailable,
                                (a.pharmaciesCount ?? 0) > 0 ? context.ui.good : context.ui.line,
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Text(t.alternativesHint, style: UiType.label.copyWith(color: context.ui.mute)),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(medicineAvailabilityProvider(id))),
        _ => const LoadingList(),
      },
    );
  }
}

class _NotFound extends StatelessWidget {
  const _NotFound({required this.onAlert, required this.anyBrand});

  final void Function(bool byIngredient) onAlert;
  final bool anyBrand;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Sheet(
      children: [
        Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(t.notAvailableNearby, style: TextStyle(fontSize: 16, height: 1.6, color: context.ui.ink)),
              const SizedBox(height: 14),
              FilledButton(key: const Key('notifyMe'), onPressed: () => onAlert(false), child: Text(t.notifyMe)),
              if (anyBrand) TextButton(onPressed: () => onAlert(true), child: Text(t.notifyAnyBrand)),
            ],
          ),
        ),
      ],
    );
  }
}

class _PharmacyRow extends StatelessWidget {
  const _PharmacyRow(this.p);

  final PharmacyHit p;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return SheetRow(
      title: p.name,
      facts: joinFacts('، ', [
        if (p.distanceKm != null) t.km(p.distanceKm!.toStringAsFixed(1)),
        p.district,
        p.address,
        p.workingHours,
        if (p.nightShift) t.nightShift,
      ]),
      below: AvailabilityWord(p.availability),
      trailing: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (p.lat != null && p.lng != null)
            IconButton(
              tooltip: t.map,
              onPressed: () => launchUrl(Uri.parse('geo:${p.lat},${p.lng}?q=${p.lat},${p.lng}(${Uri.encodeComponent(p.name)})')),
              icon: Icon(Icons.directions_rounded, color: c.link),
            ),
          if (p.phone != null)
            IconButton(
              tooltip: t.call,
              onPressed: () => launchUrl(Uri(scheme: 'tel', path: p.phone)),
              icon: Icon(Icons.call_rounded, color: c.link),
            ),
        ],
      ),
    );
  }
}
