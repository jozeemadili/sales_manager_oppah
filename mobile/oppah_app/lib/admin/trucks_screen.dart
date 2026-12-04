import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:intl/intl.dart';
import 'package:latlong2/latlong.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../i18n.dart';
import '../mbao/shared.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// Magari (owner): every truck now (on a trip, last place, no signal), the
/// trips of a period with their profit, and the map of where they went.
class TrucksScreen extends StatefulWidget {
  const TrucksScreen({super.key});

  @override
  State<TrucksScreen> createState() => _TrucksScreenState();
}

enum _Period { today, week, month, lastMonth, custom }

const _orange = Color(0xFFB8621B);
const _routeColors = [OppahTheme.blue, _orange, Color(0xFF6A4FB3), OppahTheme.green, Color(0xFFC0392B), Color(0xFF17808A)];

class _TrucksScreenState extends State<TrucksScreen> with SingleTickerProviderStateMixin {
  static final _fmt = DateFormat('yyyy-MM-dd');
  static final _show = DateFormat('d MMM yyyy');

  late final TabController _tabs = TabController(length: 3, vsync: this);
  _Period _period = _Period.month;
  DateTimeRange? _custom;
  int? _mapTruck;

  Map<String, dynamic>? _data;
  Map<String, dynamic>? _map;
  bool _loading = true;
  String? _error;
  int _request = 0;

  DateTimeRange get _range {
    final now = DateUtils.dateOnly(DateTime.now());
    return switch (_period) {
      _Period.today => DateTimeRange(start: now, end: now),
      _Period.week => DateTimeRange(start: now.subtract(Duration(days: now.weekday - 1)), end: now),
      _Period.month => DateTimeRange(start: DateTime(now.year, now.month, 1), end: now),
      _Period.lastMonth => DateTimeRange(start: DateTime(now.year, now.month - 1, 1), end: DateTime(now.year, now.month, 0)),
      _Period.custom => _custom ?? DateTimeRange(start: now, end: now),
    };
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _tabs.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final request = ++_request;
    setState(() {
      _loading = true;
      _error = null;
    });
    final r = _range;
    final dates = {'from': _fmt.format(r.start), 'to': _fmt.format(r.end)};
    try {
      final res = await Future.wait([
        Session.api.get('admin/trucks', dates),
        Session.api.get('admin/trucks/map', {...dates, 'truck': _mapTruck}),
      ]);
      // Only the newest answer counts when the owner taps quickly.
      if (mounted && request == _request) {
        setState(() {
          _data = res[0];
          _map = res[1];
        });
      }
    } on ApiException catch (e) {
      if (mounted && request == _request) setState(() => _error = e.message);
    } finally {
      if (mounted && request == _request) setState(() => _loading = false);
    }
  }

  Future<void> _pickDates() async {
    final now = DateTime.now();
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(now.year - 3),
      lastDate: now,
      initialDateRange: _range,
      helpText: tr('rep_pick_dates'),
      saveText: tr('rep_show'),
    );
    if (picked == null) return;
    setState(() {
      _custom = picked;
      _period = _Period.custom;
    });
    _load();
  }

  void _openTrip(dynamic id) => Navigator.of(context).push(MaterialPageRoute(builder: (_) => TripScreen(id: id)));

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(tr('tile_trucks')),
        actions: [IconButton(tooltip: tr('rep_period_custom'), icon: const Icon(Icons.date_range), onPressed: _pickDates)],
        bottom: TabBar(controller: _tabs, tabs: [
          Tab(text: tr('trk_tab_trucks')),
          Tab(text: tr('trips')),
          Tab(text: tr('trk_tab_map')),
        ]),
      ),
      body: Column(children: [
        _periodChips(),
        Expanded(
          child: _data == null
              ? Loader(loading: _loading, error: _error, onRetry: _load, child: const SizedBox())
              : TabBarView(
                  controller: _tabs,
                  // Dragging the map must not change tabs.
                  physics: const NeverScrollableScrollPhysics(),
                  children: [_trucksTab(), _tripsTab(), _mapTab()],
                ),
        ),
      ]),
    );
  }

  Widget _periodChips() => Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 2),
          child: Row(children: [
            for (final p in _Period.values) ...[
              ChoiceChip(
                avatar: p == _Period.custom ? const Icon(Icons.date_range, size: 18) : null,
                label: Text(p == _Period.custom && _custom != null ? '${_show.format(_custom!.start)} – ${_show.format(_custom!.end)}' : tr('rep_period_${p.name}')),
                selected: _period == p,
                showCheckmark: false,
                onSelected: (_) {
                  if (p == _Period.custom) {
                    _pickDates();
                    return;
                  }
                  setState(() => _period = p);
                  _load();
                },
              ),
              const SizedBox(width: 8),
            ],
          ]),
        ),
        if (_loading && _data != null) const LinearProgressIndicator(minHeight: 2) else const SizedBox(height: 2),
      ]);

  /* ------------------------------------------------------------ Magari */

  Widget _trucksTab() {
    final d = _data!;
    final t = Map<String, dynamic>.from(d['totals'] ?? {});
    final c = Map<String, dynamic>.from(d['counts'] ?? {});
    final trucks = List<Map<String, dynamic>>.from(d['trucks'] ?? []);
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
        _hero(t),
        const SizedBox(height: 12),
        Row(children: [
          Expanded(child: _countBox(tr('trk_on_road'), c['on_road'], OppahTheme.green, OppahTheme.greenSoft)),
          const SizedBox(width: 10),
          Expanded(child: _countBox(tr('trk_no_signal'), c['no_signal'], (c['no_signal'] ?? 0) > 0 ? OppahTheme.red : OppahTheme.muted,
              (c['no_signal'] ?? 0) > 0 ? const Color(0xFFFBE9E7) : OppahTheme.soft)),
          const SizedBox(width: 10),
          Expanded(child: _countBox(tr('trk_tab_trucks'), c['trucks'], OppahTheme.ink, OppahTheme.soft)),
        ]),
        const SizedBox(height: 8),
        if (trucks.isEmpty) EmptyNote(Icons.local_shipping_outlined, tr('trk_none')) else for (final truck in trucks) _truckCard(truck),
      ]),
    );
  }

  Widget _hero(Map<String, dynamic> t) => Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          gradient: const LinearGradient(colors: [Color(0xFF8A4512), _orange], begin: Alignment.topLeft, end: Alignment.bottomRight),
          borderRadius: BorderRadius.circular(20),
        ),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(tr('net_profit'), style: const TextStyle(color: Colors.white70, fontSize: 15)),
          Text('${tr('tsh')} ${money(t['net'])}', style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w900)),
          const SizedBox(height: 6),
          Wrap(spacing: 16, runSpacing: 4, children: [
            for (final (l, v) in [
              (tr('trips'), '${t['trips'] ?? 0}'),
              (tr('trk_income'), money(t['sales'])),
              (tr('trk_route_cost'), money(t['cost'])),
              (tr('trk_expenses'), money(t['expenses'])),
            ])
              Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(l, style: const TextStyle(color: Colors.white70, fontSize: 12)),
                Text(v, style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
              ]),
          ]),
        ]),
      );

  Widget _countBox(String label, dynamic n, Color ink, Color bg) => Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(16)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text('${n ?? 0}', style: TextStyle(fontSize: 24, fontWeight: FontWeight.w900, color: ink)),
          FittedBox(fit: BoxFit.scaleDown, alignment: Alignment.centerLeft, child: Text(label, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: ink), maxLines: 1)),
        ]),
      );

  Widget _truckCard(Map<String, dynamic> t) {
    final trip = t['open_trip'] as Map?;
    final seen = t['last_seen'] as Map?;
    final noSignal = t['no_signal'] == true;
    final (label, ink, bg) = noSignal
        ? (tr('trk_no_signal'), OppahTheme.red, const Color(0xFFFBE9E7))
        : trip != null
            ? (tr('trk_on_road'), OppahTheme.green, OppahTheme.greenSoft)
            : (tr('trk_parked'), OppahTheme.muted, OppahTheme.soft);
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: trip == null ? null : () => _openTrip(trip['id']),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              const Icon(Icons.local_shipping, color: _orange),
              const SizedBox(width: 8),
              Expanded(child: Text('${t['plate'] ?? '-'}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: OppahTheme.ink))),
              _pill(label, ink, bg),
            ]),
            const SizedBox(height: 4),
            Text('${tr('trk_driver')}: ${t['driver'] ?? tr('trk_no_driver')}', style: const TextStyle(color: OppahTheme.muted)),
            if (trip != null) ...[
              const SizedBox(height: 8),
              Text('${trip['trip_no']} · ${trip['customer']}', style: const TextStyle(fontWeight: FontWeight.w700, color: OppahTheme.ink)),
              if ((t['open_trips'] ?? 0) > 1)
                Text(tr('trk_more_open').replaceAll('{n}', '${t['open_trips']}'), style: const TextStyle(fontSize: 12.5, color: OppahTheme.yellowInk)),
            ],
            const SizedBox(height: 6),
            Row(children: [
              Icon(Icons.place_outlined, size: 16, color: noSignal ? OppahTheme.red : OppahTheme.muted),
              const SizedBox(width: 4),
              Expanded(
                child: Text(
                  seen == null ? tr('trk_never_seen') : '${tr('trk_seen')} ${ago(seen['minutes'])}${seen['speed'] != null && (seen['speed'] as num) > 0 ? ' · ${(seen['speed'] as num).round()} km/h' : ''}',
                  style: TextStyle(fontSize: 13, color: noSignal ? OppahTheme.red : OppahTheme.muted, fontWeight: noSignal ? FontWeight.w700 : FontWeight.w500),
                ),
              ),
            ]),
            const Divider(height: 18),
            Row(children: [
              Expanded(
                child: Text('${tr('trips')}: ${t['trips'] ?? 0}  ·  ${tr('net_profit')}: ${money(t['net'])}',
                    style: TextStyle(fontWeight: FontWeight.w700, color: (t['net'] as num? ?? 0) < 0 ? OppahTheme.red : OppahTheme.ink)),
              ),
              if (t['phone'] != null)
                IconButton.filledTonal(
                  tooltip: tr('call'),
                  onPressed: () => launchUrl(Uri.parse('tel:${t['phone']}')),
                  icon: const Icon(Icons.call, size: 20),
                ),
            ]),
          ]),
        ),
      ),
    );
  }

  /* ------------------------------------------------------------ Safari */

  Widget _tripsTab() {
    final trips = List<Map<String, dynamic>>.from(_data!['trips'] ?? []);
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
        if (trips.isEmpty)
          EmptyNote(Icons.route_outlined, tr('trk_no_trips'))
        else
          for (final t in trips)
            Card(
              child: ListTile(
                onTap: () => _openTrip(t['id']),
                contentPadding: const EdgeInsets.fromLTRB(14, 6, 10, 6),
                title: Row(children: [
                  Expanded(child: Text('${t['trip_no']}', style: const TextStyle(fontWeight: FontWeight.w800, color: OppahTheme.ink))),
                  if (t['open'] == true) _pill(tr('trk_on_road'), OppahTheme.green, OppahTheme.greenSoft),
                ]),
                subtitle: Text('${t['date']} · ${t['plate'] ?? '-'}\n${t['customer']}', style: const TextStyle(color: OppahTheme.muted)),
                isThreeLine: true,
                trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                  Text(money(t['net']), style: TextStyle(fontWeight: FontWeight.w900, fontSize: 16, color: (t['net'] as num? ?? 0) < 0 ? OppahTheme.red : OppahTheme.green)),
                  Text('${tr('trk_income')} ${money(t['sales'])}', style: const TextStyle(fontSize: 12, color: OppahTheme.muted)),
                ]),
              ),
            ),
      ]),
    );
  }

  /* ------------------------------------------------------------ Ramani */

  Widget _mapTab() {
    final m = _map ?? {};
    final points = List<Map<String, dynamic>>.from(m['points'] ?? []);
    final last = List<Map<String, dynamic>>.from(m['last_seen'] ?? []);
    final trucks = List<Map<String, dynamic>>.from(m['trucks'] ?? []);
    String? plate;
    for (final t in trucks) {
      if (t['id'] == _mapTruck) plate = '${t['plate']}';
    }
    return Column(children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 6, 16, 6),
        child: Row(children: [
          PopupMenuButton<int?>(
            onSelected: (id) {
              setState(() => _mapTruck = id == -1 ? null : id);
              _load();
            },
            itemBuilder: (_) => [
              PopupMenuItem(value: -1, child: Text(tr('trk_all_trucks'))),
              for (final t in trucks) PopupMenuItem(value: t['id'] as int, child: Text('${t['plate']}')),
            ],
            child: Chip(
              avatar: const Icon(Icons.local_shipping_outlined, size: 18),
              label: Text(plate ?? tr('trk_all_trucks')),
              deleteIcon: const Icon(Icons.arrow_drop_down),
              onDeleted: null,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(tr('trk_points').replaceAll('{n}', '${points.length}'),
                textAlign: TextAlign.end, style: const TextStyle(fontSize: 13, color: OppahTheme.muted)),
          ),
        ]),
      ),
      Expanded(
        child: points.isEmpty
            ? EmptyNote(Icons.map_outlined, tr('trk_no_points'), hint: tr('trk_no_points_hint'))
            : TripsMap(points: points, lastSeen: last, onTripTap: _openTrip),
      ),
    ]);
  }
}

/* ------------------------------------------------------------- shared */

Widget _pill(String text, Color ink, Color bg) => Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(20)),
      child: Text(text, style: TextStyle(color: ink, fontWeight: FontWeight.w800, fontSize: 12.5)),
    );

/// "5 min ago" / "3 h ago" / "2 days ago".
String ago(dynamic minutes) {
  final m = (minutes as num?)?.toInt() ?? 0;
  if (m < 1) return tr('trk_just_now');
  if (m < 60) return tr('trk_min_ago').replaceAll('{n}', '$m');
  if (m < 60 * 48) return tr('trk_h_ago').replaceAll('{n}', '${m ~/ 60}');
  return tr('trk_d_ago').replaceAll('{n}', '${m ~/ (60 * 24)}');
}

/// OpenStreetMap with one line per trip and a truck marker at the newest
/// point of each truck (the same picture as the portal's Trips Map).
class TripsMap extends StatelessWidget {
  final List<Map<String, dynamic>> points;
  final List<Map<String, dynamic>> lastSeen;
  final void Function(dynamic routeId)? onTripTap;

  const TripsMap({super.key, required this.points, this.lastSeen = const [], this.onTripTap});

  static LatLng _at(Map p) => LatLng((p['lat'] as num).toDouble(), (p['lng'] as num).toDouble());

  @override
  Widget build(BuildContext context) {
    final byRoute = <dynamic, List<Map<String, dynamic>>>{};
    for (final p in points) {
      byRoute.putIfAbsent(p['route_id'], () => []).add(p);
    }
    final routes = byRoute.keys.toList();
    Color colorOf(dynamic routeId) => _routeColors[routes.indexOf(routeId) % _routeColors.length];
    final all = points.map(_at).toList();
    final ends = lastSeen.isNotEmpty ? lastSeen : [for (final r in byRoute.values) r.last];

    return FlutterMap(
      options: MapOptions(
        initialCameraFit: all.length > 1
            ? CameraFit.coordinates(coordinates: all, padding: const EdgeInsets.all(48), maxZoom: 14)
            : null,
        initialCenter: all.isEmpty ? const LatLng(-6.4, 35.0) : all.first,
        initialZoom: all.isEmpty ? 5.5 : 13,
        interactionOptions: const InteractionOptions(flags: InteractiveFlag.all & ~InteractiveFlag.rotate),
      ),
      children: [
        TileLayer(urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', userAgentPackageName: 'tz.co.oppah.oppah_app'),
        PolylineLayer(polylines: [
          for (final r in routes)
            if (byRoute[r]!.length > 1) Polyline(points: byRoute[r]!.map(_at).toList(), color: colorOf(r).withValues(alpha: 0.8), strokeWidth: 4),
        ]),
        MarkerLayer(markers: [
          // Where each trip started.
          for (final r in routes)
            Marker(
              point: _at(byRoute[r]!.first),
              width: 14,
              height: 14,
              child: Container(decoration: BoxDecoration(color: Colors.white, shape: BoxShape.circle, border: Border.all(color: colorOf(r), width: 3))),
            ),
          for (final p in ends)
            Marker(
              point: _at(p),
              width: 120,
              height: 58,
              alignment: Alignment.topCenter,
              child: GestureDetector(
                onTap: () => _details(context, p, colorOf(p['route_id'])),
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: colorOf(p['route_id']), borderRadius: BorderRadius.circular(8)),
                    child: Text('${p['plate'] ?? '?'}', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 12)),
                  ),
                  Icon(Icons.local_shipping, color: colorOf(p['route_id']), size: 28),
                ]),
              ),
            ),
        ]),
        // OpenStreetMap asks every map to credit it.
        Align(
          alignment: Alignment.bottomRight,
          child: Container(
            margin: const EdgeInsets.all(6),
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
            color: Colors.white70,
            child: const Text('© OpenStreetMap', style: TextStyle(fontSize: 10.5, color: OppahTheme.muted)),
          ),
        ),
      ],
    );
  }

  void _details(BuildContext context, Map<String, dynamic> p, Color color) {
    showModalBottomSheet(
      context: context,
      showDragHandle: true,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Icon(Icons.local_shipping, color: color),
            const SizedBox(width: 8),
            Text('${p['plate'] ?? '?'}', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900)),
          ]),
          const SizedBox(height: 8),
          Line(tr('trk_trip'), '${p['trip_no'] ?? '-'}'),
          Line(tr('trk_last_point'), '${p['time']}'),
          if (p['speed'] != null) Line(tr('trk_speed'), '${(p['speed'] as num).round()} km/h'),
          Line(tr('trk_event'), tr('trk_ev_${p['event']}')),
          if (onTripTap != null) ...[
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: () {
                  Navigator.pop(ctx);
                  onTripTap!(p['route_id']);
                },
                icon: const Icon(Icons.route),
                label: Text(tr('trk_open_trip')),
              ),
            ),
          ],
        ]),
      ),
    );
  }
}

/* --------------------------------------------------------------- trip */

class TripScreen extends StatefulWidget {
  final dynamic id;

  const TripScreen({super.key, required this.id});

  @override
  State<TripScreen> createState() => _TripScreenState();
}

class _TripScreenState extends State<TripScreen> {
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
      final res = await Session.api.get('admin/trucks/trips/${widget.id}');
      if (mounted) setState(() => _data = res);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _data;
    return Scaffold(
      appBar: AppBar(title: Text(d == null ? tr('trk_trip') : '${d['trip_no']}')),
      body: Loader(
        loading: _loading,
        error: _error,
        onRetry: _load,
        child: d == null ? const SizedBox() : RefreshIndicator(onRefresh: _load, child: _body(d)),
      ),
    );
  }

  Widget _body(Map<String, dynamic> d) {
    final t = Map<String, dynamic>.from(d['totals'] ?? {});
    final going = Map<String, dynamic>.from(d['going'] ?? {});
    final back = Map<String, dynamic>.from(d['return'] ?? {});
    final plans = List<Map<String, dynamic>>.from(d['plans'] ?? []);
    final expenses = List<Map<String, dynamic>>.from(d['expenses'] ?? []);
    final points = List<Map<String, dynamic>>.from(d['points'] ?? []);
    final net = (t['net'] as num? ?? 0);
    return ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 28), children: [
      Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              const Icon(Icons.local_shipping, color: _orange),
              const SizedBox(width: 8),
              Expanded(child: Text('${d['plate'] ?? '-'}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900))),
              d['open'] == true
                  ? _pill(tr('trk_on_road'), OppahTheme.green, OppahTheme.greenSoft)
                  : _pill(d['status'] == 'submitted' ? tr('trk_done') : '${d['status'] ?? '-'}', OppahTheme.muted, OppahTheme.soft),
            ]),
            const SizedBox(height: 4),
            Text('${d['date']} · ${tr('trk_driver')}: ${d['driver'] ?? tr('trk_no_driver')}', style: const TextStyle(color: OppahTheme.muted)),
            if (d['phone'] != null) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(
                onPressed: () => launchUrl(Uri.parse('tel:${d['phone']}')),
                icon: const Icon(Icons.call),
                label: Text('${tr('call')} ${d['phone']}'),
              ),
            ],
          ]),
        ),
      ),
      if (points.isNotEmpty) ...[
        const SizedBox(height: 8),
        ClipRRect(
          borderRadius: BorderRadius.circular(16),
          child: SizedBox(height: 240, child: TripsMap(points: points, lastSeen: [points.last])),
        ),
      ],
      _section(tr('trk_income'), Icons.payments_outlined),
      Card(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
          child: Column(children: [
            Line(tr('trk_going'), money(going['fee']), hint: going['customer']?.toString()),
            Line(tr('trk_return'), money(back['fee']), hint: back['customer']?.toString()),
            const Divider(),
            Line(tr('trk_income'), money(t['sales']), bold: true),
          ]),
        ),
      ),
      _section('${tr('trk_route_cost')} (${plans.length})', Icons.local_gas_station_outlined),
      if (plans.isEmpty)
        _none()
      else
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
            child: Column(children: [
              for (final p in plans)
                Line('${p['from'] ?? '-'} → ${p['to'] ?? '-'}', money(p['amount']),
                    hint: '${qtyText((p['km'] as num?) ?? 0)} km · ${qtyText((p['litres'] as num?) ?? 0)} L${p['by'] != null ? ' · ${p['by']}' : ''}'),
            ]),
          ),
        ),
      _section('${tr('trk_expenses')} (${expenses.length})', Icons.receipt_long_outlined),
      if (expenses.isEmpty)
        _none()
      else
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
            child: Column(children: [
              for (final e in expenses)
                Line('${e['name']}', money(e['amount']),
                    hint: [e['note'], e['date'], e['by']].where((x) => x != null && '$x'.trim().isNotEmpty).join(' · ')),
            ]),
          ),
        ),
      const SizedBox(height: 14),
      Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(color: net < 0 ? const Color(0xFFFBE9E7) : OppahTheme.greenSoft, borderRadius: BorderRadius.circular(16)),
        child: Column(children: [
          Line(tr('trk_income'), money(t['sales'])),
          Line('− ${tr('trk_route_cost')}', money(t['cost'])),
          Line('− ${tr('trk_expenses')}', money(t['expenses'])),
          const Divider(),
          Line(tr('net_profit'), '${tr('tsh')} ${money(net)}', bold: true, color: net < 0 ? OppahTheme.red : OppahTheme.green),
        ]),
      ),
    ]);
  }

  Widget _section(String text, IconData icon) => Padding(
        padding: const EdgeInsets.only(top: 18, bottom: 6),
        child: Row(children: [
          Icon(icon, size: 20, color: OppahTheme.ink),
          const SizedBox(width: 6),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: OppahTheme.ink))),
        ]),
      );

  Widget _none() => Padding(
        padding: const EdgeInsets.symmetric(vertical: 6),
        child: Text(tr('trk_none_yet'), style: const TextStyle(color: OppahTheme.muted)),
      );
}
