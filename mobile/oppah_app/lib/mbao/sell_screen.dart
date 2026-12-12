import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/avatar.dart';
import '../widgets/common.dart';
import '../widgets/skeleton.dart';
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
  List<Map<String, dynamic>> _quick = []; // in-stock products for one-tap adding
  bool _quickLoading = true;

  double get _total => _cart.fold(0, (sum, l) => sum + l.total);
  double get _got => parseMoney(_received.text);

  @override
  void initState() {
    super.initState();
    _loadQuick();
  }

  @override
  void dispose() {
    _received.dispose();
    super.dispose();
  }

  Future<void> _loadQuick() async {
    try {
      final res = await Session.api.get('$shopApi/products', {'q': ''});
      final all = List<Map<String, dynamic>>.from(res['products'] ?? []);
      if (mounted) setState(() => _quick = all.where((p) => (p['stock'] as num) > 0).take(12).toList());
    } on ApiException catch (_) {
      // Quick add is a shortcut; the search button still works.
    } finally {
      if (mounted) setState(() => _quickLoading = false);
    }
  }

  Future<void> _add() async {
    final p = await ProductPicker.open(context);
    if (p == null) return;
    _addProduct(p);
  }

  void _addProduct(Map<String, dynamic> p) {
    HapticFeedback.selectionClick();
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
      HapticFeedback.mediumImpact();
      _loadQuick(); // stock went down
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
            if (_cart.isEmpty) ...[
              _searchButton(locked),
              const SizedBox(height: 18),
              if (_quickLoading)
                _quickSkeleton()
              else if (_quick.isEmpty)
                EmptyNote(Icons.shopping_basket_outlined, tr('cart_empty'), hint: tr('cart_empty_hint'))
              else ...[
                Text(tr('qa_title'), style: OppahTheme.outfit(size: 17, weight: FontWeight.w600)),
                const SizedBox(height: 2),
                Text(tr('qa_hint'), style: const TextStyle(color: OppahTheme.muted, fontSize: 13.5)),
                const SizedBox(height: 12),
                _quickGrid(locked),
              ],
            ] else ...[
              Card(
                clipBehavior: Clip.antiAlias,
                child: Column(children: [
                  for (var i = 0; i < _cart.length; i++) ...[
                    if (i > 0) const Divider(height: 1),
                    CartLineCard(
                      line: _cart[i],
                      flat: true,
                      onChanged: _changed,
                      onRemove: () {
                        HapticFeedback.lightImpact();
                        setState(() {
                          _cart.removeAt(i);
                          _uuid = Api.newUuid();
                        });
                      },
                    ),
                  ],
                ]),
              ),
              const SizedBox(height: 12),
              if (_quick.isNotEmpty) ...[_quickStrip(locked), const SizedBox(height: 10)],
              _searchButton(locked),
            ],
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

  Widget _searchButton(bool locked) => OutlinedButton.icon(
        onPressed: locked ? null : _add,
        icon: const Icon(Icons.search),
        label: Text(tr('add_item')),
        style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(52), foregroundColor: OppahTheme.ink),
      );

  Widget _quickGrid(bool locked) => GridView.count(
        crossAxisCount: 3,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        mainAxisSpacing: 10,
        crossAxisSpacing: 10,
        childAspectRatio: .9,
        children: [for (final p in _quick) _QuickTile(product: p, onTap: locked ? null : () => _addProduct(p))],
      );

  Widget _quickSkeleton() => GridView.count(
        crossAxisCount: 3,
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        mainAxisSpacing: 10,
        crossAxisSpacing: 10,
        childAspectRatio: .9,
        children: [
          for (var i = 0; i < 6; i++)
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: OppahTheme.line)),
              child: const Shimmer(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  SkeletonBox(width: 40, height: 40, radius: 11),
                  Spacer(),
                  SkeletonBox(width: 70, height: 12),
                  SizedBox(height: 6),
                  SkeletonBox(width: 50, height: 11),
                ]),
              ),
            ),
        ],
      );

  /// While selling: one-tap chips above the search button.
  Widget _quickStrip(bool locked) => SizedBox(
        height: 44,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: _quick.length,
          separatorBuilder: (_, _) => const SizedBox(width: 8),
          itemBuilder: (context, i) {
            final p = _quick[i];
            return ActionChip(
              avatar: InitialsAvatar('${p['name']}', size: 24),
              label: Text('${p['name']}'),
              onPressed: locked ? null : () => _addProduct(p),
            );
          },
        ),
      );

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
/// One product in the quick-add grid: letters, name, price and stock left
/// (red edge when only a few are left).
class _QuickTile extends StatelessWidget {
  final Map<String, dynamic> product;
  final VoidCallback? onTap;

  const _QuickTile({required this.product, this.onTap});

  @override
  Widget build(BuildContext context) {
    final stock = (product['stock'] as num).toDouble();
    final low = stock <= 5;
    return Material(
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: low ? OppahTheme.red.withValues(alpha: .45) : OppahTheme.line),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            InitialsAvatar('${product['name']}', size: 40),
            const Spacer(),
            Text('${product['name']}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700, height: 1.15)),
            const SizedBox(height: 2),
            Text(money(product['price']), style: OppahTheme.outfit(size: 14, weight: FontWeight.w600, color: OppahTheme.green)),
            Text('${qtyText(stock)} ${tr('qa_left')}',
                style: TextStyle(fontSize: 12, color: low ? OppahTheme.red : OppahTheme.muted, fontWeight: low ? FontWeight.w700 : FontWeight.w500)),
          ]),
        ),
      ),
    );
  }
}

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
