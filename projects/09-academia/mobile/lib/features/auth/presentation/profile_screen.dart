import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/app_user.dart';

/// Profile, settings (language, theme), about, sign out.
class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final user = auth is SignedIn ? auth.user : null;
    final locale = ref.watch(localeProvider);
    final theme = ref.watch(themeModeProvider);
    final c = context.ui;

    return Scaffold(
      appBar: AppBar(title: Text(t.profile)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null)
            Sheet(
              children: [
                SheetRow(
                  title: user.name,
                  facts: joinFacts('، ', [user.role == UserRole.trainer ? t.trainer : t.roleStudent, ltr(user.phone)]),
                ),
              ],
            ),
          const SizedBox(height: 16),
          Sheet(
            title: t.settings,
            children: [
              _Choice(
                label: t.language,
                child: SegmentedButton<String>(
                  showSelectedIcon: false,
                  segments: [
                    ButtonSegment(value: 'ar', label: Text(t.arabic)),
                    ButtonSegment(value: 'en', label: Text(t.english)),
                  ],
                  selected: {locale.languageCode},
                  onSelectionChanged: (s) => ref.read(localeProvider.notifier).set(Locale(s.first)),
                ),
              ),
              _Choice(
                label: t.theme,
                child: SegmentedButton<ThemeMode>(
                  showSelectedIcon: false,
                  segments: [
                    ButtonSegment(value: ThemeMode.system, label: Text(t.themeSystem)),
                    ButtonSegment(value: ThemeMode.light, label: Text(t.themeLight)),
                    ButtonSegment(value: ThemeMode.dark, label: Text(t.themeDark)),
                  ],
                  selected: {theme},
                  onSelectionChanged: (s) => ref.read(themeModeProvider.notifier).set(s.first),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Sheet(
            title: t.about,
            divided: false,
            children: [
              for (final s in [t.attribution])
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                  child: Text(s, style: TextStyle(fontSize: 14, height: 1.65, color: c.text)),
                ),
            ],
          ),
          const SizedBox(height: 16),
          OutlinedButton(
            key: const Key('changePassword'),
            onPressed: () => showDialog<void>(context: context, builder: (_) => const ChangePasswordDialog()),
            child: Text(t.changePassword),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            key: const Key('logout'),
            style: OutlinedButton.styleFrom(foregroundColor: c.bad),
            icon: const Icon(Icons.logout_rounded, size: 20),
            label: Text(t.logout),
            onPressed: () => ref.read(authProvider.notifier).logout(),
          ),
        ],
      ),
    );
  }
}

class _Choice extends StatelessWidget {
  const _Choice({required this.label, required this.child});

  final String label;
  final Widget child;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(label, style: TextStyle(fontSize: 14, color: context.ui.mute)),
        const SizedBox(height: 8),
        child,
      ],
    ),
  );
}

class ChangePasswordDialog extends ConsumerStatefulWidget {
  const ChangePasswordDialog({super.key});

  @override
  ConsumerState<ChangePasswordDialog> createState() => _ChangePasswordDialogState();
}

class _ChangePasswordDialogState extends ConsumerState<ChangePasswordDialog> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _next = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _current.dispose();
    _next.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final t = AppLocalizations.of(context);
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      await ref.read(authRepositoryProvider).changePassword(_current.text, _next.text);
      if (!mounted) return;
      Navigator.of(context).pop();
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.passwordChanged)));
    } catch (e) {
      setState(() => _error = errorMessage(t, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(t.changePassword),
      content: Form(
        key: _form,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (_error != null) ErrorBox(_error!),
            TextFormField(
              controller: _current,
              obscureText: true,
              decoration: InputDecoration(labelText: t.currentPassword),
              validator: (v) => (v == null || v.isEmpty) ? t.requiredField : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              key: const Key('newPassword'),
              controller: _next,
              obscureText: true,
              decoration: InputDecoration(labelText: t.newPassword),
              validator: (v) => (v == null || v.length < 6) ? t.passwordTooShort : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              key: const Key('confirmPassword'),
              controller: _confirm,
              obscureText: true,
              decoration: InputDecoration(labelText: t.confirmPassword),
              validator: (v) => v != _next.text ? t.passwordsDontMatch : null,
            ),
          ],
        ),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.of(context).pop(), child: Text(t.cancel)),
        FilledButton(key: const Key('savePassword'), onPressed: _busy ? null : _save, child: Text(t.save)),
      ],
    );
  }
}
