import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/agent/presentation/agent_home_screen.dart';
import '../../features/agent/presentation/agent_orphans_screen.dart';
import '../../features/agent/presentation/deliver_flow_screen.dart';
import '../../features/agent/presentation/orphan_update_screen.dart';
import '../../features/agent/presentation/upload_queue_screen.dart';
import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/sponsor/presentation/documents_screens.dart';
import '../../features/sponsor/presentation/sponsorship_detail_screen.dart';
import '../../features/sponsor/presentation/sponsorships_screen.dart';
import '../../features/sponsor/presentation/video_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: agent → /agent shell, sponsor → /sponsor shell, signed out → /login.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.agent => location.startsWith('/agent') || location == '/profile' ? null : '/agent',
      UserRole.sponsor => location.startsWith('/sponsor') || location == '/profile' ? null : '/sponsor',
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
      GoRoute(path: '/profile', builder: (_, _) => const ProfileScreen()),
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
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _agentTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/agent',
                builder: (_, _) => const AgentHomeScreen(),
                routes: [
                  GoRoute(
                    path: 'deliver/:paymentId',
                    builder: (_, s) => DeliverFlowScreen(paymentId: int.parse(s.pathParameters['paymentId']!)),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/agent/uploads', builder: (_, _) => const UploadQueueScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/agent/orphans',
                builder: (_, _) => const AgentOrphansScreen(),
                routes: [
                  GoRoute(
                    path: ':id/update',
                    builder: (_, s) => OrphanUpdateScreen(orphanId: int.parse(s.pathParameters['id']!), orphanName: s.extra as String?),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/agent/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _sponsorTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/sponsor',
                builder: (_, _) => const SponsorshipsScreen(),
                routes: [
                  GoRoute(
                    path: 'sponsorships/:id',
                    builder: (_, s) => SponsorshipDetailScreen(sponsorship: s.extra! as Map<String, dynamic>),
                  ),
                  GoRoute(
                    path: 'video',
                    builder: (_, s) => VideoScreen(delivery: s.extra! as Map<String, dynamic>),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/sponsor/receipts', builder: (_, _) => const ReceiptsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/sponsor/reports', builder: (_, _) => const ReportsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/sponsor/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
    ],
  );
});

List<NavigationDestination> _agentTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.home_rounded), label: t.home),
    NavigationDestination(icon: const Icon(Icons.cloud_upload_rounded), label: t.uploadQueue),
    NavigationDestination(icon: const Icon(Icons.groups_rounded), label: t.myOrphans),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

List<NavigationDestination> _sponsorTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.volunteer_activism_rounded), label: t.sponsorHomeTitle),
    NavigationDestination(icon: const Icon(Icons.receipt_long_rounded), label: t.receipts),
    NavigationDestination(icon: const Icon(Icons.insert_chart_outlined_rounded), label: t.reports),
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
