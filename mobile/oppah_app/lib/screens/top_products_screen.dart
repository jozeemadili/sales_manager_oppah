import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../admin/admin_shared.dart';
import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// Top products: what sells the most (quantity), what earns the most
/// (sales − buying price) and what is in stock but did not sell. Same numbers
/// as the portal's Top Products page. Cashiers see their own module; admins
/// switch between Mbao and Hardware.
class TopProductsScreen extends StatefulWidget {
  const TopProductsScreen({super.key});

  @override
  State<TopProductsScreen> createState() => _TopProductsScreenState();
}

enum _Period { today, week, month, months3 }

class _TopProductsScreenState extends State<TopProductsScreen> {
  _Period _period = _Period.month;
  late String _module = Session.homeKind == 'hardware' ? 'hardware' : 'mbao';
  int? _storeId; // admins, Mbao: null = every store
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  static final _fmt = DateFormat('yyyy-MM-dd');

  bool get _isAdmin => Session.homeKind == 'admin';

  (DateTime, DateTime) get _range {
    final now = DateUtils.dateOnly(DateTime.now());
    return switch (_period) {
      _Period.today => (now, now),
      _Period.week => (now.subtract(Duration(days: now.weekday - 1)), now),
      _Period.month => (DateTime(now.year, now.month, 1), now),
      _Period.months3 => (DateTime(now.year, now.month - 3, 1), now),
    };
  }

  @override
  void initState() {
    super.initState();
    if (_isAdmin) AdminStores.load().then((_) => mounted ? setState(() {}) : null).catchError((_) => null);
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _data == null;
      _error = null;
    });
    final (from, to) = _range;
    try {
      final res = _isAdmin
          ? await Session.api.get('admin/top-products', {
              'module': _module,
              'from': _fmt.format(from),
              'to': _fmt.format(to),
              if (_module == 'mbao' && _storeId != null) 'store': '$_storeId',
            })
          : await Session.api.get('$_module/top-products', {'from': _fmt.format(from), 'to': _fmt.format(to)});
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _set({_Period? period, String? module, int? store, bool allStores = false}) {
    setState(() {
      if (period != null) _period = period;
      if (module != null) {
        _module = module;
        _data = null;
      }
      if (store != null || allStores) {
        _storeId = store;
        _data = null;
      }
    });
    _load();
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: Text(tr('top_title')),
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            labelStyle: const TextStyle(fontWeight: FontWeight.w800),
            tabs: [Tab(text: tr('tab_moving')), Tab(text: tr('tab_profitable')), Tab(text: tr('tab_not_moving'))],
          ),
        ),
        body: Column(children: [
          if (_isAdmin)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
              child: SegmentedButton<String>(
                segments: const [
                  ButtonSegment(value: 'mbao', label: Text('Mbao'), icon: Icon(Icons.forest_outlined)),
                  ButtonSegment(value: 'hardware', label: Text('Hardware'), icon: Icon(Icons.hardware_outlined)),
                ],
                selected: {_module},
                onSelectionChanged: (s) => _set(module: s.first),
              ),
            ),
          if (_isAdmin && _module == 'mbao')
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
              child: StorePickerChip(storeId: _storeId, onChanged: (id) => id == null ? _set(allStores: true) : _set(store: id)),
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
          Expanded(
            child: Loader(
              loading: _loading,
              error: _error,
              onRetry: _load,
              child: _data == null
                  ? const SizedBox()
                  : TabBarView(children: [
                      _list('moving', tr('moving_hint'), _movingRow),
                      _list('profitable', tr('profitable_hint'), _profitRow),
                      _list('not_moving', tr('not_moving_hint'), _idleRow),
                    ]),
            ),
          ),
        ]),
      ),
    );
  }

  Widget _list(String key, String hint, Widget Function(int, Map<String, dynamic>, double) row) {
    final items = List<Map<String, dynamic>>.from(_data![key] ?? []);
    final t = Map<String, dynamic>.from(_data!['totals'] ?? {});
    final max = items.fold<double>(0, (m, r) {
      final v = ((key == 'not_moving' ? r['value'] : key == 'moving' ? r['qty'] : r['profit']) as num).abs().toDouble();
      return v > m ? v : m;
    });

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
        Text(_data!['from'] == _data!['to'] ? '${_data!['from']}' : '${_data!['from']} → ${_data!['to']}',
            style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
        if (key != 'not_moving') ...[
          const SizedBox(height: 8),
          Card(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Column(children: [
                Line(tr('products_sold'), '${t['products'] ?? 0}'),
                Line(tr('sales_value'), money(t['sales'])),
                Line(tr('gross_profit'), money(t['profit']), bold: true, color: OppahTheme.green),
              ]),
            ),
          ),
        ],
        const SizedBox(height: 8),
        Text(hint, style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
        const SizedBox(height: 6),
        if (items.isEmpty) EmptyNote(key == 'not_moving' ? Icons.check_circle_outline : Icons.insights, tr(key == 'not_moving' ? 'all_selling' : 'no_sales_yet')),
        for (var i = 0; i < items.length; i++) row(i, items[i], max == 0 ? 1 : max),
      ]),
    );
  }

  Widget _rank(int i) {
    const medals = [Color(0xFFF6C343), Color(0xFFD5DBE1), Color(0xFFE8B48A)];
    return CircleAvatar(
      radius: 15,
      backgroundColor: i < 3 ? medals[i] : const Color(0xFFEEF1F5),
      child: Text('${i + 1}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13, color: Colors.black87)),
    );
  }

  Widget _card({Widget? leading, required String title, required String sub, required double share, required Color barColor, required Widget trailing}) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
        child: Row(children: [
          if (leading != null) ...[leading, const SizedBox(width: 12)],
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(title.toUpperCase(), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15.5), overflow: TextOverflow.ellipsis),
              const SizedBox(height: 2),
              Text(sub, style: const TextStyle(color: OppahTheme.muted, fontSize: 12.5)),
              const SizedBox(height: 6),
              ClipRRect(
                borderRadius: BorderRadius.circular(4),
                child: LinearProgressIndicator(value: share.clamp(0.03, 1.0), minHeight: 6, color: barColor, backgroundColor: const Color(0xFFEEF1F5)),
              ),
            ]),
          ),
          const SizedBox(width: 12),
          trailing,
        ]),
      ),
    );
  }

  Widget _value(String big, String small, {Color? color}) => Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
        Text(big, style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w900, color: color)),
        Text(small, style: const TextStyle(fontSize: 11.5, color: OppahTheme.muted)),
      ]);

  Widget _movingRow(int i, Map<String, dynamic> r, double max) => _card(
        leading: _rank(i),
        title: '${r['name']}',
        sub: '${tr('times_sold')}: ${r['lines']} · ${tr('top_stock')}: ${qtyText(r['stock'] as num)}',
        share: (r['qty'] as num) / max,
        barColor: OppahTheme.blue,
        trailing: _value(qtyText(r['qty'] as num), '${r['unit'] ?? ''}'),
      );

  Widget _profitRow(int i, Map<String, dynamic> r, double max) {
    final profit = r['profit'] as num;
    return _card(
      leading: _rank(i),
      title: '${r['name']}',
      sub: '${qtyText(r['qty'] as num)} ${r['unit'] ?? ''} · ${tr('sales_value')} ${money(r['sales'])}${r['margin'] == null ? '' : ' · ${r['margin']}%'}',
      share: profit.abs() / max,
      barColor: profit < 0 ? OppahTheme.red : OppahTheme.green,
      trailing: _value(money(profit), tr('tsh'), color: profit < 0 ? OppahTheme.red : OppahTheme.green),
    );
  }

  Widget _idleRow(int i, Map<String, dynamic> r, double max) => _card(
        title: '${r['name']}',
        sub: '${tr('top_stock')}: ${qtyText(r['stock'] as num)} ${r['unit'] ?? ''}',
        share: (r['value'] as num) / max,
        barColor: const Color(0xFFF0A04B),
        trailing: _value(money(r['value']), tr('at_cost')),
      );
}
