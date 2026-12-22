import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../../core/l10n/app_localizations.dart';
import '../../core/providers.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/state_views.dart';
import '../tickets/data/models.dart';

/// Spec §6 "مسح QR التذكرة لفتحها مباشرة": the receipt QR holds the tracking URL; its token opens the ticket.
class ScanScreen extends ConsumerStatefulWidget {
  const ScanScreen({super.key, this.scannerBuilder});

  /// Replaced in widget tests (no camera there).
  final Widget Function(void Function(String raw) onCode)? scannerBuilder;

  @override
  ConsumerState<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends ConsumerState<ScanScreen> {
  bool _handling = false;
  String? _error;

  Future<void> onCode(String raw) async {
    if (_handling) return;
    final t = AppLocalizations.of(context);
    final token = extractTrackingToken(raw);
    if (token == null) {
      setState(() => _error = t.notATicketQr);
      return;
    }
    setState(() {
      _handling = true;
      _error = null;
    });
    try {
      final ticket = await ref.read(ticketRepositoryProvider).byToken(token);
      if (mounted) context.pushReplacement('/tickets/${ticket.summary.id}');
    } catch (e) {
      if (mounted) setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _handling = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.scanQr)),
      body: Column(
        children: [
          Expanded(
            child:
                widget.scannerBuilder?.call(onCode) ??
                MobileScanner(
                  onDetect: (capture) {
                    final raw = capture.barcodes.map((b) => b.rawValue).whereType<String>().firstOrNull;
                    if (raw != null) onCode(raw);
                  },
                  errorBuilder: (context, error) => EmptyView(icon: Icons.no_photography_rounded, message: t.cameraUnavailable),
                ),
          ),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
            color: UiColors.night,
            child: _handling
                ? const Center(child: CircularProgressIndicator(color: Colors.white))
                : Text(
                    _error ?? t.scanHint,
                    key: const Key('scanMessage'),
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 16, height: 1.6, color: _error != null ? const Color(0xFFFFB4AC) : Colors.white),
                  ),
          ),
        ],
      ),
    );
  }
}
