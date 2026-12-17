import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/state_views.dart';
import '../data/auth_repository.dart';

/// Patients sign themselves up (pharmacy staff accounts are created from the dashboard).
class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final t = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authProvider.notifier).register(_name.text, _phone.text, _password.text);
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.createPatientAccount)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: Form(
            key: _form,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(t.registerHint, style: const TextStyle(color: AppTokens.muted)),
                const SizedBox(height: 16),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Text(_error!, style: const TextStyle(color: AppTokens.danger)),
                  ),
                TextFormField(
                  key: const Key('regName'),
                  controller: _name,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(labelText: t.fullName, prefixIcon: const Icon(Icons.person_rounded)),
                  validator: (v) => (v == null || v.trim().length < 2) ? t.requiredField : null,
                ),
                const SizedBox(height: 16),
                TextFormField(
                  key: const Key('regPhone'),
                  controller: _phone,
                  keyboardType: TextInputType.phone,
                  textDirection: TextDirection.ltr,
                  decoration: InputDecoration(labelText: t.phone, hintText: t.phoneHint, prefixIcon: const Icon(Icons.phone_rounded)),
                  validator: (v) {
                    if (v == null || v.trim().isEmpty) return t.requiredField;
                    return isValidPhone(normalizeDigits(v)) ? null : t.invalidPhone;
                  },
                ),
                const SizedBox(height: 16),
                TextFormField(
                  key: const Key('regPassword'),
                  controller: _password,
                  obscureText: true,
                  decoration: InputDecoration(labelText: t.password, helperText: t.passwordRule, prefixIcon: const Icon(Icons.lock_rounded)),
                  validator: (v) => (v == null || v.length < 8) ? t.passwordRule : null,
                ),
                const SizedBox(height: 24),
                FilledButton(
                  key: const Key('registerButton'),
                  onPressed: _busy ? null : _submit,
                  child: _busy ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t.createAccount),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
