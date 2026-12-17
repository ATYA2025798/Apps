import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../network/cached_api.dart';
import 'state_views.dart';

/// loading / error-with-retry / data for a cached API call, with a small "offline copy" note when stale.
class CachedView extends StatelessWidget {
  const CachedView({super.key, required this.value, required this.builder, required this.onRetry, this.loading});

  final AsyncValue<CachedResult> value;
  final Widget Function(Json data) builder;
  final VoidCallback onRetry;
  final Widget? loading;

  @override
  Widget build(BuildContext context) {
    return switch (value) {
      AsyncData(:final value) => Column(
        children: [
          if (value.stale) const StaleNote(),
          Expanded(child: builder(value.data)),
        ],
      ),
      AsyncError(:final error) => ErrorView(error: error, onRetry: onRetry),
      _ => loading ?? const LoadingList(),
    };
  }
}

class StaleNote extends StatelessWidget {
  const StaleNote({super.key});

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    color: Theme.of(context).colorScheme.secondary.withValues(alpha: .15),
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
    child: Text(AppLocalizations.of(context).staleData, style: Theme.of(context).textTheme.labelLarge),
  );
}
