import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../admin/approvals_screen.dart';
import '../admin/debts_screen.dart';
import '../admin/deposit_screen.dart';
import '../admin/overview_screen.dart';
import '../admin/reports_screen.dart';
import '../admin/stores_screen.dart';
import '../admin/trucks_screen.dart';
import '../api.dart';
import '../hardware/profit_screen.dart';
import '../i18n.dart';
import '../main.dart';
import '../mbao/customers_screen.dart';
import '../mbao/end_day_screen.dart';
import '../mbao/expenses_screen.dart';
import '../mbao/invoice_screens.dart';
import '../mbao/sell_screen.dart';
import '../mbao/shared.dart';
import '../push.dart';
import '../session.dart';
import '../theme.dart';
import '../mbao/excess_screen.dart';
import '../tiles.dart';
import 'coming_soon_screen.dart';
import 'dashboard_screen.dart';
import 'home_screen.dart';
import 'notifications_screen.dart';
import 'settings_screen.dart';
import 'top_products_screen.dart';

/// The app after login, DukaFlow style: a bottom menu with the four things
/// a role does most and "Zaidi" for the rest. Cashiers: Nyumbani, Stoo,
/// Uza, Ankara, Zaidi. Admins: Nyumbani, Maduka, Madeni, Idhini, Zaidi.
/// Other roles (drivers) keep the old button home.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  static bool supports(String kind) => const ['mbao', 'hardware', 'admin'].contains(kind);

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _Tab {
  final String key; // 'home', 'more' or a tile key
  final String label;
  final IconData icon;
  final IconData selected;

  const _Tab(this.key, this.label, this.icon, this.selected);
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;
  final Set<int> _built = {0}; // tabs are built the first time they open

  bool get _admin => Session.homeKind == 'admin';

  List<_Tab> get _tabs {
    final t = Session.tiles;
    return [
      _Tab('home', tr('nav_home'), Icons.space_dashboard_outlined, Icons.space_dashboard),
      if (_admin) ...[
        if (t.contains('stores')) _Tab('stores', tr('nav_stores'), Icons.storefront_outlined, Icons.storefront),
        if (t.contains('debts')) _Tab('debts', tr('nav_debts'), Icons.request_quote_outlined, Icons.request_quote),
        if (t.contains('approvals')) _Tab('approvals', tr('nav_approvals'), Icons.task_alt_outlined, Icons.task_alt),
      ] else ...[
        if (t.contains('stock')) _Tab('stock', tr('nav_stock'), Icons.inventory_2_outlined, Icons.inventory_2),
        if (t.contains('sell')) _Tab('sell', tr('nav_sell'), Icons.point_of_sale_outlined, Icons.point_of_sale),
        if (t.contains('payment')) _Tab('payment', tr('nav_invoices'), Icons.receipt_long_outlined, Icons.receipt_long),
      ],
      _Tab('more', tr('nav_more'), Icons.more_horiz, Icons.more_horiz),
    ];
  }

  @override
  void initState() {
    super.initState();
    Push.register();
    Push.onOpen = _openFromPush;
    WidgetsBinding.instance.addPostFrameCallback((_) => _openFromPush());
    _loadUnread();
  }

  @override
  void dispose() {
    Push.onOpen = null;
    super.dispose();
  }

  // --------------------------------------------------------- notifications

  void _openFromPush() {
    if (!Push.pendingOpen || !mounted || AutoLock.locked) return;
    Push.pendingOpen = false;
    final data = Push.pendingData;
    Push.pendingData = {};
    final depositId = int.tryParse('${data['deposit_id'] ?? ''}');
    if (data['type'] == 'deposit' && depositId != null && _admin) {
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => DepositScreen(depositId: depositId)));
      _loadUnread();
      return;
    }
    _openNotifications();
  }

  Future<void> _loadUnread() async {
    try {
      final res = await Session.api.get('notifications/unread');
      Push.unread.value = (res['unread'] as num?)?.toInt() ?? 0;
    } on ApiException catch (_) {}
  }

  Future<void> _openNotifications() async {
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const NotificationsScreen()));
    if (mounted) _loadUnread();
  }

  Future<void> _openSettings() async {
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const SettingsScreen()));
    if (mounted) setState(() {}); // language may have changed
  }

  // ---------------------------------------------------------------- tiles

  /// Opens a tile: switches to its tab when it has one, else pushes it.
  Future<void> _open(String key) async {
    final tab = _tabs.indexWhere((t) => t.key == key);
    if (tab >= 0) {
      _select(tab);
      return;
    }
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => _screenFor(key)));
    if (mounted) DashboardScreen.reload.value++;
  }

  void _select(int i) {
    if (i == _index) return;
    HapticFeedback.selectionClick();
    setState(() {
      _index = i;
      _built.add(i);
    });
    // Back on Nyumbani: a sale or End Day may have changed the figures.
    if (_tabs[i].key == 'home') DashboardScreen.reload.value++;
  }

  Widget _screenFor(String key) {
    switch (key) {
      case 'home':
        return DashboardScreen(onOpen: _open, onNotifications: _openNotifications, onSettings: _openSettings);
      case 'more':
        return _MoreScreen(tiles: [for (final t in Session.tiles) if (!_tabs.any((tab) => tab.key == t)) t], onOpen: _open, onSettings: _openSettings);
      case 'top_products':
        return const TopProductsScreen();
      case 'sales_today':
        return const CashSalesTodayScreen();
      case 'excess':
        return ExcessScreen(admin: _admin);
    }
    if (_admin) {
      switch (key) {
        case 'today':
          return const OverviewScreen();
        case 'profit':
          return const ProfitScreen(admin: true);
        case 'stores':
          return const StoresScreen();
        case 'debts':
          return const DebtsScreen();
        case 'reports':
          return const ReportsScreen();
        case 'approvals':
          return const ApprovalsScreen();
        case 'trucks':
          return const TrucksScreen();
      }
    } else {
      switch (key) {
        case 'sell':
          return const SellScreen();
        case 'invoice':
          return const NewInvoiceScreen();
        case 'payment':
          return const InvoicesScreen();
        case 'customers':
          return const CustomersScreen(onOpen: openCustomerInvoices);
        case 'expense':
          return const ExpensesScreen();
        case 'stock':
          return ProductPicker(onlyInStock: false, title: tr('stock_title'));
        case 'end_day':
          if (Session.homeKind == 'mbao') return const EndDayScreen();
        case 'profit':
          if (Session.homeKind == 'hardware') return const ProfitScreen();
      }
    }
    return ComingSoonScreen(tileKey: key);
  }

  @override
  Widget build(BuildContext context) {
    // Signed out: Go.logout is swapping this screen for the login one.
    if (Session.api.token == null) return const Scaffold();
    if (!HomeShell.supports(Session.homeKind)) return const HomeScreen();
    final tabs = _tabs;
    if (_index >= tabs.length) _index = 0;

    return Scaffold(
      body: IndexedStack(
        index: _index,
        children: [
          for (var i = 0; i < tabs.length; i++) _built.contains(i) ? _screenFor(tabs[i].key) : const SizedBox(),
        ],
      ),
      bottomNavigationBar: DecoratedBox(
        decoration: const BoxDecoration(border: Border(top: BorderSide(color: OppahTheme.line))),
        child: NavigationBar(
          selectedIndex: _index,
          onDestinationSelected: _select,
          destinations: [
            for (final t in tabs)
              NavigationDestination(icon: Icon(t.icon), selectedIcon: Icon(t.selected), label: t.label),
          ],
        ),
      ),
    );
  }
}

/// Zaidi: every other tile of the role as a plain list, then the account.
class _MoreScreen extends StatelessWidget {
  final List<String> tiles;
  final Future<void> Function(String key) onOpen;
  final VoidCallback onSettings;

  const _MoreScreen({required this.tiles, required this.onOpen, required this.onSettings});

  @override
  Widget build(BuildContext context) {
    Widget tile(IconData icon, Color color, String title, String sub, VoidCallback onTap) => ListTile(
          minTileHeight: 64,
          leading: Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(11)),
            child: Icon(icon, color: color, size: 22),
          ),
          title: Text(title),
          subtitle: Text(sub, maxLines: 1, overflow: TextOverflow.ellipsis),
          trailing: const Icon(Icons.chevron_right, color: OppahTheme.muted),
          onTap: onTap,
        );

    Widget section(String title, List<Widget> rows) => Padding(
          padding: const EdgeInsets.only(bottom: 18),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 0, 4, 8),
              child: Text(title.toUpperCase(), style: const TextStyle(fontSize: 12, color: OppahTheme.muted, fontWeight: FontWeight.w700, letterSpacing: .5)),
            ),
            Card(
              clipBehavior: Clip.antiAlias,
              child: Column(children: [
                for (var i = 0; i < rows.length; i++) ...[
                  if (i > 0) const Divider(height: 1, indent: 68),
                  rows[i],
                ],
              ]),
            ),
          ]),
        );

    return Scaffold(
      appBar: AppBar(title: Text(tr('nav_more'))),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
        children: [
          if (tiles.isNotEmpty)
            section(tr('more_work'), [
              for (final key in tiles)
                tile(infoFor(key).icon, infoFor(key).color, tr('tile_$key'), tr('tile_${key}_sub'), () => onOpen(key)),
            ]),
          section(tr('more_account'), [
            tile(Icons.person_outline, OppahTheme.neutral, Session.fullName, tr('role_${Session.role}'), onSettings),
            tile(Icons.settings_outlined, OppahTheme.neutral, tr('settings'), tr('settings_sub'), onSettings),
          ]),
        ],
      ),
    );
  }
}
