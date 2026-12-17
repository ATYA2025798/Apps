import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/driver_order.dart';
import 'order_actions.dart';

/// Takes a proof photo and stores it in the app's documents folder (it must survive until the outbox sends it).
/// Overridden in widget tests.
final proofPhotoTakerProvider = Provider<Future<String?> Function()>((ref) {
  return () async {
    final shot = await ImagePicker().pickImage(source: ImageSource.camera, maxWidth: 1600, imageQuality: 70);
    if (shot == null) return null;
    final dir = Directory(p.join((await getApplicationDocumentsDirectory()).path, 'proofs'));
    await dir.create(recursive: true);
    final dest = p.join(dir.path, '${DateTime.now().millisecondsSinceEpoch}.jpg');
    await File(shot.path).copy(dest);
    return dest;
  };
});

/// Spec §6 "إثبات التسليم (كاميرا)": photo + recipient name + the cash actually collected.
class DeliverScreen extends ConsumerStatefulWidget {
  const DeliverScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<DeliverScreen> createState() => _DeliverScreenState();
}

class _DeliverScreenState extends ConsumerState<DeliverScreen> {
  final _form = GlobalKey<FormState>();
  final _recipient = TextEditingController();
  final _amount = TextEditingController();
  final _note = TextEditingController();
  String? _photo;
  bool _initialised = false;
  bool _busy = false;

  @override
  void dispose() {
    _recipient.dispose();
    _amount.dispose();
    _note.dispose();
    super.dispose();
  }

  Future<void> _takePhoto() async {
    final path = await ref.read(proofPhotoTakerProvider)();
    if (path != null) setState(() => _photo = path);
  }

  Future<void> _submit(DriverOrder order) async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final collected = parseShekels(_amount.text)!;
    await performStep(
      context,
      ref,
      order,
      OrderStatus.delivered,
      payload: {
        'recipient_name': _recipient.text.trim(),
        'collected_amount': collected,
        if (_note.text.trim().isNotEmpty) 'note': _note.text.trim(),
      },
      photoPath: _photo,
    );
    if (mounted) context.go('/orders');
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final order = ref.watch(orderProvider(widget.orderId)).value;
    if (order == null) return Scaffold(appBar: AppBar(), body: const LoadingList(count: 2));
    if (!_initialised) {
      _initialised = true;
      _amount.text = (order.amountToCollect / 100).toStringAsFixed(order.amountToCollect % 100 == 0 ? 0 : 2);
    }
    final differs = parseShekels(_amount.text) != order.amountToCollect;
    return Scaffold(
      appBar: AppBar(title: Text('${t.proofTitle} — ${order.number}')),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            AspectRatio(
              aspectRatio: 4 / 3,
              child: Material(
                color: AppTokens.primary100,
                borderRadius: BorderRadius.circular(AppTokens.radiusLG),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  key: const Key('takePhoto'),
                  onTap: _takePhoto,
                  child: _photo == null
                      ? Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(Icons.photo_camera_rounded, size: 56, color: AppTokens.onSurface),
                            const SizedBox(height: 8),
                            Text(
                              t.takePhoto,
                              style: const TextStyle(fontWeight: FontWeight.w700, color: AppTokens.onSurface),
                            ),
                            Text(t.photoHint, style: const TextStyle(color: AppTokens.muted, fontSize: 12)),
                          ],
                        )
                      : Stack(
                          fit: StackFit.expand,
                          children: [
                            Image.file(
                              File(_photo!),
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => const Icon(Icons.image_rounded, size: 56),
                            ),
                            PositionedDirectional(
                              bottom: 8,
                              end: 8,
                              child: FilledButton.tonalIcon(
                                onPressed: _takePhoto,
                                icon: const Icon(Icons.refresh_rounded),
                                label: Text(t.retakePhoto),
                              ),
                            ),
                          ],
                        ),
                ),
              ),
            ),
            const SizedBox(height: 16),
            TextFormField(
              key: const Key('recipientName'),
              controller: _recipient,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(labelText: t.recipientName, prefixIcon: const Icon(Icons.person_rounded)),
              validator: (v) => (v == null || v.trim().isEmpty) ? t.requiredField : null,
            ),
            const SizedBox(height: 16),
            TextFormField(
              key: const Key('collectedAmount'),
              controller: _amount,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              textDirection: TextDirection.ltr,
              onChanged: (_) => setState(() {}),
              decoration: InputDecoration(
                labelText: t.collectedAmount,
                helperText: t.expectedAmount(money(order.amountToCollect)),
                prefixIcon: const Icon(Icons.payments_rounded),
              ),
              validator: (v) => parseShekels(v ?? '') == null ? t.invalidAmount : null,
            ),
            const SizedBox(height: 16),
            TextFormField(
              key: const Key('deliverNote'),
              controller: _note,
              maxLength: 500,
              decoration: InputDecoration(labelText: differs ? t.differentAmountNote : t.note, prefixIcon: const Icon(Icons.notes_rounded)),
              // Read the amount at validation time (not the value captured at build time).
              validator: (v) =>
                  parseShekels(_amount.text) != order.amountToCollect && (v == null || v.trim().isEmpty) ? t.differentAmountNote : null,
            ),
            const SizedBox(height: 16),
            FilledButton.icon(
              key: const Key('confirmDelivery'),
              onPressed: _busy ? null : () => _submit(order),
              icon: const Icon(Icons.check_circle_rounded),
              label: Text(t.confirmDelivery),
            ),
          ],
        ),
      ),
    );
  }
}
