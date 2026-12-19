import 'package:flutter/material.dart';

import 'theme.dart';

/// Home screen buttons. The server says which keys a role gets; the app owns
/// the icon, colour and the portal page used until the app screen exists.
class TileInfo {
  final IconData icon;
  final Color color;
  final String portalPath;

  const TileInfo(this.icon, this.color, this.portalPath);
}

const _green = OppahTheme.green;
const _blue = OppahTheme.blue;
const _orange = Color(0xFFB85C12);
const _purple = Color(0xFF6A4BB5);
const _teal = Color(0xFF0F7C80);
const _red = OppahTheme.red;

const Map<String, TileInfo> tileInfo = {
  'sell': TileInfo(Icons.point_of_sale, _green, '/v1/quick-sale/mbao'),
  'invoice': TileInfo(Icons.receipt_long, _blue, '/v1/dashboard'),
  'payment': TileInfo(Icons.payments_outlined, _teal, '/v1/dashboard'),
  'customers': TileInfo(Icons.people_alt_outlined, _purple, '/v1/customers/management'),
  'expense': TileInfo(Icons.account_balance_wallet_outlined, _orange, '/v1/expenses/daily'),
  'stock': TileInfo(Icons.inventory_2_outlined, _purple, '/v1/dashboard'),
  'end_day': TileInfo(Icons.nightlight_round, _red, '/v1/dashboard'),
  'profit': TileInfo(Icons.trending_up, _green, '/v1/profit/report'),
  'top_products': TileInfo(Icons.emoji_events_outlined, _blue, '/v1/top-products'),
  'trips': TileInfo(Icons.local_shipping_outlined, _blue, '/v1/dashboard'),
  'start_trip': TileInfo(Icons.add_road, _green, '/v1/dashboard'),
  'trip_expense': TileInfo(Icons.local_gas_station_outlined, _orange, '/v1/dashboard'),
  'today': TileInfo(Icons.today, _green, '/v1/dashboard-overview'),
  'stores': TileInfo(Icons.storefront_outlined, _purple, '/v1/dashboard'),
  'debts': TileInfo(Icons.request_quote_outlined, _red, '/v1/dashboard'),
  'excess': TileInfo(Icons.inventory_2_outlined, _orange, '/v1/reports/excess'),
  'approvals': TileInfo(Icons.task_alt, _teal, '/v1/dashboard'),
  'reports': TileInfo(Icons.bar_chart, _blue, '/v1/dashboard'),
  'trucks': TileInfo(Icons.map_outlined, _orange, '/v1/dashboard'),
  'users': TileInfo(Icons.manage_accounts_outlined, _red, '/v1/dashboard'),
};

/// Hardware cashiers use the Hardware pages of the portal.
const Map<String, String> _hardwarePaths = {'sell': '/v1/quick-sale', 'profit': '/v1/profit/report/tuli', 'top_products': '/v1/top-products/tuli'};

String portalPathFor(String key, String homeKind) =>
    (homeKind == 'hardware' ? _hardwarePaths[key] : null) ?? infoFor(key).portalPath;

TileInfo infoFor(String key) => tileInfo[key] ?? const TileInfo(Icons.apps, OppahTheme.muted, '/v1/dashboard');
