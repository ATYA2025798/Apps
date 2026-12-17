import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/state_views.dart';

/// Profile + settings (language, theme, password) + logout.
class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final user = auth is SignedIn ? auth.user : null;
    final locale = ref.watch(localeProvider);
    final theme = ref.watch(themeModeProvider);

    return Scaffold(
      appBar: AppBar(title: Text(t.profile)),
      body: ListView(
        children: [
          if (user != null)
            ListTile(
              leading: CircleAvatar(radius: 26, child: Text(user.name.characters.first)),
              title: Text(user.name),
              subtitle: Text(user.phone, textDirection: TextDirection.ltr, textAlign: TextAlign.start),
            ),
          const Divider(),
          ListTile(title: Text(t.settings, style: Theme.of(context).textTheme.titleMedium)),
          ListTile(
            leading: const Icon(Icons.language_rounded),
            title: Text(t.language),
            trailing: SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'ar', label: Text(t.arabic)),
                ButtonSegment(value: 'en', label: Text(t.english)),
              ],
              selected: {locale.languageCode},
              onSelectionChanged: (s) => ref.read(localeProvider.notifier).set(Locale(s.first)),
            ),
          ),
          ListTile(
            leading: const Icon(Icons.dark_mode_rounded),
            title: Text(t.theme),
            subtitle: DropdownButton<ThemeMode>(
              value: theme,
              isExpanded: true,
              underline: const SizedBox.shrink(),
              items: [
                DropdownMenuItem(value: ThemeMode.system, child: Text(t.themeSystem)),
                DropdownMenuItem(value: ThemeMode.light, child: Text(t.themeLight)),
                DropdownMenuItem(value: ThemeMode.dark, child: Text(t.themeDark)),
              ],
              onChanged: (m) => ref.read(themeModeProvider.notifier).set(m ?? ThemeMode.system),
            ),
          ),
          ListTile(
            key: const Key('changePassword'),
            leading: const Icon(Icons.password_rounded),
            title: Text(t.changePassword),
            onTap: () => showDialog<void>(context: context, builder: (_) => const ChangePasswordDialog()),
          ),
          const Divider(),
          ListTile(
            leading: const Icon(Icons.logout_rounded, color: Colors.red),
            title: Text(t.logout, style: const TextStyle(color: Colors.red)),
            onTap: () => ref.read(authProvider.notifier).logout(),
          ),
          const Divider(),
          ListTile(leading: const Icon(Icons.info_outline_rounded), title: Text(t.about), subtitle: Text(t.attribution), isThreeLine: true),
        ],
      ),
    );
  }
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
            if (_error != null) Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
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
