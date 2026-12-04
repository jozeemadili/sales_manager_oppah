import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// Hardware Daily Profit: sales − cost of the goods sold − daily expenses,
/// the same numbers as the portal's Daily Profit page. One day shows what
/// was sold and spent; a longer period lists the days (tap one to open it).
class ProfitScreen extends StatefulWidget {
  const ProfitScreen({super.key});

  @override
  State<ProfitScreen> createState() => _ProfitScreenState();
}

enum _Period { today, yesterday, week, month }

class _ProfitScreenState extends State<ProfitScreen> {
  _Period _period = _Period.today;
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  static final _fmt = DateFormat('yyyy-MM-dd');

  (DateTime, DateTime) get _range {
    final now = DateUtils.dateOnly(DateTime.now());
    return switch (_period) {
      _Period.today => (now, now),
      _Period.yesterday => (now.subtract(const Duration(days: 1)), now.subtract(const Duration(days: 1))),
      _Period.week => (now.subtract(Duration(days: now.weekday - 1)), now),
      _Period.month => (DateTime(now.year, now.month, 1), now),
    };
  }

  bool get _oneDay => _period == _Period.today || _period == _Period.yesterday;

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
      final res = await Session.api.get('hardware/profit', {
        'from': _fmt.format(from),
        'to': _fmt.format(to),
        if (_oneDay) 'day': _fmt.format(from),
      });
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _setPeriod(_Period p) {
    setState(() => _period = p);
    _load();
  }

  Future<void> _openDay(String date) async {
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (_) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.75,
        maxChildSize: 0.95,
        builder: (context, scroll) => _DaySheet(date: date, scroll: scroll),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('profit_title'))),
      body: Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
          child: Row(children: [
            for (final p in _Period.values) ...[
              ChoiceChip(label: Text(tr('period_${p.name}')), selected: _period == p, onSelected: (_) => _setPeriod(p)),
              const SizedBox(width: 8),
            ],
          ]),
        ),
        Expanded(child: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body())),
      ]),
    );
  }

  Widget _body() {
    final t = Map<String, dynamic>.from(_data!['totals'] ?? {});
    final net = (t['net'] as num? ?? 0).toDouble();
    final sales = (t['sales'] as num? ?? 0).toDouble();
    final day = _data!['day'] == null ? null : Map<String, dynamic>.from(_data!['day']);
    final days = List<Map<String, dynamic>>.from(_data!['days'] ?? []).where((d) => (d['sales'] as num) > 0 || (d['expenses'] as num) > 0).toList();
    final good = net >= 0;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
        Text(_data!['from'] == _data!['to'] ? '${_data!['from']}' : '${_data!['from']} → ${_data!['to']}',
            style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
        const SizedBox(height: 10),
        // The answer first: did we make money?
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: LinearGradient(
              colors: good ? [OppahTheme.green, OppahTheme.greenLight] : [const Color(0xFFB3261E), const Color(0xFFD9534F)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(sales == 0 && net == 0 ? tr('no_sales_yet') : tr(good ? 'verdict_profit' : 'verdict_loss'),
                style: const TextStyle(color: Colors.white70, fontSize: 15)),
            Text('${tr('tsh')} ${money(net.abs())}', style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w900)),
            Text(tr('profit_formula'), style: const TextStyle(color: Colors.white70, fontSize: 13)),
            if (t['margin'] != null) ...[
              const SizedBox(height: 8),
              Text('${tr('margin')}: ${t['margin']}%', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
            ],
          ]),
        ),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: Column(children: [
              Line(tr('sales_value'), money(t['sales']), hint: tr('sales_value_hint'), color: OppahTheme.green),
              Line(tr('goods_cost'), '− ${money(t['cost'])}', hint: tr('goods_cost_hint')),
              Line(tr('gross_profit'), money(t['gross']), bold: true),
              Line(tr('expenses_title'), '− ${money(t['expenses'])}', color: OppahTheme.red),
              const Divider(),
              Line(tr('net_profit'), money(net), bold: true, color: good ? OppahTheme.green : OppahTheme.red),
            ]),
          ),
        ),
        if (day != null) ..._dayDetail(day),
        if (!_oneDay) ...[
          const SizedBox(height: 18),
          Text(tr('by_day'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          if (days.isEmpty) EmptyNote(Icons.insights, tr('no_sales_yet')),
          for (final d in days)
            Card(
              child: ListTile(
                onTap: () => _openDay('${d['date']}'),
                title: Text(DateFormat('EEE dd/MM').format(DateTime.parse('${d['date']}')), style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text('${tr('sales_value')} ${money(d['sales'])} · ${tr('expenses_title')} ${money(d['expenses'])}'),
                trailing: Text(money(d['net']),
                    style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: (d['net'] as num) >= 0 ? OppahTheme.green : OppahTheme.red)),
              ),
            ),
        ],
      ]),
    );
  }
}

/// What was sold (with profit per product) and spent on one day.
List<Widget> _dayDetail(Map<String, dynamic> day) {
  final products = List<Map<String, dynamic>>.from(day['products'] ?? []);
  final expenses = List<Map<String, dynamic>>.from(day['expenses'] ?? []);
  return [
    const SizedBox(height: 18),
    Text(tr('sold_items'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
    if (products.isEmpty) EmptyNote(Icons.inventory_2_outlined, tr('no_sales_yet')),
    for (final p in products)
      Card(
        child: ListTile(
          title: Text('${p['name']}', style: const TextStyle(fontWeight: FontWeight.w700)),
          subtitle: Text('${qtyText(p['qty'] as num)} ${p['unit'] ?? ''} · ${tr('sales_value')} ${money(p['sales'])}'),
          trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
            Text(tr('profit_short'), style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
            Text(money(p['profit']),
                style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: (p['profit'] as num) >= 0 ? OppahTheme.green : OppahTheme.red)),
          ]),
        ),
      ),
    if (expenses.isNotEmpty) ...[
      const SizedBox(height: 14),
      Text(tr('expenses_title'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
      Card(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: Column(children: [
            for (final e in expenses) Line('${e['type']}', money(e['amount']), hint: (e['description'] ?? '').toString().isEmpty ? null : '${e['description']}'),
          ]),
        ),
      ),
    ],
  ];
}

class _DaySheet extends StatefulWidget {
  final String date;
  final ScrollController scroll;

  const _DaySheet({required this.date, required this.scroll});

  @override
  State<_DaySheet> createState() => _DaySheetState();
}

class _DaySheetState extends State<_DaySheet> {
  Map<String, dynamic>? _data;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final res = await Session.api.get('hardware/profit', {'from': widget.date, 'to': widget.date, 'day': widget.date});
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Map<String, dynamic>.from(_data?['totals'] ?? {});
    return Loader(
      loading: _data == null && _error == null,
      error: _error,
      onRetry: _load,
      child: ListView(controller: widget.scroll, padding: const EdgeInsets.all(20), children: [
        Text(DateFormat('EEEE dd/MM/yyyy').format(DateTime.parse(widget.date)), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
        const SizedBox(height: 8),
        Line(tr('sales_value'), money(t['sales'])),
        Line(tr('goods_cost'), '− ${money(t['cost'])}'),
        Line(tr('expenses_title'), '− ${money(t['expenses'])}'),
        Line(tr('net_profit'), money(t['net']), bold: true, color: (t['net'] as num? ?? 0) >= 0 ? OppahTheme.green : OppahTheme.red),
        if (_data?['day'] != null) ..._dayDetail(Map<String, dynamic>.from(_data!['day'])),
      ]),
    );
  }
}
