import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/house_scene.dart';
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
    } on OtherUserUnsentException catch (e) {
      setState(() => _error = t.otherUserUnsent(e.count, e.name));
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
    final c = context.mw;
    return Scaffold(
      backgroundColor: c.card,
      body: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Illustration only: before sign-in the app knows nothing about the visitor's line.
            Container(
              color: MwColors.night,
              height: 264 + MediaQuery.paddingOf(context).top,
              padding: EdgeInsets.only(top: MediaQuery.paddingOf(context).top),
              child: const HouseScene(on: true),
            ),
            Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 440),
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(24, 24, 24, 32),
                  child: Form(
                    key: _form,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(
                          t.appName,
                          style: TextStyle(fontSize: 28, height: 1.3, fontWeight: FontWeight.w700, color: c.ink),
                        ),
                        const SizedBox(height: 2),
                        Text(t.tagline, style: TextStyle(color: c.mute)),
                        const SizedBox(height: 24),
                        if (expired && _error == null) _ErrorBox(t.errorUnauthorized),
                        if (_error != null) _ErrorBox(_error!),
                        TextFormField(
                          key: const Key('phone'),
                          controller: _phone,
                          keyboardType: TextInputType.phone,
                          textDirection: TextDirection.ltr,
                          textInputAction: TextInputAction.next,
                          autofillHints: const [AutofillHints.telephoneNumber],
                          decoration: InputDecoration(labelText: t.phone),
                          validator: (v) {
                            if (v == null || v.trim().isEmpty) return t.required;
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
                              tooltip: _obscure ? t.showPassword : t.hidePassword,
                              icon: Icon(_obscure ? Icons.visibility_rounded : Icons.visibility_off_rounded),
                              onPressed: () => setState(() => _obscure = !_obscure),
                            ),
                          ),
                          validator: (v) => (v == null || v.isEmpty) ? t.required : null,
                        ),
                        const SizedBox(height: 24),
                        FilledButton(
                          key: const Key('loginButton'),
                          onPressed: _busy ? null : _submit,
                          child: _busy
                              ? const SizedBox.square(dimension: 22, child: CircularProgressIndicator(strokeWidth: 2))
                              : Text(t.login),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ErrorBox extends StatelessWidget {
  const _ErrorBox(this.message);

  final String message;

  @override
  Widget build(BuildContext context) {
    final bad = context.mw.bad;
    return Semantics(
      liveRegion: true,
      child: Container(
        margin: const EdgeInsets.only(bottom: 16),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: bad.withValues(alpha: .08), borderRadius: BorderRadius.circular(AppTheme.control)),
        child: Row(
          children: [
            Icon(Icons.error_outline_rounded, color: bad),
            const SizedBox(width: 8),
            Expanded(
              child: Text(message, style: TextStyle(color: bad)),
            ),
          ],
        ),
      ),
    );
  }
}
