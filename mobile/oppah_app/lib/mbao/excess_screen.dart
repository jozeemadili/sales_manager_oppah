import 'package:flutter/material.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/avatar.dart';
import '../widgets/common.dart';
import 'invoice_screens.dart';
import 'shared.dart';

const excessColor = Color(0xFFB85C12);
const excessSoft = Color(0xFFFFF4E5);

/// Excess (Mbao): goods paid for but not yet collected. Cashiers see their
/// store and today's movements; admins see every store.
class ExcessScreen extends StatefulWidget {
  final bool admin;

  const ExcessScreen({super.key, this.admin = false});

  @override
  State<ExcessScreen> createState() => _ExcessScreenState();
}

class _ExcessScreenState extends State<ExcessScreen> {
  Map<String, dynamic>? _data;
  bool _loading = true;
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
      final res = await Session.api.get(widget.admin ? 'admin/excess' : 'mbao/excess');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('tile_excess'))),
      body: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body()),
    );
  }

  Widget _body() {
    final rows = List<Map<String, dynamic>>.from(_data!['rows'] ?? []);
    final held = List<Map<String, dynamic>>.from(_data!['held'] ?? []);
    final released = List<Map<String, dynamic>>.from(_data!['released'] ?? []);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 16, 16, 32), children: [
        ExcessTotals(_data!),
        const SizedBox(height: 12),
        if (rows.isEmpty)
          EmptyNote(Icons.inventory_2_outlined, tr('excess_none'), hint: tr('excess_hint'))
        else
          Card(
            clipBehavior: Clip.antiAlias,
            child: Column(children: [
              for (var i = 0; i < rows.length; i++) ...[
                if (i > 0) const Divider(height: 1, indent: 70),
                _row(rows[i]),
              ],
            ]),
          ),
        if (held.isNotEmpty || released.isNotEmpty) ...[
          const SizedBox(height: 18),
          Text(tr('excess_today'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          ExcessMoves(held: held, released: released, heldValue: _data!['held_value'], releasedValue: _data!['released_value']),
        ],
      ]),
    );
  }

  Widget _row(Map<String, dynamic> r) {
    final customer = '${r['customer'] ?? '-'}';
    final lines = List<Map<String, dynamic>>.from(r['lines'] ?? []);
    final age = r['age_days'] ?? 0;
    return InkWell(
      // Admins see every store; the invoice opens only in its own store.
      onTap: widget.admin
          ? null
          : () async {
              await Navigator.of(context).push(MaterialPageRoute(builder: (_) => InvoiceScreen(invoiceId: r['id'] as int)));
              if (mounted) _load();
            },
      child: Padding(
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          InitialsAvatar(customer, size: 42, round: true),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Expanded(child: Text(customer, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700))),
                Text(money(r['money']), style: OppahTheme.outfit(size: 15.5, color: excessColor)),
              ]),
              Text(
                  '${r['number']} · ${r['date'] ?? ''}${age > 0 ? ' · $age ${tr('days_old')}' : ''}${widget.admin && r['store'] != null ? ' · ${r['store']}' : ''}',
                  style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
              const SizedBox(height: 4),
              Text(lines.map((l) => '${l['name']} × ${qtyText(l['qty'] as num)}').join(', '), style: const TextStyle(fontSize: 13.5)),
              if ((r['remained'] as num? ?? 0) > 0)
                Text('${tr('remaining')} ${money(r['remained'])}', style: const TextStyle(color: OppahTheme.red, fontSize: 12.5)),
            ]),
          ),
        ]),
      ),
    );
  }
}

/// Money held and goods value, from an ExcessGoods::outstanding() answer.
class ExcessTotals extends StatelessWidget {
  final Map<String, dynamic> data;

  const ExcessTotals(this.data, {super.key});

  @override
  Widget build(BuildContext context) => Card(
        color: excessSoft,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: Column(children: [
            Line(tr('excess_money'), '${tr('tsh')} ${money(data['money'] ?? 0)}', bold: true, color: excessColor, hint: tr('excess_money_hint')),
            Line(tr('excess_goods_value'), money(data['goods_value'] ?? 0), hint: '${data['count'] ?? 0} ${tr('excess_invoices')}'),
          ]),
        ),
      );
}

/// Goods left behind and collected today.
class ExcessMoves extends StatelessWidget {
  final List<Map<String, dynamic>> held;
  final List<Map<String, dynamic>> released;
  final dynamic heldValue;
  final dynamic releasedValue;

  const ExcessMoves({super.key, required this.held, required this.released, this.heldValue, this.releasedValue});

  @override
  Widget build(BuildContext context) => Card(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: Column(children: [
            if (held.isNotEmpty) ...[
              Line(tr('excess_held_today'), money(heldValue ?? 0), bold: true, color: excessColor),
              for (final m in held) _move(m),
            ],
            if (held.isNotEmpty && released.isNotEmpty) const Divider(),
            if (released.isNotEmpty) ...[
              Line(tr('excess_released_today'), money(releasedValue ?? 0), bold: true, color: OppahTheme.green),
              for (final m in released) _move(m),
            ],
          ]),
        ),
      );

  Widget _move(Map<String, dynamic> m) => Padding(
        padding: const EdgeInsets.only(left: 12),
        child: Line('${m['name']} × ${qtyText(m['qty'] as num)}', money(m['value']), hint: '${m['time']} · ${m['customer'] ?? ''} · ${m['by'] ?? ''}'),
      );
}
