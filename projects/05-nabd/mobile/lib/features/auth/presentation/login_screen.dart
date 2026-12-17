import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
import '../data/auth_repository.dart';

/// Donors sign in with their phone + a one-time code (no passwords to forget).
class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _phone = TextEditingController();
  final _code = TextEditingController();
  bool _busy = false;
  bool _codeSent = false;
  String? _demoCode;
  String? _error;

  @override
  void dispose() {
    _phone.dispose();
    _code.dispose();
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
      if (!_codeSent) {
        final demo = await ref.read(authRepositoryProvider).requestOtp(normalizeDigits(_phone.text));
        setState(() {
          _codeSent = true;
          _demoCode = demo;
        });
      } else {
        await ref.read(authProvider.notifier).verifyOtp(normalizeDigits(_phone.text), normalizeDigits(_code.text));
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
                      style: Theme.of(context).textTheme.displaySmall?.copyWith(color: Theme.of(context).colorScheme.primary),
                    ),
                    Text(
                      t.tagline,
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Theme.of(context).colorScheme.onSurfaceVariant),
                    ),
                    const SizedBox(height: 32),
                    if (expired && _error == null) _ErrorBox(t.errorUnauthorized),
                    if (_error != null) _ErrorBox(_error!),
                    TextFormField(
                      key: const Key('phone'),
                      controller: _phone,
                      enabled: !_codeSent,
                      keyboardType: TextInputType.phone,
                      textDirection: TextDirection.ltr,
                      autofillHints: const [AutofillHints.telephoneNumber],
                      decoration: InputDecoration(labelText: t.phone, hintText: t.phoneHint, prefixIcon: const Icon(Icons.phone_rounded)),
                      validator: (v) {
                        if (v == null || v.trim().isEmpty) return t.requiredField;
                        return isValidPhone(normalizeDigits(v)) ? null : t.invalidPhone;
                      },
                    ),
                    if (_codeSent) ...[
                      const SizedBox(height: 16),
                      Text(t.otpSentTo(normalizeDigits(_phone.text)), textAlign: TextAlign.center),
                      if (_demoCode != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text(
                            t.demoCode(_demoCode!),
                            key: const Key('demoCode'),
                            textAlign: TextAlign.center,
                            style: TextStyle(color: Theme.of(context).colorScheme.onSurfaceVariant),
                          ),
                        ),
                      const SizedBox(height: 12),
                      TextFormField(
                        key: const Key('code'),
                        controller: _code,
                        keyboardType: TextInputType.number,
                        textDirection: TextDirection.ltr,
                        autofillHints: const [AutofillHints.oneTimeCode],
                        maxLength: 6,
                        onFieldSubmitted: (_) => _submit(),
                        decoration: InputDecoration(labelText: t.otpCode, prefixIcon: const Icon(Icons.password_rounded)),
                        validator: (v) => RegExp(r'^\d{6}$').hasMatch(normalizeDigits(v ?? '')) ? null : t.invalidCode,
                      ),
                      TextButton(
                        onPressed: _busy
                            ? null
                            : () => setState(() {
                                _codeSent = false;
                                _code.clear();
                              }),
                        child: Text(t.changePhone),
                      ),
                    ],
                    const SizedBox(height: 24),
                    FilledButton(
                      key: const Key('loginButton'),
                      onPressed: _busy ? null : _submit,
                      child: _busy
                          ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2))
                          : Text(_codeSent ? t.verify : t.sendCode),
                    ),
                    const SizedBox(height: 24),
                    Text(t.disclaimer, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodySmall),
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
