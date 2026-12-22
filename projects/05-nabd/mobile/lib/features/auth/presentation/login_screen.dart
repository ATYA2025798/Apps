import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/bag_scene.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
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
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          Stage(title: t.appName, note: t.tagline, scene: BagScene.sample, sceneHeight: 236),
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
                      if (expired && _error == null) _ErrorBox(t.errorUnauthorized),
                      if (_error != null) _ErrorBox(_error!),
                      TextFormField(
                        key: const Key('phone'),
                        controller: _phone,
                        enabled: !_codeSent,
                        keyboardType: TextInputType.phone,
                        textDirection: TextDirection.ltr,
                        autofillHints: const [AutofillHints.telephoneNumber],
                        decoration: InputDecoration(labelText: t.phone, hintText: t.phoneHint),
                        validator: (v) {
                          if (v == null || v.trim().isEmpty) return t.requiredField;
                          return isValidPhone(normalizeDigits(v)) ? null : t.invalidPhone;
                        },
                      ),
                      if (_codeSent) ...[
                        const SizedBox(height: 16),
                        Text(t.otpSentTo(ltr(normalizeDigits(_phone.text)))),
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
                          onFieldSubmitted: (_) => _submit(),
                          decoration: InputDecoration(labelText: t.otpCode),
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
                      Text(t.disclaimer, style: UiType.label.copyWith(color: context.ui.mute)),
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
