import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'shared.dart';

/// Matumizi: the store's daily expenses for a day (today by default),
/// with a big "Record expense" button. Same rules as the portal: cashiers
/// can go back 7 days and delete only their own entries on the same day.
class ExpensesScreen extends StatefulWidget {
  const ExpensesScreen({super.key});

  @override
  State<ExpensesScreen> createState() => _ExpensesScreenState();
}

class _ExpensesScreenState extends State<ExpensesScreen> {
  DateTime _date = DateTime.now();
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;

  String get _day => DateFormat('yyyy-MM-dd').format(_date);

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
      final res = await Session.api.get('$shopApi/expenses', {'date': _day});
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _setDate(DateTime d) {
    setState(() => _date = d);
    _load();
  }

  Future<void> _pickDate() async {
    final min = DateTime.tryParse('${_data?['min_date'] ?? ''}') ?? DateTime.now().subtract(const Duration(days: 7));
    final d = await showDatePicker(context: context, initialDate: _date, firstDate: min, lastDate: DateTime.now());
    if (d != null) _setDate(d);
  }

  Future<void> _add() async {
    final res = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (_) => _ExpenseSheet(types: List<Map<String, dynamic>>.from(_data?['types'] ?? []), date: _day),
    );
    if (res != null && mounted) {
      setState(() => _data = res);
      toast(context, tr('expense_saved'));
    }
  }

  Future<void> _delete(Map<String, dynamic> e) async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('delete_expense_q')),
        content: Text('${e['type']} · ${tr('tsh')} ${money(e['amount'])}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: OppahTheme.red, minimumSize: const Size(100, 48)),
            child: Text(tr('delete')),
          ),
        ],
      ),
    );
    if (yes != true) return;
    try {
      final res = await Session.api.post('$shopApi/expenses/${e['id']}/delete');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (err) {
      if (mounted) toast(context, err.message, error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final rows = List<Map<String, dynamic>>.from(_data?['expenses'] ?? []);
    final now = DateTime.now();
    final isToday = DateUtils.isSameDay(_date, now);
    final isYesterday = DateUtils.isSameDay(_date, now.subtract(const Duration(days: 1)));
    final locked = dayLocked;

    return Scaffold(
      appBar: AppBar(title: Text(tr('expenses_title'))),
      floatingActionButton: locked || _data == null
          ? null
          : FloatingActionButton.extended(onPressed: _add, icon: const Icon(Icons.add), label: Text(tr('add_expense'))),
      body: Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
          child: Row(children: [
            ChoiceChip(label: Text(tr('today')), selected: isToday, onSelected: (_) => _setDate(now)),
            const SizedBox(width: 8),
            ChoiceChip(label: Text(tr('yesterday')), selected: isYesterday, onSelected: (_) => _setDate(now.subtract(const Duration(days: 1)))),
            const SizedBox(width: 8),
            ChoiceChip(
              avatar: const Icon(Icons.calendar_month, size: 18),
              label: Text(isToday || isYesterday ? tr('pick_date') : DateFormat('dd/MM/yyyy').format(_date)),
              selected: !isToday && !isYesterday,
              onSelected: (_) => _pickDate(),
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
              child: ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 96), children: [
                if (locked) ...[NoteBar(tr('day_closed_note'), icon: Icons.lock_clock), const SizedBox(height: 12)],
                Card(
                  color: const Color(0xFFFDF1E6),
                  child: Padding(padding: const EdgeInsets.all(16), child: Line(tr('total'), '${tr('tsh')} ${money(_data?['total'] ?? 0)}', bold: true, color: const Color(0xFFB85C12))),
                ),
                if (rows.isEmpty) EmptyNote(Icons.account_balance_wallet_outlined, tr('no_expenses')),
                for (final e in rows)
                  Card(
                    child: ListTile(
                      minTileHeight: 64,
                      title: Text('${e['type']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text([if ((e['description'] ?? '').toString().isNotEmpty) e['description'], '${e['time']} · ${e['by'] ?? ''}'].join('\n')),
                      trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                        Text(money(e['amount']), style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
                        if (e['can_change'] == true && !locked)
                          IconButton(onPressed: () => _delete(e), icon: const Icon(Icons.delete_outline, color: OppahTheme.red), tooltip: tr('delete')),
                      ]),
                    ),
                  ),
              ]),
            ),
          ),
        ),
      ]),
    );
  }
}

class _ExpenseSheet extends StatefulWidget {
  final List<Map<String, dynamic>> types;
  final String date;

  const _ExpenseSheet({required this.types, required this.date});

  @override
  State<_ExpenseSheet> createState() => _ExpenseSheetState();
}

class _ExpenseSheetState extends State<_ExpenseSheet> {
  late final List<Map<String, dynamic>> _types = [...widget.types];
  int? _typeId;
  final _amount = TextEditingController();
  final _note = TextEditingController();
  final _uuid = Api.newUuid();
  bool _busy = false;
  String? _error;

  Future<void> _newType() async {
    final c = TextEditingController();
    final name = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('new_type')),
        content: TextField(controller: c, autofocus: true, textCapitalization: TextCapitalization.characters, decoration: InputDecoration(labelText: tr('type_name'))),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(tr('cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, c.text.trim()), style: FilledButton.styleFrom(minimumSize: const Size(100, 48)), child: Text(tr('add'))),
        ],
      ),
    );
    if (name == null || name.isEmpty) return;
    try {
      final res = await Session.api.post('$shopApi/expenses/types', {'name': name});
      final t = Map<String, dynamic>.from(res['type']);
      setState(() {
        if (!_types.any((x) => x['id'] == t['id'])) _types.add(t);
        _typeId = t['id'] as int;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _save() async {
    if (_typeId == null) return setState(() => _error = tr('need_type'));
    if (parseMoney(_amount.text) <= 0) return setState(() => _error = tr('enter_amount'));
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final res = await Session.api.post('$shopApi/expenses', {
        'uuid': _uuid,
        'expense_type_id': _typeId,
        'amount': parseMoney(_amount.text),
        'expense_date': widget.date,
        'description': _note.text.trim(),
      });
      if (mounted) Navigator.pop(context, res);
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
          Text(tr('add_expense'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          Text(DateFormat('dd/MM/yyyy').format(DateTime.parse(widget.date)), style: const TextStyle(color: OppahTheme.muted)),
          const SizedBox(height: 14),
          Text(tr('expense_type'), style: const TextStyle(fontWeight: FontWeight.w600)),
          const SizedBox(height: 8),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final t in _types)
              ChoiceChip(label: Text('${t['name']}'), selected: _typeId == t['id'], onSelected: (_) => setState(() => _typeId = t['id'] as int)),
            ActionChip(avatar: const Icon(Icons.add, size: 18), label: Text(tr('new_type')), onPressed: _newType),
          ]),
          const SizedBox(height: 16),
          MoneyField(controller: _amount, label: tr('amount')),
          const SizedBox(height: 12),
          TextField(controller: _note, decoration: InputDecoration(labelText: tr('description_optional'))),
          if (_error != null) ...[const SizedBox(height: 12), Text(_error!, style: const TextStyle(color: OppahTheme.red, fontWeight: FontWeight.w600))],
          const SizedBox(height: 18),
          BigButton(tr('save'), icon: Icons.check, busy: _busy, onPressed: _save),
        ]),
      ),
    );
  }
}
