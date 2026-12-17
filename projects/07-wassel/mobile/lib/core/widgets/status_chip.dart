import 'package:material_ui/material_ui.dart';

import '../../features/orders/data/driver_order.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_tokens.dart';

String statusLabel(AppLocalizations t, OrderStatus s) => switch (s) {
  OrderStatus.newOrder => t.statusNew,
  OrderStatus.assigned => t.statusAssigned,
  OrderStatus.pickedUp => t.statusPickedUp,
  OrderStatus.onTheWay => t.statusOnTheWay,
  OrderStatus.delivered => t.statusDelivered,
  OrderStatus.failed => t.statusFailed,
  OrderStatus.returned => t.statusReturned,
};

Color statusColor(OrderStatus s) => switch (s) {
  OrderStatus.newOrder => AppTokens.statusNew,
  OrderStatus.assigned => AppTokens.statusAssigned,
  OrderStatus.pickedUp => AppTokens.statusPickedUp,
  OrderStatus.onTheWay => AppTokens.statusOnTheWay,
  OrderStatus.delivered => AppTokens.statusDelivered,
  OrderStatus.failed => AppTokens.statusFailed,
  OrderStatus.returned => AppTokens.statusReturned,
};

IconData statusIcon(OrderStatus s) => switch (s) {
  OrderStatus.newOrder => Icons.inbox_rounded,
  OrderStatus.assigned => Icons.assignment_ind_rounded,
  OrderStatus.pickedUp => Icons.inventory_2_rounded,
  OrderStatus.onTheWay => Icons.two_wheeler_rounded,
  OrderStatus.delivered => Icons.check_circle_rounded,
  OrderStatus.failed => Icons.report_rounded,
  OrderStatus.returned => Icons.undo_rounded,
};

String reasonLabel(AppLocalizations t, String r) => switch (r) {
  'no_answer' => t.reason_no_answer,
  'wrong_address' => t.reason_wrong_address,
  'refused' => t.reason_refused,
  'postponed' => t.reason_postponed,
  'not_enough_cash' => t.reason_not_enough_cash,
  _ => t.reason_other,
};

/// Cairo's glyph box is 1.874 × the font size (ascender 1303 + descender 571 per 1000 units). The chip sets its
/// own line height above that instead of inheriting the body text's 1.6, so Arabic labels sit fully inside the pill.
const double statusChipLineHeight = 1.9;

/// Status is always colour + icon + label (never colour alone; never the yellow primary).
class StatusChip extends StatelessWidget {
  const StatusChip(this.status, {super.key, this.pending = false});

  final OrderStatus status;
  final bool pending;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = statusColor(status);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
      decoration: BoxDecoration(color: c, borderRadius: BorderRadius.circular(999)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(pending ? Icons.cloud_upload_rounded : statusIcon(status), size: 15, color: Colors.white),
          const SizedBox(width: 4),
          Flexible(
            child: Text(
              statusLabel(t, status),
              key: const Key('statusChipLabel'),
              maxLines: 1,
              softWrap: false,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 12,
                fontWeight: FontWeight.w700,
                height: statusChipLineHeight,
                leadingDistribution: TextLeadingDistribution.even,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
