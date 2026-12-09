import 'package:flutter/material.dart';

import '../admin/approvals_screen.dart';
import '../admin/debts_screen.dart';
import '../admin/overview_screen.dart';
import '../admin/reports_screen.dart';
import '../admin/stores_screen.dart';
import '../admin/trucks_screen.dart';
import '../api.dart';
import '../i18n.dart';
import '../hardware/profit_screen.dart';
import '../mbao/end_day_screen.dart';
import '../mbao/expenses_screen.dart';
import '../mbao/customers_screen.dart';
import '../mbao/invoice_screens.dart';
import '../mbao/sell_screen.dart';
import '../mbao/shared.dart';
import '../main.dart';
import '../push.dart';
import '../session.dart';
import '../theme.dart';
import '../tiles.dart';
import '../admin/deposit_screen.dart';
import '../widgets/common.dart';
import 'coming_soon_screen.dart';
import 'notifications_screen.dart';
import 'settings_screen.dart';
import 'top_products_screen.dart';

/// The role's home: a green welcome card with the store, then 4-7 big
/// buttons. Opens from the cached profile, then refreshes from the server.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  bool _offline = false;
  bool _loading = false;
  Map<String, dynamic>? _owner; // admins: today across every business

  @override
  void initState() {
    super.initState();
    _refresh();
    Push.register();
    Push.onOpen = _openFromPush;
    // Opened by tapping a message: show Arifa once home is up.
    WidgetsBinding.instance.addPostFrameCallback((_) => _openFromPush());
  }

  @override
  void dispose() {
    Push.onOpen = null;
    super.dispose();
  }

  void _openFromPush() {
    if (!Push.pendingOpen || !mounted || AutoLock.locked) return;
    Push.pendingOpen = false;
    final data = Push.pendingData;
    Push.pendingData = {};
    final depositId = int.tryParse('${data['deposit_id'] ?? ''}');
    if (data['type'] == 'deposit' && depositId != null && Session.homeKind == 'admin') {
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => DepositScreen(depositId: depositId)));
      _loadUnread();
      return;
    }
    _openNotifications();
  }

  Future<void> _refresh() async {
    setState(() => _loading = true);
    try {
      await Session.refresh();
      if (mounted) setState(() => _offline = false);
      if (Session.homeKind == 'admin') _loadOwner();
      _loadUnread();
    } on ApiException catch (e) {
      if (e.unauthorized || e.status == 403) {
        if (mounted) toast(context, e.message, error: true);
        await Go.logout();
        return;
      }
      if (mounted) setState(() => _offline = e.network);
      if (mounted && !e.network) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadOwner() async {
    try {
      final res = await Session.api.get('admin/overview');
      if (mounted) setState(() => _owner = res);
    } on ApiException catch (_) {
      // The tiles still work; the strip just stays hidden.
    }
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

  Future<void> _pickStore() async {
    final current = Session.store?['id'];
    final picked = await showModalBottomSheet<int>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 20, 8, 8),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Text(tr('switch_store'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            for (final s in Session.stores)
              ListTile(
                minTileHeight: 60,
                leading: const Icon(Icons.storefront_outlined, color: OppahTheme.green),
                title: Text('${s['name']}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w600)),
                trailing: s['id'] == current ? const Icon(Icons.check_circle, color: OppahTheme.green) : null,
                onTap: () => Navigator.pop(context, s['id'] as int),
              ),
          ]),
        ),
      ),
    );
    if (picked == null || picked == current) return;

    setState(() => _loading = true);
    try {
      await Session.switchStore(picked);
      if (mounted) toast(context, '${tr('store_changed')} ${Session.store?['name'] ?? ''}');
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openTile(String key) async {
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => _screenFor(key)));
    // Selling or End Day may have changed the day state shown on the card.
    if (mounted && Session.homeKind == 'mbao') _refresh();
    if (mounted && Session.homeKind == 'admin') _loadOwner();
  }

  Widget _screenFor(String key) {
    // Mbao, Hardware and admins (admins switch module inside the screen).
    if (key == 'top_products') return const TopProductsScreen();
    if (Session.homeKind == 'admin') {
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
    }
    if (Session.homeKind == 'mbao') {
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
          return const EndDayScreen();
      }
    }
    if (Session.homeKind == 'hardware') {
      // Same selling screens as Mbao; they call hardware/ (see shopApi).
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
        case 'profit':
          return const ProfitScreen();
      }
    }
    return ComingSoonScreen(tileKey: key);
  }

  String get _greeting {
    final h = DateTime.now().hour;
    return tr(h < 12 ? 'good_morning' : (h < 17 ? 'good_afternoon' : 'good_evening'));
  }

  @override
  Widget build(BuildContext context) {
    final tiles = Session.tiles;
    final store = Session.store;
    final showDay = Session.homeKind == 'mbao';

    return Scaffold(
      appBar: AppBar(
        titleSpacing: 16,
        title: Row(children: [
          Image.asset('assets/logo.png', height: 34),
          const SizedBox(width: 10),
          const Text('Oppah'),
        ]),
        actions: [
          if (_loading) const Padding(padding: EdgeInsets.all(16), child: SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))),
          ValueListenableBuilder<int>(
            valueListenable: Push.unread,
            builder: (context, unread, _) => IconButton(
              iconSize: 28,
              tooltip: tr('ntf_title'),
              icon: Badge(
                isLabelVisible: unread > 0,
                label: Text(unread > 99 ? '99+' : '$unread'),
                child: Icon(unread > 0 ? Icons.notifications : Icons.notifications_outlined),
              ),
              onPressed: _openNotifications,
            ),
          ),
          IconButton(
            iconSize: 28,
            tooltip: tr('settings'),
            icon: const Icon(Icons.settings_outlined),
            onPressed: () async {
              await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const SettingsScreen()));
              if (mounted) setState(() {});
            },
          ),
          const SizedBox(width: 4),
        ],
      ),
      body: RefreshIndicator(
        color: OppahTheme.green,
        onRefresh: _refresh,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
          children: [
            if (_offline) ...[NoteBar(tr('offline_banner'), icon: Icons.wifi_off), const SizedBox(height: 12)],
            _welcomeCard(store, showDay),
            if (_owner != null) ...[const SizedBox(height: 12), _ownerStrip(_owner!)],
            const SizedBox(height: 20),
            Text(tr('what_today'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: OppahTheme.ink)),
            const SizedBox(height: 12),
            // Two buttons per row; each row grows to fit its words, so
            // long Swahili labels and big phone fonts never get cut off.
            for (var i = 0; i < tiles.length; i += 2)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: IntrinsicHeight(
                  child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    Expanded(child: _tile(tiles[i])),
                    const SizedBox(width: 12),
                    Expanded(child: i + 1 < tiles.length ? _tile(tiles[i + 1]) : const SizedBox()),
                  ]),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _welcomeCard(Map<String, dynamic>? store, bool showDay) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(colors: [OppahTheme.green, OppahTheme.greenLight], begin: Alignment.topLeft, end: Alignment.bottomRight),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text('$_greeting,', style: const TextStyle(color: Colors.white70, fontSize: 15)),
        const SizedBox(height: 2),
        Text(Session.firstName.isEmpty ? Session.fullName : Session.firstName,
            style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w800)),
        const SizedBox(height: 2),
        Text(tr('role_${Session.role}'), style: const TextStyle(color: Colors.white70, fontSize: 14)),
        const SizedBox(height: 14),
        Wrap(spacing: 8, runSpacing: 8, children: [
          if (store != null || Session.homeKind == 'mbao')
            _chip(
              icon: Icons.storefront_outlined,
              text: store?['name']?.toString() ?? tr('no_store'),
              trailing: Session.canSwitchStore && Session.stores.length > 1 ? Icons.swap_horiz : null,
              onTap: Session.canSwitchStore && Session.stores.length > 1 ? _pickStore : null,
            ),
          if (showDay)
            _chip(
              icon: Session.dayClosed ? Icons.lock_clock : Icons.wb_sunny_outlined,
              text: Session.dayClosed ? tr('day_closed') : tr('day_open'),
              warning: Session.dayClosed,
            ),
        ]),
      ]),
    );
  }

  /// Admin home: today's profit and sales of every business, and alerts.
  Widget _ownerStrip(Map<String, dynamic> o) {
    final all = Map<String, dynamic>.from(o['all'] ?? {});
    final net = (all['net'] as num? ?? 0);
    final alerts = (o['alerts'] as List? ?? []).length;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => _openTile('today'),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 10, 14),
          child: Row(children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(tr('owner_today'), style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
                const SizedBox(height: 2),
                Text('${tr('net_profit')}: ${tr('tsh')} ${money(net)}',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: net < 0 ? OppahTheme.red : OppahTheme.green)),
                Text('${tr('sales_value')} ${money(all['sales'])} · ${tr('debt_total')} ${money(all['debt'])}',
                    style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
              ]),
            ),
            if (alerts > 0)
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(color: OppahTheme.yellow, borderRadius: BorderRadius.circular(30)),
                child: Row(mainAxisSize: MainAxisSize.min, children: [
                  const Icon(Icons.notifications_active_outlined, size: 16, color: OppahTheme.yellowInk),
                  const SizedBox(width: 4),
                  Text('$alerts', style: const TextStyle(fontWeight: FontWeight.w800, color: OppahTheme.yellowInk)),
                ]),
              ),
            const Icon(Icons.chevron_right, color: OppahTheme.muted),
          ]),
        ),
      ),
    );
  }

  Widget _chip({required IconData icon, required String text, IconData? trailing, VoidCallback? onTap, bool warning = false}) {
    final fg = warning ? OppahTheme.yellowInk : Colors.white;
    return Material(
      color: warning ? OppahTheme.yellow : Colors.white.withValues(alpha: 0.18),
      borderRadius: BorderRadius.circular(30),
      child: InkWell(
        borderRadius: BorderRadius.circular(30),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            Icon(icon, size: 18, color: fg),
            const SizedBox(width: 6),
            Flexible(child: Text(text, style: TextStyle(color: fg, fontWeight: FontWeight.w600, fontSize: 14))),
            if (trailing != null) ...[const SizedBox(width: 6), Icon(trailing, size: 18, color: fg)],
          ]),
        ),
      ),
    );
  }

  Widget _tile(String key) {
    final info = infoFor(key);
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => _openTile(key),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Container(
              width: 52,
              height: 52,
              decoration: BoxDecoration(color: info.color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(14)),
              child: Icon(info.icon, color: info.color, size: 30),
            ),
            const SizedBox(height: 14),
            Text(tr('tile_$key'), maxLines: 2, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: OppahTheme.ink, height: 1.15)),
            const SizedBox(height: 3),
            Text(tr('tile_${key}_sub'), maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, color: OppahTheme.muted)),
          ]),
        ),
      ),
    );
  }
}
