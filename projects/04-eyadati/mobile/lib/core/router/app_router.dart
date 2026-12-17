import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/booking/data/models.dart';
import '../../features/booking/presentation/appointments_screen.dart';
import '../../features/booking/presentation/book_screen.dart';
import '../../features/booking/presentation/slots_screen.dart';
import '../../features/doctor/presentation/doctor_queue_screen.dart';
import '../../features/ticket/presentation/ticket_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: patient → /patient (my turn, book, appointments), doctor → /doctor (the "Next" screen);
/// dashboard roles get a polite "use the web dashboard" page.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) => switch (user.role) {
      UserRole.patient => location.startsWith('/patient') ? null : '/patient',
      UserRole.doctor => location.startsWith('/doctor') ? null : '/doctor',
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
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _patientTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [GoRoute(path: '/patient', builder: (_, _) => const TicketScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/patient/book',
                builder: (_, _) => const BookScreen(),
                routes: [
                  GoRoute(
                    path: 'doctor/:id',
                    builder: (_, s) => SlotsScreen(doctor: s.extra! as Doctor),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/patient/appointments', builder: (_, _) => const AppointmentsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/patient/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _RoleShell(shell: shell, destinations: _doctorTabs(context)),
        branches: [
          StatefulShellBranch(
            routes: [GoRoute(path: '/doctor', builder: (_, _) => const DoctorQueueScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/doctor/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
    ],
  );
});

List<NavigationDestination> _patientTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.confirmation_number_rounded), label: t.myTicket),
    NavigationDestination(icon: const Icon(Icons.add_circle_rounded), label: t.book),
    NavigationDestination(icon: const Icon(Icons.event_note_rounded), label: t.myAppointments),
    NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
  ];
}

List<NavigationDestination> _doctorTabs(BuildContext context) {
  final t = AppLocalizations.of(context);
  return [
    NavigationDestination(icon: const Icon(Icons.queue_rounded), label: t.doctorQueue),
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
