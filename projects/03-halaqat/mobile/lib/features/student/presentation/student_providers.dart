import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/cached_api.dart';
import '../../../core/providers.dart';

final studentProfileProvider = FutureProvider.autoDispose.family<CachedResult, int>(retry: noAutoRetry, (ref, id) {
  ref.watch(dataVersionProvider);
  return ref.read(studentRepositoryProvider).profile(id);
});

final studentMapProvider = FutureProvider.autoDispose.family<CachedResult, int>(retry: noAutoRetry, (ref, id) {
  ref.watch(dataVersionProvider);
  return ref.read(studentRepositoryProvider).mushafMap(id);
});

final studentWirdProvider = FutureProvider.autoDispose.family<CachedResult, int>(retry: noAutoRetry, (ref, id) {
  ref.watch(dataVersionProvider);
  return ref.read(studentRepositoryProvider).reviewToday(id);
});

final studentRecitationsProvider = FutureProvider.autoDispose.family<CachedResult, int>(retry: noAutoRetry, (ref, id) {
  ref.watch(dataVersionProvider);
  return ref.read(studentRepositoryProvider).recitations(id);
});

final studentAttendanceProvider = FutureProvider.autoDispose.family<CachedResult, int>(retry: noAutoRetry, (ref, id) {
  ref.watch(dataVersionProvider);
  return ref.read(studentRepositoryProvider).attendance(id);
});
