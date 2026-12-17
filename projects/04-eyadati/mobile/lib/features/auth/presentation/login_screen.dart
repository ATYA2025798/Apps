import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/state_views.dart';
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
  final _code = TextEditingController();
  final _name = TextEditingController();
  bool _busy = false;
  bool _obscure = true;
  bool _doctor = false;

  /// Patient flow: false = enter phone, true = enter the code.
  bool _codeSent = false;
  String? _demoCode;
  String? _error;

  @override
  void dispose() {
    _phone.dispose();
    _password.dispose();
    _code.dispose();
    _name.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final t = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    final auth = ref.read(authProvider.notifier);
    try {
      if (_doctor) {
        await auth.login(normalizeDigits(_phone.text), _password.text);
      } else if (!_codeSent) {
        final demo = await ref.read(authRepositoryProvider).requestOtp(normalizeDigits(_phone.text));
        setState(() {
          _codeSent = true;
          _demoCode = demo;
        });
      } else {
        await auth.verifyOtp(normalizeDigits(_phone.text), normalizeDigits(_code.text), name: _name.text);
      }
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String _buttonLabel(AppLocalizations t) => _doctor ? t.login : (_codeSent ? t.verify : t.sendCode);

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
                    SegmentedButton<bool>(
                      key: const Key('roleSwitch'),
                      segments: [
                        ButtonSegment(value: false, label: Text(t.patientLogin), icon: const Icon(Icons.person_rounded)),
                        ButtonSegment(value: true, label: Text(t.doctorLogin), icon: const Icon(Icons.medical_services_rounded)),
                      ],
                      selected: {_doctor},
                      onSelectionChanged: (s) => setState(() {
                        _doctor = s.first;
                        _error = null;
                      }),
                    ),
                    const SizedBox(height: 20),
                    if (expired && _error == null) _ErrorBox(t.errorUnauthorized),
                    if (_error != null) _ErrorBox(_error!),
                    TextFormField(
                      key: const Key('phone'),
                      controller: _phone,
                      enabled: _doctor || !_codeSent,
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
                    if (_doctor)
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
                      )
                    else if (_codeSent) ...[
                      Text(t.otpSentTo(normalizeDigits(_phone.text)), textAlign: TextAlign.center),
                      if (_demoCode != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text(
                            t.demoCode(_demoCode!),
                            key: const Key('demoCode'),
                            textAlign: TextAlign.center,
                            style: const TextStyle(color: AppTokens.muted),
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
                        decoration: InputDecoration(labelText: t.otpCode, prefixIcon: const Icon(Icons.password_rounded)),
                        validator: (v) => RegExp(r'^\d{6}$').hasMatch(normalizeDigits(v ?? '')) ? null : t.invalidCode,
                      ),
                      TextFormField(
                        key: const Key('name'),
                        controller: _name,
                        textInputAction: TextInputAction.done,
                        decoration: InputDecoration(labelText: t.yourName, prefixIcon: const Icon(Icons.badge_rounded)),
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
                          : Text(_buttonLabel(t)),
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
