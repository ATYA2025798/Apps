import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/pack_scene.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/util/money.dart';
import '../data/auth_repository.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  bool _obscure = true;
  String? _error;

  @override
  void dispose() {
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
      await ref.read(authProvider.notifier).login(_phone.text, _password.text);
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final expired = auth is SignedOut && auth.expired;
    return Scaffold(
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          Stage(title: t.appName, note: t.tagline, scene: const PackScene.strip(), sceneHeight: 210),
          Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 460),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 24, 20, 24),
                child: AutofillGroup(
                  child: Form(
                    key: _form,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        if (expired && _error == null) ErrorBox(t.errorUnauthorized),
                        if (_error != null) ErrorBox(_error!),
                        TextFormField(
                          key: const Key('phone'),
                          controller: _phone,
                          keyboardType: TextInputType.phone,
                          textDirection: TextDirection.ltr,
                          textInputAction: TextInputAction.next,
                          autofillHints: const [AutofillHints.telephoneNumber],
                          decoration: InputDecoration(labelText: t.phone, hintText: t.phoneHint),
                          validator: (v) {
                            if (v == null || v.trim().isEmpty) return t.requiredField;
                            return isValidPhone(normalizeDigits(v)) ? null : t.invalidPhone;
                          },
                        ),
                        const SizedBox(height: 16),
                        TextFormField(
                          key: const Key('password'),
                          controller: _password,
                          obscureText: _obscure,
                          autofillHints: const [AutofillHints.password],
                          onFieldSubmitted: (_) => _submit(),
                          decoration: InputDecoration(
                            labelText: t.password,
                            suffixIcon: IconButton(
                              tooltip: t.showPassword,
                              icon: Icon(_obscure ? Icons.visibility_rounded : Icons.visibility_off_rounded),
                              onPressed: () => setState(() => _obscure = !_obscure),
                            ),
                          ),
                          validator: (v) => (v == null || v.isEmpty) ? t.requiredField : null,
                        ),
                        const SizedBox(height: 20),
                        FilledButton(
                          key: const Key('loginButton'),
                          onPressed: _busy ? null : _submit,
                          child: _busy
                              ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2))
                              : Text(t.login),
                        ),
                        const SizedBox(height: 24),
                        Divider(color: context.ui.line),
                        const SizedBox(height: 12),
                        Text(t.forPatients, style: Theme.of(context).textTheme.titleMedium),
                        const SizedBox(height: 12),
                        OutlinedButton(
                          key: const Key('guestButton'),
                          onPressed: _busy ? null : () => ref.read(authProvider.notifier).continueAsGuest(),
                          child: Text(t.searchWithoutAccount),
                        ),
                        const SizedBox(height: 4),
                        TextButton(
                          key: const Key('registerLink'),
                          onPressed: _busy ? null : () => context.push('/register'),
                          child: Text(t.createPatientAccount),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
