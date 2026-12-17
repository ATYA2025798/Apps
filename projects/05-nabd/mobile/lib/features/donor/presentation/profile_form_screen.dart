import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/blood.dart';
import '../data/models.dart';

/// Registration (first sign-in) and profile editing: name, gender, birth year, the 8-button blood-type grid,
/// city, optional approximate location, radius and (before any confirmed donation) the last donation date.
class ProfileFormScreen extends ConsumerStatefulWidget {
  const ProfileFormScreen({super.key, required this.firstTime});

  final bool firstTime;

  @override
  ConsumerState<ProfileFormScreen> createState() => _ProfileFormScreenState();
}

class _ProfileFormScreenState extends ConsumerState<ProfileFormScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _year = TextEditingController();
  String? _gender;
  String? _bloodType;
  String? _city;
  double? _lat;
  double? _lng;
  double _radius = 15;
  DateTime? _lastDonation;
  bool _baselineLocked = false;
  bool _busy = false;
  bool _loaded = false;
  String? _error;
  String? _locationNote;

  @override
  void dispose() {
    _name.dispose();
    _year.dispose();
    super.dispose();
  }

  void _fill(DonorProfile p) {
    if (_loaded) return;
    _loaded = true;
    _name.text = p.name;
    _year.text = p.birthYear.toString();
    _gender = p.gender;
    _bloodType = p.bloodType;
    _city = p.city;
    _lat = p.lat;
    _lng = p.lng;
    _radius = p.radiusKm.toDouble().clamp(1, 100);
    _lastDonation = p.lastDonationAt;
    _baselineLocked = p.donations > 0;
  }

  Future<void> _locate() async {
    final t = AppLocalizations.of(context);
    final loc = await ref.read(locationServiceProvider).approximate();
    setState(() {
      _lat = loc?.lat;
      _lng = loc?.lng;
      _locationNote = loc == null ? t.locationDenied : t.locationSet;
    });
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final d = await showDatePicker(context: context, firstDate: DateTime(now.year - 5), lastDate: now, initialDate: _lastDonation ?? now);
    if (d != null) setState(() => _lastDonation = d);
  }

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    final valid = _form.currentState!.validate();
    if (_bloodType == null || _gender == null) {
      setState(() => _error = t.requiredField);
      return;
    }
    if (!valid) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      String two(int v) => v.toString().padLeft(2, '0');
      final last = _lastDonation;
      await ref.read(donorRepositoryProvider).saveProfile({
        'name': _name.text.trim(),
        'gender': _gender,
        'birth_year': int.parse(_year.text.trim()),
        'blood_type': _bloodType,
        'city': _city,
        'lat': _lat,
        'lng': _lng,
        'notify_radius_km': _radius.round(),
        if (!_baselineLocked) 'last_donation_at': last == null ? null : '${last.year}-${two(last.month)}-${two(last.day)}',
      });
      ref.invalidate(profileProvider);
      ref.invalidate(nearbyProvider);
      await ref.read(authProvider.notifier).profileSaved(_name.text.trim());
      if (!mounted) return;
      if (!widget.firstTime) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.saved)));
        context.go('/account');
      }
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    if (!widget.firstTime) {
      final p = ref.watch(profileProvider);
      if (p.value != null) _fill(p.value!.profile);
      if (!_loaded) {
        return Scaffold(
          appBar: AppBar(title: Text(t.editProfile)),
          body: p.hasError ? ErrorView(error: p.error!, onRetry: () => ref.invalidate(profileProvider)) : const LoadingList(),
        );
      }
    }
    final cities = ref.watch(citiesProvider);
    final thisYear = DateTime.now().year;

    return Scaffold(
      appBar: AppBar(
        title: Text(widget.firstTime ? t.completeProfile : t.editProfile),
        actions: [
          if (widget.firstTime)
            IconButton(
              tooltip: t.logout,
              onPressed: () => ref.read(authProvider.notifier).logout(),
              icon: const Icon(Icons.logout_rounded),
            ),
        ],
      ),
      body: Form(
        key: _form,
        // a Column (not a lazy ListView) so every field stays built and is validated
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (widget.firstTime) Text(t.completeProfileHint, style: Theme.of(context).textTheme.bodyMedium),
              if (_error != null)
                Padding(
                  padding: const EdgeInsets.only(top: 12),
                  child: Text(
                    _error!,
                    key: const Key('formError'),
                    style: const TextStyle(color: AppTokens.danger),
                  ),
                ),
              const SizedBox(height: 16),
              Text(t.chooseBloodType, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              _BloodTypeGrid(selected: _bloodType, onSelect: (v) => setState(() => _bloodType = v)),
              const SizedBox(height: 20),
              TextFormField(
                key: const Key('name'),
                controller: _name,
                decoration: InputDecoration(labelText: t.name, prefixIcon: const Icon(Icons.badge_rounded)),
                validator: (v) => (v == null || v.trim().length < 2) ? t.requiredField : null,
              ),
              const SizedBox(height: 16),
              Text(t.gender, style: Theme.of(context).textTheme.labelLarge),
              const SizedBox(height: 6),
              SegmentedButton<String>(
                key: const Key('gender'),
                emptySelectionAllowed: true,
                segments: [
                  ButtonSegment(value: 'male', label: Text(t.male)),
                  ButtonSegment(value: 'female', label: Text(t.female)),
                ],
                selected: {?_gender},
                onSelectionChanged: (s) => setState(() => _gender = s.firstOrNull),
              ),
              const SizedBox(height: 16),
              TextFormField(
                key: const Key('birthYear'),
                controller: _year,
                keyboardType: TextInputType.number,
                textDirection: TextDirection.ltr,
                decoration: InputDecoration(labelText: t.birthYear, prefixIcon: const Icon(Icons.cake_rounded)),
                validator: (v) {
                  final y = int.tryParse((v ?? '').trim());
                  if (y == null) return t.requiredField;
                  return (y < thisYear - 70 || y > thisYear - 17) ? t.invalidBirthYear : null;
                },
              ),
              const SizedBox(height: 16),
              DropdownButtonFormField<String>(
                key: const Key('city'),
                initialValue: _city,
                isExpanded: true,
                decoration: InputDecoration(labelText: t.city, prefixIcon: const Icon(Icons.location_city_rounded)),
                items: [
                  for (final c in {...?cities.value, ?_city}) DropdownMenuItem(value: c, child: Text(c)),
                ],
                onChanged: (v) => setState(() => _city = v),
                validator: (v) => v == null ? t.requiredField : null,
              ),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                key: const Key('locate'),
                onPressed: _busy ? null : _locate,
                icon: Icon(_lat != null ? Icons.my_location_rounded : Icons.location_searching_rounded),
                label: Text(t.useMyLocation),
              ),
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(_locationNote ?? t.locationHint, style: Theme.of(context).textTheme.bodySmall),
              ),
              const SizedBox(height: 16),
              Text(t.radius(_radius.round().toString()), style: Theme.of(context).textTheme.labelLarge),
              Slider(
                value: _radius,
                min: 1,
                max: 100,
                divisions: 99,
                label: '${_radius.round()}',
                onChanged: (v) => setState(() => _radius = v),
              ),
              const SizedBox(height: 8),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.event_rounded),
                title: Text(t.lastDonation),
                subtitle: Text(
                  _baselineLocked
                      ? t.lastDonationLocked
                      : (_lastDonation == null ? t.none : MaterialLocalizations.of(context).formatMediumDate(_lastDonation!)),
                ),
                onTap: _baselineLocked ? null : _pickDate,
                trailing: _lastDonation != null && !_baselineLocked
                    ? IconButton(
                        tooltip: t.cancel,
                        onPressed: () => setState(() => _lastDonation = null),
                        icon: const Icon(Icons.clear_rounded),
                      )
                    : null,
              ),
              const SizedBox(height: 16),
              FilledButton(
                key: const Key('saveProfile'),
                onPressed: _busy ? null : _save,
                child: _busy
                    ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2))
                    : Text(widget.firstTime ? t.startSaving : t.save),
              ),
              const SizedBox(height: 16),
              Text(t.disclaimer, style: Theme.of(context).textTheme.bodySmall, textAlign: TextAlign.center),
            ],
          ),
        ),
      ),
    );
  }
}

/// Spec §6: blood type chosen from a grid of 8 big buttons.
class _BloodTypeGrid extends StatelessWidget {
  const _BloodTypeGrid({required this.selected, required this.onSelect});

  final String? selected;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return GridView.count(
      crossAxisCount: 4,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 1.25,
      children: [
        for (final type in bloodTypes)
          Semantics(
            button: true,
            selected: selected == type,
            child: Material(
              key: Key('bt-$type'),
              color: selected == type ? scheme.primary : scheme.surface,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppTokens.radiusMD),
                side: BorderSide(color: scheme.primary, width: 1.5),
              ),
              child: InkWell(
                borderRadius: BorderRadius.circular(AppTokens.radiusMD),
                onTap: () => onSelect(type),
                child: Center(
                  child: Text(
                    type,
                    textDirection: TextDirection.ltr,
                    style: TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w700,
                      color: selected == type ? scheme.onPrimary : scheme.primary,
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}
