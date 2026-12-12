import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../config.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/skeleton.dart';
import '../widgets/common.dart';
import 'stores_screen.dart';

/// One bank deposit with its slip photos. Opened from the deposit
/// notification (push or the Arifa list).
class DepositScreen extends StatefulWidget {
  final int depositId;

  const DepositScreen({super.key, required this.depositId});

  @override
  State<DepositScreen> createState() => _DepositScreenState();
}

class _DepositScreenState extends State<DepositScreen> {
  Map<String, dynamic>? _d;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await Session.api.get('admin/deposits/${widget.depositId}');
      if (mounted) setState(() => _d = Map<String, dynamic>.from(res));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _d;
    return Scaffold(
      appBar: AppBar(title: Text(tr('dep_title'))),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: d == null
            ? const SizedBox()
            : RefreshIndicator(
                onRefresh: _load,
                child: ListView(padding: const EdgeInsets.fromLTRB(16, 12, 16, 28), children: [
                  _head(d),
                  const SizedBox(height: 16),
                  Text(tr('slips'), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: OppahTheme.ink)),
                  const SizedBox(height: 10),
                  ..._slips(d),
                ]),
              ),
      ),
    );
  }

  Widget _head(Map<String, dynamic> d) {
    final trucks = d['module'] == 'trucks';
    final where = trucks ? tr('module_trucks') : (d['store'] ?? 'Mbao');
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(colors: [OppahTheme.green, OppahTheme.greenLight], begin: Alignment.topLeft, end: Alignment.bottomRight),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Icon(trucks ? Icons.local_shipping_outlined : Icons.storefront_outlined, color: Colors.white70, size: 18),
          const SizedBox(width: 6),
          Expanded(child: Text('$where', style: const TextStyle(color: Colors.white70, fontSize: 15))),
        ]),
        const SizedBox(height: 4),
        Text('TSh ${money(d['amount'])}', style: const TextStyle(color: Colors.white, fontSize: 30, fontWeight: FontWeight.w800)),
        const SizedBox(height: 12),
        _row(Icons.account_balance, '${d['bank']}${(d['account'] ?? '').toString().isEmpty ? '' : ' · ${d['account']}'}'),
        _row(Icons.person_outline, '${tr('dep_by')}: ${d['by'] ?? '-'}'),
        _row(Icons.event, '${tr('dep_date')}: ${d['date'] ?? '-'}'),
        if ((d['balance_date'] ?? '').toString().isNotEmpty) _row(Icons.today, '${tr('dep_for_day')}: ${d['balance_date']}'),
      ]),
    );
  }

  Widget _row(IconData icon, String text) => Padding(
        padding: const EdgeInsets.only(top: 6),
        child: Row(children: [
          Icon(icon, color: Colors.white, size: 18),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w600))),
        ]),
      );

  List<Widget> _slips(Map<String, dynamic> d) {
    final slips = List<Map<String, dynamic>>.from(d['slips'] ?? []);
    if (slips.isEmpty) {
      return [NoteBar(tr('no_slip'), icon: Icons.receipt_long_outlined)];
    }
    return [
      for (final s in slips)
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: s['image'] == true ? _photo(s['id'] as int) : _pdf(d),
        ),
    ];
  }

  // Big photo; tap for full screen with zoom.
  Widget _photo(int id) => GestureDetector(
        onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => SlipViewer(slipId: id))),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: Stack(children: [
            Image.network(slipUrl(id), headers: slipHeaders(), width: double.infinity, fit: BoxFit.fitWidth,
                loadingBuilder: (_, child, p) => p == null
                    ? child
                    : const Shimmer(child: SkeletonBox(height: 220, radius: 14)),
                errorBuilder: (_, _, _) => Container(
                    height: 160, color: OppahTheme.line, child: const Center(child: Icon(Icons.broken_image_outlined, size: 48)))),
            Positioned(
              right: 10,
              bottom: 10,
              child: Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(color: Colors.black54, borderRadius: BorderRadius.circular(20)),
                child: const Icon(Icons.zoom_in, color: Colors.white, size: 20),
              ),
            ),
          ]),
        ),
      );

  // PDF slips open on the portal (they need the portal login).
  Widget _pdf(Map<String, dynamic> d) => Card(
        child: ListTile(
          leading: const Icon(Icons.picture_as_pdf, color: OppahTheme.red, size: 32),
          title: Text(tr('dep_pdf')),
          subtitle: Text(tr('dep_pdf_hint')),
          trailing: const Icon(Icons.open_in_new),
          onTap: () => launchUrl(Uri.parse(d['portal_url'] ?? '${Config.baseUrl}/v1/dashboard'), mode: LaunchMode.externalApplication),
        ),
      );
}
