import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';

/// "More": drawer session, sync status, language, theme, sign out.
class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final user = ref.watch(currentUserProvider);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    final locale = ref.watch(localeProvider);
    final theme = ref.watch(themeModeProvider);
    final c = context.ui;
    final go = Icon(Icons.chevron_right_rounded, color: c.mute);
    return Scaffold(
      appBar: AppBar(title: Text(t.more)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Sheet(
            children: [
              SheetRow(
                title: user?.name ?? '',
                facts: joinFacts('، ', [user?.isOwner == true ? t.roleOwner : t.roleCashier, user?.shop?.name]),
              ),
              SheetRow(key: const Key('cashTile'), title: t.cashSession, trailing: go, onTap: () => context.push('/more/cash')),
              SheetRow(
                key: const Key('syncTile'),
                title: t.sync,
                facts: pending > 0 ? t.pendingSync(pending) : null,
                trailing: go,
                onTap: () => context.push('/more/sync'),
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

/// Signing out empties the phone, so unsent records are sent first; if that fails the user is told how many he would
/// lose, and staying is the main button.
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
      if (await db.pendingCount() > 0) {
        await ref.read(syncNowProvider)();
        final left = await db.pendingCount();
        if (!mounted) return;
        if (left > 0) {
          final t = AppLocalizations.of(context);
          final leave = await showDialog<bool>(
            context: context,
            builder: (ctx) => AlertDialog(
              content: Text(t.logoutUnsent(left)),
              actions: [
                TextButton(
                  key: const Key('logoutAnyway'),
                  style: TextButton.styleFrom(foregroundColor: ctx.ui.bad),
                  onPressed: () => Navigator.pop(ctx, true),
                  child: Text(t.logoutAnyway),
                ),
                FilledButton(autofocus: true, onPressed: () => Navigator.pop(ctx, false), child: Text(t.logoutStay)),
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
  Widget build(BuildContext context) => OutlinedButton(
    key: const Key('logout'),
    style: OutlinedButton.styleFrom(foregroundColor: context.ui.bad),
    onPressed: _busy ? null : _logout,
    child: _busy
        ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2))
        : Text(AppLocalizations.of(context).logout),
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
