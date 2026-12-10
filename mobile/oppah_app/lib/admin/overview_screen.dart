import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../api.dart';
import '../hardware/profit_screen.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'admin_shared.dart';

/// Owner home (Leo kwa ufupi): the whole business at a glance. First the
/// answer (did we make money), then what needs the owner, then each module
/// and each Mbao store today. Same numbers as the portal's reports.
class OverviewScreen extends StatefulWidget {
  const OverviewScreen({super.key});

  @override
  State<OverviewScreen> createState() => _OverviewScreenState();
}

enum _Period { today, week, month }

class _OverviewScreenState extends State<OverviewScreen> {
  _Period _period = _Period.today;
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  static final _fmt = DateFormat('yyyy-MM-dd');

  (DateTime, DateTime) get _range {
    final now = DateUtils.dateOnly(DateTime.now());
    return switch (_period) {
      _Period.today => (now, now),
      _Period.week => (now.subtract(Duration(days: now.weekday - 1)), now),
      _Period.month => (DateTime(now.year, now.month, 1), now),
    };
  }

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
    final (from, to) = _range;
    try {
      final res = await Session.api.get('admin/overview', {'from': _fmt.format(from), 'to': _fmt.format(to)});
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _openProfit(String module, {int? storeId}) {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => ProfitScreen(admin: true, module: module, storeId: storeId)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('tile_today'))),
      body: Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
          child: Row(children: [
            for (final p in _Period.values) ...[
              ChoiceChip(
                label: Text(tr('period_${p.name}')),
                selected: _period == p,
                onSelected: (_) {
                  setState(() => _period = p);
                  _load();
                },
              ),
              const SizedBox(width: 8),
            ],
          ]),
        ),
        Expanded(child: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body())),
      ]),
    );
  }

  Widget _body() {
    final all = Map<String, dynamic>.from(_data!['all'] ?? {});
    final alerts = List<Map<String, dynamic>>.from(_data!['alerts'] ?? []);
    final stores = List<Map<String, dynamic>>.from(_data!['stores'] ?? []);
    final net = (all['net'] as num? ?? 0).toDouble();
    final sales = (all['sales'] as num? ?? 0).toDouble();
    final good = net >= 0;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 28), children: [
        Text(_data!['from'] == _data!['to'] ? '${_data!['from']}' : '${_data!['from']} → ${_data!['to']}',
            style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
        const SizedBox(height: 10),

        // The answer first: all businesses together.
        InkWell(
          borderRadius: BorderRadius.circular(20),
          onTap: () => _openProfit('all'),
          child: Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: sales == 0 && net == 0
                    ? [const Color(0xFF5D6D7E), const Color(0xFF85929E)]
                    : good
                        ? [OppahTheme.green, OppahTheme.greenLight]
                        : [const Color(0xFFB3261E), const Color(0xFFD9534F)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(tr('all_business'), style: const TextStyle(color: Colors.white70, fontSize: 14)),
              const SizedBox(height: 4),
              Text(sales == 0 && net == 0 ? tr('no_sales_yet') : tr(good ? 'verdict_profit' : 'verdict_loss'),
                  style: const TextStyle(color: Colors.white70, fontSize: 15)),
              Text('${tr('tsh')} ${money(net.abs())}', style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w900)),
              const SizedBox(height: 6),
              Wrap(spacing: 14, runSpacing: 4, children: [
                _heroStat(tr('sales_value'), money(sales)),
                _heroStat(tr('expenses_title'), money(all['expenses'])),
                _heroStat(tr('debt_total'), money(all['debt'])),
              ]),
            ]),
          ),
        ),

        if (alerts.isNotEmpty) ...[
          const SizedBox(height: 16),
          _section(tr('needs_you'), Icons.notifications_active_outlined, color: OppahTheme.yellowInk),
          Card(
            color: OppahTheme.yellow,
            child: Column(children: [
              for (final a in alerts)
                ListTile(
                  leading: Icon(_alertIcon('${a['type']}'), color: a['level'] == 'warn' ? OppahTheme.yellowInk : OppahTheme.blue),
                  title: Text(pickLanguage('${a['text']}'), style: const TextStyle(fontWeight: FontWeight.w600, color: OppahTheme.ink)),
                  subtitle: a['amount'] == null ? null : Text('${tr('tsh')} ${money(a['amount'])}', style: const TextStyle(fontWeight: FontWeight.w700)),
                ),
            ]),
          ),
        ],

        const SizedBox(height: 16),
        _section(tr('by_business'), Icons.dashboard_outlined),
        for (final m in ['mbao', 'hardware', 'trucks'].where(Session.moduleOn)) _moduleCard(m, Map<String, dynamic>.from(_data![m] ?? {})),

        const SizedBox(height: 16),
        _section(tr('mbao_stores_today'), Icons.storefront_outlined),
        for (final s in stores) _storeCard(s),
      ]),
    );
  }

  Widget _heroStat(String label, String value) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(label, style: const TextStyle(color: Colors.white70, fontSize: 12)),
        Text(value, style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
      ]);

  Widget _section(String text, IconData icon, {Color color = OppahTheme.ink}) => Padding(
        padding: const EdgeInsets.only(bottom: 6),
        child: Row(children: [
          Icon(icon, size: 20, color: color),
          const SizedBox(width: 6),
          Text(text, style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: color)),
        ]),
      );

  IconData _alertIcon(String type) => switch (type) {
        'not_closed' => Icons.lock_open,
        'not_deposited' => Icons.account_balance_outlined,
        'overdue' => Icons.schedule,
        'out_of_stock' => Icons.inventory_2_outlined,
        'approvals' => Icons.task_alt,
        _ => Icons.info_outline,
      };

  Widget _moduleCard(String m, Map<String, dynamic> t) {
    final net = (t['net'] as num? ?? 0);
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => _openProfit(m),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 10, 12),
          child: Row(children: [
            CircleAvatar(radius: 22, backgroundColor: OppahTheme.greenSoft, child: Icon(moduleIcons[m], color: OppahTheme.green)),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(moduleName(m), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 2),
                Text(
                  m == 'trucks'
                      ? '${tr('trips')}: ${t['trips'] ?? 0} · ${tr('trip_income')} ${money(t['sales'])}'
                      : '${tr('sales_value')} ${money(t['sales'])} · ${tr('debt_total')} ${money(t['debt'])}',
                  style: const TextStyle(color: OppahTheme.muted, fontSize: 13),
                ),
                if (m != 'trucks') Text('${tr('stock_value')} ${money(t['stock_value'])}', style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
              ]),
            ),
            Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
              Text(tr('net_profit'), style: const TextStyle(fontSize: 11.5, color: OppahTheme.muted)),
              Text(money(net), style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w900, color: net < 0 ? OppahTheme.red : OppahTheme.green)),
            ]),
            const Icon(Icons.chevron_right, color: OppahTheme.muted),
          ]),
        ),
      ),
    );
  }

  Widget _storeCard(Map<String, dynamic> s) {
    final closed = s['closed'] == true;
    final toDeposit = (s['to_deposit'] as num? ?? 0);
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () => _openProfit('mbao', storeId: s['id'] as int),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(child: Text('${s['name']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800))),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(color: closed ? OppahTheme.greenSoft : OppahTheme.yellow, borderRadius: BorderRadius.circular(30)),
                child: Row(mainAxisSize: MainAxisSize.min, children: [
                  Icon(closed ? Icons.lock_clock : Icons.wb_sunny_outlined, size: 15, color: closed ? OppahTheme.green : OppahTheme.yellowInk),
                  const SizedBox(width: 4),
                  Text(closed ? '${tr('closed_short')} ${_time(s['closed_at'])}' : tr('open_short'),
                      style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: closed ? OppahTheme.green : OppahTheme.yellowInk)),
                ]),
              ),
            ]),
            const SizedBox(height: 8),
            Line(tr('sales_value'), money(s['sales'])),
            Line(tr('cash_in_today'), money(s['cash'])),
            Line(tr('expenses_title'), money(s['expenses'])),
            Line(tr('to_deposit'), money(toDeposit), bold: toDeposit > 0, color: toDeposit > 0 ? OppahTheme.yellowInk : null),
            Line(tr('net_profit'), money(s['net']), bold: true, color: (s['net'] as num? ?? 0) < 0 ? OppahTheme.red : OppahTheme.green),
          ]),
        ),
      ),
    );
  }

  // "04 Dec 2026 18:40" -> "18:40"
  String _time(dynamic text) {
    final parts = '${text ?? ''}'.split(' ');
    return parts.length > 1 ? parts.last : '';
  }
}
