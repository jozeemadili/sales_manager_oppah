import 'package:flutter/material.dart';

import '../i18n.dart';
import '../session.dart';
import '../theme.dart';

/// Pieces shared by the owner (admin) screens.

/// Mbao stores the admin can see (loaded once per app run).
class AdminStores {
  static List<Map<String, dynamic>>? _cache;

  static Future<List<Map<String, dynamic>>> load() async {
    if (_cache != null) return _cache!;
    final res = await Session.api.get('admin/stores');
    return _cache = List<Map<String, dynamic>>.from(res['stores'] ?? []);
  }

  static String nameOf(int? id) {
    if (id == null) return tr('all_stores');
    final s = (_cache ?? []).firstWhere((s) => s['id'] == id, orElse: () => {});
    return '${s['name'] ?? tr('all_stores')}';
  }
}

/// "Maduka yote ▾" chip that opens a list of Mbao stores. null = every store.
class StorePickerChip extends StatelessWidget {
  final int? storeId;
  final ValueChanged<int?> onChanged;

  const StorePickerChip({super.key, required this.storeId, required this.onChanged});

  Future<void> _pick(BuildContext context) async {
    final stores = await AdminStores.load();
    if (!context.mounted) return;
    final picked = await showModalBottomSheet<int>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (context) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 20, 8, 8),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Text(tr('switch_store'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            for (final s in [<String, dynamic>{'id': 0, 'name': tr('all_stores')}, ...stores])
              ListTile(
                minTileHeight: 56,
                leading: Icon(s['id'] == 0 ? Icons.store_mall_directory_outlined : Icons.storefront_outlined, color: OppahTheme.green),
                title: Text('${s['name']}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w600)),
                trailing: (s['id'] == 0 ? storeId == null : s['id'] == storeId) ? const Icon(Icons.check_circle, color: OppahTheme.green) : null,
                onTap: () => Navigator.pop(context, s['id'] as int),
              ),
          ]),
        ),
      ),
    );
    if (picked != null) onChanged(picked == 0 ? null : picked);
  }

  @override
  Widget build(BuildContext context) => ActionChip(
        avatar: const Icon(Icons.storefront_outlined, size: 18, color: OppahTheme.green),
        label: Row(mainAxisSize: MainAxisSize.min, children: [
          Text(AdminStores.nameOf(storeId), style: const TextStyle(fontWeight: FontWeight.w700)),
          const Icon(Icons.arrow_drop_down, size: 20),
        ]),
        onPressed: () => _pick(context),
      );
}

/// Words for a module key: all / mbao / hardware / trucks.
String moduleName(String m) => tr('module_$m');

const Map<String, IconData> moduleIcons = {
  'all': Icons.apps,
  'mbao': Icons.forest_outlined,
  'hardware': Icons.hardware_outlined,
  'trucks': Icons.local_shipping_outlined,
};
