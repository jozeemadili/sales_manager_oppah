import 'dart:async';

import 'package:flutter/material.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'shared.dart';

/// Customers of this store. With [picking] a tap returns the customer
/// (new invoice); otherwise a tap opens what they owe (invoices list).
class CustomersScreen extends StatefulWidget {
  final bool picking;
  final void Function(BuildContext context, Map<String, dynamic> customer)? onOpen;

  const CustomersScreen({super.key, this.picking = false, this.onOpen});

  static Future<Map<String, dynamic>?> pick(BuildContext context) =>
      Navigator.of(context).push<Map<String, dynamic>>(MaterialPageRoute(builder: (_) => const CustomersScreen(picking: true)));

  @override
  State<CustomersScreen> createState() => _CustomersScreenState();
}

class _CustomersScreenState extends State<CustomersScreen> {
  final _search = TextEditingController();
  Timer? _debounce;
  List<Map<String, dynamic>> _customers = [];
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

  // Each search gets a number; an older answer that arrives late (slow
  // network, typing fast) is ignored so the list matches what is typed.
  int _request = 0;

  Future<void> _load() async {
    final mine = ++_request;
    setState(() {
      _loading = _customers.isEmpty;
      _error = null;
    });
    try {
      final res = await Session.api.get('$shopApi/customers', {'q': _search.text.trim()});
      if (mounted && mine == _request) setState(() => _customers = List<Map<String, dynamic>>.from(res['customers'] ?? []));
    } on ApiException catch (e) {
      if (mounted && mine == _request) setState(() => _error = e.message);
    } finally {
      if (mounted && mine == _request) setState(() => _loading = false);
    }
  }

  Future<void> _addNew() async {
    final created = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (_) => NewCustomerSheet(name: _search.text.trim()),
    );
    if (created == null || !mounted) return;
    if (widget.picking) {
      Navigator.pop(context, created);
    } else {
      _search.clear();
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.picking ? tr('pick_customer') : tr('customers'))),
      floatingActionButton: dayLocked
          ? null
          : FloatingActionButton.extended(onPressed: _addNew, icon: const Icon(Icons.person_add_alt_1), label: Text(tr('new_customer'))),
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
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
        Expanded(
          child: Loader(
            loading: _loading,
            error: _error,
            onRetry: _load,
            child: RefreshIndicator(
              onRefresh: _load,
              child: _customers.isEmpty
                  ? ListView(children: [EmptyNote(Icons.person_search, tr('nothing_found'))])
                  : ListView.separated(
                      padding: const EdgeInsets.only(bottom: 96),
                      itemCount: _customers.length,
                      separatorBuilder: (_, _) => const Divider(height: 1, indent: 16, endIndent: 16),
                      itemBuilder: (context, i) => _tile(_customers[i]),
                    ),
            ),
          ),
        ),
      ]),
    );
  }

  Widget _tile(Map<String, dynamic> c) {
    final owing = (c['owing'] as num? ?? 0).toDouble();
    return ListTile(
      minTileHeight: 64,
      onTap: () => widget.picking ? Navigator.pop(context, c) : widget.onOpen?.call(context, c),
      leading: CircleAvatar(
        backgroundColor: OppahTheme.greenSoft,
        child: Text('${c['name']}'.isEmpty ? '?' : '${c['name']}'[0].toUpperCase(), style: const TextStyle(color: OppahTheme.green, fontWeight: FontWeight.w800)),
      ),
      title: Text('${c['name']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w700)),
      subtitle: c['phone'] == null ? null : Text('${c['phone']}'),
      trailing: Row(mainAxisSize: MainAxisSize.min, children: [
        if (owing > 0)
          Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
            Text(tr('owes'), style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
            Text(money(owing), style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: OppahTheme.red)),
          ]),
        // Browsing (not picking): a tap opens their invoices.
        if (!widget.picking) const Padding(padding: EdgeInsets.only(left: 6), child: Icon(Icons.chevron_right, color: OppahTheme.muted)),
      ]),
    );
  }
}

/// Bottom sheet to register a customer; returns the saved customer.
class NewCustomerSheet extends StatefulWidget {
  final String name;

  const NewCustomerSheet({super.key, this.name = ''});

  @override
  State<NewCustomerSheet> createState() => _NewCustomerSheetState();
}

class _NewCustomerSheetState extends State<NewCustomerSheet> {
  late final _name = TextEditingController(text: widget.name);
  final _phone = TextEditingController();
  final _tin = TextEditingController();
  final _address = TextEditingController();
  bool _busy = false;
  String? _error;

  Future<void> _save() async {
    if (_name.text.trim().isEmpty) {
      setState(() => _error = tr('need_name'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final res = await Session.api.post('$shopApi/customers', {
        'name': _name.text.trim(),
        'phone': _phone.text.trim(),
        'tin': _tin.text.trim(),
        'physical_addres': _address.text.trim(),
      });
      if (mounted) Navigator.pop(context, Map<String, dynamic>.from(res['customer']));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(20, 20, 20, 20 + MediaQuery.of(context).viewInsets.bottom),
      child: SingleChildScrollView(
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text(tr('new_customer'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          const SizedBox(height: 16),
          TextField(controller: _name, autofocus: widget.name.isEmpty, textCapitalization: TextCapitalization.words, decoration: InputDecoration(labelText: tr('customer_name'))),
          const SizedBox(height: 12),
          TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: tr('phone'), hintText: '0712 345 678')),
          const SizedBox(height: 12),
          TextField(controller: _tin, decoration: InputDecoration(labelText: tr('tin_optional'))),
          const SizedBox(height: 12),
          TextField(controller: _address, decoration: InputDecoration(labelText: tr('address_optional'))),
          if (_error != null) ...[const SizedBox(height: 12), Text(_error!, style: const TextStyle(color: OppahTheme.red, fontWeight: FontWeight.w600))],
          const SizedBox(height: 18),
          BigButton(tr('save'), icon: Icons.check, busy: _busy, onPressed: _save),
        ]),
      ),
    );
  }
}
