import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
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
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _form,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Image.asset('assets/brand/splash-mark.png', height: 96, semanticLabel: t.appName),
                    const SizedBox(height: 8),
                    Text(
                      t.appName,
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.displaySmall?.copyWith(color: AppTokens.primary),
                    ),
                    Text(
                      t.tagline,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppTokens.muted),
                    ),
                    const SizedBox(height: 32),
                    if (expired && _error == null) _ErrorBox(t.errorUnauthorized),
                    if (_error != null) _ErrorBox(_error!),
                    TextFormField(
                      key: const Key('phone'),
                      controller: _phone,
                      keyboardType: TextInputType.phone,
                      textDirection: TextDirection.ltr,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.telephoneNumber],
                      decoration: InputDecoration(labelText: t.phone, hintText: t.phoneHint, prefixIcon: const Icon(Icons.phone_rounded)),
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
                        prefixIcon: const Icon(Icons.lock_rounded),
                        suffixIcon: IconButton(
                          tooltip: t.password,
                          icon: Icon(_obscure ? Icons.visibility_rounded : Icons.visibility_off_rounded),
                          onPressed: () => setState(() => _obscure = !_obscure),
                        ),
                      ),
                      validator: (v) => (v == null || v.isEmpty) ? t.requiredField : null,
                    ),
                    const SizedBox(height: 24),
                    FilledButton(
                      key: const Key('loginButton'),
                      onPressed: _busy ? null : _submit,
                      child: _busy ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2)) : Text(t.login),
                    ),
                    const SizedBox(height: 24),
                    Row(children: [const Expanded(child: Divider()), Padding(padding: const EdgeInsets.symmetric(horizontal: 8), child: Text(t.forPatients, style: const TextStyle(color: AppTokens.muted))), const Expanded(child: Divider())]),
                    const SizedBox(height: 12),
                    OutlinedButton.icon(
                      key: const Key('guestButton'),
                      onPressed: _busy ? null : () => ref.read(authProvider.notifier).continueAsGuest(),
                      icon: const Icon(Icons.search_rounded),
                      label: Text(t.searchWithoutAccount),
                    ),
                    const SizedBox(height: 8),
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
    );
  }
}

class _ErrorBox extends StatelessWidget {
  const _ErrorBox(this.message);

  final String message;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 16),
    padding: const EdgeInsets.all(12),
    decoration: BoxDecoration(color: AppTokens.danger.withValues(alpha: .1), borderRadius: BorderRadius.circular(AppTokens.radiusMD)),
    child: Row(
      children: [
        const Icon(Icons.error_outline_rounded, color: AppTokens.danger),
        const SizedBox(width: 8),
        Expanded(
          child: Text(message, style: const TextStyle(color: AppTokens.danger)),
        ),
      ],
    ),
  );
}
