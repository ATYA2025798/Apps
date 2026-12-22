import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import 'booking_providers.dart';

/// Step 1: clinic → doctor (spec §6 "اختيار العيادة/الطبيب").
class BookScreen extends ConsumerStatefulWidget {
  const BookScreen({super.key});

  @override
  ConsumerState<BookScreen> createState() => _BookScreenState();
}

class _BookScreenState extends ConsumerState<BookScreen> {
  int? _clinicId;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final clinics = ref.watch(clinicsProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.book)),
      body: switch (clinics) {
        AsyncData(value: (final list, final stale)) when list.isEmpty => Column(
          children: [
            if (stale) const StaleNote(),
            Expanded(
              child: EmptyView(icon: Icons.local_hospital_rounded, message: t.noClinics),
            ),
          ],
        ),
        AsyncData(value: (final list, final stale)) => Column(
          children: [
            if (stale) const StaleNote(),
            if (list.length > 1)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                child: DropdownButtonFormField<int>(
                  initialValue: _clinicId ?? list.first.id,
                  decoration: InputDecoration(labelText: t.chooseClinic),
                  items: [
                    for (final c in list)
                      DropdownMenuItem(
                        value: c.id,
                        child: Text(c.name, overflow: TextOverflow.ellipsis),
                      ),
                  ],
                  onChanged: (v) => setState(() => _clinicId = v),
                ),
              )
            else
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(list.first.name, style: UiType.row.copyWith(color: context.ui.ink)),
                    if (list.first.address != null)
                      Text(list.first.address!, style: UiType.label.copyWith(fontSize: 14, color: context.ui.mute)),
                  ],
                ),
              ),
            Expanded(child: _DoctorList(clinicId: _clinicId ?? list.first.id)),
          ],
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(clinicsProvider)),
        _ => const LoadingList(),
      },
    );
  }
}

class _DoctorList extends ConsumerWidget {
  const _DoctorList({required this.clinicId});

  final int clinicId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final doctors = ref.watch(doctorsProvider(clinicId));
    return switch (doctors) {
      AsyncData(value: final list) when list.isEmpty => EmptyView(icon: Icons.person_search_rounded, message: t.noDoctors),
      AsyncData(value: final list) => RefreshIndicator(
        onRefresh: () => ref.refresh(doctorsProvider(clinicId).future),
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Sheet(
              title: t.chooseDoctor,
              trailing: Text(t.fee, style: UiType.label.copyWith(color: context.ui.mute)),
              children: [
                for (final d in list)
                  SheetRow(
                    title: d.name,
                    facts: joinFacts('، ', [d.specialty, if (d.room != null) t.room(d.room!)]),
                    trailing: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(d.feeLabel, style: UiType.amount.copyWith(color: context.ui.ink)),
                        const SizedBox(width: 4),
                        Icon(Icons.chevron_right_rounded, color: context.ui.mute),
                      ],
                    ),
                    onTap: () => context.go('/patient/book/doctor/${d.id}', extra: d),
                  ),
              ],
            ),
          ],
        ),
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(doctorsProvider(clinicId))),
      _ => const LoadingList(),
    };
  }
}
