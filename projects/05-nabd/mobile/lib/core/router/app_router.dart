import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/account_screen.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/donor/presentation/donations_screen.dart';
import '../../features/donor/presentation/home_screen.dart';
import '../../features/donor/presentation/notifications_screen.dart';
import '../../features/donor/presentation/profile_form_screen.dart';
import '../../features/donor/presentation/request_detail_screen.dart';
import '../../features/donor/presentation/requests_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

const _donorAreas = ['/home', '/requests', '/donations', '/account', '/notifications'];

/// Donors only: a donor without a profile must register first; dashboard roles get a polite "use the web" page.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.donor when !user.hasDonorProfile => location == '/register' ? null : '/register',
      UserRole.donor => _donorAreas.any(location.startsWith) ? null : '/home',
      _ => location == '/unsupported' ? null : '/unsupported',
    },
  };
}

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier<AuthState>(ref.read(authProvider));
  ref.listen<AuthState>(authProvider, (_, next) => refresh.value = next);
  ref.onDispose(refresh.dispose);

  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: refresh,
    redirect: (context, state) => redirectFor(refresh.value, state.matchedLocation),
    routes: [
      GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(path: '/register', builder: (_, _) => const ProfileFormScreen(firstTime: true)),
      GoRoute(path: '/notifications', builder: (_, _) => const NotificationsScreen()),
      GoRoute(
        path: '/unsupported',
        builder: (context, _) => Scaffold(
          appBar: AppBar(
            actions: [
              IconButton(
                tooltip: AppLocalizations.of(context).logout,
                onPressed: () => ref.read(authProvider.notifier).logout(),
                icon: const Icon(Icons.logout_rounded),
              ),
            ],
          ),
          body: EmptyView(icon: Icons.desktop_windows_rounded, message: AppLocalizations.of(context).errorForbidden),
        ),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _DonorShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [GoRoute(path: '/home', builder: (_, _) => const HomeScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/requests',
                builder: (_, _) => const RequestsScreen(),
                routes: [
                  GoRoute(
                    path: ':id',
                    builder: (_, s) => RequestDetailScreen(id: int.parse(s.pathParameters['id']!)),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/donations', builder: (_, _) => const DonationsScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/account',
                builder: (_, _) => const AccountScreen(),
                routes: [GoRoute(path: 'edit', builder: (_, _) => const ProfileFormScreen(firstTime: false))],
              ),
            ],
          ),
        ],
      ),
    ],
  );
});

class _DonorShell extends StatelessWidget {
  const _DonorShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      body: shell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: shell.currentIndex,
        onDestinationSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.favorite_rounded), label: t.home),
          NavigationDestination(icon: const Icon(Icons.bloodtype_rounded), label: t.requests),
          NavigationDestination(icon: const Icon(Icons.volunteer_activism_rounded), label: t.myDonations),
          NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.account),
        ],
      ),
    );
  }
}
