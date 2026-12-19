import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'excess_screen.dart';
import 'shared.dart';

/// Funga siku: today's figures (the same numbers as the portal dashboard),
/// bank deposit with a slip photo, and closing the day.
class EndDayScreen extends StatefulWidget {
  const EndDayScreen({super.key});

  @override
  State<EndDayScreen> createState() => _EndDayScreenState();
}

class _EndDayScreenState extends State<EndDayScreen> {
  Map<String, dynamic>? _data;
  bool _loading = true;
  bool _busy = false;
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
      final res = await Session.api.get('mbao/day');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Map<String, dynamic> get _f => Map<String, dynamic>.from(_data?['figures'] ?? {});

  Future<void> _deposit() async {
    final res = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (_) => _DepositSheet(
        left: (_f['to_deposit'] as num? ?? 0).toDouble(),
        banks: List<Map<String, dynamic>>.from(_data?['banks'] ?? []),
      ),
    );
    if (res != null && mounted) {
      setState(() => _data = res);
      toast(context, tr('deposit_saved'));
    }
  }

  Future<void> _close() async {
    final left = (_f['to_deposit'] as num? ?? 0).toDouble();
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('close_day_q')),
        content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(tr('close_day_hint')),
          if (left > 0) ...[
            const SizedBox(height: 12),
            NoteBar('${tr('not_deposited_warn')} ${tr('tsh')} ${money(left)}', icon: Icons.warning_amber),
          ],
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: OppahTheme.red, minimumSize: const Size(110, 48)),
            child: Text(tr('close_day')),
          ),
        ],
      ),
    );
    if (yes != true) return;
    await _post('mbao/day/end', {'uuid': Api.newUuid()}, tr('day_closed_ok'));
  }

  Future<void> _reopen() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr('reopen_day_q')),
        content: Text(tr('reopen_day_hint')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr('reopen_day'))),
        ],
      ),
    );
    if (yes == true) await _post('mbao/day/reopen', {}, null);
  }

  Future<void> _post(String path, Map<String, dynamic> body, String? done) async {
    setState(() => _busy = true);
    try {
      final res = await Session.api.post(path, body);
      if (mounted) setState(() => _data = res);
      await Session.refresh().catchError((_) {});
      if (done != null && mounted) toast(context, done);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('end_day_title'))),
      body: Loader(loading: _loading, error: _error, onRetry: _load, child: _data == null ? const SizedBox() : _body()),
    );
  }

  Widget _body() {
    final f = _f;
    final closed = _data!['closed'] == true;
    final lock = _data!['lock'] as Map?;
    final left = (f['to_deposit'] as num? ?? 0).toDouble();
    final balance = (f['balance'] as num? ?? 0).toDouble();
    final byType = List<Map<String, dynamic>>.from(_data!['expenses_by_type'] ?? []);
    final deposits = List<Map<String, dynamic>>.from(_data!['deposits'] ?? []);
    final cashierLocked = closed && _data!['can_reopen'] != true;
    final excess = _data!['excess'] as Map?;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.all(16), children: [
        Text('${_data!['store']} · ${_data!['date']}', style: const TextStyle(color: OppahTheme.muted, fontWeight: FontWeight.w600)),
        const SizedBox(height: 10),
        if (closed && lock != null) ...[
          NoteBar('${tr('day_closed_ok')}: ${tr('closed_at')} ${lock['closed_at']} (${lock['by'] ?? ''}). ${tr('opens_at')} ${lock['locked_until']}.', icon: Icons.lock_clock),
          const SizedBox(height: 12),
        ],
        // The figure that matters most: what is left to take to the bank.
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: const LinearGradient(colors: [OppahTheme.green, OppahTheme.greenLight], begin: Alignment.topLeft, end: Alignment.bottomRight),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(tr('balance_today'), style: const TextStyle(color: Colors.white70, fontSize: 15)),
            Text('${tr('tsh')} ${money(balance)}', style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w900)),
            Text(tr('balance_hint'), style: const TextStyle(color: Colors.white70, fontSize: 13)),
            const SizedBox(height: 12),
            Row(children: [
              Expanded(child: _mini(tr('deposited_today'), money(f['deposited']))),
              const SizedBox(width: 10),
              Expanded(child: _mini(tr('to_deposit'), money(left), strong: left > 0)),
            ]),
          ]),
        ),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: Column(children: [
              Line(tr('money_in'), money(f['paid_today']), hint: tr('money_in_hint'), color: OppahTheme.green),
              Line(tr('expenses_today'), '− ${money((f['daily_expenses'] as num? ?? 0) + (f['inventory_expenses'] as num? ?? 0))}', color: OppahTheme.red),
              for (final t in byType) Padding(padding: const EdgeInsets.only(left: 14), child: Line('${t['name']}', money(t['total']), hint: '${t['entries']}×')),
              const Divider(),
              Line(tr('sales_generated'), money(f['generated_today'])),
              Line(tr('unpaid_today'), money(f['unpaid_today']), color: OppahTheme.red),
              Line(tr('unpaid_all'), money(f['unpaid_all']), color: OppahTheme.red),
            ]),
          ),
        ),
        if (excess != null) ...[
          const SizedBox(height: 12),
          InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () async {
              await Navigator.of(context).push(MaterialPageRoute(builder: (_) => const ExcessScreen()));
              if (mounted) _load();
            },
            child: ExcessTotals(Map<String, dynamic>.from(excess['outstanding'] ?? {})),
          ),
          if (List.from(excess['held'] ?? []).isNotEmpty || List.from(excess['released'] ?? []).isNotEmpty)
            ExcessMoves(
              held: List<Map<String, dynamic>>.from(excess['held'] ?? []),
              released: List<Map<String, dynamic>>.from(excess['released'] ?? []),
              heldValue: excess['held_value'],
              releasedValue: excess['released_value'],
            ),
        ],
        const SizedBox(height: 14),
        BigButton(tr('deposit'), icon: Icons.account_balance, busy: _busy, onPressed: cashierLocked || left <= 0 ? null : _deposit),
        const SizedBox(height: 10),
        if (!closed)
          FilledButton.icon(
            onPressed: _busy ? null : _close,
            icon: const Icon(Icons.nightlight_round),
            label: Text(tr('close_day')),
            style: FilledButton.styleFrom(backgroundColor: OppahTheme.red, minimumSize: const Size.fromHeight(54)),
          )
        else if (_data!['can_reopen'] == true)
          OutlinedButton.icon(
            onPressed: _busy ? null : _reopen,
            icon: const Icon(Icons.lock_open),
            label: Text(tr('reopen_day')),
            style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(54)),
          ),
        if (deposits.isNotEmpty) ...[
          const SizedBox(height: 20),
          Text(tr('recent_deposits'), style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700)),
          for (final d in deposits)
            Card(
              child: ListTile(
                leading: const Icon(Icons.account_balance, color: OppahTheme.blue),
                title: Text('${d['bank']} · ${d['account']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                subtitle: Text('${d['date']} · ${d['by'] ?? ''} · ${d['status']}'),
                trailing: Text(money(d['amount']), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              ),
            ),
        ],
      ]),
    );
  }

  Widget _mini(String label, String value, {bool strong = false}) => Container(
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(color: strong ? Colors.white : Colors.white.withValues(alpha: 0.18), borderRadius: BorderRadius.circular(12)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label, style: TextStyle(fontSize: 12.5, color: strong ? OppahTheme.green : Colors.white70)),
          Text(value, style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: strong ? OppahTheme.green : Colors.white)),
        ]),
      );
}

class _DepositSheet extends StatefulWidget {
  final double left;
  final List<Map<String, dynamic>> banks;

  const _DepositSheet({required this.left, required this.banks});

  @override
  State<_DepositSheet> createState() => _DepositSheetState();
}

class _DepositSheetState extends State<_DepositSheet> {
  late final _amount = TextEditingController(text: money(widget.left));
  late final _bank = TextEditingController(text: widget.banks.isEmpty ? '' : '${widget.banks.first['bank']}');
  late final _account = TextEditingController(text: widget.banks.isEmpty ? '' : '${widget.banks.first['account']}');
  final List<XFile> _slips = [];
  final _uuid = Api.newUuid();
  bool _busy = false;
  String? _error;

  Future<void> _photo(ImageSource source) async {
    final file = await ImagePicker().pickImage(source: source, imageQuality: 70, maxWidth: 1600);
    if (file != null) setState(() => _slips.add(file));
  }

  Future<void> _save() async {
    final amount = parseMoney(_amount.text);
    if (amount <= 0) return setState(() => _error = tr('enter_amount'));
    if (_bank.text.trim().isEmpty || _account.text.trim().isEmpty) return setState(() => _error = tr('need_bank'));
    if (_slips.isEmpty) return setState(() => _error = tr('need_slip'));
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final res = await Session.api.upload('mbao/deposits', {
        'uuid': _uuid,
        'amount': '$amount',
        'bank': _bank.text.trim(),
        'account': _account.text.trim(),
      }, {'slips': _slips.map((f) => f.path).toList()});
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
          Text(tr('deposit'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
          Text('${tr('to_deposit')}: ${tr('tsh')} ${money(widget.left)}', style: const TextStyle(color: OppahTheme.muted)),
          const SizedBox(height: 16),
          MoneyField(controller: _amount, label: tr('amount')),
          const SizedBox(height: 12),
          if (widget.banks.length > 1) ...[
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final b in widget.banks)
                ActionChip(
                  label: Text('${b['bank']} · ${b['account']}'),
                  onPressed: () => setState(() {
                    _bank.text = '${b['bank']}';
                    _account.text = '${b['account']}';
                  }),
                ),
            ]),
            const SizedBox(height: 12),
          ],
          TextField(controller: _bank, textCapitalization: TextCapitalization.characters, decoration: InputDecoration(labelText: tr('bank'), hintText: 'CRDB, NMB, NBC…')),
          const SizedBox(height: 12),
          TextField(controller: _account, decoration: InputDecoration(labelText: tr('account'))),
          const SizedBox(height: 16),
          Text(tr('slip_photo'), style: const TextStyle(fontWeight: FontWeight.w600)),
          const SizedBox(height: 8),
          Wrap(spacing: 8, runSpacing: 8, children: [
            for (final s in _slips)
              InputChip(avatar: const Icon(Icons.image, size: 18), label: Text(s.name, overflow: TextOverflow.ellipsis), onDeleted: () => setState(() => _slips.remove(s))),
            ActionChip(avatar: const Icon(Icons.photo_camera, size: 18), label: Text(tr('take_photo')), onPressed: () => _photo(ImageSource.camera)),
            ActionChip(avatar: const Icon(Icons.photo_library, size: 18), label: Text(tr('from_gallery')), onPressed: () => _photo(ImageSource.gallery)),
          ]),
          if (_error != null) ...[const SizedBox(height: 12), Text(_error!, style: const TextStyle(color: OppahTheme.red, fontWeight: FontWeight.w600))],
          const SizedBox(height: 18),
          BigButton(tr('save'), icon: Icons.check, busy: _busy, onPressed: _save),
        ]),
      ),
    );
  }
}
