import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';

final accountProvider = FutureProvider<Map<String, dynamic>>((ref) => ref.read(subscriberRepositoryProvider).account());
final billsProvider = FutureProvider<List<Map<String, dynamic>>>((ref) => ref.read(subscriberRepositoryProvider).bills());
final myReadingsProvider = FutureProvider<List<Map<String, dynamic>>>((ref) => ref.read(subscriberRepositoryProvider).readings());
final scheduleProvider = FutureProvider<Map<String, dynamic>>((ref) => ref.read(subscriberRepositoryProvider).schedule());
