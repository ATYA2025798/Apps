import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/academy/data/models.dart';
import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/catalog/presentation/catalog_screen.dart';
import '../../features/student/presentation/certificates_screen.dart';
import '../../features/student/presentation/courses_screen.dart';
import '../../features/student/presentation/home_screen.dart';
import '../../features/student/presentation/payments_screen.dart';
import '../../features/student/presentation/scan_screen.dart';
import '../../features/student/presentation/schedule_screen.dart';
import '../../features/trainer/presentation/group_screen.dart';
import '../../features/trainer/presentation/groups_screen.dart';
import '../../features/trainer/presentation/qr_screen.dart';
import '../../features/trainer/presentation/session_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: student → /student (home, schedule, courses, payments, certificates),
/// trainer → /trainer (groups → sessions → QR); dashboard roles get a polite "use the web dashboard" page.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.student => location.startsWith('/student') || location.startsWith('/catalog') || location == '/profile' ? null : '/student',
      UserRole.trainer => location.startsWith('/trainer') || location == '/profile' ? null : '/trainer',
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
      GoRoute(path: '/catalog', builder: (_, _) => const CatalogScreen()),
      GoRoute(
        path: '/unsupported',
        builder: (context, _) => Scaffold(
          appBar: AppBar(
            actions: [IconButton(onPressed: () => ref.read(authProvider.notifier).logout(), icon: const Icon(Icons.logout_rounded))],
          ),
          body: EmptyView(icon: Icons.desktop_windows_rounded, message: AppLocalizations.of(context).errorForbidden),
        ),
      ),
      GoRoute(path: '/student/scan', builder: (_, _) => const ScanScreen()),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _studentTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [GoRoute(path: '/student', builder: (_, _) => const HomeScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/student/schedule', builder: (_, _) => const ScheduleScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/student/courses', builder: (_, _) => const CoursesScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/student/payments', builder: (_, _) => const PaymentsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/student/certificates', builder: (_, _) => const CertificatesScreen())],
          ),
        ],
      ),
      GoRoute(
        path: '/trainer',
        builder: (_, _) => const GroupsScreen(),
        routes: [
          GoRoute(
            path: 'groups/:id',
            builder: (_, s) => GroupScreen(group: s.extra! as GroupInfo),
            routes: [
              GoRoute(
                path: 'sessions/:sid',
                builder: (_, s) => SessionScreen(sessionId: int.parse(s.pathParameters['sid']!)),
              ),
              GoRoute(
                path: 'sessions/:sid/qr',
                builder: (_, s) => QrScreen(sessionId: int.parse(s.pathParameters['sid']!)),
              ),
            ],
          ),
        ],
      ),
    ],
  );
});

List<NavigationDestination> _studentTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.home_rounded), label: t.home),
    NavigationDestination(icon: const Icon(Icons.calendar_month_rounded), label: t.schedule),
    NavigationDestination(icon: const Icon(Icons.school_rounded), label: t.myCourses),
    NavigationDestination(icon: const Icon(Icons.payments_rounded), label: t.payments),
    NavigationDestination(icon: const Icon(Icons.workspace_premium_rounded), label: t.certificates),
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
