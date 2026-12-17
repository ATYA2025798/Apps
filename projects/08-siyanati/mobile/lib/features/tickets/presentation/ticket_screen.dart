import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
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
      messenger.showSnackBar(SnackBar(backgroundColor: AppTokens.danger, content: Text(errorMessage(t, e))));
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
        content: Text('$message — ${t.whatsappReady}'),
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
      builder: (_) => StatusSheet(options: d.allowedNext),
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
        icon: const Icon(Icons.lock_open_rounded),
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
      messenger.showSnackBar(SnackBar(backgroundColor: AppTokens.danger, content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final value = ref.watch(ticketProvider(widget.id));
    final data = value.value?.ticket;

    return Scaffold(
      appBar: AppBar(
        title: Text(data?.summary.number ?? t.ticket, textDirection: TextDirection.ltr),
        bottom: _busy ? const PreferredSize(preferredSize: Size.fromHeight(3), child: LinearProgressIndicator(minHeight: 3)) : null,
      ),
      floatingActionButton: data != null && data.allowedNext.isNotEmpty
          ? FloatingActionButton.extended(
              key: const Key('changeStatus'),
              onPressed: _busy ? null : () => _changeStatus(data),
              icon: const Icon(Icons.sync_alt_rounded),
              label: Text(t.changeStatus),
            )
          : null,
      body: switch (value) {
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () => ref.refresh(ticketProvider(widget.id).future),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 96),
            children: [
              if (value.stale) const Padding(padding: EdgeInsets.only(bottom: 8), child: StaleNote()),
              ..._sections(context, value.ticket),
            ],
          ),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(ticketProvider(widget.id))),
        _ => const LoadingList(count: 3),
      },
    );
  }

  List<Widget> _sections(BuildContext context, TicketDetail d) {
    final t = AppLocalizations.of(context);
    final s = d.summary;
    const gap = SizedBox(height: 12);
    return [
      Card(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(child: Text(s.device.title, style: Theme.of(context).textTheme.titleLarge)),
                  StatusChip(s.status),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                [s.device.typeLabel, s.device.color, s.device.imei ?? s.device.serial].whereType<String>().join(' · '),
                style: const TextStyle(color: AppTokens.muted),
              ),
              const Divider(height: 24),
              _kv(context, Icons.person_rounded, t.customer, s.customerName),
              _kv(context, Icons.flag_rounded, t.priority, s.priority.label, color: priorityColor(s.priority.value)),
              _kv(
                context,
                Icons.schedule_rounded,
                t.dueAt,
                shortDate(context, s.dueAt),
                color: s.isOverdue ? AppTokens.danger : null,
                ltr: true,
              ),
              if (s.underWarranty) _kv(context, Icons.verified_user_rounded, t.underWarranty, '✓', color: AppTokens.success),
              const SizedBox(height: 8),
              Text(t.problem, style: Theme.of(context).textTheme.labelLarge),
              Text(s.problem),
              if (d.intakeNotes != null) ...[
                const SizedBox(height: 6),
                Text(d.intakeNotes!, style: const TextStyle(color: AppTokens.muted)),
              ],
            ],
          ),
        ),
      ),
      gap,
      if (s.hasLockCode) ...[_lockCard(context, d), gap],
      if (d.canQuote) ...[
        FilledButton.tonalIcon(
          key: const Key('sendQuote'),
          onPressed: _busy ? null : () => _sendQuote(d),
          icon: const Icon(Icons.request_quote_rounded),
          label: Text(d.quote?.status == 'sent' ? t.reviseQuote : t.sendQuote),
        ),
        gap,
      ],
      if (d.quote != null) ...[_quoteCard(context, d), gap],
      SectionCard(
        title: t.intakeCheck,
        icon: Icons.fact_check_rounded,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final c in d.intakeCheck)
                  Chip(
                    avatar: Icon(
                      switch (c.result) {
                        'ok' => Icons.check_circle_rounded,
                        'damaged' => Icons.cancel_rounded,
                        _ => Icons.help_rounded,
                      },
                      size: 18,
                      color: switch (c.result) {
                        'ok' => AppTokens.success,
                        'damaged' => AppTokens.danger,
                        _ => AppTokens.muted,
                      },
                    ),
                    label: Text('${c.label}: ${c.resultLabel}'),
                  ),
              ],
            ),
            if (d.accessories.isNotEmpty) ...[const SizedBox(height: 8), Text('${t.accessories}: ${d.accessories.join('، ')}')],
          ],
        ),
      ),
      gap,
      SectionCard(
        title: t.parts,
        icon: Icons.memory_rounded,
        trailing: d.isOpen
            ? TextButton.icon(
                key: const Key('addPart'),
                onPressed: _busy ? null : () => _addPart(d),
                icon: const Icon(Icons.add_rounded),
                label: Text(t.add),
              )
            : null,
        child: d.parts.isEmpty
            ? Text(t.noParts, style: const TextStyle(color: AppTokens.muted))
            : Column(
                children: [
                  for (final p in d.parts)
                    ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text(p.name),
                      subtitle: Text('${p.quantity} × ${formatMoney(p.unitPrice, d.currency)}'),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(formatMoney(p.total, d.currency), style: const TextStyle(fontWeight: FontWeight.w600)),
                          if (d.isOpen)
                            IconButton(
                              tooltip: t.remove,
                              icon: const Icon(Icons.delete_outline_rounded),
                              onPressed: _busy ? null : () => _removePart(d, p),
                            ),
                        ],
                      ),
                    ),
                  const Divider(),
                  Row(
                    children: [
                      Text(t.total),
                      const Spacer(),
                      Text(formatMoney(d.partsTotal, d.currency), style: const TextStyle(fontWeight: FontWeight.w700)),
                    ],
                  ),
                ],
              ),
      ),
      gap,
      SectionCard(
        title: t.photos,
        icon: Icons.photo_camera_rounded,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (d.photos.isEmpty)
              Text(t.noPhotos, style: const TextStyle(color: AppTokens.muted))
            else
              GridView.count(
                crossAxisCount: 3,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 8,
                crossAxisSpacing: 8,
                children: [for (final p in d.photos) _PhotoTile(p)],
              ),
            if (d.isOpen) ...[
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      key: const Key('photoBefore'),
                      onPressed: _busy ? null : () => _addPhoto(d, 'before'),
                      icon: const Icon(Icons.add_a_photo_rounded),
                      label: Text(t.photoBefore),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      key: const Key('photoAfter'),
                      onPressed: _busy ? null : () => _addPhoto(d, 'after'),
                      icon: const Icon(Icons.add_a_photo_rounded),
                      label: Text(t.photoAfter),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
      gap,
      SectionCard(
        title: t.timeline,
        icon: Icons.timeline_rounded,
        child: Column(
          children: [
            for (final e in d.events.reversed)
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: CircleAvatar(radius: 6, backgroundColor: AppTokens.ticketStatus[e.status.value] ?? AppTokens.muted),
                minLeadingWidth: 12,
                title: Text(e.status.label),
                subtitle: Text(
                  [shortDate(context, e.at), e.by ?? (e.actor == 'customer' ? t.customer : null), e.note].whereType<String>().join(' · '),
                ),
                trailing: e.isPublic ? null : Tooltip(message: t.internalNote, child: const Icon(Icons.lock_outline_rounded, size: 18)),
              ),
          ],
        ),
      ),
    ];
  }

  Widget _lockCard(BuildContext context, TicketDetail d) {
    final t = AppLocalizations.of(context);
    return Card(
      color: AppTokens.warning.withValues(alpha: .08),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            const Icon(Icons.lock_rounded, color: AppTokens.warning),
            const SizedBox(width: 12),
            Expanded(
              child: _lockCode == null
                  ? Text('${t.lockCode} (${d.summary.lockType?.label ?? ''})')
                  : Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        SelectableText(
                          _lockCode!,
                          key: const Key('lockCode'),
                          textDirection: TextDirection.ltr,
                          style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: 4),
                        ),
                        Text(t.lockHidesIn(_lockLeft), style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
                      ],
                    ),
            ),
            if (_lockCode == null)
              FilledButton.icon(
                key: const Key('revealLock'),
                style: FilledButton.styleFrom(backgroundColor: AppTokens.warning),
                onPressed: () => _revealLock(d),
                icon: const Icon(Icons.visibility_rounded),
                label: Text(t.show),
              )
            else
              IconButton(
                tooltip: t.hide,
                onPressed: () => setState(() => _lockCode = null),
                icon: const Icon(Icons.visibility_off_rounded),
              ),
          ],
        ),
      ),
    );
  }

  Widget _quoteCard(BuildContext context, TicketDetail d) {
    final t = AppLocalizations.of(context);
    final q = d.quote!;
    final color = switch (q.status) {
      'approved' => AppTokens.success,
      'rejected' => AppTokens.danger,
      _ => AppTokens.warning,
    };
    return SectionCard(
      title: t.quote,
      icon: Icons.request_quote_rounded,
      trailing: Text(
        q.statusLabel,
        style: TextStyle(color: color, fontWeight: FontWeight.w700),
      ),
      child: Column(
        children: [
          for (final i in q.items)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 2),
              child: Row(
                children: [
                  Expanded(child: Text(i.qty > 1 ? '${i.description} × ${i.qty}' : i.description)),
                  Text(formatMoney(i.qty * i.unitPrice, d.currency)),
                ],
              ),
            ),
          const Divider(),
          Row(
            children: [
              Text(t.total),
              const Spacer(),
              Text(formatMoney(q.total, d.currency), style: const TextStyle(fontWeight: FontWeight.w700)),
            ],
          ),
        ],
      ),
    );
  }

  Widget _kv(BuildContext context, IconData icon, String k, String v, {Color? color, bool ltr = false}) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 3),
    child: Row(
      children: [
        Icon(icon, size: 18, color: color ?? AppTokens.muted),
        const SizedBox(width: 8),
        Text('$k: ', style: const TextStyle(color: AppTokens.muted)),
        Expanded(
          child: Text(
            v,
            textDirection: ltr ? TextDirection.ltr : null,
            textAlign: TextAlign.start,
            style: TextStyle(color: color, fontWeight: FontWeight.w600),
          ),
        ),
      ],
    ),
  );
}

class _PhotoTile extends StatelessWidget {
  const _PhotoTile(this.photo);

  final Photo photo;

  @override
  Widget build(BuildContext context) => Stack(
    fit: StackFit.expand,
    children: [
      ClipRRect(
        borderRadius: BorderRadius.circular(AppTokens.radiusMD),
        child: Image.network(
          photo.url,
          fit: BoxFit.cover,
          semanticLabel: photo.stageLabel,
          errorBuilder: (_, _, _) =>
              Container(color: AppTokens.muted.withValues(alpha: .15), child: const Icon(Icons.broken_image_rounded)),
        ),
      ),
      PositionedDirectional(
        bottom: 4,
        start: 4,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
          decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(6)),
          child: Text(photo.stageLabel, style: const TextStyle(color: Colors.white, fontSize: 11)),
        ),
      ),
    ],
  );
}
