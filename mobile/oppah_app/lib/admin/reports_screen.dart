import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'admin_shared.dart';

/// Ripoti (owner): sales (cash vs invoices), invoices by status, expenses by
/// type and stock, for Mbao (one store or all) or Hardware, any dates.
/// Each report opens as Excel or PDF in the phone's browser.
class ReportsScreen extends StatefulWidget {
  const ReportsScreen({super.key});

  @override
  State<ReportsScreen> createState() => _ReportsScreenState();
}

enum _Period { today, week, month, lastMonth, custom }

class _ReportsScreenState extends State<ReportsScreen> {
  static const _types = ['sales', 'invoices', 'expenses', 'stock'];
  static final _fmt = DateFormat('yyyy-MM-dd');
  static final _show = DateFormat('d MMM yyyy');

  String _type = 'sales';
  String _module = 'mbao';
  int? _storeId;
  _Period _period = _Period.month;
  DateTimeRange? _custom;

  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;
  int _request = 0;

  DateTimeRange get _range {
    final now = DateUtils.dateOnly(DateTime.now());
    return switch (_period) {
      _Period.today => DateTimeRange(start: now, end: now),
      _Period.week => DateTimeRange(start: now.subtract(Duration(days: now.weekday - 1)), end: now),
      _Period.month => DateTimeRange(start: DateTime(now.year, now.month, 1), end: now),
      _Period.lastMonth => DateTimeRange(start: DateTime(now.year, now.month - 1, 1), end: DateTime(now.year, now.month, 0)),
      _Period.custom => _custom ?? DateTimeRange(start: now, end: now),
    };
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final request = ++_request;
    setState(() {
      _loading = true;
      _error = null;
    });
    final r = _range;
    try {
      final res = await Session.api.get('admin/reports', {
        'type': _type,
        'module': _module,
        'store': _module == 'mbao' ? _storeId : null,
        'from': _fmt.format(r.start),
        'to': _fmt.format(r.end),
      });
      // Only the newest answer counts when the owner taps quickly.
      if (mounted && request == _request) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted && request == _request) setState(() => _error = e.message);
    } finally {
      if (mounted && request == _request) setState(() => _loading = false);
    }
  }

  Future<void> _pickDates() async {
    final now = DateTime.now();
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(now.year - 3),
      lastDate: now,
      initialDateRange: _range,
      helpText: tr('rep_pick_dates'),
      saveText: tr('rep_show'),
    );
    if (picked == null) return;
    setState(() {
      _custom = picked;
      _period = _Period.custom;
    });
    _load();
  }

  Future<void> _open(String format) async {
    final url = (_data?['exports'] as Map?)?[format];
    if (url == null) return;
    final ok = await launchUrl(Uri.parse('$url'), mode: LaunchMode.externalApplication);
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(tr('rep_cant_open'))));
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: _types.length,
      child: Scaffold(
        appBar: AppBar(
          title: Text(tr('tile_reports')),
          actions: [
            if (_type != 'stock') IconButton(tooltip: tr('rep_period_custom'), icon: const Icon(Icons.date_range), onPressed: _pickDates),
          ],
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            onTap: (i) {
              if (_types[i] == _type) return;
              setState(() {
                _type = _types[i];
                _data = null;
              });
              _load();
            },
            tabs: [for (final t in _types) Tab(text: tr('rep_tab_$t'))],
          ),
        ),
        body: Column(children: [
          _filters(),
          Expanded(child: Loader(loading: _loading && _data == null, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body())),
        ]),
        bottomNavigationBar: _data == null ? null : _exportBar(),
      ),
    );
  }

  Widget _filters() {
    return Column(children: [
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 2),
        child: Row(children: [
          for (final m in ['mbao', 'hardware']) ...[
            ChoiceChip(
              avatar: Icon(moduleIcons[m], size: 18),
              label: Text(tr('module_$m')),
              selected: _module == m,
              showCheckmark: false,
              onSelected: (_) {
                setState(() => _module = m);
                _load();
              },
            ),
            const SizedBox(width: 8),
          ],
          if (_module == 'mbao')
            StorePickerChip(storeId: _storeId, onChanged: (id) {
              setState(() => _storeId = id);
              _load();
            }),
        ]),
      ),
      // Stock is "now", so it has no dates.
      if (_type != 'stock')
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 2),
          child: Row(children: [
            for (final p in _Period.values) ...[
              ChoiceChip(
                avatar: p == _Period.custom ? const Icon(Icons.date_range, size: 18) : null,
                label: Text(p == _Period.custom && _custom != null ? '${_show.format(_custom!.start)} – ${_show.format(_custom!.end)}' : tr('rep_period_${p.name}')),
                selected: _period == p,
                showCheckmark: false,
                onSelected: (_) {
                  if (p == _Period.custom) {
                    _pickDates();
                    return;
                  }
                  setState(() => _period = p);
                  _load();
                },
              ),
              const SizedBox(width: 8),
            ],
          ]),
        ),
      if (_loading && _data != null) const LinearProgressIndicator(minHeight: 2) else const SizedBox(height: 2),
    ]);
  }

  Widget _exportBar() {
    return SafeArea(
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
        decoration: const BoxDecoration(color: Colors.white, boxShadow: [BoxShadow(color: Color(0x14000000), blurRadius: 8, offset: Offset(0, -2))]),
        child: Row(children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: _loading ? null : () => _open('excel'),
              icon: const Icon(Icons.table_chart_outlined, color: Color(0xFF1D6F42)),
              label: const Text('Excel'),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: OutlinedButton.icon(
              onPressed: _loading ? null : () => _open('pdf'),
              icon: const Icon(Icons.picture_as_pdf_outlined, color: OppahTheme.red),
              label: const Text('PDF'),
            ),
          ),
        ]),
      ),
    );
  }

  /* ------------------------------------------------------------------ body */

  Widget _body() {
    final d = _data!;
    final where = d['module'] == 'hardware' ? 'Hardware' : (d['store'] == null ? tr('all_stores') : '${d['store_name']}');
    final when = _type == 'stock'
        ? tr('rep_as_at').replaceAll('{t}', '${d['generated']}')
        : d['from'] == d['to']
            ? _show.format(DateTime.parse('${d['from']}'))
            : '${_show.format(DateTime.parse('${d['from']}'))} → ${_show.format(DateTime.parse('${d['to']}'))}';

    final children = switch (_type) {
      'sales' => _sales(d),
      'invoices' => _invoices(d),
      'expenses' => _expenses(d),
      _ => _stock(d),
    };

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 24), children: [
        Text('$where · $when', style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
        const SizedBox(height: 10),
        ...children,
      ]),
    );
  }

  List<Widget> _sales(Map<String, dynamic> d) {
    final t = Map<String, dynamic>.from(d['totals'] ?? {});
    final days = List<Map<String, dynamic>>.from(d['days'] ?? []).where((x) => (x['total'] as num? ?? 0) != 0).toList();
    final byStore = List<Map<String, dynamic>>.from(d['by_store'] ?? []);
    final total = (t['total'] as num? ?? 0).toDouble();
    final cash = (t['cash'] as num? ?? 0).toDouble();

    return [
      _hero(tr('rep_total_sales'), t['total'], [
        (tr('rep_cash_sales'), money(t['cash'])),
        (tr('rep_invoice_sales'), money(t['invoiced'])),
      ]),
      if (total > 0) ...[
        const SizedBox(height: 10),
        _splitBar(cash / total),
      ],
      const SizedBox(height: 12),
      Card(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: Column(children: [
            Line(tr('rep_cost'), money(t['cost'])),
            Line(tr('gross_profit'), money(t['gross']), bold: true, color: (t['gross'] as num? ?? 0) < 0 ? OppahTheme.red : OppahTheme.green),
          ]),
        ),
      ),
      if (byStore.isNotEmpty) ...[
        _section(tr('rep_by_store'), Icons.storefront_outlined),
        for (final s in byStore)
          Card(
            child: ListTile(
              title: Text('${s['store']}', style: const TextStyle(fontWeight: FontWeight.w700)),
              subtitle: Text('${tr('rep_cash')} ${money(s['cash'])} · ${tr('invoices')} ${money(s['invoiced'])}'),
              trailing: Text(money(s['total']), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            ),
          ),
      ],
      _section(tr('by_day'), Icons.calendar_month_outlined),
      if (days.isEmpty) _empty(tr('rep_no_sales')),
      for (final x in days)
        Card(
          child: ListTile(
            dense: true,
            title: Text(_show.format(DateTime.parse('${x['date']}')), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
            subtitle: Text('${tr('rep_cash')} ${money(x['cash'])} · ${tr('invoices')} ${money(x['invoiced'])}'),
            trailing: Text(money(x['total']), style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
          ),
        ),
    ];
  }

  List<Widget> _invoices(Map<String, dynamic> d) {
    final t = Map<String, dynamic>.from(d['totals'] ?? {});
    final byStatus = List<Map<String, dynamic>>.from(d['by_status'] ?? []);
    final rows = List<Map<String, dynamic>>.from(d['rows'] ?? []);

    return [
      _hero(tr('rep_invoiced_value'), t['total'], [
        (tr('paid'), money(t['paid'])),
        (tr('rep_balance'), money(t['remained'])),
        (tr('invoices'), '${t['count'] ?? 0}'),
      ]),
      _section(tr('rep_by_status'), Icons.fact_check_outlined),
      Card(
        child: Column(children: [
          for (final s in byStatus)
            ListTile(
              leading: CircleAvatar(radius: 18, backgroundColor: _statusColor('${s['status']}').withValues(alpha: 0.15), child: Text('${s['count']}', style: TextStyle(fontWeight: FontWeight.w800, color: _statusColor('${s['status']}')))),
              title: Text(tr('status_${s['status']}'), style: const TextStyle(fontWeight: FontWeight.w700)),
              subtitle: (s['remained'] as num? ?? 0) > 0 ? Text('${tr('rep_balance')} ${money(s['remained'])}', style: const TextStyle(color: OppahTheme.red)) : null,
              trailing: Text(money(s['total']), style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
            ),
        ]),
      ),
      _section(tr('invoices'), Icons.receipt_long_outlined),
      if (rows.isEmpty) _empty(tr('rep_no_invoices')),
      for (final i in rows)
        Card(
          child: ListTile(
            title: Text('${i['customer']}', style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text([
              '${i['number']}',
              _show.format(DateTime.parse('${i['date']}')),
              if (i['store'] != null && _storeId == null) '${i['store']}',
              tr('status_${i['status']}'),
            ].join(' · ')),
            trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
              Text(money(i['total']), style: const TextStyle(fontWeight: FontWeight.w800)),
              if ((i['remained'] as num? ?? 0) > 0) Text('${tr('rep_balance')} ${money(i['remained'])}', style: const TextStyle(color: OppahTheme.red, fontSize: 12)),
            ]),
          ),
        ),
      _more(d),
    ];
  }

  List<Widget> _expenses(Map<String, dynamic> d) {
    final t = Map<String, dynamic>.from(d['totals'] ?? {});
    final byType = List<Map<String, dynamic>>.from(d['by_type'] ?? []);
    final rows = List<Map<String, dynamic>>.from(d['rows'] ?? []);

    return [
      _hero(tr('rep_total_expenses'), t['total'], [
        (tr('rep_entries'), '${t['count'] ?? 0}'),
        (tr('rep_types'), '${t['types'] ?? 0}'),
      ], colors: const [Color(0xFF8E5A00), Color(0xFFC98B1E)]),
      _section(tr('rep_by_type'), Icons.pie_chart_outline),
      if (byType.isEmpty) _empty(tr('rep_no_expenses')),
      if (byType.isNotEmpty)
        Card(
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(children: [
              for (final x in byType) ...[
                Row(children: [
                  Expanded(child: Text('${x['type']}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15))),
                  Text('${money(x['amount'])}  ', style: const TextStyle(fontWeight: FontWeight.w800)),
                  Text('${x['share']}%', style: const TextStyle(color: OppahTheme.muted, fontSize: 12.5)),
                ]),
                const SizedBox(height: 4),
                ClipRRect(
                  borderRadius: BorderRadius.circular(6),
                  child: LinearProgressIndicator(
                    value: ((x['share'] as num? ?? 0) / 100).toDouble(),
                    minHeight: 8,
                    backgroundColor: OppahTheme.greenSoft,
                    color: const Color(0xFFC98B1E),
                  ),
                ),
                const SizedBox(height: 12),
              ],
            ]),
          ),
        ),
      if (rows.isNotEmpty) _section(tr('rep_all_expenses'), Icons.list_alt),
      for (final x in rows)
        Card(
          child: ListTile(
            dense: true,
            title: Text('${x['type']}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
            subtitle: Text([
              _show.format(DateTime.parse('${x['date']}')),
              if (x['store'] != null && _storeId == null) '${x['store']}',
              if ('${x['description'] ?? ''}'.trim().isNotEmpty) '${x['description']}',
            ].join(' · ')),
            trailing: Text(money(x['amount']), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
          ),
        ),
      _more(d),
    ];
  }

  List<Widget> _stock(Map<String, dynamic> d) {
    final t = Map<String, dynamic>.from(d['totals'] ?? {});
    final low = List<Map<String, dynamic>>.from(d['low'] ?? []);
    final out = List<Map<String, dynamic>>.from(d['out'] ?? []);
    final rows = List<Map<String, dynamic>>.from(d['rows'] ?? []);

    Widget product(Map<String, dynamic> p, {Color? qtyColor}) => Card(
          child: ListTile(
            dense: true,
            title: Text('${p['name']}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
            subtitle: Text([
              if (p['store'] != null && _storeId == null) '${p['store']}',
              '${tr('rep_buy')} ${money(p['buy'])} · ${tr('rep_sell')} ${money(p['sell'])}',
            ].join(' · ')),
            trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
              Text('${_qty(p['qty'])} ${p['unit'] ?? ''}', style: TextStyle(fontWeight: FontWeight.w800, color: qtyColor)),
              Text(money(p['value']), style: const TextStyle(color: OppahTheme.muted, fontSize: 12)),
            ]),
          ),
        );

    return [
      _hero(tr('stock_value'), t['value'], [
        (tr('rep_sell_value'), money(t['sell_value'])),
        (tr('rep_products'), '${t['products'] ?? 0}'),
      ], colors: const [Color(0xFF1F5F99), Color(0xFF3D85C6)]),
      const SizedBox(height: 10),
      IntrinsicHeight(
        child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Expanded(child: _countBox(tr('rep_low').replaceAll('{n}', '${d['low_level']}'), t['low'], OppahTheme.yellowInk, OppahTheme.yellow)),
          const SizedBox(width: 10),
          Expanded(child: _countBox(tr('out_of_stock'), t['out'], OppahTheme.red, const Color(0xFFFDECEA))),
        ]),
      ),
      if (low.isNotEmpty) ...[
        _section(tr('rep_low').replaceAll('{n}', '${d['low_level']}'), Icons.warning_amber_rounded, color: OppahTheme.yellowInk),
        for (final p in low) product(p, qtyColor: OppahTheme.yellowInk),
      ],
      if (out.isNotEmpty) ...[
        _section(tr('out_of_stock'), Icons.remove_shopping_cart_outlined, color: OppahTheme.red),
        for (final p in out) product(p, qtyColor: OppahTheme.red),
      ],
      _section(tr('rep_biggest_value'), Icons.inventory_2_outlined),
      for (final p in rows.where((p) => (p['qty'] as num? ?? 0) > 0)) product(p),
      _more(d),
    ];
  }

  /* --------------------------------------------------------------- pieces */

  Widget _hero(String label, dynamic amount, List<(String, String)> stats, {List<Color>? colors}) => Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          gradient: LinearGradient(colors: colors ?? [OppahTheme.green, OppahTheme.greenLight], begin: Alignment.topLeft, end: Alignment.bottomRight),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label, style: const TextStyle(color: Colors.white70, fontSize: 15)),
          Text('${tr('tsh')} ${money(amount)}', style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w900)),
          const SizedBox(height: 6),
          Wrap(spacing: 16, runSpacing: 4, children: [
            for (final (l, v) in stats)
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(l, style: const TextStyle(color: Colors.white70, fontSize: 12)),
                Text(v, style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
              ]),
          ]),
        ]),
      );

  // Cash vs invoice share of sales.
  Widget _splitBar(double cashShare) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(6),
          child: SizedBox(
            height: 10,
            child: Row(children: [
              if (cashShare > 0) Expanded(flex: (cashShare * 1000).round(), child: Container(color: OppahTheme.green)),
              if (cashShare < 1) Expanded(flex: ((1 - cashShare) * 1000).round(), child: Container(color: OppahTheme.blue)),
            ]),
          ),
        ),
        const SizedBox(height: 4),
        Row(children: [
          _dot(OppahTheme.green),
          Text(' ${tr('rep_cash')} ${(cashShare * 100).round()}%   ', style: const TextStyle(fontSize: 12.5, color: OppahTheme.muted)),
          _dot(OppahTheme.blue),
          Text(' ${tr('invoices')} ${((1 - cashShare) * 100).round()}%', style: const TextStyle(fontSize: 12.5, color: OppahTheme.muted)),
        ]),
      ]);

  Widget _dot(Color c) => Container(width: 10, height: 10, decoration: BoxDecoration(color: c, shape: BoxShape.circle));

  Widget _countBox(String label, dynamic n, Color ink, Color bg) => Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(16)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('${n ?? 0}', style: TextStyle(fontSize: 24, fontWeight: FontWeight.w900, color: ink)),
          Text(label, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: ink)),
        ]),
      );

  Widget _section(String text, IconData icon, {Color color = OppahTheme.ink}) => Padding(
        padding: const EdgeInsets.only(top: 18, bottom: 6),
        child: Row(children: [
          Icon(icon, size: 20, color: color),
          const SizedBox(width: 6),
          Expanded(child: Text(text, style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: color))),
        ]),
      );

  Widget _empty(String text) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Text(text, style: const TextStyle(color: OppahTheme.muted, fontSize: 15)),
      );

  // The app shows the first rows; Excel/PDF have all of them.
  Widget _more(Map<String, dynamic> d) {
    final shown = (d['rows'] as List? ?? []).length;
    final total = d['rows_total'] as int? ?? shown;
    if (total <= shown) return const SizedBox();
    return Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Text(tr('rep_more').replaceAll('{shown}', '$shown').replaceAll('{total}', '$total'),
          textAlign: TextAlign.center, style: const TextStyle(color: OppahTheme.muted)),
    );
  }

  Color _statusColor(String s) => switch (s) {
        'Paid' => OppahTheme.green,
        'Partial_Paid' => OppahTheme.yellowInk,
        'Confirmed' => OppahTheme.blue,
        _ => OppahTheme.muted,
      };

  String _qty(dynamic q) {
    final n = (q as num? ?? 0);
    return n == n.roundToDouble() ? '${n.round()}' : n.toStringAsFixed(2);
  }
}
