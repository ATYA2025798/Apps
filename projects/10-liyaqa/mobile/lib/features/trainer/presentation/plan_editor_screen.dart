import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/trainer_repository.dart';
import 'trainer_providers.dart';

class _Exercise {
  _Exercise([Map? e])
    : name = TextEditingController(text: e?['name'] as String? ?? ''),
      sets = TextEditingController(text: e?['sets']?.toString() ?? ''),
      reps = TextEditingController(text: e?['reps']?.toString() ?? ''),
      rest = TextEditingController(text: e?['rest_sec']?.toString() ?? '');

  final TextEditingController name, sets, reps, rest;

  Json toJson() => {
    'name': name.text.trim(),
    if (int.tryParse(sets.text.trim()) != null) 'sets': int.parse(sets.text.trim()),
    if (reps.text.trim().isNotEmpty) 'reps': reps.text.trim(),
    if (int.tryParse(rest.text.trim()) != null) 'rest_sec': int.parse(rest.text.trim()),
  };

  void dispose() {
    for (final c in [name, sets, reps, rest]) {
      c.dispose();
    }
  }
}

class _Day {
  _Day([Map? d])
    : name = TextEditingController(text: d?['name'] as String? ?? ''),
      exercises = [for (final e in (d?['exercises'] as List? ?? const [])) _Exercise(e as Map)];

  final TextEditingController name;
  final List<_Exercise> exercises;

  void dispose() {
    name.dispose();
    for (final e in exercises) {
      e.dispose();
    }
  }
}

/// Edit the trainee's workout plan: title + days, each with exercises (sets × reps, rest). Replaces the plan.
class PlanEditorScreen extends ConsumerStatefulWidget {
  const PlanEditorScreen({super.key, required this.memberId, this.initial});

  final int memberId;
  final Json? initial;

  @override
  ConsumerState<PlanEditorScreen> createState() => _PlanEditorScreenState();
}

class _PlanEditorScreenState extends ConsumerState<PlanEditorScreen> {
  final _form = GlobalKey<FormState>();
  late final _title = TextEditingController(text: widget.initial?['title'] as String? ?? '');
  late final List<_Day> _days = [for (final d in (widget.initial?['days'] as List? ?? const [])) _Day(d as Map)];
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    if (_days.isEmpty) _days.add(_Day()..exercises.add(_Exercise()));
  }

  @override
  void dispose() {
    _title.dispose();
    for (final d in _days) {
      d.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(trainerRepositoryProvider).savePlan(widget.memberId, {
        'title': _title.text.trim(),
        'days': [
          for (final d in _days)
            {
              'name': d.name.text.trim(),
              'exercises': [for (final e in d.exercises) e.toJson()],
            },
        ],
      });
      ref.invalidate(traineeProvider(widget.memberId));
      ref.invalidate(traineesProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.saved)));
      context.pop();
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    String? req(String? v) => v == null || v.trim().isEmpty ? t.requiredField : null;
    return Scaffold(
      appBar: AppBar(
        title: Text(t.editPlan),
        actions: [
          IconButton(key: const Key('savePlan'), tooltip: t.save, onPressed: _busy ? null : _save, icon: const Icon(Icons.check_rounded)),
        ],
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (_error != null) ErrorBox(_error!),
            TextFormField(
              key: const Key('planTitle'),
              controller: _title,
              decoration: InputDecoration(labelText: t.planTitle),
              validator: req,
            ),
            const SizedBox(height: 16),
            for (final (i, d) in _days.indexed)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: Sheet(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 16, 8, 8),
                      child: Column(
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: TextFormField(
                                  controller: d.name,
                                  decoration: InputDecoration(labelText: t.dayName, hintText: t.dayN(i + 1)),
                                  validator: req,
                                ),
                              ),
                              IconButton(
                                tooltip: t.remove,
                                onPressed: _days.length == 1 ? null : () => setState(() => _days.removeAt(i).dispose()),
                                icon: const Icon(Icons.delete_outline_rounded),
                              ),
                            ],
                          ),
                          // Exercise on its own row, then sets and reps side by side at half width each, so ranges
                          // like «8-10» or «12-15» are never clipped on a narrow phone.
                          for (final (j, e) in d.exercises.indexed)
                            Padding(
                              padding: const EdgeInsets.only(top: 12),
                              child: Column(
                                children: [
                                  Row(
                                    children: [
                                      Expanded(
                                        child: TextFormField(
                                          key: Key('exercise-$i-$j'),
                                          controller: e.name,
                                          decoration: InputDecoration(labelText: t.exercise),
                                          validator: req,
                                        ),
                                      ),
                                      IconButton(
                                        tooltip: t.remove,
                                        onPressed: d.exercises.length == 1 ? null : () => setState(() => d.exercises.removeAt(j).dispose()),
                                        icon: const Icon(Icons.close_rounded),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: TextFormField(
                                          key: Key('sets-$i-$j'),
                                          controller: e.sets,
                                          keyboardType: TextInputType.number,
                                          textAlign: TextAlign.center,
                                          decoration: InputDecoration(labelText: t.sets),
                                        ),
                                      ),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: TextFormField(
                                          key: Key('reps-$i-$j'),
                                          controller: e.reps,
                                          textAlign: TextAlign.center,
                                          decoration: InputDecoration(labelText: t.reps, hintText: '8-12'),
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          Align(
                            alignment: AlignmentDirectional.centerStart,
                            child: TextButton.icon(
                              onPressed: () => setState(() => d.exercises.add(_Exercise())),
                              icon: const Icon(Icons.add_rounded),
                              label: Text(t.addExercise),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            OutlinedButton.icon(
              onPressed: _days.length >= 7 ? null : () => setState(() => _days.add(_Day()..exercises.add(_Exercise()))),
              icon: const Icon(Icons.add_rounded),
              label: Text(t.addDay),
            ),
            const SizedBox(height: 16),
            FilledButton(onPressed: _busy ? null : _save, child: Text(t.save)),
          ],
        ),
      ),
    );
  }
}
