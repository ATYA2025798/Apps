import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/collector/presentation/day_screen.dart';
import '../../features/collector/presentation/orders_screen.dart';
import '../../features/collector/presentation/payment_screen.dart';
import '../../features/collector/presentation/reading_screen.dart';
import '../../features/collector/presentation/receipt_screen.dart';
import '../../features/collector/presentation/route_screen.dart';
import '../../features/collector/presentation/subscriber_screen.dart';
import '../../features/settings/presentation/more_screen.dart';
import '../../features/settings/presentation/sync_screen.dart';
import '../../features/subscriber/presentation/account_screen.dart';
import '../../features/subscriber/presentation/bills_screen.dart';
import '../../features/subscriber/presentation/my_readings_screen.dart';
import '../../features/subscriber/presentation/schedule_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Collectors get the route shell (/c/...), subscribers their account shell (/s/...). Staff roles are refused.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) when user.role == UserRole.unknown => location == '/unsupported' ? null : '/unsupported',
    SignedIn(:final user) when user.role == UserRole.collector && !location.startsWith('/c/') => '/c/route',
    SignedIn(:final user) when user.role == UserRole.subscriber && !location.startsWith('/s/') => '/s/account',
    SignedIn() => null,
  };
}

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier<AuthState>(ref.read(authProvider));
  ref.listen<AuthState>(authProvider, (_, next) => refresh.value = next);
  ref.onDispose(refresh.dispose);

  int idOf(GoRouterState s) => int.parse(s.pathParameters['id']!);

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
        builder: (context, state, shell) => _CollectorShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/c/route',
                builder: (_, _) => const RouteScreen(),
                routes: [
                  GoRoute(
                    path: 'sub/:id',
                    builder: (_, s) => SubscriberScreen(id: idOf(s)),
                    routes: [
                      GoRoute(
                        path: 'reading',
                        builder: (_, s) => ReadingScreen(subscriberId: idOf(s)),
                      ),
                      GoRoute(
                        path: 'pay',
                        builder: (_, s) => PaymentScreen(subscriberId: idOf(s)),
                      ),
                    ],
                  ),
                  GoRoute(
                    path: 'receipt/:uuid',
                    builder: (_, s) => ReceiptScreen(uuid: s.pathParameters['uuid']!),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/c/orders', builder: (_, _) => const OrdersScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/c/day', builder: (_, _) => const DayScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/c/more',
                builder: (_, _) => const MoreScreen(),
                routes: [GoRoute(path: 'sync', builder: (_, _) => const SyncScreen())],
              ),
            ],
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _SubscriberShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [GoRoute(path: '/s/account', builder: (_, _) => const AccountScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/s/bills', builder: (_, _) => const BillsScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/s/readings', builder: (_, _) => const MyReadingsScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/s/schedule',
                builder: (_, _) => const ScheduleScreen(),
                routes: [GoRoute(path: 'more', builder: (_, _) => const MoreScreen())],
              ),
            ],
          ),
        ],
      ),
    ],
  );
});

class _CollectorShell extends ConsumerWidget {
  const _CollectorShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.watch(autoSyncProvider);
    final t = AppLocalizations.of(context);
    final orders = ref.watch(_pendingOrdersProvider).value ?? 0;
    return Scaffold(
      body: shell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: shell.currentIndex,
        onDestinationSelected: (i) => shell.goBranch(i, initialLocation: i == shell.currentIndex),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.route_rounded), label: t.tabRoute),
          NavigationDestination(
            icon: Badge(
              isLabelVisible: orders > 0,
              label: Text('$orders'),
              offset: const Offset(10, -6),
              child: const Icon(Icons.power_settings_new_rounded),
            ),
            label: t.tabOrders,
          ),
          NavigationDestination(icon: const Icon(Icons.account_balance_wallet_rounded), label: t.tabDay),
          NavigationDestination(icon: const Icon(Icons.more_horiz_rounded), label: t.tabMore),
        ],
      ),
    );
  }
}

final _pendingOrdersProvider = StreamProvider<int>(
  (ref) => ref.watch(dbProvider).watchOrders().map((l) => l.where((o) => !o.doneLocally).length),
);

class _SubscriberShell extends StatelessWidget {
  const _SubscriberShell({required this.shell});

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
          NavigationDestination(icon: const Icon(Icons.account_balance_wallet_rounded), label: t.tabAccount),
          NavigationDestination(icon: const Icon(Icons.receipt_long_rounded), label: t.tabBills),
          NavigationDestination(icon: const Icon(Icons.speed_rounded), label: t.tabReadings),
          NavigationDestination(icon: const Icon(Icons.schedule_rounded), label: t.tabSchedule),
        ],
      ),
    );
  }
}
