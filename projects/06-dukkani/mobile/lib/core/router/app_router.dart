import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../features/auth/data/app_user.dart';
import '../../features/auth/presentation/login_screen.dart';
import '../../features/auth/presentation/splash_screen.dart';
import '../../features/cash/presentation/cash_screen.dart';
import '../../features/debts/presentation/customer_screen.dart';
import '../../features/debts/presentation/customers_screen.dart';
import '../../features/pos/presentation/checkout_screen.dart';
import '../../features/pos/presentation/pos_screen.dart';
import '../../features/pos/presentation/receipt_screen.dart';
import '../../features/pos/presentation/scanner_screen.dart';
import '../../features/report/presentation/report_screen.dart';
import '../../features/settings/presentation/more_screen.dart';
import '../../features/settings/presentation/sync_screen.dart';
import '../../features/stock/presentation/stock_screen.dart';
import '../l10n/app_localizations.dart';
import '../providers.dart';
import '../widgets/state_views.dart';

/// Owner and cashier share the same shell; the "today's report" tab exists only for the owner.
String? redirectFor(AuthState auth, String location) {
  return switch (auth) {
    AuthUnknown() => location == '/splash' ? null : '/splash',
    SignedOut() => location == '/login' ? null : '/login',
    SignedIn(:final user) when user.role == UserRole.unknown || user.shop == null => location == '/unsupported' ? null : '/unsupported',
    SignedIn(:final user) when !user.isOwner && location.startsWith('/report') => '/pos',
    SignedIn() => location == '/splash' || location == '/login' || location == '/unsupported' ? '/pos' : null,
  };
}

/// Branch order in the shell.
const _branches = ['/pos', '/debts', '/stock', '/report', '/more'];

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
          body: EmptyView(icon: Icons.storefront_rounded, message: AppLocalizations.of(context).errorForbidden),
        ),
      ),
      StatefulShellRoute.indexedStack(
        builder: (context, state, shell) => _Shell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/pos',
                builder: (_, _) => const PosScreen(),
                routes: [
                  GoRoute(path: 'scan', builder: (_, _) => const ScannerScreen()),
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
            routes: [
              GoRoute(
                path: '/debts',
                builder: (_, _) => const CustomersScreen(),
                routes: [
                  GoRoute(
                    path: ':key',
                    builder: (_, s) => CustomerScreen(customerKey: Uri.decodeComponent(s.pathParameters['key']!)),
                  ),
                ],
              ),
            ],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/stock', builder: (_, _) => const StockScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/report', builder: (_, _) => const ReportScreen())],
          ),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/more',
                builder: (_, _) => const MoreScreen(),
                routes: [
                  GoRoute(path: 'cash', builder: (_, _) => const CashScreen()),
                  GoRoute(path: 'sync', builder: (_, _) => const SyncScreen()),
                ],
              ),
            ],
          ),
        ],
      ),
    ],
  );
});

class _Shell extends ConsumerWidget {
  const _Shell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    ref.watch(autoSyncProvider);
    final t = AppLocalizations.of(context);
    final owner = ref.watch(currentUserProvider)?.isOwner ?? false;
    final all = <(int, NavigationDestination)>[
      (0, NavigationDestination(icon: const Icon(Icons.point_of_sale_rounded), label: t.tabSell)),
      (1, NavigationDestination(icon: const Icon(Icons.menu_book_rounded), label: t.debts)),
      (2, NavigationDestination(icon: const Icon(Icons.inventory_2_rounded), label: t.stock)),
      if (owner) (3, NavigationDestination(icon: const Icon(Icons.bar_chart_rounded), label: t.tabReport)),
      (4, NavigationDestination(icon: const Icon(Icons.more_horiz_rounded), label: t.more)),
    ];
    final selected = all.indexWhere((d) => d.$1 == shell.currentIndex);
    return Scaffold(
      body: shell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: selected < 0 ? 0 : selected,
        onDestinationSelected: (i) => shell.goBranch(all[i].$1, initialLocation: all[i].$1 == shell.currentIndex),
        destinations: [for (final d in all) d.$2],
      ),
    );
  }
}

/// Exposed for tests.
List<String> get shellBranches => _branches;
