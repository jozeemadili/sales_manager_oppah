import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'customers_screen.dart';
import 'shared.dart';

Color statusColor(String status) => switch (status) {
      'Paid' => OppahTheme.green,
      'Partial_Paid' => OppahTheme.blue,
      'Pending' => OppahTheme.yellowInk,
      'Expired' => OppahTheme.muted,
      _ => OppahTheme.ink,
    };

class StatusPill extends StatelessWidget {
  final String status;

  const StatusPill(this.status, {super.key});

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
        decoration: BoxDecoration(color: statusColor(status).withValues(alpha: 0.12), borderRadius: BorderRadius.circular(20)),
        child: Text(tr('status_$status'), style: TextStyle(color: statusColor(status), fontWeight: FontWeight.w700, fontSize: 12.5)),
      );
}

/// Ankara mpya: customer + items at the normal prices, optionally confirmed
/// (goods leave now, stock taken out) and part-paid in the same step.
class NewInvoiceScreen extends StatefulWidget {
  const NewInvoiceScreen({super.key});

  @override
  State<NewInvoiceScreen> createState() => _NewInvoiceScreenState();
}

class _NewInvoiceScreenState extends State<NewInvoiceScreen> {
  Map<String, dynamic>? _customer;
  final List<CartLine> _cart = [];
  final _paid = TextEditingController();
  bool _confirm = true;
  bool _busy = false;
  String _uuid = Api.newUuid();

  double get _total => _cart.fold(0, (s, l) => s + l.total);

  @override
  void dispose() {
    _paid.dispose();
    super.dispose();
  }

  Future<void> _pickCustomer() async {
    final c = await CustomersScreen.pick(context);
    if (c != null) setState(() { _customer = c; _uuid = Api.newUuid(); });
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

  Future<void> _create() async {
    final paid = parseMoney(_paid.text);
    if (paid > _total) {
      toast(context, pickLanguage('Payment is more than the invoice total. / Malipo yamezidi jumla ya ankara.'), error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      final res = await Session.api.post('$shopApi/invoices', {
        'uuid': _uuid,
        'customer_id': _customer!['id'],
        'confirm': _confirm,
        'paid_now': _confirm ? paid : 0,
        'items': [for (final l in _cart) {'product_id': l.id, 'qty': l.qty}],
      });
      if (!mounted) return;
      toast(context, tr('invoice_created'));
      Navigator.of(context).pushReplacement(MaterialPageRoute(
          builder: (_) => InvoiceScreen(invoiceId: res['invoice']['id'] as int, initial: Map<String, dynamic>.from(res['invoice']))));
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locked = dayLocked;
    final over = _cart.any((l) => l.qty > l.stock);
    return Scaffold(
      appBar: AppBar(title: Text(tr('invoice_title'))),
      body: Column(children: [
        Expanded(
          child: ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 16), children: [
            if (locked) ...[NoteBar(tr('day_closed_note'), icon: Icons.lock_clock), const SizedBox(height: 12)],
            Card(
              child: ListTile(
                minTileHeight: 68,
                onTap: locked ? null : _pickCustomer,
                leading: const Icon(Icons.person_outline, color: OppahTheme.blue, size: 30),
                title: Text(_customer == null ? tr('pick_customer') : '${_customer!['name']}',
                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: _customer == null ? OppahTheme.blue : OppahTheme.ink)),
                subtitle: _customer == null
                    ? null
                    : Text([
                        if (_customer!['phone'] != null) '${_customer!['phone']}',
                        if ((_customer!['owing'] as num? ?? 0) > 0) '${tr('owes')} ${money(_customer!['owing'])}',
                      ].join(' · ')),
                trailing: const Icon(Icons.chevron_right),
              ),
            ),
            const SizedBox(height: 8),
            for (final line in _cart)
              CartLineCard(
                line: line,
                priceEditable: false,
                onChanged: () => setState(() => _uuid = Api.newUuid()),
                onRemove: () => setState(() { _cart.remove(line); _uuid = Api.newUuid(); }),
              ),
            OutlinedButton.icon(
              onPressed: locked ? null : _add,
              icon: const Icon(Icons.add),
              label: Text(tr('add_item')),
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54)),
            ),
            if (_cart.isNotEmpty) ...[
              const SizedBox(height: 16),
              Card(
                child: SwitchListTile(
                  value: _confirm,
                  onChanged: (v) => setState(() { _confirm = v; _uuid = Api.newUuid(); }),
                  title: Text(tr('confirm_now'), style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text(tr('confirm_now_hint')),
                ),
              ),
              if (_confirm) ...[
                const SizedBox(height: 12),
                MoneyField(controller: _paid, label: tr('paid_now'), onChanged: (_) => setState(() => _uuid = Api.newUuid())),
              ],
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
                if (_confirm && parseMoney(_paid.text) > 0)
                  Line(tr('remaining'), money(_total - parseMoney(_paid.text)), color: OppahTheme.red),
                const SizedBox(height: 8),
                BigButton(tr('create_invoice'), icon: Icons.receipt_long, busy: _busy,
                    onPressed: locked || _customer == null || (over && _confirm) ? null : _create),
              ]),
            ),
          ),
      ]),
    );
  }
}

/// Invoices list: debts by default (Pokea malipo), today, not confirmed, all.
class InvoicesScreen extends StatefulWidget {
  final int? customerId;
  final String? customerName;
  final String? customerPhone;
  final double? customerOwing;

  const InvoicesScreen({super.key, this.customerId, this.customerName, this.customerPhone, this.customerOwing});

  @override
  State<InvoicesScreen> createState() => _InvoicesScreenState();
}

class _InvoicesScreenState extends State<InvoicesScreen> {
  // One customer: start with all their invoices (paid ones too).
  late String _filter = widget.customerId != null ? 'all' : 'unpaid';
  final _search = TextEditingController();
  Timer? _debounce;
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _data == null;
      _error = null;
    });
    try {
      final res = await Session.api.get('$shopApi/invoices', {'filter': _filter, 'q': _search.text.trim(), 'customer_id': widget.customerId});
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _open(Map<String, dynamic> inv) async {
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => InvoiceScreen(invoiceId: inv['id'] as int)));
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final invoices = List<Map<String, dynamic>>.from(_data?['invoices'] ?? []);
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.customerName ?? tr('payment_title')),
        actions: [
          if (widget.customerId == null)
            IconButton(
              tooltip: tr('customers'),
              icon: const Icon(Icons.people_outline),
              onPressed: () => Navigator.of(context).push(MaterialPageRoute(
                builder: (_) => CustomersScreen(
                  onOpen: openCustomerInvoices,
                ),
              )),
            ),
        ],
      ),
      body: Column(children: [
        if (widget.customerId == null)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
            child: TextField(
              controller: _search,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(hintText: tr('search_customer'), prefixIcon: const Icon(Icons.search)),
              onChanged: (_) {
                _debounce?.cancel();
                _debounce = Timer(const Duration(milliseconds: 350), _load);
              },
            ),
          ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
          child: Row(children: [
            for (final f in ['unpaid', 'today', 'pending', 'all'])
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(
                  label: Text(tr('filter_$f')),
                  selected: _filter == f,
                  onSelected: (_) {
                    setState(() => _filter = f);
                    _load();
                  },
                ),
              ),
          ]),
        ),
        Expanded(
          child: Loader(
            loading: _loading,
            error: _error,
            onRetry: _load,
            child: RefreshIndicator(
              onRefresh: _load,
              child: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
                if (widget.customerId != null) _customerCard(),
                if (_filter == 'unpaid' && widget.customerId == null)
                  Card(
                    color: const Color(0xFFFBEAEA),
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Line(tr('total_owed'), '${tr('tsh')} ${money(_data?['total_remained'] ?? 0)}', bold: true, color: OppahTheme.red),
                    ),
                  ),
                if (invoices.isEmpty) EmptyNote(Icons.receipt_long_outlined, tr('no_invoices')),
                for (final inv in invoices) _card(inv),
              ]),
            ),
          ),
        ),
      ]),
    );
  }

  // Who this list is for and what they owe (from the customers list).
  Widget _customerCard() {
    final owing = widget.customerOwing ?? 0;
    final name = widget.customerName ?? '';
    return Card(
      color: owing > 0 ? const Color(0xFFFBEAEA) : OppahTheme.greenSoft,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(children: [
          CircleAvatar(
            radius: 24,
            backgroundColor: Colors.white,
            child: Text(name.isEmpty ? '?' : name[0].toUpperCase(),
                style: const TextStyle(fontSize: 20, color: OppahTheme.green, fontWeight: FontWeight.w800)),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(name, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
              if ((widget.customerPhone ?? '').isNotEmpty) Text('${widget.customerPhone}', style: const TextStyle(color: OppahTheme.muted)),
            ]),
          ),
          Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Text(owing > 0 ? tr('owes') : tr('cust_no_debt'), style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
            if (owing > 0)
              Text('${tr('tsh')} ${money(owing)}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: OppahTheme.red)),
          ]),
        ]),
      ),
    );
  }

  Widget _card(Map<String, dynamic> inv) {
    final remained = (inv['remained'] as num).toDouble();
    return Card(
      child: InkWell(
        onTap: () => _open(inv),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Expanded(child: Text('${inv['customer'] ?? '-'}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w700))),
              StatusPill('${inv['status']}'),
            ]),
            const SizedBox(height: 4),
            Text('${inv['number']} · ${inv['date'] ?? ''}${(inv['age_days'] ?? 0) > 0 ? ' · ${inv['age_days']} ${tr('days_old')}' : ''}',
                style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
            const SizedBox(height: 8),
            Row(children: [
              Expanded(child: Text('${tr('total')} ${money(inv['total'])}', style: const TextStyle(color: OppahTheme.muted))),
              if (remained > 0)
                Text('${tr('remaining')} ${money(remained)}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: OppahTheme.red))
              else
                Text(tr('paid'), style: const TextStyle(fontWeight: FontWeight.w800, color: OppahTheme.green)),
            ]),
          ]),
        ),
      ),
    );
  }
}

/// From a customers list: open that customer's invoices.
void openCustomerInvoices(BuildContext context, Map<String, dynamic> c) {
  Navigator.of(context).push(MaterialPageRoute(
    builder: (_) => InvoicesScreen(
      customerId: c['id'] as int,
      customerName: '${c['name']}',
      customerPhone: c['phone'] == null ? null : '${c['phone']}',
      customerOwing: (c['owing'] as num? ?? 0).toDouble(),
    ),
  ));
}

/// One invoice: items, payments, and the actions Confirm / Take payment /
/// send to the customer on WhatsApp (with the same link as its QR code).
class InvoiceScreen extends StatefulWidget {
  final int invoiceId;
  final Map<String, dynamic>? initial;

  const InvoiceScreen({super.key, required this.invoiceId, this.initial});

  @override
  State<InvoiceScreen> createState() => _InvoiceScreenState();
}

class _InvoiceScreenState extends State<InvoiceScreen> {
  late Map<String, dynamic>? _inv = widget.initial;
  bool _loading = false;
  bool _busy = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    if (_inv == null) _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _inv == null;
      _error = null;
    });
    try {
      final res = await Session.api.get('$shopApi/invoices/${widget.invoiceId}');
      if (mounted) setState(() => _inv = Map<String, dynamic>.from(res['invoice']));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _confirm() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('confirm_invoice')),
        content: Text(tr('confirm_invoice_q')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), style: FilledButton.styleFrom(minimumSize: const Size(100, 48)), child: Text(tr('done'))),
        ],
      ),
    );
    if (yes != true) return;
    await _post('$shopApi/invoices/${widget.invoiceId}/confirm', {});
  }

  Future<void> _pay() async {
    final remained = (_inv!['remained'] as num).toDouble();
    final c = TextEditingController();
    final uuid = Api.newUuid();
    final amount = await showModalBottomSheet<double>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (context) => Padding(
        padding: EdgeInsets.fromLTRB(20, 20, 20, 20 + MediaQuery.of(context).viewInsets.bottom),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text(tr('take_payment'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          Text('${_inv!['customer']} · ${tr('remaining')} ${money(remained)}', style: const TextStyle(color: OppahTheme.muted)),
          const SizedBox(height: 16),
          MoneyField(controller: c, label: tr('amount_paid_label'), autofocus: true),
          const SizedBox(height: 8),
          Align(
            alignment: Alignment.centerLeft,
            child: ActionChip(label: Text('${tr('pay_all')} ${money(remained)}'), onPressed: () => c.text = money(remained)),
          ),
          const SizedBox(height: 16),
          BigButton(tr('save'), icon: Icons.check, onPressed: () => Navigator.pop(context, parseMoney(c.text))),
        ]),
      ),
    );
    if (amount == null) return;
    if (amount <= 0) {
      if (mounted) toast(context, tr('enter_amount'), error: true);
      return;
    }
    final res = await _post('$shopApi/invoices/${widget.invoiceId}/pay', {'uuid': uuid, 'amount': amount});
    if (res != null && mounted) toast(context, tr('payment_saved'));
  }

  Future<Map<String, dynamic>?> _post(String path, Map<String, dynamic> body) async {
    setState(() => _busy = true);
    try {
      final res = await Session.api.post(path, body);
      if (mounted) setState(() => _inv = Map<String, dynamic>.from(res['invoice']));
      return res;
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
      return null;
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String _shareText() {
    final inv = _inv!;
    final b = StringBuffer()
      ..writeln('*OPPAH* · ${tr('invoice')} ${inv['number']}')
      ..writeln('${tr('customer')}: ${inv['customer']}')
      ..writeln('${inv['date']}')
      ..writeln('');
    for (final i in List<Map<String, dynamic>>.from(inv['items'] ?? [])) {
      b.writeln('${i['name']}  ${qtyText(i['qty'] as num)} × ${money(i['price'])} = ${money(i['total'])}');
    }
    b
      ..writeln('')
      ..writeln('*${tr('total')}: ${tr('tsh')} ${money(inv['total'])}*')
      ..writeln('${tr('paid')}: ${money(inv['paid'])}')
      ..writeln('*${tr('remaining')}: ${tr('tsh')} ${money(inv['remained'])}*');
    if (inv['pdf_url'] != null) {
      b
        ..writeln('')
        ..writeln('PDF: ${inv['pdf_url']}');
    }
    return b.toString();
  }

  @override
  Widget build(BuildContext context) {
    final inv = _inv;
    return Scaffold(
      appBar: AppBar(title: Text(inv == null ? tr('invoice') : '${inv['number']}')),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: inv == null ? const SizedBox() : _body(inv),
      ),
    );
  }

  Widget _body(Map<String, dynamic> inv) {
    final status = '${inv['status']}';
    final remained = (inv['remained'] as num).toDouble();
    final items = List<Map<String, dynamic>>.from(inv['items'] ?? []);
    final payments = List<Map<String, dynamic>>.from(inv['payments'] ?? []);
    final locked = dayLocked;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        if (locked) ...[NoteBar(tr('day_closed_note'), icon: Icons.lock_clock), const SizedBox(height: 12)],
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Expanded(child: Text('${inv['customer']}', style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800))),
                StatusPill(status),
              ]),
              if (inv['customer_phone'] != null) Text('${inv['customer_phone']}', style: const TextStyle(color: OppahTheme.muted)),
              Text('${inv['date']}', style: const TextStyle(color: OppahTheme.muted)),
              const Divider(height: 24),
              Line(tr('total'), money(inv['total'])),
              Line(tr('paid'), money(inv['paid']), color: OppahTheme.green),
              Line(tr('remaining'), '${tr('tsh')} ${money(remained)}', bold: true, color: remained > 0 ? OppahTheme.red : OppahTheme.green),
            ]),
          ),
        ),
        const SizedBox(height: 12),
        if (status == 'Pending')
          BigButton(tr('confirm_invoice'), icon: Icons.local_shipping_outlined, busy: _busy, onPressed: locked ? null : _confirm)
        else if (remained > 0)
          BigButton(tr('take_payment'), icon: Icons.payments_outlined, busy: _busy, onPressed: locked ? null : _pay),
        const SizedBox(height: 10),
        Row(children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: () => shareOnWhatsApp(context, _shareText(), phone: inv['customer_whatsapp'] as String?),
              icon: const Icon(Icons.share),
              label: Text(tr('share_whatsapp')),
              style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(52)),
            ),
          ),
          // Hardware invoices have no public PDF link.
          if (inv['pdf_url'] != null) ...[
            const SizedBox(width: 10),
            OutlinedButton.icon(
              onPressed: () => launchUrl(Uri.parse('${inv['pdf_url']}'), mode: LaunchMode.externalApplication),
              icon: const Icon(Icons.picture_as_pdf_outlined),
              label: const Text('PDF'),
              style: OutlinedButton.styleFrom(minimumSize: const Size(90, 52)),
            ),
          ],
        ]),
        const SizedBox(height: 18),
        Text(tr('items'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: Column(children: [
              for (final i in items) Line('${i['name']}', money(i['total']), hint: '${qtyText(i['qty'] as num)} × ${money(i['price'])}'),
            ]),
          ),
        ),
        if (payments.isNotEmpty) ...[
          const SizedBox(height: 12),
          Text(tr('payments'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          Card(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Column(children: [
                for (final p in payments) Line('${p['date']}', money(p['amount']), hint: '${p['receipt']} · ${p['by'] ?? ''}', color: OppahTheme.green),
              ]),
            ),
          ),
        ],
      ]),
    );
  }
}
