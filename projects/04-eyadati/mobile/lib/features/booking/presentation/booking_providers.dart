import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../data/models.dart';

final clinicsProvider = FutureProvider.autoDispose<(List<Clinic>, bool)>(
  (ref) => ref.read(bookingRepositoryProvider).clinics(),
  retry: noAutoRetry,
);

final doctorsProvider = FutureProvider.autoDispose.family<List<Doctor>, int>(
  (ref, clinicId) => ref.read(bookingRepositoryProvider).doctors(clinicId),
  retry: noAutoRetry,
);

final slotsProvider = FutureProvider.autoDispose.family<List<Slot>, (int, String)>(
  (ref, k) => ref.read(bookingRepositoryProvider).slots(k.$1, k.$2),
  retry: noAutoRetry,
);

final appointmentsProvider = FutureProvider.autoDispose.family<(List<Appointment>, bool), String>(
  (ref, scope) => ref.read(bookingRepositoryProvider).myAppointments(scope: scope),
  retry: noAutoRetry,
);
