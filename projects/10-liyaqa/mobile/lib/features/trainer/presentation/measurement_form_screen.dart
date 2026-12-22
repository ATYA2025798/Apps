import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:uuid/uuid.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../auth/data/auth_repository.dart' show normalizeDigits;
import 'trainer_providers.dart';

/// Add a measurement: weight (required), body fat %, circumferences in cm. Validation mirrors the API.
class MeasurementFormScreen extends ConsumerStatefulWidget {
  const MeasurementFormScreen({super.key, required this.memberId});

  final int memberId;

  @override
  ConsumerState<MeasurementFormScreen> createState() => _MeasurementFormScreenState();
}

class _MeasurementFormScreenState extends ConsumerState<MeasurementFormScreen> {
  final _form = GlobalKey<FormState>();
  final _weight = TextEditingController();
  final _fat = TextEditingController();
  final _notes = TextEditingController();
  final _circ = {
    for (final k in ['chest', 'waist', 'hips', 'arm', 'thigh']) k: TextEditingController(),
  };
  final _uuid = const Uuid().v4(); // one form = one measurement, however often it is sent
  DateTime _date = DateTime.now();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    for (final c in [_weight, _fat, _notes, ..._circ.values]) {
      c.dispose();
    }
    super.dispose();
  }

  static double? _num(String v) => double.tryParse(normalizeDigits(v).replaceAll(',', '.').replaceAll('٫', '.'));

  String? Function(String?) _range(AppLocalizations t, double min, double max, {bool required = false}) => (v) {
    if (v == null || v.trim().isEmpty) return required ? t.requiredField : null;
    final n = _num(v);
    return n == null || n < min || n > max ? t.invalidNumber : null;
  };

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(trainerRepositoryProvider).addMeasurement(widget.memberId, {
        'client_uuid': _uuid,
        'measured_on': ymdOf(_date),
        'weight_kg': _num(_weight.text),
        if (_fat.text.trim().isNotEmpty) 'body_fat_pct': _num(_fat.text),
        'circumferences': {
          for (final e in _circ.entries)
            if (e.value.text.trim().isNotEmpty) e.key: _num(e.value.text),
        },
        if (_notes.text.trim().isNotEmpty) 'notes': _notes.text.trim(),
      });
      ref.invalidate(traineeProvider(widget.memberId));
      ref.invalidate(traineesProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.saved)));
      context.pop();
    } catch (e) {
      if (mounted) setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final labels = {'chest': t.chest, 'waist': t.waist, 'hips': t.hips, 'arm': t.arm, 'thigh': t.thigh};
    const numKb = TextInputType.numberWithOptions(decimal: true);
    return Scaffold(
      appBar: AppBar(title: Text(t.addMeasurement)),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (_error != null) ErrorBox(_error!),
            Sheet(
              children: [
                SheetRow(
                  title: ymdOf(_date),
                  facts: t.measuredOn,
                  trailing: const Icon(Icons.event_rounded),
                  onTap: () async {
                    final d = await showDatePicker(
                      context: context,
                      initialDate: _date,
                      firstDate: DateTime(2020),
                      lastDate: DateTime.now(),
                    );
                    if (d != null) setState(() => _date = d);
                  },
                ),
              ],
            ),
            const SizedBox(height: 16),
            TextFormField(
              key: const Key('weight'),
              controller: _weight,
              keyboardType: numKb,
              decoration: InputDecoration(labelText: t.kg(t.weight)),
              validator: _range(t, 20, 350, required: true),
            ),
            const SizedBox(height: 12),
            TextFormField(
              key: const Key('fat'),
              controller: _fat,
              keyboardType: numKb,
              decoration: InputDecoration(labelText: '${t.bodyFat} %'),
              validator: _range(t, 2, 75),
            ),
            const SizedBox(height: 16),
            Text(t.circumferences, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            Wrap(
              spacing: 12,
              runSpacing: 12,
              children: [
                for (final e in _circ.entries)
                  SizedBox(
                    width: 150,
                    child: TextFormField(
                      controller: e.value,
                      keyboardType: numKb,
                      decoration: InputDecoration(labelText: labels[e.key]),
                      validator: _range(t, 10, 250),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _notes,
              maxLength: 500,
              decoration: InputDecoration(labelText: t.notes),
            ),
            const SizedBox(height: 12),
            FilledButton(
              key: const Key('saveMeasurement'),
              onPressed: _busy ? null : _save,
              child: _busy ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t.save),
            ),
          ],
        ),
      ),
    );
  }
}
