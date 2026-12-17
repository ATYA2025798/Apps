import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';

class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final user = ref.watch(currentUserProvider);
    final locale = ref.watch(localeProvider);
    final mode = ref.watch(themeModeProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.settings)),
      body: ListView(
        children: [
          if (user != null)
            ListTile(
              leading: const CircleAvatar(child: Icon(Icons.person_rounded)),
              title: Text(user.name),
              subtitle: Text(user.lines.isEmpty ? user.phone : t.myLines(user.lines.join('، '))),
            ),
          if (user?.isCollector ?? false)
            ListTile(
              leading: const Icon(Icons.sync_rounded),
              title: Text(t.syncTitle),
              trailing: const Icon(Icons.chevron_left_rounded),
              onTap: () => context.go('/c/more/sync'),
            ),
          ListTile(
            leading: const Icon(Icons.language_rounded),
            title: Text(t.language),
            trailing: SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'ar', label: Text('عربي')),
                ButtonSegment(value: 'en', label: Text('EN')),
              ],
              selected: {locale.languageCode},
              onSelectionChanged: (s) => ref.read(localeProvider.notifier).set(Locale(s.first)),
            ),
          ),
          ListTile(
            leading: const Icon(Icons.dark_mode_rounded),
            title: Text(t.theme),
            trailing: DropdownButton<ThemeMode>(
              value: mode,
              onChanged: (m) => m == null ? null : ref.read(themeModeProvider.notifier).set(m),
              items: [
                DropdownMenuItem(value: ThemeMode.system, child: Text(t.themeSystem)),
                DropdownMenuItem(value: ThemeMode.light, child: Text(t.themeLight)),
                DropdownMenuItem(value: ThemeMode.dark, child: Text(t.themeDark)),
              ],
            ),
          ),
          const Divider(),
          ListTile(
            key: const Key('logout'),
            leading: const Icon(Icons.logout_rounded),
            title: Text(t.logout),
            onTap: () => ref.read(authProvider.notifier).logout(),
          ),
        ],
      ),
    );
  }
}
