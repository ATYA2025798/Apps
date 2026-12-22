import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';

class MoreScreen extends ConsumerWidget {
  const MoreScreen({super.key});

  /// Signing out wipes the phone, so unsent work is sent first; if that fails the collector decides knowingly.
  Future<void> _logout(BuildContext context, WidgetRef ref, AppLocalizations t) async {
    final db = ref.read(dbProvider);
    if (await db.unsentCount() > 0) await ref.read(syncNowProvider)();
    final unsent = await db.unsentCount();
    if (unsent > 0) {
      if (!context.mounted) return;
      final leave = await showDialog<bool>(
        context: context,
        builder: (c) => AlertDialog(
          title: Text(t.unsentTitle),
          content: Text(t.unsentBody(unsent)),
          actions: [
            TextButton(
              key: const Key('logoutAnyway'),
              onPressed: () => Navigator.pop(c, true),
              child: Text(t.logoutAnyway, style: TextStyle(color: c.mw.bad)),
            ),
            FilledButton(key: const Key('stay'), onPressed: () => Navigator.pop(c, false), child: Text(t.stay)),
          ],
        ),
      );
      if (leave != true) return;
    }
    await ref.read(authProvider.notifier).logout();
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.mw;
    final user = ref.watch(currentUserProvider);
    final locale = ref.watch(localeProvider);
    final mode = ref.watch(themeModeProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.settings)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null)
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 4, 4, 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    user.name,
                    style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: c.ink),
                  ),
                  Text(
                    user.lines.isEmpty ? user.phone : t.myLines(joinFacts(t.listSeparator, user.lines)),
                    style: TextStyle(color: c.mute),
                  ),
                ],
              ),
            ),
          Sheet(
            children: [
              if (user?.isCollector ?? false)
                ListTile(
                  title: Text(t.syncTitle),
                  trailing: Icon(Icons.arrow_forward_ios_rounded, size: 16, color: c.mute),
                  onTap: () => context.go('/c/more/sync'),
                ),
              ListTile(
                title: Text(t.language),
                trailing: SegmentedButton<String>(
                  showSelectedIcon: false,
                  segments: const [
                    ButtonSegment(value: 'ar', label: Text('عربي')),
                    ButtonSegment(value: 'en', label: Text('EN')),
                  ],
                  selected: {locale.languageCode},
                  onSelectionChanged: (s) => ref.read(localeProvider.notifier).set(Locale(s.first)),
                ),
              ),
              ListTile(
                title: Text(t.theme),
                trailing: DropdownButton<ThemeMode>(
                  value: mode,
                  underline: const SizedBox.shrink(),
                  onChanged: (m) => m == null ? null : ref.read(themeModeProvider.notifier).set(m),
                  items: [
                    DropdownMenuItem(value: ThemeMode.system, child: Text(t.themeSystem)),
                    DropdownMenuItem(value: ThemeMode.light, child: Text(t.themeLight)),
                    DropdownMenuItem(value: ThemeMode.dark, child: Text(t.themeDark)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Sheet(
            children: [
              ListTile(
                key: const Key('logout'),
                title: Text(t.logout, style: TextStyle(color: c.bad)),
                onTap: () => _logout(context, ref, t),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
