import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../api.dart';
import '../i18n.dart';
import '../main.dart';
import '../mbao/shared.dart';
import '../push.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/skeleton.dart';

/// Nyumbani in the DukaFlow style: greeting and store on top, a sales /
/// expenses chart for a week, month or year, then today's figures as plain
/// rows. Cashiers see their store; admins see every business together.
/// [onOpen] opens a tile screen (or switches tab) by its tile key.
class DashboardScreen extends StatefulWidget {
  final Future<void> Function(String key) onOpen;
  final VoidCallback onNotifications;
  final VoidCallback onSettings;

  const DashboardScreen({super.key, required this.onOpen, required this.onNotifications, required this.onSettings});

  /// Bumped by the shell when the user comes back to Nyumbani.
  static final reload = ValueNotifier<int>(0);

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  String _period = 'month';
  Map<String, dynamic>? _data; // chart + today
  Map<String, dynamic>? _owner; // admins: admin/overview (today, alerts)
  String? _error;
  bool _loading = false;
  bool _offline = false;

  bool get _admin => Session.homeKind == 'admin';

  @override
  void initState() {
    super.initState();
    DashboardScreen.reload.addListener(_refresh);
    _refresh();
  }

  @override
  void dispose() {
    DashboardScreen.reload.removeListener(_refresh);
    super.dispose();
  }

  Future<void> _refresh() async {
    // Signed out (e.g. from Settings) while this screen was underneath.
    if (!mounted || Session.api.token == null) return;
    setState(() => _loading = true);
    try {
      await Session.refresh();
      await _loadChart();
      if (_admin) {
        final o = await Session.api.get('admin/overview');
        if (mounted) setState(() => _owner = o);
      }
      if (mounted) setState(() => _offline = false);
    } on ApiException catch (e) {
      if (e.unauthorized || e.status == 403) {
        if (mounted) toast(context, e.message, error: true);
        await Go.logout();
        return;
      }
      if (!mounted) return;
      setState(() {
        _offline = e.network;
        if (_data == null) _error = e.message;
      });
      if (_data != null && !e.network) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadChart() async {
    final api = _admin ? 'admin' : shopApi;
    final res = await Session.api.get('$api/dashboard', {'period': _period});
    if (!mounted) return;
    setState(() {
      _data = res;
      _error = null;
    });
  }

  Future<void> _setPeriod(String p) async {
    if (p == _period) return;
    HapticFeedback.selectionClick();
    setState(() {
      _period = p;
      _loading = true;
    });
    try {
      await _loadChart();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _pickStore() async {
    final current = Session.store?['id'];
    final picked = await showModalBottomSheet<int>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 20, 8, 8),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Text(tr('switch_store'), style: OppahTheme.outfit(size: 19)),
            const SizedBox(height: 8),
            for (final s in Session.stores)
              ListTile(
                minTileHeight: 58,
                leading: const Icon(Icons.storefront_outlined, color: OppahTheme.green),
                title: Text('${s['name']}'),
                trailing: s['id'] == current ? const Icon(Icons.check_circle, color: OppahTheme.green) : null,
                onTap: () => Navigator.pop(context, s['id'] as int),
              ),
          ]),
        ),
      ),
    );
    if (picked == null || picked == current) return;
    setState(() => _loading = true);
    try {
      await Session.switchStore(picked);
      if (mounted) toast(context, '${tr('store_changed')} ${Session.store?['name'] ?? ''}');
      await _refresh();
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message, error: true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: data == null
            ? (_error != null
                ? Column(children: [
                    Padding(padding: const EdgeInsets.fromLTRB(16, 8, 16, 0), child: _topBar()),
                    Expanded(child: Loader(loading: false, error: _error, onRetry: _refresh, child: const SizedBox())),
                  ])
                : _skeleton())
            : RefreshIndicator(
                color: OppahTheme.green,
                onRefresh: _refresh,
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
                  children: [
                    _topBar(),
                    const SizedBox(height: 12),
                    AnimatedOpacity(
                      opacity: _loading ? 1 : 0,
                      duration: const Duration(milliseconds: 200),
                      child: const LinearProgressIndicator(minHeight: 2, color: OppahTheme.gold, backgroundColor: Colors.transparent),
                    ),
                    const SizedBox(height: 4),
                    if (_offline) ...[NoteBar(tr('offline_banner'), icon: Icons.wifi_off), const SizedBox(height: 12)],
                    _TrendCard(data: data, period: _period, onPeriod: _setPeriod),
                    const SizedBox(height: 14),
                    _todayCard(data),
                    if (!_admin) ...[const SizedBox(height: 14), _shortcuts()],
                  ],
                ),
              ),
      ),
    );
  }

  Widget _skeleton() => ListView(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        children: [
          _topBar(),
          const SizedBox(height: 18),
          for (final h in [230.0, 210.0, 70.0])
            Container(
              height: h,
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(16), border: Border.all(color: OppahTheme.line)),
              child: const Shimmer(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  SkeletonBox(width: 110, height: 11),
                  SizedBox(height: 10),
                  SkeletonBox(width: 170, height: 22),
                  Spacer(),
                  SkeletonBox(height: 12),
                ]),
              ),
            ),
        ],
      );

  // ------------------------------------------------------------ top bar

  String get _greeting {
    final h = DateTime.now().hour;
    return tr(h < 12 ? 'good_morning' : (h < 17 ? 'good_afternoon' : 'good_evening'));
  }

  Widget _topBar() {
    final name = Session.firstName.isEmpty ? Session.fullName : Session.firstName;
    final canSwitch = Session.canSwitchStore && Session.stores.length > 1;
    final place = _admin && Session.store == null ? tr('dash_all_business') : (Session.store?['name']?.toString() ?? tr('no_store'));
    return Row(children: [
      Container(
        width: 42,
        height: 42,
        padding: const EdgeInsets.all(5),
        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12), border: Border.all(color: OppahTheme.line)),
        child: Image.asset('assets/logo.png'),
      ),
      const SizedBox(width: 10),
      Expanded(
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: canSwitch ? _pickStore : null,
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('$_greeting, $name', maxLines: 1, overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 13, color: OppahTheme.muted, fontWeight: FontWeight.w600)),
            const SizedBox(height: 1),
            Row(children: [
              Flexible(child: Text(place.toUpperCase(), maxLines: 1, overflow: TextOverflow.ellipsis, style: OppahTheme.outfit(size: 17, weight: FontWeight.w600))),
              if (canSwitch) const Icon(Icons.expand_more, size: 20, color: OppahTheme.muted),
            ]),
          ]),
        ),
      ),
      const SizedBox(width: 8),
      ValueListenableBuilder<int>(
        valueListenable: Push.unread,
        builder: (context, unread, _) => _SquareButton(icon: Icons.notifications_outlined, badge: unread, onTap: widget.onNotifications, tooltip: tr('ntf_title')),
      ),
      const SizedBox(width: 8),
      _SquareButton(icon: Icons.settings_outlined, onTap: widget.onSettings, tooltip: tr('settings')),
    ]);
  }

  // --------------------------------------------------------- today card

  Widget _todayCard(Map<String, dynamic> data) {
    final today = Map<String, dynamic>.from(data['today'] ?? {});
    final rows = <Widget>[];
    void add(IconData icon, Color color, String label, dynamic value, VoidCallback? onTap, {bool plain = false}) {
      if (rows.isNotEmpty) rows.add(const Divider(height: 1, indent: 16, endIndent: 16));
      rows.add(_StatRow(icon: icon, color: color, label: label, value: plain ? '$value' : '${tr('tsh')} ${money(value)}', onTap: onTap));
    }

    if (_admin) {
      final all = Map<String, dynamic>.from(_owner?['all'] ?? {});
      final alerts = (_owner?['alerts'] as List? ?? []).length;
      add(Icons.point_of_sale_outlined, OppahTheme.green, tr('dash_sales'), today['sales'], () => widget.onOpen('today'));
      final net = (today['net'] as num? ?? 0);
      add(net < 0 ? Icons.trending_down : Icons.trending_up, net < 0 ? OppahTheme.red : OppahTheme.success, tr('dash_profit'), net, () => widget.onOpen('profit'));
      add(Icons.account_balance_wallet_outlined, OppahTheme.red, tr('dash_expenses'), today['expenses'], () => widget.onOpen('today'));
      add(Icons.request_quote_outlined, OppahTheme.red, tr('dash_debts'), all['debt'] ?? 0, () => widget.onOpen('debts'));
      if (alerts > 0) add(Icons.notifications_active_outlined, OppahTheme.warning, tr('dash_alerts'), alerts, () => widget.onOpen('today'), plain: true);
    } else {
      add(Icons.point_of_sale_outlined, OppahTheme.green, tr('dash_sales'), today['sales'], () => widget.onOpen('sales_today'));
      if (today.containsKey('net')) {
        final net = (today['net'] as num? ?? 0);
        add(net < 0 ? Icons.trending_down : Icons.trending_up, net < 0 ? OppahTheme.red : OppahTheme.success, tr('dash_profit'), net,
            Session.tiles.contains('profit') ? () => widget.onOpen('profit') : null);
      }
      add(Icons.account_balance_wallet_outlined, OppahTheme.red, tr('dash_expenses'), today['expenses'], () => widget.onOpen('expense'));
      add(Icons.request_quote_outlined, OppahTheme.red, tr('dash_debts'), data['debt'] ?? 0, () => widget.onOpen('payment'));
      if (Session.homeKind == 'mbao') {
        add(Session.dayClosed ? Icons.lock_clock : Icons.wb_sunny_outlined, Session.dayClosed ? OppahTheme.warning : OppahTheme.success, tr('dash_day'),
            Session.dayClosed ? tr('day_closed') : tr('day_open'), () => widget.onOpen('end_day'), plain: true);
      }
    }

    return Card(
      clipBehavior: Clip.antiAlias,
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(18, 14, 18, 4),
          child: Row(children: [
            Text(tr('dash_today'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
            const Spacer(),
            Text(_longDate(DateTime.now()), style: const TextStyle(fontSize: 13, color: OppahTheme.muted, fontWeight: FontWeight.w600)),
          ]),
        ),
        ...rows,
      ]),
    );
  }

  /// Cashiers: the two things they do most, one tap away.
  Widget _shortcuts() {
    Widget button(String key, IconData icon) => Expanded(
          child: Card(
            clipBehavior: Clip.antiAlias,
            child: InkWell(
              onTap: () => widget.onOpen(key),
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Icon(icon, color: OppahTheme.green, size: 24),
                  const SizedBox(height: 8),
                  Text(tr('tile_$key'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700)),
                  Text(tr('tile_${key}_sub'), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: OppahTheme.muted)),
                ]),
              ),
            ),
          ),
        );
    return Row(children: [
      if (Session.tiles.contains('invoice')) button('invoice', Icons.receipt_long_outlined),
      if (Session.tiles.contains('invoice') && Session.tiles.contains('expense')) const SizedBox(width: 12),
      if (Session.tiles.contains('expense')) button('expense', Icons.account_balance_wallet_outlined),
    ]);
  }
}

// ------------------------------------------------------------- trend card

class _TrendCard extends StatelessWidget {
  final Map<String, dynamic> data;
  final String period;
  final ValueChanged<String> onPeriod;

  const _TrendCard({required this.data, required this.period, required this.onPeriod});

  List<double> _col(String k) => [for (final v in (data[k] as List? ?? const [])) (v as num).toDouble()];

  @override
  Widget build(BuildContext context) {
    final totals = Map<String, dynamic>.from(data['totals'] ?? {});
    final labels = List<String>.from(data['labels'] ?? const []);
    final sales = _col('sales');
    final expenses = _col('expenses');
    final net = data.containsKey('net') ? _col('net') : null;
    final empty = sales.every((v) => v == 0) && expenses.every((v) => v == 0);
    final shown = _labelIndexes(labels.length);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text('${tr('dash_sales')} · ${tr('dash_label_$period')}'.toUpperCase(),
                    style: const TextStyle(fontSize: 11.5, color: OppahTheme.muted, fontWeight: FontWeight.w700, letterSpacing: .5)),
                const SizedBox(height: 4),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text('${tr('tsh')} ${money(totals['sales'])}', style: OppahTheme.outfit(size: 24)),
                ),
              ]),
            ),
            Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
              Text('↓ ${money(totals['expenses'])}', style: const TextStyle(fontSize: 13, color: OppahTheme.red, fontWeight: FontWeight.w700)),
              const SizedBox(height: 2),
              Text(tr('dash_expenses'), style: const TextStyle(fontSize: 11.5, color: OppahTheme.muted)),
              if (totals.containsKey('net')) ...[
                const SizedBox(height: 6),
                Text('${(totals['net'] as num) < 0 ? '−' : '+'} ${money((totals['net'] as num).abs())}',
                    style: TextStyle(fontSize: 13, color: (totals['net'] as num) < 0 ? OppahTheme.red : OppahTheme.success, fontWeight: FontWeight.w700)),
                Text(tr('dash_profit'), style: const TextStyle(fontSize: 11.5, color: OppahTheme.muted)),
              ],
            ]),
          ]),
          const SizedBox(height: 16),
          Row(children: [
            Expanded(
              child: Wrap(spacing: 10, runSpacing: 4, children: [
                _Legend(OppahTheme.green, tr('dash_sales')),
                _Legend(OppahTheme.red, tr('dash_expenses')),
                if (net != null) _Legend(OppahTheme.gold, tr('dash_profit')),
              ]),
            ),
            const SizedBox(width: 8),
            _PeriodSelector(value: period, onChanged: onPeriod),
          ]),
          const SizedBox(height: 12),
          SizedBox(
            height: 130,
            child: empty
                ? Center(child: Text(tr('dash_no_sales'), style: const TextStyle(color: OppahTheme.muted, fontSize: 13)))
                : CustomPaint(
                    size: Size.infinite,
                    painter: _LinePainter(lines: [
                      if (net != null) _Series(net, OppahTheme.gold, 1.6, false),
                      _Series(expenses, OppahTheme.red, 1.6, false),
                      _Series(sales, OppahTheme.green, 2.4, true),
                    ]),
                  ),
          ),
          if (labels.isNotEmpty) ...[
            const SizedBox(height: 8),
            Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
              for (var i = 0; i < labels.length; i++)
                if (shown.contains(i)) Text(_shortLabel(labels[i], period).toUpperCase(), style: const TextStyle(fontSize: 10, color: OppahTheme.muted, fontWeight: FontWeight.w600)),
            ]),
          ],
        ]),
      ),
    );
  }

  /// Up to 4 evenly spaced labels, always the first and last.
  static Set<int> _labelIndexes(int n) {
    if (n <= 4) return {for (var i = 0; i < n; i++) i};
    return {for (var i = 0; i < 4; i++) (i * (n - 1) / 3).round()};
  }
}

class _Series {
  final List<double> values;
  final Color color;
  final double width;
  final bool dots;

  const _Series(this.values, this.color, this.width, this.dots);
}

/// A small, flat line chart: three faint grid lines and the series on top.
class _LinePainter extends CustomPainter {
  final List<_Series> lines;

  _LinePainter({required this.lines});

  @override
  void paint(Canvas canvas, Size size) {
    final all = [for (final l in lines) ...l.values];
    final maxV = all.fold<double>(0, (m, v) => v > m ? v : m);
    final minV = all.fold<double>(0, (m, v) => v < m ? v : m);
    final top = maxV <= 0 ? 1.0 : maxV * 1.15;
    final range = top - minV;
    const pad = 4.0;
    final h = size.height - pad * 2;

    final grid = Paint()
      ..color = OppahTheme.line
      ..strokeWidth = 1;
    for (var i = 0; i <= 3; i++) {
      final y = pad + h * i / 3;
      canvas.drawLine(Offset(0, y), Offset(size.width, y), grid);
    }

    for (final s in lines) {
      final n = s.values.length;
      if (n == 0) continue;
      Offset at(int i) => Offset(n == 1 ? size.width / 2 : size.width * i / (n - 1), pad + h * (1 - (s.values[i] - minV) / range));
      final path = Path()..moveTo(at(0).dx, at(0).dy);
      for (var i = 1; i < n; i++) {
        path.lineTo(at(i).dx, at(i).dy);
      }
      canvas.drawPath(
        path,
        Paint()
          ..color = s.color
          ..strokeWidth = s.width
          ..style = PaintingStyle.stroke
          ..strokeJoin = StrokeJoin.round
          ..strokeCap = StrokeCap.round,
      );
      if (s.dots && n <= 31) {
        final dot = Paint()..color = s.color;
        for (var i = 0; i < n; i++) {
          canvas.drawCircle(at(i), 2.6, dot);
        }
      }
    }
  }

  @override
  bool shouldRepaint(covariant _LinePainter old) => true;
}

class _Legend extends StatelessWidget {
  final Color color;
  final String label;

  const _Legend(this.color, this.label);

  @override
  Widget build(BuildContext context) => Row(mainAxisSize: MainAxisSize.min, children: [
        Container(width: 8, height: 8, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
        const SizedBox(width: 5),
        Text(label, style: const TextStyle(fontSize: 12, color: OppahTheme.muted, fontWeight: FontWeight.w600)),
      ]);
}

class _PeriodSelector extends StatelessWidget {
  final String value;
  final ValueChanged<String> onChanged;

  const _PeriodSelector({required this.value, required this.onChanged});

  @override
  Widget build(BuildContext context) => Container(
        decoration: BoxDecoration(color: OppahTheme.soft, borderRadius: BorderRadius.circular(999), border: Border.all(color: OppahTheme.line)),
        padding: const EdgeInsets.all(2),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          for (final p in ['week', 'month', 'year'])
            GestureDetector(
              onTap: () => onChanged(p),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(color: value == p ? OppahTheme.green : Colors.transparent, borderRadius: BorderRadius.circular(999)),
                child: Text(tr('dash_$p'),
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: value == p ? Colors.white : OppahTheme.muted)),
              ),
            ),
        ]),
      );
}

class _StatRow extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String label;
  final String value;
  final VoidCallback? onTap;

  const _StatRow({required this.icon, required this.color, required this.label, required this.value, this.onTap});

  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 15),
          child: Row(children: [
            Icon(icon, size: 20, color: color),
            const SizedBox(width: 12),
            Expanded(child: Text(label, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600))),
            Text(value, style: OppahTheme.outfit(size: 16, weight: FontWeight.w600)),
            if (onTap != null) const Padding(padding: EdgeInsets.only(left: 4), child: Icon(Icons.chevron_right, size: 20, color: OppahTheme.muted)),
          ]),
        ),
      );
}

class _SquareButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback onTap;
  final int badge;
  final String tooltip;

  const _SquareButton({required this.icon, required this.onTap, required this.tooltip, this.badge = 0});

  @override
  Widget build(BuildContext context) => Tooltip(
        message: tooltip,
        child: Stack(clipBehavior: Clip.none, children: [
          Material(
            color: Colors.white,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12), side: const BorderSide(color: OppahTheme.line)),
            child: InkWell(
              borderRadius: BorderRadius.circular(12),
              onTap: onTap,
              child: SizedBox(width: 44, height: 44, child: Icon(icon, size: 22, color: OppahTheme.ink)),
            ),
          ),
          if (badge > 0)
            Positioned(
              top: -4,
              right: -4,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                constraints: const BoxConstraints(minWidth: 18),
                decoration: BoxDecoration(color: OppahTheme.red, borderRadius: BorderRadius.circular(999), border: Border.all(color: Colors.white, width: 1.5)),
                child: Text(badge > 99 ? '99+' : '$badge', textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 10.5, color: Colors.white, fontWeight: FontWeight.w800)),
              ),
            ),
        ]),
      );
}

// ------------------------------------------------------------- dates

const _daysSw = ['Jumatatu', 'Jumanne', 'Jumatano', 'Alhamisi', 'Ijumaa', 'Jumamosi', 'Jumapili'];
const _daysEn = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const _daysShortSw = ['Jtt', 'Jnn', 'Jtn', 'Alh', 'Iju', 'Jms', 'Jpl'];
const _monthsSw = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ago', 'Sep', 'Okt', 'Nov', 'Des'];
const _monthsEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

List<String> get _months => Lang.isSwahili ? _monthsSw : _monthsEn;

/// "Jumamosi, 12 Des" / "Saturday, 12 Dec".
String _longDate(DateTime d) => '${(Lang.isSwahili ? _daysSw : _daysEn)[d.weekday - 1]}, ${d.day} ${_months[d.month - 1]}';

/// Chart labels: "2026-12" -> "Des"; a day -> "Jmos" (week) or "12 Des".
String _shortLabel(String label, String period) {
  final parts = label.split('-');
  if (parts.length == 2) return _months[int.parse(parts[1]) - 1];
  final d = DateTime.tryParse(label);
  if (d == null) return label;
  if (period == 'week') return Lang.isSwahili ? _daysShortSw[d.weekday - 1] : _daysEn[d.weekday - 1].substring(0, 3);
  return '${d.day} ${_months[d.month - 1]}';
}
