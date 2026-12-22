import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/surfaces.dart';
import '../../donor/presentation/widgets.dart';

/// Account: identity, edit profile, settings (language, theme), about, sign out.
class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final auth = ref.watch(authProvider);
    final user = auth is SignedIn ? auth.user : null;
    final profile = ref.watch(profileProvider).value?.profile;
    final locale = ref.watch(localeProvider);
    final theme = ref.watch(themeModeProvider);
    final c = context.ui;

    return Scaffold(
      appBar: AppBar(title: Text(t.account)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (user != null)
            Sheet(
              children: [
                SheetRow(
                  leading: profile == null ? null : BloodTypeLabel(profile.bloodType, key: const Key('myBloodType')),
                  title: profile?.name ?? user.name,
                  facts: joinFacts('، ', [ltr(user.phone), ?profile?.city]),
                ),
                if (profile != null)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
                    child: Text(t.radius(profile.radiusKm.toString()), style: TextStyle(fontSize: 15, color: c.text)),
                  ),
                SheetRow(
                  key: const Key('editProfile'),
                  title: t.editProfile,
                  trailing: Icon(Icons.edit_rounded, size: 20, color: c.mute),
                  onTap: () => context.go('/account/edit'),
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
              for (final s in [t.aboutText, t.disclaimer])
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
                  child: Text(s, style: TextStyle(fontSize: 14, height: 1.65, color: c.text)),
                ),
            ],
          ),
          const SizedBox(height: 16),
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
