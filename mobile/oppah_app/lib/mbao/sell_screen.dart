import 'package:flutter/material.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'shared.dart';

/// Uza sasa: walk-in cash sale. Add items, enter money received, see the
/// change, complete. The whole basket goes to the server in one request,
/// which checks stock again and saves it like the portal's Quick Sale.
class SellScreen extends StatefulWidget {
  const SellScreen({super.key});

  @override
  State<SellScreen> createState() => _SellScreenState();
}

class _SellScreenState extends State<SellScreen> {
  final List<CartLine> _cart = [];
  final _received = TextEditingController();
  String _uuid = Api.newUuid();
  bool _busy = false;

  double get _total => _cart.fold(0, (sum, l) => sum + l.total);
  double get _got => parseMoney(_received.text);

  @override
  void dispose() {
    _received.dispose();
    super.dispose();
  }

  Future<void> _add() async {
    final p = await ProductPicker.open(context);
    if (p == null) return;
    setState(() {
      final existing = _cart.where((l) => l.id == p['id']).firstOrNull;
      if (existing != null) {
        existing.qty += 1;
      } else {
        _cart.add(CartLine(p));
      }
      _uuid = Api.newUuid();
    });
  }

  void _changed() => setState(() => _uuid = Api.newUuid());

  Future<void> _complete() async {
    if (_got + 0.001 < _total) {
      toast(context, '${tr('short')} ${money(_total - _got)}', error: true);
      return;
    }
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('sale_question')),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          Line(tr('total'), '${tr('tsh')} ${money(_total)}', bold: true),
          Line(tr('received'), money(_got)),
          Line(tr('change'), money(_got - _total), color: OppahTheme.green),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), style: FilledButton.styleFrom(minimumSize: const Size(110, 48)), child: Text(tr('complete_sale'))),
        ],
      ),
    );
    if (yes != true || !mounted) return;

    setState(() => _busy = true);
    try {
      final res = await Session.api.post('$shopApi/cash-sales', {
        'uuid': _uuid,
        'received': _got,
        'items': [
          for (final l in _cart) {'product_id': l.id, 'qty': l.qty, if (l.priceChanged) 'price': l.price},
        ],
      });
      if (!mounted) return;
      final receipt = Map<String, dynamic>.from(res['receipt']);
      receipt['received'] ??= _got;
      receipt['change'] ??= _got - _total;
      setState(() {
        _cart.clear();
        _received.clear();
        _uuid = Api.newUuid();
      });
      await Navigator.of(context).push(MaterialPageRoute(builder: (_) => CashReceiptScreen(receipt: receipt, justSold: true)));
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
      if (e.status == 423) await Session.refresh().catchError((_) {});
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locked = dayLocked;
    final over = _cart.any((l) => l.qty > l.stock);
    final change = _got - _total;

    return Scaffold(
      appBar: AppBar(title: Text(tr('sell_title')), actions: [
        IconButton(
          tooltip: tr('sales_today'),
          icon: const Icon(Icons.history),
          onPressed: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const CashSalesTodayScreen())),
        ),
      ]),
      body: Column(children: [
        Expanded(
          child: ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 16), children: [
            if (locked) ...[NoteBar(tr('day_closed_note'), icon: Icons.lock_clock), const SizedBox(height: 12)],
            if (_cart.isEmpty) EmptyNote(Icons.shopping_basket_outlined, tr('cart_empty'), hint: tr('cart_empty_hint')),
            for (final line in _cart)
              CartLineCard(line: line, onChanged: _changed, onRemove: () => setState(() { _cart.remove(line); _uuid = Api.newUuid(); })),
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: locked ? null : _add,
              icon: const Icon(Icons.add),
              label: Text(tr('add_item')),
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54)),
            ),
            if (_cart.isNotEmpty) ...[
              const SizedBox(height: 18),
              MoneyField(controller: _received, label: tr('received'), onChanged: (_) => setState(() {})),
              const SizedBox(height: 8),
              Wrap(spacing: 8, runSpacing: 8, children: [
                ActionChip(label: Text('${tr('exact')} ${money(_total)}'), onPressed: () => setState(() => _received.text = money(_total))),
                for (final note in _roundUps(_total))
                  ActionChip(label: Text(money(note)), onPressed: () => setState(() => _received.text = money(note))),
              ]),
            ],
          ]),
        ),
        if (_cart.isNotEmpty)
          Container(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
            decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: OppahTheme.line))),
            child: SafeArea(
              top: false,
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                Line(tr('total'), '${tr('tsh')} ${money(_total)}', bold: true),
                if (_received.text.isNotEmpty)
                  Line(change >= 0 ? tr('change') : tr('short'), money(change.abs()), color: change >= 0 ? OppahTheme.green : OppahTheme.red, bold: true),
                const SizedBox(height: 8),
                BigButton(tr('complete_sale'), icon: Icons.check_circle_outline, busy: _busy,
                    onPressed: locked || over || _received.text.isEmpty || change < 0 ? null : _complete),
              ]),
            ),
          ),
      ]),
    );
  }

  /// Notes a customer is likely to hand over: next 1,000 / 5,000 / 10,000 above the total.
  List<double> _roundUps(double total) {
    final out = <double>{};
    for (final step in [1000, 5000, 10000, 50000]) {
      final v = (total / step).ceil() * step.toDouble();
      if (v > total) out.add(v);
    }
    return out.take(3).toList();
  }
}

/// One cash sale receipt, with sharing on WhatsApp.
class CashReceiptScreen extends StatelessWidget {
  final Map<String, dynamic> receipt;
  final bool justSold;

  const CashReceiptScreen({super.key, required this.receipt, this.justSold = false});

  String _text() {
    final b = StringBuffer()
      ..writeln('*OPPAH${receipt['store'] != null ? ' - ${receipt['store']}' : ''}*')
      ..writeln('${tr('receipt')}: ${receipt['receipt']}')
      ..writeln(receipt['date'])
      ..writeln('');
    for (final i in List<Map<String, dynamic>>.from(receipt['items'] ?? [])) {
      b.writeln('${i['name']}  ${qtyText(i['qty'] as num)} × ${money(i['price'])} = ${money(i['total'])}');
    }
    b
      ..writeln('')
      ..writeln('*${tr('total')}: ${tr('tsh')} ${money(receipt['total'])}*');
    if (receipt['received'] != null) {
      b
        ..writeln('${tr('received')}: ${money(receipt['received'])}')
        ..writeln('${tr('change')}: ${money(receipt['change'])}');
    }
    b.writeln('\n${tr('thanks')}');
    return b.toString();
  }

  @override
  Widget build(BuildContext context) {
    final items = List<Map<String, dynamic>>.from(receipt['items'] ?? []);
    return Scaffold(
      appBar: AppBar(title: Text(tr('receipt'))),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        if (justSold)
          Container(
            padding: const EdgeInsets.all(16),
            margin: const EdgeInsets.only(bottom: 12),
            decoration: BoxDecoration(color: OppahTheme.greenSoft, borderRadius: BorderRadius.circular(16)),
            child: Row(children: [
              const Icon(Icons.check_circle, color: OppahTheme.green, size: 36),
              const SizedBox(width: 12),
              Expanded(child: Text(tr('sale_done'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: OppahTheme.green))),
            ]),
          ),
        if (justSold && receipt['change'] != null && (receipt['change'] as num) > 0)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(children: [
                Text(tr('change'), style: const TextStyle(fontSize: 16, color: OppahTheme.muted)),
                Text('${tr('tsh')} ${money(receipt['change'])}', style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w900, color: OppahTheme.green)),
              ]),
            ),
          ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('${receipt['receipt']}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              Text('${receipt['date']}  ·  ${tr('by')} ${receipt['by'] ?? ''}', style: const TextStyle(color: OppahTheme.muted)),
              const Divider(height: 24),
              for (final i in items)
                Line('${i['name']}', money(i['total']), hint: '${qtyText(i['qty'] as num)} × ${money(i['price'])}'),
              const Divider(height: 24),
              Line(tr('total'), '${tr('tsh')} ${money(receipt['total'])}', bold: true),
              if (receipt['received'] != null) ...[
                Line(tr('received'), money(receipt['received'])),
                Line(tr('change'), money(receipt['change'])),
              ],
            ]),
          ),
        ),
        const SizedBox(height: 16),
        BigButton(tr('share_whatsapp'), icon: Icons.share, onPressed: () => shareOnWhatsApp(context, _text())),
        const SizedBox(height: 10),
        if (justSold)
          OutlinedButton.icon(
            onPressed: () => Navigator.of(context).pop(),
            icon: const Icon(Icons.add_shopping_cart),
            label: Text(tr('new_sale')),
            style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54)),
          ),
      ]),
    );
  }
}

/// Today's cash sales (own sales for cashiers), each opening its receipt.
class CashSalesTodayScreen extends StatefulWidget {
  const CashSalesTodayScreen({super.key});

  @override
  State<CashSalesTodayScreen> createState() => _CashSalesTodayScreenState();
}

class _CashSalesTodayScreenState extends State<CashSalesTodayScreen> {
  Map<String, dynamic>? _data;
  String? _error;
  bool _loading = true;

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
      final res = await Session.api.get('$shopApi/cash-sales/today');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _open(int id) async {
    try {
      final res = await Session.api.get('$shopApi/cash-sales/$id');
      if (!mounted) return;
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => CashReceiptScreen(receipt: Map<String, dynamic>.from(res['receipt']))));
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final sales = List<Map<String, dynamic>>.from(_data?['sales'] ?? []);
    return Scaffold(
      appBar: AppBar(title: Text(tr('sales_today'))),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: RefreshIndicator(
          onRefresh: _load,
          child: ListView(padding: const EdgeInsets.all(16), children: [
            Card(
              color: OppahTheme.greenSoft,
              child: Padding(padding: const EdgeInsets.all(16), child: Line(tr('total'), '${tr('tsh')} ${money(_data?['total'] ?? 0)}', bold: true)),
            ),
            if (sales.isEmpty) EmptyNote(Icons.receipt_outlined, tr('no_sales_today')),
            for (final s in sales)
              Card(
                child: ListTile(
                  minTileHeight: 64,
                  onTap: () => _open(s['id'] as int),
                  leading: CircleAvatar(backgroundColor: OppahTheme.greenSoft, child: Text('${s['time']}', style: const TextStyle(fontSize: 11, color: OppahTheme.green, fontWeight: FontWeight.w700))),
                  title: Text('${s['receipt']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('${s['items']} ${tr('items_count')} · ${s['by'] ?? ''}'),
                  trailing: Text(money(s['total']), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                ),
              ),
          ]),
        ),
      ),
    );
  }
}
