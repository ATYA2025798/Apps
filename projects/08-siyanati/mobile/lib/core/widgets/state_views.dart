import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../network/api_exception.dart';
import '../theme/app_theme.dart';
import 'surfaces.dart';
import '../theme/app_tokens.dart';

/// Quiet rows in one sheet: the shape of the list that is coming, cheaper than spinners on slow devices.
class LoadingList extends StatelessWidget {
  const LoadingList({super.key, this.count = 4});

  final int count;

  @override
  Widget build(BuildContext context) {
    Widget bar(double w) => Align(
      alignment: AlignmentDirectional.centerStart,
      child: Container(width: w, height: 12, color: context.ui.lineSoft),
    );
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Sheet(
          children: [
            for (var i = 0; i < count; i++)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 18, 16, 18),
                child: Column(children: [bar(150), const SizedBox(height: 10), bar(220)]),
              ),
          ],
        ),
      ],
    );
  }
}

class EmptyView extends StatelessWidget {
  const EmptyView({super.key, required this.icon, required this.message, this.action});

  final IconData icon;
  final String message;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 36, color: context.ui.mute),
          const SizedBox(height: 12),
          Text(
            message,
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 16, height: 1.6, color: context.ui.text),
          ),
          if (action != null) ...[const SizedBox(height: 16), action!],
        ],
      ),
    ),
  );
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, required this.onRetry});

  final Object error;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return EmptyView(
      icon: Icons.cloud_off_rounded,
      message: errorMessage(t, error),
      action: FilledButton.icon(onPressed: onRetry, icon: const Icon(Icons.refresh_rounded), label: Text(t.retry)),
    );
  }
}

String errorMessage(AppLocalizations t, Object error) {
  if (error is ApiException) {
    return switch (error.kind) {
      ApiErrorKind.network => t.errorNetwork,
      ApiErrorKind.unauthorized => t.errorUnauthorized,
      ApiErrorKind.forbidden => t.errorForbidden,
      ApiErrorKind.validation => error.fieldErrors.values.expand((e) => e).firstOrNull ?? error.message ?? t.errorGeneric,
      _ => error.message ?? t.errorGeneric,
    };
  }
  return t.errorGeneric;
}

/// Shows loading / error / data for an AsyncValue-like triple.
class AsyncBody<T> extends StatelessWidget {
  const AsyncBody({super.key, required this.value, required this.data, required this.onRetry});

  final ({bool loading, Object? error, T? data}) value;
  final Widget Function(T data) data;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    if (value.error != null && value.data == null) return ErrorView(error: value.error!, onRetry: onRetry);
    if (value.data == null) return const LoadingList();
    return data(value.data as T);
  }
}

/// Red inline message (login errors, refused actions).
class ErrorBox extends StatelessWidget {
  const ErrorBox(this.message, {super.key});

  final String message;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 16),
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: AppTokens.danger.withValues(alpha: .1), borderRadius: BorderRadius.circular(AppTokens.radiusMD)),
    child: Row(
      children: [
        const Icon(Icons.error_outline_rounded, color: AppTokens.danger),
        const SizedBox(width: 8),
        Expanded(
          child: Text(message, style: const TextStyle(color: AppTokens.danger)),
        ),
      ],
    ),
  );
}

/// Offline strip shown on top of lists when the device has no connection.
class OfflineBanner extends StatelessWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    color: AppTokens.warning,
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
    child: Text(
      AppLocalizations.of(context).offlineBanner,
      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w500),
    ),
  );
}
