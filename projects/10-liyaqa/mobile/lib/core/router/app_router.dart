import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/sign_out.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/member/presentation/bookings_screen.dart';
import '../../features/member/presentation/card_screen.dart';
import '../../features/member/presentation/classes_screen.dart';
import '../../features/member/presentation/progress_screen.dart';
import '../../features/reception/presentation/queue_screen.dart';
import '../../features/reception/presentation/reception_home_screen.dart';
import '../../features/reception/presentation/scanner_screen.dart';
import '../../features/reception/presentation/search_screen.dart';
import '../../features/reception/presentation/sections_screen.dart';
import '../../features/trainer/presentation/measurement_form_screen.dart';
import '../../features/trainer/presentation/plan_editor_screen.dart';
import '../../features/trainer/presentation/sessions_screen.dart';
import '../../features/trainer/presentation/trainee_screen.dart';
import '../../features/trainer/presentation/trainees_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: member → /member, reception (and admin) → /reception, trainer → /trainer.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.member => location.startsWith('/member') ? null : '/member',
      UserRole.reception => location.startsWith('/reception') ? null : '/reception',
      UserRole.trainer => location.startsWith('/trainer') ? null : '/trainer',
      UserRole.unknown => location == '/unsupported' ? null : '/unsupported',
    },
  };
}

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier<AuthState>(ref.read(authProvider));
  ref.listen<AuthState>(authProvider, (_, next) => refresh.value = next);
  ref.onDispose(refresh.dispose);

  StatefulShellBranch branch(String path, Widget screen, [List<RouteBase> routes = const []]) => StatefulShellBranch(
    routes: [GoRoute(path: path, builder: (_, _) => screen, routes: routes)],
  );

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
            actions: [
              Consumer(
                builder: (context, ref, _) => IconButton(onPressed: () => signOut(context, ref), icon: const Icon(Icons.logout_rounded)),
              ),
            ],
          ),
          body: EmptyView(icon: Icons.desktop_windows_rounded, message: AppLocalizations.of(context).unsupportedRole),
        ),
      ),
      // ---- member ----
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => RoleShell(shell: shell, destinations: _memberTabs(context)),
        branches: [
          branch('/member', const CardScreen()),
          branch('/member/classes', const ClassesScreen()),
          branch('/member/bookings', const BookingsScreen()),
          branch('/member/progress', const ProgressScreen()),
          branch('/member/profile', const ProfileScreen()),
        ],
      ),
      // ---- reception ----
      GoRoute(path: '/reception/scan', builder: (_, _) => const ScannerScreen()),
      GoRoute(path: '/reception/search', builder: (_, _) => const SearchScreen()),
      GoRoute(path: '/reception/sections', builder: (_, _) => const SectionsScreen()),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => RoleShell(shell: shell, destinations: _receptionTabs(context)),
        branches: [
          branch('/reception', const ReceptionHomeScreen()),
          branch('/reception/queue', const QueueScreen()),
          branch('/reception/profile', const ProfileScreen()),
        ],
      ),
      // ---- trainer ----
      GoRoute(
        path: '/trainer/members/:id',
        builder: (_, s) => TraineeScreen(memberId: int.parse(s.pathParameters['id']!)),
        routes: [
          GoRoute(
            path: 'measure',
            builder: (_, s) => MeasurementFormScreen(memberId: int.parse(s.pathParameters['id']!)),
          ),
          GoRoute(
            path: 'plan',
            builder: (_, s) => PlanEditorScreen(memberId: int.parse(s.pathParameters['id']!), initial: s.extra as Map<String, dynamic>?),
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => RoleShell(shell: shell, destinations: _trainerTabs(context)),
        branches: [
          branch('/trainer', const TraineesScreen()),
          branch('/trainer/sessions', const SessionsScreen()),
          branch('/trainer/profile', const ProfileScreen()),
        ],
      ),
    ],
  );
});

List<NavigationDestination> _memberTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.qr_code_2_rounded), label: t.myCard),
    NavigationDestination(icon: const Icon(Icons.calendar_month_rounded), label: t.classes),
    NavigationDestination(icon: const Icon(Icons.event_available_rounded), label: t.myBookings),
    NavigationDestination(icon: const Icon(Icons.show_chart_rounded), label: t.myProgress),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

List<NavigationDestination> _receptionTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.door_front_door_rounded), label: t.door),
    NavigationDestination(icon: const Icon(Icons.cloud_sync_rounded), label: t.queue),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

List<NavigationDestination> _trainerTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.groups_rounded), label: t.myTrainees),
    NavigationDestination(icon: const Icon(Icons.sports_gymnastics_rounded), label: t.mySessions),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

class RoleShell extends StatelessWidget {
  const RoleShell({super.key, required this.shell, required this.destinations});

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
