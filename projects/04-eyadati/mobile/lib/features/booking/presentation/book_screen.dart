import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../data/models.dart';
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
                  decoration: InputDecoration(labelText: t.chooseClinic, prefixIcon: const Icon(Icons.local_hospital_rounded)),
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
              ListTile(
                leading: const Icon(Icons.local_hospital_rounded),
                title: Text(list.first.name),
                subtitle: list.first.address == null ? null : Text(list.first.address!),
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
        child: ListView.separated(
          padding: const EdgeInsets.all(16),
          itemCount: list.length,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (_, i) => _DoctorCard(doctor: list[i]),
        ),
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(doctorsProvider(clinicId))),
      _ => const LoadingList(),
    };
  }
}

class _DoctorCard extends StatelessWidget {
  const _DoctorCard({required this.doctor});

  final Doctor doctor;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Card(
      child: ListTile(
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        leading: CircleAvatar(child: Text(doctor.name.replaceFirst('د. ', '').characters.first)),
        title: Text(doctor.name, style: const TextStyle(fontWeight: FontWeight.w600)),
        subtitle: Text(
          [doctor.specialty, t.fee(doctor.feeLabel), if (doctor.room != null) t.room(doctor.room!)].whereType<String>().join(' · '),
        ),
        trailing: const Icon(Icons.chevron_left_rounded),
        onTap: () => context.go('/patient/book/doctor/${doctor.id}', extra: doctor),
      ),
    );
  }
}
