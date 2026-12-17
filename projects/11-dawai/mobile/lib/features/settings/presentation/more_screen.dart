import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../auth/data/app_user.dart';

/// "More" for every role: profile, sync queue (staff), language, theme, sign out / sign in (guest).
class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final user = ref.watch(currentUserProvider);
    final pending = ref.watch(pendingCountProvider).value ?? 0;
    final locale = ref.watch(localeProvider);
    final theme = ref.watch(themeModeProvider);
    final staff = user?.isStaff ?? false;
    String role(AppUser u) => switch (u.role) {
      UserRole.owner => t.roleOwner,
      UserRole.pharmacist => t.rolePharmacist,
      UserRole.patient => t.rolePatient,
      _ => '',
    };
    return Scaffold(
      appBar: AppBar(title: Text(t.more)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: ListTile(
              leading: CircleAvatar(child: Text(user?.name.characters.first ?? '?')),
              title: Text(user?.name ?? t.guest),
              subtitle: user == null ? Text(t.guestHint) : Text([role(user), user.pharmacy?.name].whereType<String>().where((s) => s.isNotEmpty).join(' · ')),
            ),
          ),
          if (staff) ...[
            const SizedBox(height: 12),
            Card(
              child: ListTile(
                key: const Key('syncTile'),
                leading: const Icon(Icons.cloud_sync_rounded),
                title: Text(t.syncQueue),
                subtitle: pending > 0 ? Text(t.pendingSync(pending)) : null,
                trailing: const Icon(Icons.chevron_left_rounded),
                onTap: () => context.push('/s/more/sync'),
              ),
            ),
          ],
          const SizedBox(height: 12),
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.translate_rounded),
                  title: Text(t.language),
                  trailing: SegmentedButton<String>(
                    segments: [ButtonSegment(value: 'ar', label: Text(t.arabic)), ButtonSegment(value: 'en', label: Text(t.english))],
                    selected: {locale.languageCode},
                    onSelectionChanged: (s) => ref.read(localeProvider.notifier).set(Locale(s.first)),
                  ),
                ),
                ListTile(
                  leading: const Icon(Icons.dark_mode_rounded),
                  title: Text(t.theme),
                  trailing: DropdownButton<ThemeMode>(
                    value: theme,
                    underline: const SizedBox.shrink(),
                    items: [
                      DropdownMenuItem(value: ThemeMode.system, child: Text(t.themeSystem)),
                      DropdownMenuItem(value: ThemeMode.light, child: Text(t.themeLight)),
                      DropdownMenuItem(value: ThemeMode.dark, child: Text(t.themeDark)),
                    ],
                    onChanged: (m) => m == null ? null : ref.read(themeModeProvider.notifier).set(m),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (user == null)
            FilledButton.icon(key: const Key('signIn'), onPressed: () => ref.read(authProvider.notifier).leaveGuest(), icon: const Icon(Icons.login_rounded), label: Text(t.login))
          else
            OutlinedButton.icon(
              key: const Key('logout'),
              onPressed: () async {
                if (pending > 0) {
                  final ok = await showDialog<bool>(
                    context: context,
                    builder: (ctx) => AlertDialog(
                      content: Text(t.logoutConfirm(pending)),
                      actions: [
                        TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(t.cancel)),
                        FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(t.logout)),
                      ],
                    ),
                  );
                  if (ok != true) return;
                }
                await ref.read(authProvider.notifier).logout();
              },
              icon: const Icon(Icons.logout_rounded),
              label: Text(t.logout),
            ),
        ],
      ),
    );
  }
}
