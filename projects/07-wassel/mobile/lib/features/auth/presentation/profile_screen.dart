import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/status_chip.dart';
import '../../../core/widgets/surfaces.dart';

/// Profile + settings (language, theme) + logout.
class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final user = auth is SignedIn ? auth.user : null;
    final locale = ref.watch(localeProvider);
    final theme = ref.watch(themeModeProvider);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    final lastSync = ref.read(prefsProvider).lastSyncAt;

    return Scaffold(
      appBar: AppBar(title: Text(t.account)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null) ...[
            Sheet(
              children: [
                SheetRow(title: user.name, facts: ltr(user.phone)),
                if (user.driver != null)
                  SheetRow(
                    title: user.driver!['vehicle_label'] as String? ?? '',
                    trailing: Text(
                      '${t.commission} ${ltr('${user.driver!['commission_percent']}%')}',
                      style: TextStyle(fontSize: 15, color: context.ui.text),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 16),
          ],
          Sheet(
            children: [
              SheetRow(
                title: pending > 0 ? t.pendingSync(pending) : t.syncNow,
                facts: lastSync == null ? t.neverSynced : t.lastSync(clock(lastSync.toIso8601String())),
                trailing: Icon(Icons.sync_rounded, color: context.ui.mute),
                onTap: () => ref.read(syncNowProvider)(),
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
          const _LogoutButton(),
        ],
      ),
    );
  }
}

/// Logging out empties the device, so unsent changes are sent first; if that fails the driver is told how many he
/// would lose, and staying is the main button.
class _LogoutButton extends ConsumerStatefulWidget {
  const _LogoutButton();

  @override
  ConsumerState<_LogoutButton> createState() => _LogoutButtonState();
}

class _LogoutButtonState extends ConsumerState<_LogoutButton> {
  bool _busy = false;

  Future<void> _logout() async {
    setState(() => _busy = true);
    final db = ref.read(dbProvider);
    try {
      if ((await db.pending()).isNotEmpty) {
        await ref.read(syncNowProvider)();
        final left = (await db.pending()).length;
        if (!mounted) return;
        if (left > 0) {
          final t = AppLocalizations.of(context);
          final leave = await showDialog<bool>(
            context: context,
            builder: (c) => AlertDialog(
              content: Text(t.logoutUnsent(left)),
              actions: [
                TextButton(
                  key: const Key('logoutAnyway'),
                  style: TextButton.styleFrom(foregroundColor: c.ui.bad),
                  onPressed: () => Navigator.pop(c, true),
                  child: Text(t.logoutAnyway),
                ),
                FilledButton(autofocus: true, onPressed: () => Navigator.pop(c, false), child: Text(t.logoutStay)),
              ],
            ),
          );
          if (leave != true) return;
        }
      }
      await ref.read(authProvider.notifier).logout();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => OutlinedButton.icon(
    key: const Key('logout'),
    style: OutlinedButton.styleFrom(foregroundColor: context.ui.bad),
    icon: _busy
        ? const SizedBox.square(dimension: 18, child: CircularProgressIndicator(strokeWidth: 2))
        : const Icon(Icons.logout_rounded, size: 20),
    label: Text(AppLocalizations.of(context).logout),
    onPressed: _busy ? null : _logout,
  );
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
