import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/register_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/dispense/presentation/checkout_screen.dart';
import '../../features/dispense/presentation/dispense_screen.dart';
import '../../features/dispense/presentation/receipt_screen.dart';
import '../../features/exchange/presentation/exchange_screen.dart';
import '../../features/expiry/presentation/expiry_screen.dart';
import '../../features/patient/presentation/alerts_screen.dart';
import '../../features/patient/presentation/inbox_screen.dart';
import '../../features/patient/presentation/medicine_screen.dart';
import '../../features/patient/presentation/search_screen.dart';
import '../../features/receive/presentation/receive_screen.dart';
import '../../features/settings/presentation/more_screen.dart';
import '../../features/settings/presentation/sync_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Role-based routing: pharmacy staff → /s (dispense, receive, expiry, exchange); patients and guests → /p
/// (search, alerts, notifications); the network admin works on the dashboard only.
String? redirectFor(AuthState auth, String location) {
  bool at(String p) => location == p || location.startsWith('$p/');
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' || location == '/register' ? null : '/login',
    Guest() => at('/p') ? null : '/p/search',
    SignedIn(:final user) when user.isStaff => at('/s') ? null : '/s/dispense',
    SignedIn(:final user) when user.isPatient => at('/p') ? null : '/p/search',
    SignedIn() => location == '/unsupported' ? null : '/unsupported',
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
      GoRoute(path: '/register', builder: (_, _) => const RegisterScreen()),
      GoRoute(
        path: '/unsupported',
        builder: (context, _) => Scaffold(
          appBar: AppBar(
            actions: [IconButton(onPressed: () => ref.read(authProvider.notifier).logout(), icon: const Icon(Icons.logout_rounded))],
          ),
          body: EmptyView(icon: Icons.desktop_windows_rounded, message: AppLocalizations.of(context).adminUseDashboard),
        ),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _StaffShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/s/dispense',
                builder: (_, _) => const DispenseScreen(),
                routes: [
                  GoRoute(path: 'checkout', builder: (_, _) => const CheckoutScreen()),
                  GoRoute(
                    path: 'receipt/:id',
                    builder: (_, s) => ReceiptScreen(id: s.pathParameters['id']!),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/s/receive', builder: (_, _) => const ReceiveScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/s/expiry', builder: (_, _) => const ExpiryScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/s/exchange', builder: (_, _) => const ExchangeScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/s/more',
                builder: (_, _) => const MoreScreen(),
                routes: [GoRoute(path: 'sync', builder: (_, _) => const SyncScreen())],
              ),
            ],
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _PatientShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/p/search',
                builder: (_, _) => const SearchScreen(),
                routes: [
                  GoRoute(
                    path: 'medicine/:id',
                    builder: (_, s) => MedicineScreen(id: int.parse(s.pathParameters['id']!)),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/p/alerts', builder: (_, _) => const AlertsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/p/inbox', builder: (_, _) => const InboxScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/p/more', builder: (_, _) => const MoreScreen())],
          ),
        ],
      ),
    ],
  );
});

class _StaffShell extends ConsumerWidget {
  const _StaffShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.watch(autoSyncProvider);
    final t = AppLocalizations.of(context);
    return Scaffold(
      body: shell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: shell.currentIndex,
        onDestinationSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.point_of_sale_rounded), label: t.tabDispense),
          NavigationDestination(icon: const Icon(Icons.inventory_rounded), label: t.tabReceive),
          NavigationDestination(icon: const Icon(Icons.event_busy_rounded), label: t.tabExpiry),
          NavigationDestination(icon: const Icon(Icons.swap_horiz_rounded), label: t.tabExchange),
          NavigationDestination(icon: const Icon(Icons.more_horiz_rounded), label: t.more),
        ],
      ),
    );
  }
}

class _PatientShell extends StatelessWidget {
  const _PatientShell({required this.shell});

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
          NavigationDestination(icon: const Icon(Icons.search_rounded), label: t.tabSearch),
          NavigationDestination(icon: const Icon(Icons.notifications_active_rounded), label: t.tabAlerts),
          NavigationDestination(icon: const Icon(Icons.inbox_rounded), label: t.tabInbox),
          NavigationDestination(icon: const Icon(Icons.more_horiz_rounded), label: t.more),
        ],
      ),
    );
  }
}
