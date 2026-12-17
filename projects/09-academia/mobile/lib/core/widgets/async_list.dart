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

/// A colored pill with a label (status is never shown by color alone).
class StatusChip extends StatelessWidget {
  const StatusChip({super.key, required this.label, required this.color, this.icon});

  final String label;
  final Color color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
    decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(999)),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (icon != null) ...[Icon(icon, size: 14, color: color), const SizedBox(width: 4)],
        Text(label, style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600)),
      ],
    ),
  );
}
