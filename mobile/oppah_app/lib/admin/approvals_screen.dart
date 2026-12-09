import 'package:flutter/material.dart';

import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// Idhinisha (owner): Mbao product edits and stock transfers made in the
/// portal that wait for an admin. Approve puts the product back on sale;
/// reject undoes the change first.
class ApprovalsScreen extends StatefulWidget {
  const ApprovalsScreen({super.key});

  @override
  State<ApprovalsScreen> createState() => _ApprovalsScreenState();
}

class _ApprovalsScreenState extends State<ApprovalsScreen> {
  Map<String, dynamic>? _data;
  bool _loading = true;
  String? _error;
  String? _busyKey;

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
      final res = await Session.api.get('admin/approvals');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  List<Map<String, dynamic>> _list(String key) => List<Map<String, dynamic>>.from(_data?[key] ?? []);

  Future<void> _decide(Map<String, dynamic> item, bool approve) async {
    final type = '${item['type']}';
    final yes = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(tr(approve ? 'appr_approve_q' : 'appr_reject_q')),
        content: Text('${item['product']}\n\n${tr(approve ? 'appr_approve_hint_$type' : 'appr_reject_hint_$type')}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
          FilledButton(
            style: approve ? null : FilledButton.styleFrom(backgroundColor: OppahTheme.red),
            onPressed: () => Navigator.pop(context, true),
            child: Text(tr(approve ? 'appr_approve' : 'appr_reject')),
          ),
        ],
      ),
    );
    if (yes != true || !mounted) return;
    final key = '$type-${item['id']}';
    setState(() => _busyKey = key);
    try {
      final res = await Session.api.post('admin/approvals/$type/${item['id']}/${approve ? 'approve' : 'reject'}');
      if (!mounted) return;
      setState(() => _data = res);
      toast(context, pickLanguage('${res['message']}'));
    } on ApiException catch (e) {
      if (!mounted) return;
      toast(context, e.message, error: true);
      _load(); // Someone else may have handled it.
    } finally {
      if (mounted) setState(() => _busyKey = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final edits = _list('edits');
    final transfers = _list('transfers');
    return Scaffold(
      appBar: AppBar(title: Text(tr('tile_approvals'))),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: RefreshIndicator(
          onRefresh: _load,
          child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
            if (edits.isEmpty && transfers.isEmpty)
              EmptyNote(Icons.task_alt, tr('appr_none'), hint: tr('appr_none_hint'))
            else ...[
              Text(tr('appr_intro'), style: const TextStyle(color: OppahTheme.muted)),
              if (edits.isNotEmpty) ...[
                _section('${tr('appr_edits')} (${edits.length})', Icons.edit_note),
                for (final e in edits) _editCard(e),
              ],
              if (transfers.isNotEmpty) ...[
                _section('${tr('appr_transfers')} (${transfers.length})', Icons.swap_horiz),
                for (final t in transfers) _transferCard(t),
              ],
            ],
          ]),
        ),
      ),
    );
  }

  Widget _section(String title, IconData icon) => Padding(
        padding: const EdgeInsets.fromLTRB(2, 18, 2, 8),
        child: Row(children: [
          Icon(icon, size: 20, color: OppahTheme.green),
          const SizedBox(width: 8),
          Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: OppahTheme.ink)),
        ]),
      );

  String _value(String field, dynamic v) => switch (field) {
        'buy' || 'sell' => '${tr('tsh')} ${money(v)}',
        'qty' => qtyText((v as num?) ?? 0),
        _ => '$v',
      };

  Widget _editCard(Map<String, dynamic> e) {
    final changes = List<Map<String, dynamic>>.from(e['changes'] ?? []);
    return _card(
      item: e,
      title: '${e['product']}',
      meta: [e['store'], e['by'], e['date']],
      body: [
        if (changes.isEmpty)
          Text(tr('appr_no_changes'), style: const TextStyle(color: OppahTheme.muted))
        else
          for (final c in changes)
            Padding(
              padding: const EdgeInsets.only(bottom: 6),
              child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                SizedBox(width: 118, child: Text(tr('appr_f_${c['field']}'), style: const TextStyle(color: OppahTheme.muted))),
                Expanded(
                  child: Wrap(crossAxisAlignment: WrapCrossAlignment.center, spacing: 6, children: [
                    Text(_value('${c['field']}', c['old']),
                        style: const TextStyle(color: OppahTheme.red, decoration: TextDecoration.lineThrough)),
                    const Icon(Icons.arrow_forward, size: 16, color: OppahTheme.muted),
                    Text(_value('${c['field']}', c['new']), style: const TextStyle(color: OppahTheme.green, fontWeight: FontWeight.w800)),
                  ]),
                ),
              ]),
            ),
      ],
    );
  }

  Widget _transferCard(Map<String, dynamic> t) => _card(
        item: t,
        title: '${t['product']}',
        meta: [t['by'], t['date']],
        body: [
          IntrinsicHeight(
            child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Expanded(child: _storeBox(tr('appr_from'), '${t['from'] ?? '-'}')),
              const Padding(padding: EdgeInsets.symmetric(horizontal: 6), child: Icon(Icons.arrow_forward, color: OppahTheme.muted)),
              Expanded(child: _storeBox(tr('appr_to'), '${t['to'] ?? '-'}')),
            ]),
          ),
          const SizedBox(height: 8),
          Text('${tr('appr_qty')}: ${qtyText((t['qty'] as num?) ?? 0)} ${t['unit'] ?? ''}',
              style: const TextStyle(fontWeight: FontWeight.w800, color: OppahTheme.ink)),
          // New requests: stock at the sending store now (sales may have happened since).
          if (t['available'] != null) ...[
            const SizedBox(height: 2),
            Text(
              (t['available'] as num) < ((t['qty'] as num?) ?? 0)
                  ? '${tr('appr_available')}: ${qtyText(t['available'] as num)} · ${tr('appr_not_enough')}'
                  : '${tr('appr_available')}: ${qtyText(t['available'] as num)}',
              style: TextStyle(
                  fontSize: 13, color: (t['available'] as num) < ((t['qty'] as num?) ?? 0) ? OppahTheme.red : OppahTheme.muted),
            ),
          ],
        ],
      );

  Widget _storeBox(String label, String name) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(color: OppahTheme.soft, borderRadius: BorderRadius.circular(10)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(label, style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
          Text(name, style: const TextStyle(fontWeight: FontWeight.w700, color: OppahTheme.ink), maxLines: 2, overflow: TextOverflow.ellipsis),
        ]),
      );

  Widget _card({required Map<String, dynamic> item, required String title, required List<dynamic> meta, required List<Widget> body}) {
    final busy = _busyKey == '${item['type']}-${item['id']}';
    final canUndo = item['can_undo'] == true;
    final reason = '${item['reason'] ?? ''}'.trim();
    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(14, 12, 14, 10),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(title, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: OppahTheme.ink)),
          const SizedBox(height: 2),
          Text(meta.where((m) => m != null && '$m'.isNotEmpty).join(' · '), style: const TextStyle(fontSize: 13, color: OppahTheme.muted)),
          const SizedBox(height: 10),
          ...body,
          if (reason.isNotEmpty) ...[
            const SizedBox(height: 6),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: OppahTheme.yellow, borderRadius: BorderRadius.circular(10)),
              child: Text('${tr('appr_reason')}: $reason', style: const TextStyle(color: OppahTheme.yellowInk)),
            ),
          ],
          const SizedBox(height: 10),
          if (busy)
            const Center(child: Padding(padding: EdgeInsets.all(8), child: CircularProgressIndicator()))
          else
            Row(children: [
              Expanded(
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(foregroundColor: OppahTheme.red),
                  onPressed: _busyKey != null || !canUndo ? null : () => _decide(item, false),
                  icon: const Icon(Icons.undo),
                  label: Text(tr('appr_reject')),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FilledButton.icon(
                  onPressed: _busyKey != null ? null : () => _decide(item, true),
                  icon: const Icon(Icons.check),
                  label: Text(tr('appr_approve')),
                ),
              ),
            ]),
          if (!canUndo)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Text(tr('appr_cant_undo'), style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
            ),
        ]),
      ),
    );
  }
}
