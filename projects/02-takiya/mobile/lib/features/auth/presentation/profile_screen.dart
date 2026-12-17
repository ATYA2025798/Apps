import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';

/// Profile + settings (language, theme) + logout (warns when uploads are still pending).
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
      appBar: AppBar(title: Text(t.profile)),
      body: ListView(
        children: [
          if (user != null)
            ListTile(
              leading: CircleAvatar(radius: 26, child: Text(user.name.characters.first)),
              title: Text(user.name),
              subtitle: Text(user.phone, textDirection: TextDirection.ltr, textAlign: TextAlign.start),
            ),
          if (user?.roles.contains('distributor') ?? false)
            ListTile(
              leading: const Icon(Icons.sync_rounded),
              title: Text(pending > 0 ? t.pendingSync(pending) : t.syncNow),
              subtitle: Text(lastSync == null ? t.neverSynced : t.lastSync(TimeOfDay.fromDateTime(lastSync).format(context))),
              onTap: () => ref.read(syncNowProvider)(),
            ),
          if (user?.roles.contains('distributor') ?? false)
            ListTile(
              leading: const Icon(Icons.place_rounded),
              title: Text(t.changePoint),
              subtitle: Text(ref.read(distributorRepositoryProvider).today?.pointName ?? ''),
              onTap: () => ref.read(pointProvider.notifier).choose(null),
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
          const Divider(),
          ListTile(
            leading: const Icon(Icons.logout_rounded, color: Colors.red),
            title: Text(t.logout, style: const TextStyle(color: Colors.red)),
            onTap: () async {
              if (pending > 0) {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (c) => AlertDialog(
                    content: Text(t.logoutConfirm),
                    actions: [
                      TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t.cancel)),
                      FilledButton(onPressed: () => Navigator.pop(c, true), child: Text(t.confirm)),
                    ],
                  ),
                );
                if (ok != true) return;
              }
              await ref.read(authProvider.notifier).logout();
            },
          ),
        ],
      ),
    );
  }
}
