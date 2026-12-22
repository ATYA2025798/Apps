import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/hall_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          Stage(title: t.appName, note: t.tagline, scene: HallScene.sample, sceneHeight: 230),
          Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 460),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 24, 20, 24),
                child: Form(
                  key: _form,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      SegmentedButton<bool>(
                        key: const Key('roleSwitch'),
                        showSelectedIcon: false,
                        segments: [
                          ButtonSegment(value: false, label: Text(t.patientLogin)),
                          ButtonSegment(value: true, label: Text(t.doctorLogin)),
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
                        decoration: InputDecoration(labelText: t.phone, hintText: t.phoneHint),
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
                            suffixIcon: IconButton(
                              tooltip: t.password,
                              icon: Icon(_obscure ? Icons.visibility_rounded : Icons.visibility_off_rounded),
                              onPressed: () => setState(() => _obscure = !_obscure),
                            ),
                          ),
                          validator: (v) => (v == null || v.isEmpty) ? t.requiredField : null,
                        )
                      else if (_codeSent) ...[
                        Text(t.otpSentTo('\u2066${normalizeDigits(_phone.text)}\u2069')),
                        if (_demoCode != null)
                          Padding(
                            padding: const EdgeInsets.only(top: 4),
                            child: Text(
                              t.demoCode(_demoCode!),
                              key: const Key('demoCode'),
                              style: TextStyle(color: context.ui.mute),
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
                          decoration: InputDecoration(labelText: t.otpCode),
                          validator: (v) => RegExp(r'^\d{6}$').hasMatch(normalizeDigits(v ?? '')) ? null : t.invalidCode,
                        ),
                        TextFormField(
                          key: const Key('name'),
                          controller: _name,
                          textInputAction: TextInputAction.done,
                          decoration: InputDecoration(labelText: t.yourName),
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
        ],
      ),
    );
  }
}

class _ErrorBox extends StatelessWidget {
  const _ErrorBox(this.message);

  final String message;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 16),
    child: Notice(message, icon: Icons.error_outline_rounded, color: context.ui.bad),
  );
}
