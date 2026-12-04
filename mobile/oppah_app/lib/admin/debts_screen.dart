import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'admin_shared.dart';

/// Madeni (owner): who owes us what across Mbao (every store) and Hardware,
/// the oldest debt first, and how old the money is.
class DebtsScreen extends StatefulWidget {
  const DebtsScreen({super.key});

  @override
  State<DebtsScreen> createState() => _DebtsScreenState();
}

class _DebtsScreenState extends State<DebtsScreen> {
  String _module = 'all';
  int? _storeId;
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
      final res = await Session.api.get('admin/debts', {
        'module': _module,
        'store': _module == 'hardware' ? null : _storeId,
        'q': _search.text.trim(),
      });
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
      appBar: AppBar(title: Text(tr('tile_debts'))),
      body: Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
          child: Row(children: [
            for (final m in ['all', 'mbao', 'hardware']) ...[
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
          ]),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 4),
          child: Row(children: [
            if (_module != 'hardware') ...[
              StorePickerChip(storeId: _storeId, onChanged: (id) {
                setState(() => _storeId = id);
                _load();
              }),
              const SizedBox(width: 8),
            ],
            Expanded(
              child: TextField(
                controller: _search,
                decoration: InputDecoration(
                  isDense: true,
                  prefixIcon: const Icon(Icons.search),
                  hintText: tr('search_customer'),
                ),
                onChanged: (_) {
                  _debounce?.cancel();
                  _debounce = Timer(const Duration(milliseconds: 400), _load);
                },
              ),
            ),
          ]),
        ),
        Expanded(child: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body())),
      ]),
    );
  }

  Widget _body() {
    final t = Map<String, dynamic>.from(_data!['totals'] ?? {});
    final aging = Map<String, dynamic>.from(_data!['aging'] ?? {});
    final debtors = List<Map<String, dynamic>>.from(_data!['debtors'] ?? []);
    final days = _data!['overdue_days'] ?? 30;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 6, 16, 28), children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: const LinearGradient(colors: [Color(0xFFB3261E), Color(0xFFD9534F)], begin: Alignment.topLeft, end: Alignment.bottomRight),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(tr('total_owed'), style: const TextStyle(color: Colors.white70, fontSize: 15)),
            Text('${tr('tsh')} ${money(t['owing'])}', style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w900)),
            Text('${t['customers'] ?? 0} ${tr('debtors')} · ${t['invoices'] ?? 0} ${tr('invoices').toLowerCase()}',
                style: const TextStyle(color: Colors.white70, fontSize: 14)),
            if ((t['overdue'] as num? ?? 0) > 0)
              Text('${tr('overdue_over').replaceAll('{n}', '$days')}: ${money(t['overdue'])}',
                  style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.w700)),
          ]),
        ),
        if ((t['owing'] as num? ?? 0) > 0) ...[
          const SizedBox(height: 12),
          _agingBar(aging, (t['owing'] as num).toDouble()),
        ],
        const SizedBox(height: 14),
        if (debtors.isEmpty)
          EmptyNote(Icons.check_circle_outline, tr('no_debts'))
        else ...[
          Text(tr('oldest_first'), style: const TextStyle(color: OppahTheme.muted)),
          const SizedBox(height: 4),
          for (final d in debtors) _debtorCard(d, days as int),
        ],
      ]),
    );
  }

  static const _ageColors = {'d30': Color(0xFF2E7D32), 'd60': Color(0xFFF9A825), 'd90': Color(0xFFEF6C00), 'older': Color(0xFFB3261E)};

  Widget _agingBar(Map<String, dynamic> aging, double total) => Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(tr('how_old'), style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 10),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: Row(children: [
                for (final k in _ageColors.keys)
                  if ((aging[k] as num? ?? 0) > 0)
                    Expanded(
                      flex: ((aging[k] as num) / total * 1000).round().clamp(1, 1000),
                      child: Container(height: 14, color: _ageColors[k]),
                    ),
              ]),
            ),
            const SizedBox(height: 10),
            Wrap(spacing: 14, runSpacing: 6, children: [
              for (final k in _ageColors.keys)
                Row(mainAxisSize: MainAxisSize.min, children: [
                  Container(width: 10, height: 10, decoration: BoxDecoration(color: _ageColors[k], shape: BoxShape.circle)),
                  const SizedBox(width: 5),
                  Text('${tr('age_$k')}: ${money(aging[k])}', style: const TextStyle(fontSize: 13)),
                ]),
            ]),
          ]),
        ),
      );

  Widget _debtorCard(Map<String, dynamic> d, int overdueDays) {
    final age = d['oldest_days'] as int? ?? 0;
    final late = age > overdueDays;
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: () async {
          await Navigator.of(context).push(MaterialPageRoute(builder: (_) => DebtorScreen(module: '${d['module']}', customerId: d['id'] as int)));
          _load();
        },
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 8, 12),
          child: Row(children: [
            CircleAvatar(radius: 20, backgroundColor: OppahTheme.greenSoft, child: Icon(moduleIcons[d['module']], color: OppahTheme.green, size: 20)),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('${d['name']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                Text('${moduleName('${d['module']}')} · ${d['invoices']} ${tr('invoices').toLowerCase()}${d['phone'] != null ? ' · ${d['phone']}' : ''}',
                    style: const TextStyle(color: OppahTheme.muted, fontSize: 13)),
              ]),
            ),
            Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
              Text(money(d['owing']), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w900, color: OppahTheme.red)),
              Text('$age ${tr('days_old')}', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: late ? OppahTheme.red : OppahTheme.muted)),
            ]),
            const Icon(Icons.chevron_right, color: OppahTheme.muted),
          ]),
        ),
      ),
    );
  }
}

/// One customer who owes: their unpaid invoices, call, and a WhatsApp
/// statement (Mbao includes the signed statement PDF link).
class DebtorScreen extends StatefulWidget {
  final String module;
  final int customerId;

  const DebtorScreen({super.key, required this.module, required this.customerId});

  @override
  State<DebtorScreen> createState() => _DebtorScreenState();
}

class _DebtorScreenState extends State<DebtorScreen> {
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
      final res = await Session.api.get('admin/debts/${widget.module}/${widget.customerId}');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Map<String, dynamic> get _customer => Map<String, dynamic>.from(_data?['customer'] ?? {});

  String _statementText() {
    final t = Map<String, dynamic>.from(_data!['totals'] ?? {});
    final invoices = List<Map<String, dynamic>>.from(_data!['invoices'] ?? []);
    final b = StringBuffer()
      ..writeln('${tr('statement_greeting')} ${_customer['name']},')
      ..writeln('${tr('statement_intro')} Oppah (${moduleName(widget.module)}):')
      ..writeln();
    for (final i in invoices) {
      b.writeln('• ${i['number']} (${i['date']}): ${tr('left_part')} ${tr('tsh')} ${money(i['remained'])}');
    }
    b
      ..writeln()
      ..writeln('*${tr('statement_total')}: ${tr('tsh')} ${money(t['owing'])}*');
    if (_data!['statement_url'] != null) {
      b
        ..writeln()
        ..writeln('${tr('statement_link')}: ${_data!['statement_url']}');
    }
    b
      ..writeln()
      ..write(tr('statement_thanks'));
    return b.toString();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(_data == null ? tr('tile_debts') : '${_customer['name']}')),
      body: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body()),
    );
  }

  Widget _body() {
    final t = Map<String, dynamic>.from(_data!['totals'] ?? {});
    final invoices = List<Map<String, dynamic>>.from(_data!['invoices'] ?? []);
    final phone = _customer['phone'] as String?;
    final statementUrl = _data!['statement_url'] as String?;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 10, 16, 28), children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(moduleName(widget.module), style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
              Text('${tr('owes')}: ${tr('tsh')} ${money(t['owing'])}', style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w900, color: OppahTheme.red)),
              const SizedBox(height: 4),
              Text('${t['invoices']} ${tr('invoices').toLowerCase()} · ${t['oldest_days'] ?? 0} ${tr('days_old')}',
                  style: const TextStyle(color: OppahTheme.muted)),
              const SizedBox(height: 4),
              Text(phone ?? tr('no_phone'), style: TextStyle(fontWeight: FontWeight.w600, color: phone == null ? OppahTheme.muted : OppahTheme.ink)),
            ]),
          ),
        ),
        const SizedBox(height: 10),
        BigButton(tr('send_statement'), icon: Icons.share,
            onPressed: invoices.isEmpty ? null : () => shareOnWhatsApp(context, _statementText(), phone: _customer['whatsapp'] as String?)),
        const SizedBox(height: 8),
        Row(children: [
          if (phone != null)
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () => launchUrl(Uri.parse('tel:$phone')),
                icon: const Icon(Icons.call),
                label: Text(tr('call')),
                style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(48)),
              ),
            ),
          if (phone != null && statementUrl != null) const SizedBox(width: 8),
          if (statementUrl != null)
            Expanded(
              child: OutlinedButton.icon(
                onPressed: () => launchUrl(Uri.parse(statementUrl), mode: LaunchMode.externalApplication),
                icon: const Icon(Icons.picture_as_pdf_outlined),
                label: Text(tr('open_statement')),
                style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(48)),
              ),
            ),
        ]),
        const SizedBox(height: 16),
        Text(tr('unpaid_invoices'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
        const SizedBox(height: 4),
        if (invoices.isEmpty) EmptyNote(Icons.check_circle_outline, tr('no_debts')),
        for (final i in invoices)
          Card(
            child: ListTile(
              onTap: i['pdf_url'] == null ? null : () => launchUrl(Uri.parse('${i['pdf_url']}'), mode: LaunchMode.externalApplication),
              title: Text('${i['number']} · ${i['date']}', style: const TextStyle(fontWeight: FontWeight.w700)),
              subtitle: Text([
                if (i['store'] != null) '${i['store']}',
                '${i['age_days']} ${tr('days_old')}',
                '${tr('paid_part')} ${money(i['paid'])} / ${money(i['total'])}',
              ].join(' · ')),
              trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                Text(tr('left_part'), style: const TextStyle(fontSize: 11.5, color: OppahTheme.muted)),
                Text(money(i['remained']), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: OppahTheme.red)),
              ]),
            ),
          ),
      ]),
    );
  }
}
