import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'async_value_view.dart';
import 'state_views.dart';

/// loading / error-with-retry / data for a `(data, stale)` provider, with pull-to-refresh and the offline note.
class StaleAsyncView<T> extends StatelessWidget {
  const StaleAsyncView({super.key, required this.value, required this.builder, required this.onRefresh});

  final AsyncValue<(T, bool)> value;
  final Widget Function(T data) builder;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    return switch (value) {
      AsyncData(:final value) => Column(
        children: [
          if (value.$2) const StaleNote(),
          Expanded(
            child: RefreshIndicator(onRefresh: onRefresh, child: builder(value.$1)),
          ),
        ],
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: onRefresh),
      _ => const LoadingList(),
    };
  }
}
