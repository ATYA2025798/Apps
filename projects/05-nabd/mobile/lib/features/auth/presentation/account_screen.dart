import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';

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

    return Scaffold(
      appBar: AppBar(title: Text(t.account)),
      body: ListView(
        children: [
          if (user != null)
            ListTile(
              leading: CircleAvatar(
                radius: 26,
                child: Text(
                  profile?.bloodType ?? user.name.characters.first,
                  // A blood group is LTR ("O+"); in an RTL paragraph the sign would jump before the letter.
                  textDirection: profile != null ? TextDirection.ltr : null,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              title: Text(profile?.name ?? user.name),
              subtitle: Text(user.phone, textDirection: TextDirection.ltr, textAlign: TextAlign.start),
            ),
          if (profile != null)
            ListTile(
              leading: const Icon(Icons.location_city_rounded),
              title: Text(profile.city),
              subtitle: Text(t.radius(profile.radiusKm.toString())),
            ),
          ListTile(
            key: const Key('editProfile'),
            leading: const Icon(Icons.edit_rounded),
            title: Text(t.editProfile),
            onTap: () => context.go('/account/edit'),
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
            leading: const Icon(Icons.info_outline_rounded),
            title: Text(t.about),
            subtitle: Text('${t.aboutText}\n\n${t.disclaimer}'),
            isThreeLine: true,
          ),
          const Divider(),
          ListTile(
            key: const Key('logout'),
            leading: Icon(Icons.logout_rounded, color: Theme.of(context).colorScheme.error),
            title: Text(t.logout, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            onTap: () => ref.read(authProvider.notifier).logout(),
          ),
        ],
      ),
    );
  }
}
