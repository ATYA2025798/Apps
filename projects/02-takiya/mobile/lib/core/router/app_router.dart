import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/distributor/presentation/distributor_home_screen.dart';
import '../../features/distributor/presentation/points_screen.dart';
import '../../features/distributor/presentation/queue_screen.dart';
import '../../features/distributor/presentation/scanner_screen.dart';
import '../../features/distributor/presentation/search_screen.dart';
import '../../features/donor/presentation/donor_reports_screen.dart';
import '../../features/donor/presentation/report_detail_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: distributor → point picker until a point is chosen, then /distributor;
/// donor → /donor; staff (dashboard users) → a polite "use the web dashboard" page.
String? redirectFor(AuthState auth, int? pointId, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.distributor when pointId == null => location == '/points' ? null : '/points',
      // Once a point is chosen the picker is done: leaving '/points' allowed here kept the distributor stuck on it.
      // Changing the point goes through choose(null) (profile), which brings the picker back via the branch above.
      UserRole.distributor => location.startsWith('/distributor') ? null : '/distributor',
      UserRole.donor => location.startsWith('/donor') ? null : '/donor',
      _ => location == '/unsupported' ? null : '/unsupported',
    },
  };
}

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier<(AuthState, int?)>((ref.read(authProvider), ref.read(pointProvider)));
  ref.listen<AuthState>(authProvider, (_, next) => refresh.value = (next, refresh.value.$2));
  ref.listen<int?>(pointProvider, (_, next) => refresh.value = (refresh.value.$1, next));
  ref.onDispose(refresh.dispose);

  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: refresh,
    redirect: (context, state) => redirectFor(refresh.value.$1, refresh.value.$2, state.matchedLocation),
    routes: [
      GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
      GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
      GoRoute(path: '/points', builder: (_, _) => const PointsScreen()),
      GoRoute(
        path: '/unsupported',
        builder: (context, _) => Scaffold(
          appBar: AppBar(
            actions: [IconButton(onPressed: () => ref.read(authProvider.notifier).logout(), icon: const Icon(Icons.logout_rounded))],
          ),
          body: EmptyView(icon: Icons.desktop_windows_rounded, message: AppLocalizations.of(context).errorForbidden),
        ),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _distributorTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/distributor',
                builder: (_, _) => const DistributorHomeScreen(),
                routes: [
                  GoRoute(path: 'scan', builder: (_, _) => const ScannerScreen()),
                  GoRoute(path: 'search', builder: (_, _) => const SearchScreen()),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/distributor/queue', builder: (_, _) => const QueueScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/distributor/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _donorTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/donor',
                builder: (_, _) => const DonorReportsScreen(),
                routes: [
                  GoRoute(
                    path: 'reports/:id',
                    builder: (_, s) => ReportDetailScreen(reportId: int.parse(s.pathParameters['id']!)),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/donor/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
    ],
  );
});

List<NavigationDestination> _distributorTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.soup_kitchen_rounded), label: t.home),
    NavigationDestination(icon: const Icon(Icons.cloud_sync_rounded), label: t.queue),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

List<NavigationDestination> _donorTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.volunteer_activism_rounded), label: t.donorHome),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

class _RoleShell extends StatelessWidget {
  const _RoleShell({required this.shell, required this.destinations});

  final StatefulNavigationShell shell;
  final List<NavigationDestination> destinations;

  @override
  Widget build(BuildContext context) => Scaffold(
    body: shell,
    bottomNavigationBar: NavigationBar(
      selectedIndex: shell.currentIndex,
      onDestinationSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
      destinations: destinations,
    ),
  );
}
