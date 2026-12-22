import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/sync/sync_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';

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
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null)
            Sheet(
              children: [
                SheetRow(title: user.name, facts: joinFacts('', [user.phone])),
                if (user.roles.contains('agent'))
                  SheetRow(
                    title: pending > 0 ? t.pendingSync(pending) : t.syncNow,
                    facts: lastSync == null ? t.neverSynced : t.lastSync(TimeOfDay.fromDateTime(lastSync).format(context)),
                    trailing: Icon(Icons.sync_rounded, color: context.ui.link),
                    onTap: () => ref.read(syncServiceProvider).run(),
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
          OutlinedButton.icon(
            style: OutlinedButton.styleFrom(foregroundColor: context.ui.bad),
            icon: const Icon(Icons.logout_rounded, size: 20),
            label: Text(t.logout),
            onPressed: () async {
              if (await ref.read(dbProvider).pendingCount() > 0) {
                // try to send first; a slow video must not hold the button for ever
                await ref.read(syncServiceProvider).run().timeout(const Duration(seconds: 8), onTimeout: () => SyncState.running);
                final left = await ref.read(dbProvider).pendingCount();
                if (!context.mounted) return;
                if (left > 0) {
                  final leave = await showDialog<bool>(
                    context: context,
                    builder: (c) => AlertDialog(
                      content: Text(t.logoutConfirm(left)),
                      actions: [
                        TextButton(onPressed: () => Navigator.pop(c, true), child: Text(t.logout)),
                        FilledButton(onPressed: () => Navigator.pop(c, false), child: Text(t.stay)),
                      ],
                    ),
                  );
                  if (leave != true) return;
                }
              }
              await ref.read(authProvider.notifier).logout();
            },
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
