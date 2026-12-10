import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../admin/admin_shared.dart';
import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// Daily Profit: sales − cost of the goods sold − daily expenses, the same
/// numbers as the portal's Daily Profit page. One day shows what was sold and
/// spent; a longer period lists the days (tap one to open it).
///
/// Hardware cashiers see Hardware. Owners (admin: true) switch between all
/// businesses, Mbao (every store or one), Hardware and Trucks.
class ProfitScreen extends StatefulWidget {
  final bool admin;
  final String module;
  final int? storeId;

  const ProfitScreen({super.key, this.admin = false, this.module = 'all', this.storeId});

  @override
  State<ProfitScreen> createState() => _ProfitScreenState();
}

enum _Period { today, yesterday, week, month }

/// Where the numbers come from and what to call them.
class _Source {
  final bool admin;
  final String module;
  final int? storeId;

  const _Source(this.admin, this.module, this.storeId);

  String get path => admin ? 'admin/profit' : 'hardware/profit';

  Map<String, String> params(String from, String to, {String? day}) => {
        'from': from,
        'to': to,
        'day': ?day,
        if (admin) 'module': module,
        if (admin && storeId != null) 'store': '$storeId',
      };

  bool get trucks => module == 'trucks';
  String get salesLabel => tr(trucks ? 'trip_income' : 'sales_value');
  String get costLabel => tr(trucks ? 'route_cost' : 'goods_cost');
  String get expensesLabel => tr(trucks ? 'trip_expenses' : 'expenses_title');
}

class _ProfitScreenState extends State<ProfitScreen> {
  _Period _period = _Period.today;
  late String _module = widget.module;
  late int? _storeId = widget.storeId;
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  static final _fmt = DateFormat('yyyy-MM-dd');

  _Source get _source => _Source(widget.admin, widget.admin ? _module : 'hardware', _module == 'mbao' ? _storeId : null);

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
    if (widget.admin) AdminStores.load().then((_) => mounted ? setState(() {}) : null).catchError((_) => null);
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _data == null;
      _error = null;
    });
    final (from, to) = _range;
    try {
      final res = await Session.api.get(_source.path, _source.params(_fmt.format(from), _fmt.format(to), day: _oneDay ? _fmt.format(from) : null));
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _set({_Period? period, String? module, int? store, bool clearStore = false}) {
    setState(() {
      if (period != null) _period = period;
      if (module != null) _module = module;
      if (store != null || clearStore) _storeId = store;
      if (module != null || store != null || clearStore) _data = null;
    });
    _load();
  }

  Future<void> _openDay(String date) async {
    final source = _source;
    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (_) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.75,
        maxChildSize: 0.95,
        builder: (context, scroll) => _DaySheet(date: date, scroll: scroll, source: source),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('profit_title'))),
      body: Column(children: [
        if (widget.admin)
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
            child: Row(children: [
              for (final m in ['all', 'mbao', 'hardware', 'trucks'].where(Session.moduleOn)) ...[
                ChoiceChip(
                  avatar: Icon(moduleIcons[m], size: 18),
                  showCheckmark: false,
                  label: Text(moduleName(m)),
                  selected: _module == m,
                  onSelected: (_) => _set(module: m),
                ),
                const SizedBox(width: 8),
              ],
            ]),
          ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
          child: Row(children: [
            for (final p in _Period.values) ...[
              ChoiceChip(label: Text(tr('period_${p.name}')), selected: _period == p, onSelected: (_) => _set(period: p)),
              const SizedBox(width: 8),
            ],
          ]),
        ),
        if (widget.admin && _module == 'mbao')
          Align(
            alignment: Alignment.centerLeft,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 4),
              child: StorePickerChip(storeId: _storeId, onChanged: (id) => id == null ? _set(clearStore: true) : _set(store: id)),
            ),
          ),
        Expanded(child: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body())),
      ]),
    );
  }

  Widget _body() {
    final src = _source;
    final t = Map<String, dynamic>.from(_data!['totals'] ?? {});
    final net = (t['net'] as num? ?? 0).toDouble();
    final sales = (t['sales'] as num? ?? 0).toDouble();
    final day = _data!['day'] == null ? null : Map<String, dynamic>.from(_data!['day']);
    final days = List<Map<String, dynamic>>.from(_data!['days'] ?? []).where((d) => (d['sales'] as num) != 0 || (d['expenses'] as num) != 0 || (d['cost'] as num) != 0).toList();
    final byModule = _data!['by_module'] == null ? null : Map<String, dynamic>.from(_data!['by_module']);
    final trucks = List<Map<String, dynamic>>.from(_data!['trucks'] ?? []);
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
            Text(tr(src.trucks ? 'trucks_formula' : 'profit_formula'), style: const TextStyle(color: Colors.white70, fontSize: 13)),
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
              if (src.trucks) Line(tr('trips'), '${t['trips'] ?? 0}'),
              Line(src.salesLabel, money(t['sales']), hint: src.trucks || _module == 'all' ? null : tr('sales_value_hint'), color: OppahTheme.green),
              Line(src.costLabel, '− ${money(t['cost'])}', hint: src.trucks || _module == 'all' ? null : tr('goods_cost_hint')),
              Line(tr('gross_profit'), money(t['gross']), bold: true),
              Line(src.expensesLabel, '− ${money(t['expenses'])}', color: OppahTheme.red),
              const Divider(),
              Line(tr('net_profit'), money(net), bold: true, color: good ? OppahTheme.green : OppahTheme.red),
            ]),
          ),
        ),
        if (byModule != null) ...[
          const SizedBox(height: 18),
          Text(tr('by_business'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          _moduleLines(byModule, onTap: (m) => _set(module: m)),
        ],
        if (trucks.isNotEmpty) ...[
          const SizedBox(height: 18),
          Text(tr('by_truck'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          for (final tr_ in trucks)
            Card(
              child: ListTile(
                leading: const Icon(Icons.local_shipping_outlined, color: OppahTheme.green),
                title: Text('${tr_['plate']}', style: const TextStyle(fontWeight: FontWeight.w800)),
                subtitle: Text('${tr('trips')}: ${tr_['trips']} · ${tr('trip_income')} ${money(tr_['sales'])}'),
                trailing: Text(money(tr_['net']),
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: (tr_['net'] as num) >= 0 ? OppahTheme.green : OppahTheme.red)),
              ),
            ),
        ],
        if (day != null) ..._dayDetail(day, src),
        if (!_oneDay) ...[
          const SizedBox(height: 18),
          Text(tr('by_day'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          if (days.isEmpty) EmptyNote(Icons.insights, tr('no_sales_yet')),
          for (final d in days)
            Card(
              child: ListTile(
                onTap: () => _openDay('${d['date']}'),
                title: Text(DateFormat('EEE dd/MM').format(DateTime.parse('${d['date']}')), style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text('${src.salesLabel} ${money(d['sales'])} · ${src.expensesLabel} ${money(d['expenses'])}'),
                trailing: Text(money(d['net']),
                    style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: (d['net'] as num) >= 0 ? OppahTheme.green : OppahTheme.red)),
              ),
            ),
        ],
      ]),
    );
  }
}

/// Net profit of each business (owner view of "all").
Widget _moduleLines(Map<String, dynamic> byModule, {ValueChanged<String>? onTap}) => Card(
      child: Column(children: [
        for (final m in ['mbao', 'hardware', 'trucks'].where(Session.moduleOn))
          if (byModule[m] != null)
            ListTile(
              onTap: onTap == null ? null : () => onTap(m),
              leading: Icon(moduleIcons[m], color: OppahTheme.green),
              title: Text(moduleName(m), style: const TextStyle(fontWeight: FontWeight.w700)),
              subtitle: Text('${tr(m == 'trucks' ? 'trip_income' : 'sales_value')} ${money(byModule[m]['sales'])}'),
              trailing: Text(money(byModule[m]['net']),
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: (byModule[m]['net'] as num? ?? 0) >= 0 ? OppahTheme.green : OppahTheme.red)),
            ),
      ]),
    );

/// What was sold (with profit per product) and spent on one day; for trucks
/// the trips; for "all" each business.
List<Widget> _dayDetail(Map<String, dynamic> day, _Source src) {
  if (day['by_module'] != null) {
    return [const SizedBox(height: 18), Text(tr('by_business'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)), _moduleLines(Map<String, dynamic>.from(day['by_module']))];
  }
  final trips = List<Map<String, dynamic>>.from(day['trips'] ?? []);
  if (src.trucks) {
    return [
      const SizedBox(height: 18),
      Text(tr('trips'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
      if (trips.isEmpty) EmptyNote(Icons.local_shipping_outlined, tr('no_trips')),
      for (final t in trips)
        Card(
          child: ListTile(
            title: Text('${t['trip_no'] ?? ''} · ${t['plate'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text('${t['customer'] ?? ''}\n${tr('trip_income')} ${money(t['sales'])} − ${money(t['cost'])} − ${money(t['expenses'])}'),
            isThreeLine: true,
            trailing: Text(money(t['net']), style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: (t['net'] as num) >= 0 ? OppahTheme.green : OppahTheme.red)),
          ),
        ),
    ];
  }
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
  final _Source source;

  const _DaySheet({required this.date, required this.scroll, required this.source});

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
      final res = await Session.api.get(widget.source.path, widget.source.params(widget.date, widget.date, day: widget.date));
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    final src = widget.source;
    final t = Map<String, dynamic>.from(_data?['totals'] ?? {});
    return Loader(
      loading: _data == null && _error == null,
      error: _error,
      onRetry: _load,
      child: ListView(controller: widget.scroll, padding: const EdgeInsets.all(20), children: [
        Text(DateFormat('EEEE dd/MM/yyyy').format(DateTime.parse(widget.date)), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
        const SizedBox(height: 8),
        Line(src.salesLabel, money(t['sales'])),
        Line(src.costLabel, '− ${money(t['cost'])}'),
        Line(src.expensesLabel, '− ${money(t['expenses'])}'),
        Line(tr('net_profit'), money(t['net']), bold: true, color: (t['net'] as num? ?? 0) >= 0 ? OppahTheme.green : OppahTheme.red),
        if (_data?['day'] != null) ..._dayDetail(Map<String, dynamic>.from(_data!['day']), src),
      ]),
    );
  }
}
