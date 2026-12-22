import 'package:material_ui/material_ui.dart';

import '../../features/orders/data/driver_order.dart';
import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';
import '../util/bidi.dart';

String statusLabel(AppLocalizations t, OrderStatus s) => switch (s) {
  OrderStatus.newOrder => t.statusNew,
  OrderStatus.assigned => t.statusAssigned,
  OrderStatus.pickedUp => t.statusPickedUp,
  OrderStatus.onTheWay => t.statusOnTheWay,
  OrderStatus.delivered => t.statusDelivered,
  OrderStatus.failed => t.statusFailed,
  OrderStatus.returned => t.statusReturned,
};

/// Yellow while the order is in the driver's hands; a settled colour once it is not.
Color statusColor(OrderStatus s) => switch (s) {
  OrderStatus.newOrder => const Color(0xFF5B6368),
  OrderStatus.assigned || OrderStatus.pickedUp || OrderStatus.onTheWay => UiColors.go,
  OrderStatus.delivered => const Color(0xFF177245),
  OrderStatus.failed => const Color(0xFFB3261E),
  OrderStatus.returned => const Color(0xFF7A4A2B),
};

String reasonLabel(AppLocalizations t, String r) => switch (r) {
  'no_answer' => t.reason_no_answer,
  'wrong_address' => t.reason_wrong_address,
  'refused' => t.reason_refused,
  'postponed' => t.reason_postponed,
  'not_enough_cash' => t.reason_not_enough_cash,
  _ => t.reason_other,
};

/// The button that moves an order: the only yellow button in the app.
final ButtonStyle goButton = FilledButton.styleFrom(backgroundColor: UiColors.go, foregroundColor: const Color(0xFF1D2022));

/// Cairo's glyph box is 1.874 × the font size (ascender 1303 + descender 571 per 1000 units). The chip sets its
/// own line height above that instead of inheriting the body text's, so Arabic labels sit fully inside it.
const double statusChipLineHeight = 1.9;

/// The state of an order as a word on its colour. [pending] adds a cloud: the change has not reached the server yet.
class StatusChip extends StatelessWidget {
  const StatusChip(this.status, {super.key, this.pending = false});

  final OrderStatus status;
  final bool pending;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final ink = status.isActive ? const Color(0xFF1D2022) : Colors.white;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 1),
      decoration: BoxDecoration(color: statusColor(status), borderRadius: BorderRadius.circular(3)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (pending) ...[Icon(Icons.cloud_upload_rounded, size: 15, color: ink), const SizedBox(width: 4)],
          Flexible(
            child: Text(
              statusLabel(t, status),
              key: const Key('statusChipLabel'),
              maxLines: 1,
              softWrap: false,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: ink,
                fontSize: 13,
                fontWeight: FontWeight.w600,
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

/// The order number, framed like a number plate. It is what driver, shop and dispatcher say on the phone.
class Plate extends StatelessWidget {
  const Plate(this.number, {super.key});

  final String number;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7),
      decoration: BoxDecoration(
        color: c.card,
        border: Border.all(color: c.ink, width: 1.5),
        borderRadius: BorderRadius.circular(3),
      ),
      child: Text(
        number,
        textDirection: TextDirection.ltr,
        style: TextStyle(fontSize: 13, height: 1.6, fontWeight: FontWeight.w700, fontFeatures: UiType.digits, color: c.ink),
      ),
    );
  }
}

/// An amount in shekels, always read left to right.
class Amount extends StatelessWidget {
  const Amount(this.agorot, {super.key, this.style = UiType.amount, this.color});

  final int agorot;
  final TextStyle style;
  final Color? color;

  @override
  Widget build(BuildContext context) => Text(
    money(agorot),
    textDirection: TextDirection.ltr,
    style: style.copyWith(color: color ?? context.ui.ink),
  );
}

/// Hour and minute of a server time.
String clock(String? iso) {
  final d = DateTime.tryParse(iso ?? '')?.toLocal();
  return d == null ? '' : ltr('${d.hour.toString().padLeft(2, '0')}:${d.minute.toString().padLeft(2, '0')}');
}
