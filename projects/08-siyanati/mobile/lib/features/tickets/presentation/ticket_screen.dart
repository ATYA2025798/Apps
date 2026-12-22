import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/device_scene.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/async_value_view.dart';
import '../../../core/widgets/state_views.dart';
import '../data/models.dart';
import '../data/ticket_repository.dart';
import 'sheets.dart';
import 'ticket_providers.dart';
import 'widgets.dart';

/// Spec §6: ticket details, status change, before/after photos, parts, quote, lock code.
class TicketScreen extends ConsumerStatefulWidget {
  const TicketScreen({super.key, required this.id});

  final int id;

  @override
  ConsumerState<TicketScreen> createState() => _TicketScreenState();
}

class _TicketScreenState extends ConsumerState<TicketScreen> {
  bool _busy = false;
  String? _lockCode;
  int _lockLeft = 0;
  Timer? _lockTimer;

  TicketRepository get _repo => ref.read(ticketRepositoryProvider);

  @override
  void dispose() {
    _lockTimer?.cancel();
    super.dispose();
  }

  void _refresh() {
    ref.invalidate(ticketProvider(widget.id));
    ref.invalidate(myTicketsProvider);
  }

  /// Runs a write; shows the server's (Arabic) message on failure.
  Future<T?> _run<T>(Future<T> Function() fn, {String? done}) async {
    final t = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _busy = true);
    try {
      final r = await fn();
      if (done != null) messenger.showSnackBar(SnackBar(content: Text(done)));
      _refresh();
      return r;
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
      return null;
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// One snackbar: the confirmation, plus "open WhatsApp" when the server prepared a message for the customer.
  void _done(String message, String? url) {
    if (!mounted) return;
    final t = AppLocalizations.of(context);
    final messenger = ScaffoldMessenger.of(context)..hideCurrentSnackBar();
    if (url == null) {
      messenger.showSnackBar(SnackBar(content: Text(message)));
      return;
    }
    messenger.showSnackBar(
      SnackBar(
        duration: const Duration(seconds: 8),
        content: Text('$message، ${t.whatsappReady}'),
        action: SnackBarAction(
          label: t.openWhatsapp,
          onPressed: () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
        ),
      ),
    );
  }

  Future<void> _changeStatus(TicketDetail d) async {
    final t = AppLocalizations.of(context);
    final r = await showModalBottomSheet<StatusChoice>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => StatusSheet(options: d.allowedNext, type: d.summary.device.type),
    );
    if (r == null) return;
    final change = await _run(() => _repo.changeStatus(d.summary.id, r.status, note: r.note, isPublic: r.isPublic));
    if (change != null) _done(t.statusChanged, change.whatsappUrl);
  }

  Future<void> _sendQuote(TicketDetail d) async {
    final t = AppLocalizations.of(context);
    final r = await showModalBottomSheet<QuoteDraft>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => QuoteSheet(initial: d.quote?.items ?? const [], currency: d.currency),
    );
    if (r == null) return;
    final change = await _run(() => _repo.sendQuote(d.summary.id, r.items, note: r.note));
    if (change != null) _done(t.quoteSent, change.whatsappUrl);
  }

  Future<void> _addPart(TicketDetail d) async {
    final t = AppLocalizations.of(context);
    final r = await showModalBottomSheet<PartChoice>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => PartPickerSheet(model: d.summary.device.model),
    );
    if (r == null) return;
    await _run(() => _repo.addPart(d.summary.id, r.part.id, r.quantity, clientUuid: r.clientUuid), done: t.partAdded);
  }

  Future<void> _removePart(TicketDetail d, PartLine line) async {
    final t = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t.removePartConfirm(line.name)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
          FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(t.confirm)),
        ],
      ),
    );
    if (ok == true) await _run(() => _repo.removePart(d.summary.id, line.id));
  }

  Future<void> _addPhoto(TicketDetail d, String stage) async {
    final picked = await ImagePicker().pickImage(source: ImageSource.camera, maxWidth: 1600, imageQuality: 80);
    if (picked == null || !mounted) return;
    final t = AppLocalizations.of(context);
    await _run(() => _repo.uploadPhoto(d.summary.id, picked.path, stage), done: t.photoAdded);
  }

  Future<void> _revealLock(TicketDetail d) async {
    final t = AppLocalizations.of(context);
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: Text(t.revealLock),
        content: Text(t.revealLockWarning),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
          FilledButton(key: const Key('confirmReveal'), onPressed: () => Navigator.pop(c, true), child: Text(t.show)),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    final messenger = ScaffoldMessenger.of(context);
    try {
      final code = await _repo.revealLock(d.summary.id);
      _lockTimer?.cancel();
      setState(() {
        _lockCode = code;
        _lockLeft = AppConfig.lockCodeVisibleFor.inSeconds;
      });
      _lockTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
        if (!mounted) return timer.cancel();
        setState(() {
          _lockLeft--;
          if (_lockLeft <= 0) {
            _lockCode = null;
            timer.cancel();
          }
        });
      });
    } catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(ticketProvider(widget.id));
    final d = value.value?.ticket;

    return Scaffold(
      appBar: d == null ? AppBar(title: Text(t.ticket)) : null,
      bottomNavigationBar: d == null || (d.allowedNext.isEmpty && !d.canQuote)
          ? null
          : Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (_busy) const LinearProgressIndicator(minHeight: 3),
                ActionDock(
                  children: [
                    if (d.canQuote)
                      OutlinedButton(
                        key: const Key('sendQuote'),
                        onPressed: _busy ? null : () => _sendQuote(d),
                        child: Text(d.quote?.status == 'sent' ? t.reviseQuote : t.sendQuote, textAlign: TextAlign.center),
                      ),
                    if (d.allowedNext.isNotEmpty)
                      FilledButton(
                        key: const Key('changeStatus'),
                        onPressed: _busy ? null : () => _changeStatus(d),
                        child: Text(t.changeStatus, textAlign: TextAlign.center),
                      ),
                  ],
                ),
              ],
            ),
      body: switch (value) {
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () => ref.refresh(ticketProvider(widget.id).future),
          child: ListView(
            padding: EdgeInsets.zero,
            children: [
              Stage(
                back: true,
                title: value.ticket.summary.device.title,
                note: joinFacts('، ', [ltr(value.ticket.summary.number), value.ticket.summary.customerName]),
                scene: DeviceScene(
                  benchDevice(
                    value.ticket.summary,
                    screenBroken: value.ticket.intakeCheck.any((c) => c.item == 'screen' && c.result == 'damaged'),
                  ),
                ),
                sceneHeight: 210,
                footer: StepStrip(value.ticket.summary.status),
              ),
              if (value.stale) const StaleNote(),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    for (final (i, w) in _sections(context, value.ticket).indexed) ...[if (i > 0) const SizedBox(height: 14), w],
                  ],
                ),
              ),
            ],
          ),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(ticketProvider(widget.id))),
        _ => const LoadingList(count: 3),
      },
    );
  }

  Widget _tellCustomer(BuildContext context, String url) {
    final t = AppLocalizations.of(context);
    return Sheet(
      children: [
        SheetPad(
          Row(
            children: [
              Expanded(child: Text(t.whatsappReady, style: UiType.row.copyWith(fontSize: 15, color: context.ui.ink))),
              const SizedBox(width: 12),
              OutlinedButton(
                key: const Key('tellCustomer'),
                onPressed: () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
                child: Text(t.openWhatsapp),
              ),
            ],
          ),
        ),
      ],
    );
  }

  List<Widget> _sections(BuildContext context, TicketDetail d) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final s = d.summary;
    final quiet = TextStyle(fontSize: 14, height: 1.6, color: c.mute);
    return [
      Sheet(
        children: [
          SheetPad(
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(t.problem, style: UiType.label.copyWith(color: c.mute)),
                Text(
                  s.problem,
                  style: TextStyle(fontSize: 18, height: 1.6, fontWeight: FontWeight.w600, color: c.ink),
                ),
                if (d.intakeNotes != null) Text(d.intakeNotes!, style: quiet),
              ],
            ),
          ),
          if (s.dueAt != null) Fact(t.dueAt, shortDate(context, s.dueAt), ltr: true, style: s.isOverdue ? TextStyle(color: c.bad) : null),
          Fact(
            t.priority,
            s.priority.label,
            style: TextStyle(color: s.priority.value == 'normal' ? c.ink : priorityColor(context, s.priority.value)),
          ),
          Fact(t.deviceFacts, joinFacts('، ', [?s.device.typeLabel, ?s.device.color])),
          if (s.device.imei ?? s.device.serial case final id?) Fact(s.device.imei != null ? 'IMEI' : t.serial, id, ltr: true),
          if (s.underWarranty)
            SheetPad(
              Text(
                t.underWarranty,
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600, color: c.good),
              ),
            ),
        ],
      ),
      if (d.whatsappUrl case final url?) _tellCustomer(context, url),
      if (s.hasLockCode) _lock(context, d),
      if (d.quote case final q?)
        Sheet(
          title: t.quote,
          trailing: StateWord(q.statusLabel, switch (q.status) {
            'approved' => c.good,
            'rejected' => c.bad,
            _ => c.warn,
          }),
          children: [
            for (final i in q.items)
              MoneyLine(i.qty > 1 ? '${i.description} × ${i.qty}' : i.description, formatMoney(i.qty * i.unitPrice, d.currency)),
            MoneyLine(t.total, formatMoney(q.total, d.currency), total: true),
          ],
        ),
      Sheet(
        title: t.intakeCheck,
        children: [
          for (final k in d.intakeCheck)
            Fact(
              k.label,
              k.resultLabel,
              style: TextStyle(
                color: switch (k.result) {
                  'ok' => c.good,
                  'damaged' => c.bad,
                  _ => c.mute,
                },
              ),
            ),
          if (d.accessories.isNotEmpty) Fact(t.accessories, d.accessories.join('، ')),
        ],
      ),
      Sheet(
        title: t.parts,
        trailing: d.isOpen
            ? TextButton(key: const Key('addPart'), onPressed: _busy ? null : () => _addPart(d), child: Text(t.addPart))
            : null,
        children: [
          if (d.parts.isEmpty)
            SheetPad(Text(t.noParts, style: quiet))
          else ...[
            for (final p in d.parts)
              MoneyLine(
                p.quantity > 1 ? '${p.name} × ${p.quantity}' : p.name,
                formatMoney(p.total, d.currency),
                trailing: d.isOpen
                    ? IconButton(
                        tooltip: t.remove,
                        icon: Icon(Icons.close_rounded, size: 20, color: c.mute),
                        onPressed: _busy ? null : () => _removePart(d, p),
                      )
                    : null,
              ),
            MoneyLine(t.total, formatMoney(d.partsTotal, d.currency), total: true),
          ],
        ],
      ),
      Sheet(
        title: t.photos,
        children: [
          if (d.photos.isEmpty)
            SheetPad(Text(t.noPhotos, style: quiet))
          else
            SheetPad(
              GridView.count(
                crossAxisCount: 3,
                shrinkWrap: true,
                padding: EdgeInsets.zero,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 10,
                crossAxisSpacing: 10,
                childAspectRatio: .8,
                children: [for (final p in d.photos) _PhotoTile(p)],
              ),
            ),
          if (d.isOpen)
            SheetPad(
              Row(
                children: [
                  for (final (i, (key, stage, label)) in [
                    ('photoBefore', 'before', t.photoBefore),
                    ('photoAfter', 'after', t.photoAfter),
                  ].indexed) ...[
                    if (i > 0) const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        key: Key(key),
                        onPressed: _busy ? null : () => _addPhoto(d, stage),
                        icon: const Icon(Icons.photo_camera_outlined, size: 20),
                        label: Text(label),
                      ),
                    ),
                  ],
                ],
              ),
            ),
        ],
      ),
      Sheet(
        title: t.timeline,
        divided: false,
        children: [
          const SizedBox(height: 14),
          for (final (i, e) in d.events.reversed.indexed) _EventLine(e, last: i == d.events.length - 1),
        ],
      ),
    ];
  }

  Widget _lock(BuildContext context, TicketDetail d) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Sheet(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 12, 12),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(t.lockCode, style: UiType.label.copyWith(color: c.mute)),
                    if (_lockCode == null)
                      Text(d.summary.lockType?.label ?? '', style: UiType.row.copyWith(color: c.ink))
                    else ...[
                      SelectableText(
                        _lockCode!,
                        key: const Key('lockCode'),
                        textDirection: TextDirection.ltr,
                        style: UiType.figure.copyWith(color: c.ink, letterSpacing: 4),
                      ),
                      Text(t.lockHidesIn(_lockLeft), style: UiType.label.copyWith(color: c.mute)),
                    ],
                  ],
                ),
              ),
              if (_lockCode == null)
                OutlinedButton(key: const Key('revealLock'), onPressed: () => _revealLock(d), child: Text(t.show))
              else
                OutlinedButton(onPressed: () => setState(() => _lockCode = null), child: Text(t.hide)),
            ],
          ),
        ),
      ],
    );
  }
}

/// One change in the device's day: a small square on the line, cyan when it lit up again.
class _EventLine extends StatelessWidget {
  const _EventLine(this.event, {required this.last});

  final TicketEvent event;
  final bool last;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final small = UiType.label.copyWith(color: c.mute);
    final by = event.by ?? (event.actor == 'customer' ? t.customer : null);
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            width: 42,
            child: Column(
              children: [
                Container(
                  width: 10,
                  height: 10,
                  margin: const EdgeInsets.only(top: 7, bottom: 3),
                  decoration: BoxDecoration(color: stateColor(context, event.status.value), borderRadius: BorderRadius.circular(2)),
                ),
                if (!last) Expanded(child: Container(width: 2, color: c.line)),
              ],
            ),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsetsDirectional.only(end: 16, bottom: 14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(event.status.label, style: UiType.row.copyWith(fontSize: 15, color: c.ink)),
                      ),
                      Text(shortDate(context, event.at), textDirection: TextDirection.ltr, style: small),
                    ],
                  ),
                  if (by != null) Text(by, style: small),
                  if (event.note != null) Text(event.note!, style: TextStyle(fontSize: 14, height: 1.6, color: c.text)),
                  if (!event.isPublic) Text(t.internalNote, style: small.copyWith(color: c.warn)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _PhotoTile extends StatelessWidget {
  const _PhotoTile(this.photo);

  final Photo photo;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: ClipRRect(
            borderRadius: BorderRadius.circular(4),
            child: SizedBox.expand(
              child: Image.network(
                photo.url,
                fit: BoxFit.cover,
                semanticLabel: photo.stageLabel,
                errorBuilder: (_, _, _) => ColoredBox(
                  color: c.fill,
                  child: Icon(Icons.broken_image_outlined, color: c.mute),
                ),
              ),
            ),
          ),
        ),
        Text(
          photo.stageLabel,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: UiType.label.copyWith(color: c.mute),
        ),
      ],
    );
  }
}
