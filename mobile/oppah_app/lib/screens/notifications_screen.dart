import 'package:flutter/material.dart';

import '../admin/approvals_screen.dart';
import '../admin/deposit_screen.dart';
import '../admin/stores_screen.dart';
import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/skeleton.dart';
import '../widgets/common.dart';

/// Arifa: every notification this user got (the same ones the phone shows
/// as push messages), newest first. Opening the screen marks them read.
class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final List<Map<String, dynamic>> _items = [];
  bool _loading = true;
  bool _more = false;
  bool _loadingMore = false;
  bool _testing = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = _items.isEmpty;
      _error = null;
    });
    try {
      final res = await Session.api.get('notifications');
      if (!mounted) return;
      setState(() {
        _items
          ..clear()
          ..addAll(List<Map<String, dynamic>>.from(res['items'] ?? []));
        _more = res['more'] == true;
      });
      if ((res['unread'] ?? 0) > 0) _markAllRead();
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadMore() async {
    if (_loadingMore || _items.isEmpty) return;
    setState(() => _loadingMore = true);
    try {
      final res = await Session.api.get('notifications', {'before': '${_items.last['id']}'});
      if (!mounted) return;
      setState(() {
        _items.addAll(List<Map<String, dynamic>>.from(res['items'] ?? []));
        _more = res['more'] == true;
      });
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  // The list stays bold for this visit; next time they show as read.
  Future<void> _markAllRead() async {
    try {
      await Session.api.post('notifications/read');
    } on ApiException catch (_) {}
  }

  Future<void> _test() async {
    setState(() => _testing = true);
    try {
      final res = await Session.api.post('notifications/test');
      if (!mounted) return;
      final push = res['push'] == true && (res['devices'] ?? 0) > 0;
      toast(context, tr(push ? 'ntf_test_sent' : 'ntf_test_inbox'));
      _load();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _testing = false);
    }
  }

  void _open(Map<String, dynamic> n) {
    final type = '${n['type']}';
    Widget? screen;
    if (Session.homeKind == 'admin') {
      if (type == 'approval') screen = const ApprovalsScreen();
      final depositId = int.tryParse('${(n['data'] is Map ? n['data']['deposit_id'] : null) ?? ''}');
      if (type == 'deposit' && depositId != null) {
        screen = DepositScreen(depositId: depositId);
      } else if (type == 'day_closed' || type == 'not_closed' || type == 'deposit') {
        screen = const StoresScreen();
      }
    }
    if (screen != null) Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen!));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(tr('ntf_title')), actions: [
        IconButton(
          tooltip: tr('ntf_test'),
          icon: _testing
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
              : const Icon(Icons.notification_add_outlined),
          onPressed: _testing ? null : _test,
        ),
      ]),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: RefreshIndicator(
          onRefresh: _load,
          child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
            if (_items.isEmpty)
              EmptyNote(Icons.notifications_none, tr('ntf_none'), hint: tr('ntf_none_hint'))
            else ...[
              for (final n in _items) _card(n),
              if (_more)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Center(
                    child: _loadingMore
                        ? const Shimmer(child: SkeletonBox(height: 72, radius: 14))
                        : TextButton(onPressed: _loadMore, child: Text(tr('ntf_more'))),
                  ),
                ),
            ],
          ]),
        ),
      ),
    );
  }

  static const _icons = {
    'day_closed': Icons.lock_clock,
    'not_closed': Icons.alarm,
    'deposit': Icons.account_balance,
    'big_expense': Icons.payments_outlined,
    'approval': Icons.task_alt,
    'summary': Icons.insights,
    'test': Icons.notifications_active_outlined,
    'request_decided': Icons.fact_check_outlined,
  };

  Widget _card(Map<String, dynamic> n) {
    final unread = n['read'] != true;
    final warn = n['type'] == 'not_closed' || n['type'] == 'big_expense';
    return Card(
      color: unread ? const Color(0xFFF1F8F3) : null,
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => _open(n),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
          child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            CircleAvatar(
              radius: 20,
              backgroundColor: warn ? OppahTheme.yellow : OppahTheme.soft,
              child: Icon(_icons[n['type']] ?? Icons.notifications_outlined, color: warn ? OppahTheme.yellowInk : OppahTheme.green, size: 22),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(pickLanguage('${n['title']}'),
                    style: TextStyle(fontSize: 16, fontWeight: unread ? FontWeight.w800 : FontWeight.w600, color: OppahTheme.ink)),
                const SizedBox(height: 3),
                Text(pickLanguage('${n['body']}'), style: const TextStyle(color: OppahTheme.ink)),
                const SizedBox(height: 4),
                Text('${n['time']}', style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
              ]),
            ),
            if (unread)
              Container(
                margin: const EdgeInsets.only(left: 8, top: 6),
                width: 10,
                height: 10,
                decoration: const BoxDecoration(color: OppahTheme.green, shape: BoxShape.circle),
              ),
          ]),
        ),
      ),
    );
  }
}
