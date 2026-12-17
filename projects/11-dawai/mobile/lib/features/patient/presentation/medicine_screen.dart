import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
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
      await ref.read(patientRepositoryProvider).createAlert(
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
      appBar: AppBar(title: Text(data.value?.medicine.title(lang) ?? t.whereToFind)),
      body: switch (data) {
        AsyncValue(:final value?) => RefreshIndicator(
          onRefresh: () => ref.refresh(medicineAvailabilityProvider(id).future),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text('${value.medicine.ingredientName(lang) ?? ''} · ${value.medicine.strength} · ${value.medicine.formLabel}', style: const TextStyle(color: AppTokens.muted)),
              if (value.medicine.prescriptionOnly) Text('℞ ${t.prescriptionOnly}', style: const TextStyle(color: AppTokens.warning)),
              const SizedBox(height: 8),
              Text(t.privacyNote, style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
              const SizedBox(height: 12),
              if (value.pharmacies.isEmpty)
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      children: [
                        const Icon(Icons.remove_shopping_cart_rounded, size: 40, color: AppTokens.availabilityNone),
                        const SizedBox(height: 8),
                        Text(t.notAvailableNearby, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        FilledButton.icon(key: const Key('notifyMe'), onPressed: () => _alert(context, ref, value.medicine), icon: const Icon(Icons.notifications_active_rounded), label: Text(t.notifyMe)),
                        if (value.medicine.ingredientId != null)
                          TextButton(onPressed: () => _alert(context, ref, value.medicine, byIngredient: true), child: Text(t.notifyAnyBrand)),
                      ],
                    ),
                  ),
                ),
              for (final p in value.pharmacies)
                Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(child: Text(p.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16))),
                            AvailabilityChip(p.availability),
                          ],
                        ),
                        Text([p.district, p.address].whereType<String>().join(' · ')),
                        Wrap(
                          spacing: 8,
                          children: [
                            if (p.distanceKm != null) Text(t.km(p.distanceKm!.toStringAsFixed(1)), style: const TextStyle(fontWeight: FontWeight.w600)),
                            if (p.workingHours != null) Text(p.workingHours!, style: const TextStyle(color: AppTokens.muted)),
                            if (p.nightShift) Text('🌙 ${t.nightShift}', style: const TextStyle(color: AppTokens.info)),
                          ],
                        ),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            if (p.phone != null)
                              TextButton.icon(onPressed: () => launchUrl(Uri(scheme: 'tel', path: p.phone)), icon: const Icon(Icons.call_rounded), label: Text(t.call)),
                            if (p.lat != null && p.lng != null)
                              TextButton.icon(
                                onPressed: () => launchUrl(Uri.parse('geo:${p.lat},${p.lng}?q=${p.lat},${p.lng}(${Uri.encodeComponent(p.name)})')),
                                icon: const Icon(Icons.map_rounded),
                                label: Text(t.map),
                              ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              if (!value.located && value.pharmacies.isNotEmpty) Text(t.locationOff, style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
              if (value.alternatives.isNotEmpty) ...[
                const SizedBox(height: 16),
                Text(t.alternatives, style: Theme.of(context).textTheme.titleMedium),
                Text(t.alternativesHint, style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
                const SizedBox(height: 8),
                for (final a in value.alternatives)
                  Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      key: Key('alt-${a.id}'),
                      onTap: () => context.push('/p/search/medicine/${a.id}'),
                      title: Text(a.title(lang)),
                      subtitle: Text(a.sameForm == false ? '${a.formLabel} · ${t.otherForm}' : a.formLabel),
                      trailing: Text((a.pharmaciesCount ?? 0) > 0 ? t.inPharmacies(a.pharmaciesCount!) : t.notAvailable),
                    ),
                  ),
              ],
            ],
          ),
        ),
        AsyncValue(:final error?) => ErrorView(error: error, onRetry: () => ref.invalidate(medicineAvailabilityProvider(id))),
        _ => const LoadingList(),
      },
    );
  }
}
