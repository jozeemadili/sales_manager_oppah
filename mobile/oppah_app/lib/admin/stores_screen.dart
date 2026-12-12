import 'package:flutter/material.dart';

import '../api.dart';
import '../config.dart';
import '../i18n.dart';
import '../mbao/end_day_screen.dart';
import '../mbao/expenses_screen.dart';
import '../mbao/invoice_screens.dart';
import '../mbao/sell_screen.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/skeleton.dart';
import '../widgets/common.dart';

/// Maduka (owner): every Mbao store today — sales, cash, what is left to
/// bank, debt, stock, cashiers and End Day status. Tap a store for details.
class StoresScreen extends StatefulWidget {
  const StoresScreen({super.key});

  @override
  State<StoresScreen> createState() => _StoresScreenState();
}

class _StoresScreenState extends State<StoresScreen> {
  List<Map<String, dynamic>>? _stores;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _stores == null;
      _error = null;
    });
    try {
      final res = await Session.api.get('admin/stores/today');
      if (mounted) setState(() => _stores = List<Map<String, dynamic>>.from(res['stores'] ?? []));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('tile_stores'))),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: RefreshIndicator(
          onRefresh: _load,
          child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
            for (final s in _stores ?? <Map<String, dynamic>>[]) _card(s),
          ]),
        ),
      ),
    );
  }

  Widget _card(Map<String, dynamic> s) {
    final toDeposit = (s['to_deposit'] as num? ?? 0);
    final cashiers = List<String>.from(s['cashiers'] ?? []);
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () async {
          await Navigator.of(context).push(MaterialPageRoute(builder: (_) => StoreScreen(storeId: s['id'] as int, name: '${s['name']}')));
          _load();
        },
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(child: Text('${s['name']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800))),
              DayBadge(closed: s['closed'] == true, closedAt: s['closed_at']),
              const Icon(Icons.chevron_right, color: OppahTheme.muted),
            ]),
            const SizedBox(height: 2),
            Text(cashiers.isEmpty ? tr('no_cashier') : '${tr('cashiers')}: ${cashiers.join(', ')}',
                style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
            const SizedBox(height: 8),
            Line(tr('sales_value'), money(s['sales'])),
            Line(tr('cash_in_today'), money(s['cash'])),
            Line(tr('to_deposit'), money(toDeposit), bold: toDeposit > 0, color: toDeposit > 0 ? OppahTheme.yellowInk : null),
            Line(tr('net_profit'), money(s['net']), color: (s['net'] as num? ?? 0) < 0 ? OppahTheme.red : OppahTheme.green),
            const Divider(),
            Line(tr('debt_total'), money(s['debt']), color: (s['debt'] as num? ?? 0) > 0 ? OppahTheme.red : null),
            Line(tr('stock_value'), money(s['stock_value'])),
          ]),
        ),
      ),
    );
  }
}

/// Open / closed badge for a store's day.
class DayBadge extends StatelessWidget {
  final bool closed;
  final dynamic closedAt;

  const DayBadge({super.key, required this.closed, this.closedAt});

  @override
  Widget build(BuildContext context) {
    final parts = '${closedAt ?? ''}'.split(' ');
    final time = parts.length > 1 ? ' ${parts.last}' : '';
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: closed ? OppahTheme.greenSoft : OppahTheme.yellow, borderRadius: BorderRadius.circular(30)),
      child: Row(mainAxisSize: MainAxisSize.min, children: [
        Icon(closed ? Icons.lock_clock : Icons.wb_sunny_outlined, size: 15, color: closed ? OppahTheme.green : OppahTheme.yellowInk),
        const SizedBox(width: 4),
        Text(closed ? '${tr('closed_short')}$time' : tr('open_short'),
            style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: closed ? OppahTheme.green : OppahTheme.yellowInk)),
      ]),
    );
  }
}

/// One store for the owner: today's figures, End Day status (reopen),
/// deposits with slip photos, and the cashier screens for this store.
class StoreScreen extends StatefulWidget {
  final int storeId;
  final String name;

  const StoreScreen({super.key, required this.storeId, required this.name});

  @override
  State<StoreScreen> createState() => _StoreScreenState();
}

class _StoreScreenState extends State<StoreScreen> {
  Map<String, dynamic>? _data;
  bool _loading = true;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _data == null;
      _error = null;
    });
    try {
      final res = await Session.api.get('admin/stores/${widget.storeId}');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _reopen() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('reopen_day_q')),
        content: Text('${widget.name}\n\n${tr('reopen_day_hint')}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr('reopen_day'))),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    setState(() => _busy = true);
    try {
      final res = await Session.api.post('admin/stores/${widget.storeId}/reopen');
      if (!mounted) return;
      setState(() => _data = res);
      toast(context, tr('day_reopened'));
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  /// Cashier screens use the store the admin has picked, so pick this one first.
  Future<void> _workHere(Widget Function() screen) async {
    setState(() => _busy = true);
    try {
      if (Session.api.storeId != widget.storeId || Session.store?['id'] != widget.storeId) {
        await Session.switchStore(widget.storeId);
        if (mounted) toast(context, '${tr('switched_to')}: ${widget.name}');
      }
      if (!mounted) return;
      await Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen()));
      _load();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.name)),
      body: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body()),
    );
  }

  Widget _body() {
    final s = Map<String, dynamic>.from(_data!['store'] ?? {});
    final f = Map<String, dynamic>.from(_data!['figures'] ?? {});
    final lock = _data!['lock'] as Map?;
    final closed = lock != null;
    final cashiers = List<String>.from(s['cashiers'] ?? []);
    final byType = List<Map<String, dynamic>>.from(_data!['expenses_by_type'] ?? []);
    final deposits = List<Map<String, dynamic>>.from(_data!['deposits'] ?? []);
    final left = (f['to_deposit'] as num? ?? 0);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
        Row(children: [
          Expanded(
            child: Text('${_data!['date']} · ${cashiers.isEmpty ? tr('no_cashier') : cashiers.join(', ')}',
                style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
          ),
          DayBadge(closed: closed, closedAt: lock?['closed_at']),
        ]),
        const SizedBox(height: 10),

        // End Day: closed (by whom, reopen) or still open.
        if (closed) ...[
          NoteBar('${tr('closed_by')} ${lock['by'] ?? ''} · ${lock['closed_at']}. ${tr('opens_at')} ${lock['locked_until']}.', icon: Icons.lock_clock),
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: _busy ? null : _reopen,
            icon: const Icon(Icons.lock_open),
            label: Text(tr('reopen_day')),
            style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(50)),
          ),
          const SizedBox(height: 12),
        ],

        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: const LinearGradient(colors: [OppahTheme.green, OppahTheme.greenLight], begin: Alignment.topLeft, end: Alignment.bottomRight),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(tr('balance_today'), style: const TextStyle(color: Colors.white70, fontSize: 15)),
            Text('${tr('tsh')} ${money(f['balance'])}', style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w900)),
            const SizedBox(height: 6),
            Wrap(spacing: 16, runSpacing: 4, children: [
              _heroStat(tr('deposited_today'), money(f['deposited'])),
              _heroStat(tr('to_deposit'), money(left)),
              _heroStat(tr('net_profit'), money(s['net'])),
            ]),
          ]),
        ),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: Column(children: [
              Line(tr('sales_value'), money(s['sales'])),
              Line(tr('money_in'), money(f['paid_today']), hint: tr('money_in_hint'), color: OppahTheme.green),
              Line(tr('expenses_today'), '− ${money((f['daily_expenses'] as num? ?? 0) + (f['inventory_expenses'] as num? ?? 0))}', color: OppahTheme.red),
              for (final t in byType) Padding(padding: const EdgeInsets.only(left: 14), child: Line('${t['name']}', money(t['total']), hint: '${t['entries']}×')),
              Line(tr('unpaid_today'), money(f['unpaid_today']), color: OppahTheme.red),
              const Divider(),
              Line(tr('debt_total'), money(s['debt']), color: (s['debt'] as num? ?? 0) > 0 ? OppahTheme.red : null),
              Line(tr('stock_value'), money(s['stock_value'])),
            ]),
          ),
        ),

        const SizedBox(height: 18),
        Text(tr('recent_deposits'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
        const SizedBox(height: 6),
        if (deposits.isEmpty) Text(tr('no_deposits'), style: const TextStyle(color: OppahTheme.muted)),
        for (final d in deposits) _deposit(d),

        const SizedBox(height: 18),
        Text(tr('work_here'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
        Text(tr('work_here_hint'), style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
        const SizedBox(height: 8),
        GridView.count(
          crossAxisCount: 3,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          mainAxisSpacing: 8,
          crossAxisSpacing: 8,
          childAspectRatio: 1.05,
          children: [
            _action(Icons.point_of_sale, tr('tile_sell'), () => const SellScreen()),
            _action(Icons.receipt_long, tr('tile_invoice'), () => const NewInvoiceScreen()),
            _action(Icons.payments_outlined, tr('tile_payment'), () => const InvoicesScreen()),
            _action(Icons.account_balance_wallet_outlined, tr('tile_expense'), () => const ExpensesScreen()),
            _action(Icons.inventory_2_outlined, tr('tile_stock'), () => ProductPicker(onlyInStock: false, title: tr('stock_title'))),
            _action(Icons.nightlight_round, tr('tile_end_day'), () => const EndDayScreen()),
          ],
        ),
      ]),
    );
  }

  Widget _heroStat(String label, String value) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(label, style: const TextStyle(color: Colors.white70, fontSize: 12)),
        Text(value, style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
      ]);

  Widget _action(IconData icon, String label, Widget Function() screen) => Material(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: _busy ? null : () => _workHere(screen),
          child: Container(
            decoration: BoxDecoration(border: Border.all(color: OppahTheme.line), borderRadius: BorderRadius.circular(14)),
            padding: const EdgeInsets.all(8),
            child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
              Icon(icon, color: OppahTheme.green, size: 28),
              const SizedBox(height: 6),
              Text(label, textAlign: TextAlign.center, maxLines: 2, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
            ]),
          ),
        ),
      );

  Widget _deposit(Map<String, dynamic> d) {
    final ids = List<int>.from(d['slip_ids'] ?? []);
    final images = List<bool>.from(d['slip_images'] ?? []);
    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            const Icon(Icons.account_balance, color: OppahTheme.blue),
            const SizedBox(width: 10),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('${d['bank']} · ${d['account']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                Text('${d['date']} · ${d['by'] ?? ''} · ${d['status']}', style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
              ]),
            ),
            Text(money(d['amount']), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          ]),
          const SizedBox(height: 8),
          if (ids.isEmpty)
            Text(tr('no_slip'), style: const TextStyle(color: OppahTheme.red, fontSize: 13))
          else
            SizedBox(
              height: 72,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: ids.length,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (_, i) => _slipThumb(ids[i], i < images.length && images[i]),
              ),
            ),
        ]),
      ),
    );
  }

  Widget _slipThumb(int id, bool image) {
    if (!image) {
      // PDF slips: shown on the portal (the app cannot open a login-only file).
      return Container(
        width: 72,
        decoration: BoxDecoration(color: OppahTheme.greenSoft, borderRadius: BorderRadius.circular(10)),
        child: const Column(mainAxisAlignment: MainAxisAlignment.center, children: [
          Icon(Icons.picture_as_pdf, color: OppahTheme.red),
          Text('PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
        ]),
      );
    }
    return GestureDetector(
      onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => SlipViewer(slipId: id))),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: Image.network(slipUrl(id), headers: slipHeaders(), width: 96, height: 72, fit: BoxFit.cover,
            errorBuilder: (_, _, _) => Container(width: 96, color: OppahTheme.line, child: const Icon(Icons.broken_image_outlined))),
      ),
    );
  }
}

String slipUrl(int id) => '${Config.baseUrl}${Config.apiPrefix}/admin/slips/$id';

Map<String, String> slipHeaders() => {if (Session.api.token != null) 'Authorization': 'Bearer ${Session.api.token}'};

/// Full-screen bank slip photo, pinch to zoom.
class SlipViewer extends StatelessWidget {
  final int slipId;

  const SlipViewer({super.key, required this.slipId});

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: Colors.black,
        appBar: AppBar(
          title: Text(tr('slips'), style: const TextStyle(color: Colors.white)),
          backgroundColor: Colors.black,
          foregroundColor: Colors.white,
          iconTheme: const IconThemeData(color: Colors.white),
        ),
        body: InteractiveViewer(
          maxScale: 5,
          child: Center(
            child: Image.network(slipUrl(slipId), headers: slipHeaders(),
                loadingBuilder: (_, child, progress) => progress == null ? child : const Shimmer(child: SkeletonBox(width: 260, height: 360, radius: 14)),
                errorBuilder: (_, _, _) => const Icon(Icons.broken_image_outlined, color: Colors.white, size: 64)),
          ),
        ),
      );
}
