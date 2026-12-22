import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/parent/presentation/children_screen.dart';
import '../../features/parent/presentation/notifications_screen.dart';
import '../../features/student/presentation/student_screen.dart';
import '../../features/teacher/presentation/circle_screen.dart';
import '../../features/teacher/presentation/queue_screen.dart';
import '../../features/teacher/presentation/recitation_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: teacher → /teacher, parent → /parent; dashboard roles get a polite
/// "use the web dashboard" page.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.teacher => location.startsWith('/teacher') ? null : '/teacher',
      UserRole.parent => location.startsWith('/parent') ? null : '/parent',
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
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _teacherTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/teacher',
                builder: (_, _) => const CircleScreen(),
                routes: [
                  GoRoute(
                    path: 'student/:id',
                    builder: (_, s) =>
                        StudentScreen(studentId: int.parse(s.pathParameters['id']!), name: s.extra as String?, canRecord: true),
                    routes: [
                      GoRoute(
                        path: 'recite',
                        builder: (_, s) => RecitationScreen(studentId: int.parse(s.pathParameters['id']!), studentName: s.extra as String?),
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/teacher/queue', builder: (_, _) => const QueueScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/teacher/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => Consumer(
          builder: (context, ref, _) => _RoleShell(
            shell: shell,
            destinations: _parentTabs(context, ref.watch(notificationsProvider).value?.data['unread'] as int? ?? 0),
          ),
        ),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/parent',
                builder: (_, _) => const ChildrenScreen(),
                routes: [
                  GoRoute(
                    path: 'child/:id',
                    builder: (_, s) => StudentScreen(studentId: int.parse(s.pathParameters['id']!), name: s.extra as String?),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/parent/notifications', builder: (_, _) => const NotificationsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/parent/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
    ],
  );
});

List<NavigationDestination> _teacherTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.groups_rounded), label: t.myCircle),
    NavigationDestination(icon: const Icon(Icons.cloud_sync_rounded), label: t.queue),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

List<NavigationDestination> _parentTabs(BuildContext context, int unread) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.family_restroom_rounded), label: t.myChildren),
    NavigationDestination(
      icon: Badge(isLabelVisible: unread > 0, label: Text('$unread'), child: const Icon(Icons.notifications_rounded)),
      label: t.notifications,
    ),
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
