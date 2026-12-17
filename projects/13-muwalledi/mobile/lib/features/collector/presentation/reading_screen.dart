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
import '../../../core/util/money.dart';
import '../data/collector_repository.dart';
import 'subscriber_screen.dart';

/// Takes the meter photo and returns a path inside the app's documents (kept until it is uploaded).
/// Overridden in widget tests.
final photoTakerProvider = Provider<Future<String?> Function()>((ref) {
  return () async {
    final shot = await ImagePicker().pickImage(source: ImageSource.camera, imageQuality: 60, maxWidth: 1280);
    if (shot == null) return null;
    final dir = Directory(p.join((await getApplicationDocumentsDirectory()).path, 'meter-photos'));
    await dir.create(recursive: true);
    final target = p.join(dir.path, '${DateTime.now().millisecondsSinceEpoch}${p.extension(shot.path)}');
    await File(shot.path).copy(target);
    return target;
  };
});

/// «إدخال قراءة + تصوير العداد»: the photo is mandatory and the value cannot go below the previous one.
class ReadingScreen extends ConsumerStatefulWidget {
  const ReadingScreen({super.key, required this.subscriberId});

  final int subscriberId;

  @override
  ConsumerState<ReadingScreen> createState() => _ReadingScreenState();
}

class _ReadingScreenState extends ConsumerState<ReadingScreen> {
  final _form = GlobalKey<FormState>();
  final _value = TextEditingController();
  String? _photo;
  bool _photoMissing = false;
  bool _busy = false;

  @override
  void dispose() {
    _value.dispose();
    super.dispose();
  }

  Future<void> _takePhoto() async {
    final path = await ref.read(photoTakerProvider)();
    if (path != null && mounted) setState(() => (_photo = path, _photoMissing = false));
  }

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    setState(() => _photoMissing = _photo == null);
    if (!_form.currentState!.validate() || _photo == null) return;
    final sub = ref.read(subscriberProvider(widget.subscriberId)).value?.$1;
    if (sub == null) return;
    setState(() => _busy = true);
    try {
      await ref
          .read(collectorRepositoryProvider)
          .recordReading(subscriber: sub, value: int.parse(normalizeDigits(_value.text)), photoPath: _photo!);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.readingSaved)));
      context.go('/c/route/sub/${sub.id}');
    } on ReadingRuleException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.problem == ReadingProblem.noPhoto ? t.photoRequired : t.readingLower('${e.previous}'))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final sub = ref.watch(subscriberProvider(widget.subscriberId)).value?.$1;
    final previous = ref.watch(lastKnownProvider(widget.subscriberId)).value;
    final typed = int.tryParse(normalizeDigits(_value.text));
    final consumption = (typed != null && previous != null) ? typed - previous : null;

    return Scaffold(
      appBar: AppBar(title: Text('${t.readingTitle} — ${sub?.name ?? ''}')),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            AspectRatio(
              aspectRatio: 4 / 3,
              child: Material(
                color: _photoMissing ? AppTokens.danger.withValues(alpha: .08) : Theme.of(context).colorScheme.primaryContainer,
                borderRadius: BorderRadius.circular(AppTokens.radiusLG),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  key: const Key('photoBox'),
                  onTap: _takePhoto,
                  child: _photo != null && File(_photo!).existsSync()
                      ? Image.file(File(_photo!), fit: BoxFit.cover, semanticLabel: t.viewPhoto)
                      : Center(
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                _photo != null ? Icons.check_circle_rounded : Icons.photo_camera_rounded,
                                size: 56,
                                color: _photoMissing ? AppTokens.danger : AppTokens.primary,
                              ),
                              const SizedBox(height: 8),
                              Text(_photo != null ? t.retakePhoto : t.takePhoto, style: const TextStyle(fontWeight: FontWeight.w700)),
                              if (_photoMissing)
                                Text(
                                  t.photoRequired,
                                  key: const Key('photoError'),
                                  style: const TextStyle(color: AppTokens.danger),
                                ),
                            ],
                          ),
                        ),
                ),
              ),
            ),
            const SizedBox(height: 16),
            TextFormField(
              key: const Key('readingValue'),
              controller: _value,
              autofocus: false,
              keyboardType: TextInputType.number,
              textDirection: TextDirection.ltr,
              style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w800),
              decoration: InputDecoration(
                labelText: t.readingValue,
                helperText: previous == null ? null : t.previousValue('$previous'),
                suffixText: 'kWh',
              ),
              onChanged: (_) => setState(() {}),
              validator: (v) {
                final n = int.tryParse(normalizeDigits(v ?? ''));
                if (v == null || v.trim().isEmpty) return t.required;
                if (n == null || n < 0) return t.invalidAmount;
                if (previous != null && n < previous) return t.readingLower('$previous');
                return null;
              },
            ),
            if (consumption != null && consumption >= 0) ...[
              const SizedBox(height: 12),
              Text(
                t.consumptionPreview(consumption),
                key: const Key('consumption'),
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
              if (consumption == 0) Text(t.readingZeroHint, style: const TextStyle(color: AppTokens.warning)),
            ],
            const SizedBox(height: 24),
            FilledButton.icon(
              key: const Key('saveReading'),
              onPressed: _busy ? null : _save,
              icon: const Icon(Icons.save_rounded),
              label: Text(t.save),
            ),
          ],
        ),
      ),
    );
  }
}
