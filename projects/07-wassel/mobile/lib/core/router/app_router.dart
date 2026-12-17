import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/profile_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/custody/presentation/custody_screen.dart';
import '../../features/history/presentation/history_screen.dart';
import '../../features/orders/presentation/deliver_screen.dart';
import '../../features/orders/presentation/order_detail_screen.dart';
import '../../features/orders/presentation/orders_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Drivers → the 4-tab shell; any other account → "use the web dashboard".
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) when user.role == UserRole.driver =>
      location.startsWith('/orders') ||
              location.startsWith('/custody') ||
              location.startsWith('/history') ||
              location.startsWith('/profile')
          ? null
          : '/orders',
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
      GoRoute(
        path: '/unsupported',
        builder: (context, _) => Scaffold(
          appBar: AppBar(
            actions: [IconButton(onPressed: () => ref.read(authProvider.notifier).logout(), icon: const Icon(Icons.logout_rounded))],
          ),
          body: EmptyView(icon: Icons.desktop_windows_rounded, message: AppLocalizations.of(context).onlyDrivers),
        ),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _DriverShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/orders',
                builder: (_, _) => const OrdersScreen(),
                routes: [
                  GoRoute(
                    path: ':id',
                    builder: (_, s) => OrderDetailScreen(orderId: int.parse(s.pathParameters['id']!)),
                    routes: [
                      GoRoute(
                        path: 'deliver',
                        builder: (_, s) => DeliverScreen(orderId: int.parse(s.pathParameters['id']!)),
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/custody', builder: (_, _) => const CustodyScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/history', builder: (_, _) => const HistoryScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
    ],
  );
});

class _DriverShell extends ConsumerWidget {
  const _DriverShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.watch(driverSessionProvider); // sync + location tracking while signed in
    final t = AppLocalizations.of(context);
    return Scaffold(
      body: shell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: shell.currentIndex,
        onDestinationSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.local_shipping_rounded), label: t.tabOrders),
          NavigationDestination(icon: const Icon(Icons.payments_rounded), label: t.tabCustody),
          NavigationDestination(icon: const Icon(Icons.history_rounded), label: t.tabHistory),
          NavigationDestination(icon: const Icon(Icons.person_rounded), label: t.profile),
        ],
      ),
    );
  }
}
