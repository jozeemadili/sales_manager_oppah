import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api.dart';
import '../i18n.dart';
import '../session.dart';
import '../theme.dart';
import '../widgets/avatar.dart';
import '../widgets/common.dart';
import '../widgets/skeleton.dart';

/// Pieces shared by the Mbao cashier screens.

/// Cashiers cannot change anything after End Day (admins can).
bool get dayLocked => Session.dayClosed && !Session.canSwitchStore;

/// API prefix of the selling screens: Hardware cashiers use `hardware/`,
/// everyone else `mbao/`. Both answer in the same shape.
String get shopApi => Session.homeKind == 'hardware' ? 'hardware' : 'mbao';

/// "1,250,000" -> 1250000
double parseMoney(String text) => double.tryParse(text.replaceAll(',', '').trim()) ?? 0;

/// Adds thousands commas while typing money.
class MoneyFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue oldValue, TextEditingValue newValue) {
    final digits = newValue.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return const TextEditingValue(text: '');
    final text = money(int.parse(digits.length > 15 ? digits.substring(0, 15) : digits));
    return TextEditingValue(text: text, selection: TextSelection.collapsed(offset: text.length));
  }
}

/// Big money input with TSh prefix.
class MoneyField extends StatelessWidget {
  final TextEditingController controller;
  final String label;
  final ValueChanged<String>? onChanged;
  final bool autofocus;
  final String? errorText;

  const MoneyField({super.key, required this.controller, required this.label, this.onChanged, this.autofocus = false, this.errorText});

  @override
  Widget build(BuildContext context) => TextField(
        controller: controller,
        autofocus: autofocus,
        keyboardType: TextInputType.number,
        inputFormatters: [MoneyFormatter()],
        onChanged: onChanged,
        style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700),
        decoration: InputDecoration(labelText: label, prefixText: '${tr('tsh')} ', errorText: errorText),
      );
}

/// Quantity input that accepts decimals (some timber is sold by length).
double parseQty(String text) => double.tryParse(text.replaceAll(',', '.').trim()) ?? 0;

String qtyText(num q) => q == q.roundToDouble() ? q.toInt().toString() : q.toString();

/// One line of a sale or invoice being prepared.
class CartLine {
  final Map<String, dynamic> product;
  double qty;
  double price;

  CartLine(this.product, {this.qty = 1}) : price = (product['price'] as num).toDouble();

  int get id => product['id'] as int;
  String get name => '${product['name']}';
  double get normalPrice => (product['price'] as num).toDouble();
  double get stock => (product['stock'] as num).toDouble();
  double get total => qty * price;
  bool get discounted => price < normalPrice;
  bool get raised => price > normalPrice;
  bool get priceChanged => price != normalPrice;
}

/// Opens WhatsApp with a message, to [phone] (255...) or letting the user pick the chat.
Future<void> shareOnWhatsApp(BuildContext context, String text, {String? phone}) async {
  final uri = Uri.parse('https://wa.me/${phone ?? ''}?text=${Uri.encodeComponent(text)}');
  if (!await launchUrl(uri, mode: LaunchMode.externalApplication) && context.mounted) {
    toast(context, tr('no_whatsapp'), error: true);
  }
}

/// Loading / error / retry wrapper for screens that load from the server.
class Loader extends StatelessWidget {
  final bool loading;
  final String? error;
  final VoidCallback onRetry;
  final Widget child;

  const Loader({super.key, required this.loading, required this.error, required this.onRetry, required this.child});

  @override
  Widget build(BuildContext context) {
    if (loading) return const SkeletonList();
    if (error != null) {
      final offline = error == tr('err_offline') || error == tr('err_slow');
      return LayoutBuilder(
        builder: (context, box) => SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: box.maxHeight),
            child: Center(
              child: Padding(
                padding: const EdgeInsets.all(28),
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Container(
                    width: 76,
                    height: 76,
                    decoration: BoxDecoration(color: OppahTheme.red.withValues(alpha: .10), shape: BoxShape.circle),
                    child: Icon(offline ? Icons.wifi_off_rounded : Icons.cloud_off_rounded, size: 34, color: OppahTheme.red),
                  ),
                  const SizedBox(height: 18),
                  Text(tr('load_failed'), textAlign: TextAlign.center, style: OppahTheme.outfit(size: 18)),
                  const SizedBox(height: 6),
                  Text(error!, textAlign: TextAlign.center, style: const TextStyle(fontSize: 15, color: OppahTheme.muted, height: 1.4)),
                  const SizedBox(height: 20),
                  OutlinedButton.icon(
                    onPressed: onRetry,
                    icon: const Icon(Icons.refresh),
                    label: Text(tr('try_again')),
                    style: OutlinedButton.styleFrom(minimumSize: const Size(150, 48), foregroundColor: OppahTheme.ink),
                  ),
                ]),
              ),
            ),
          ),
        ),
      );
    }
    return child;
  }
}

/// Empty state: an icon in a soft green circle, a title, a hint and, when
/// given, one button that starts the next step.
class EmptyNote extends StatelessWidget {
  final IconData icon;
  final String text;
  final String? hint;
  final String? actionLabel;
  final VoidCallback? onAction;

  const EmptyNote(this.icon, this.text, {super.key, this.hint, this.actionLabel, this.onAction});

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 36, horizontal: 24),
        child: Column(children: [
          Container(
            width: 76,
            height: 76,
            decoration: const BoxDecoration(color: OppahTheme.greenSoft, shape: BoxShape.circle),
            child: Icon(icon, size: 34, color: OppahTheme.green),
          ),
          const SizedBox(height: 16),
          Text(text, textAlign: TextAlign.center, style: OppahTheme.outfit(size: 18)),
          if (hint != null) ...[
            const SizedBox(height: 6),
            Text(hint!, textAlign: TextAlign.center, style: const TextStyle(color: OppahTheme.muted, fontSize: 14.5, height: 1.4)),
          ],
          if (actionLabel != null && onAction != null) ...[
            const SizedBox(height: 18),
            FilledButton.icon(
              onPressed: onAction,
              icon: const Icon(Icons.add),
              label: Text(actionLabel!),
              style: FilledButton.styleFrom(minimumSize: const Size(170, 50)),
            ),
          ],
        ]),
      );
}

/// Label + value row used on summaries and receipts.
class Line extends StatelessWidget {
  final String label;
  final String value;
  final bool bold;
  final Color? color;
  final String? hint;

  const Line(this.label, this.value, {super.key, this.bold = false, this.color, this.hint});

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 6),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(label, style: TextStyle(fontSize: 15, fontWeight: bold ? FontWeight.w700 : FontWeight.w500, color: OppahTheme.ink)),
              if (hint != null) Text(hint!, style: const TextStyle(fontSize: 12.5, color: OppahTheme.muted)),
            ]),
          ),
          const SizedBox(width: 12),
          Text(value, style: TextStyle(fontSize: bold ? 18 : 15.5, fontWeight: bold ? FontWeight.w800 : FontWeight.w600, color: color ?? OppahTheme.ink)),
        ]),
      );
}

/// Full-screen product search; returns the picked product map.
class ProductPicker extends StatefulWidget {
  /// Hide products with nothing in stock (selling); show all for the stock list.
  final bool onlyInStock;
  final String? title;

  const ProductPicker({super.key, this.onlyInStock = true, this.title});

  static Future<Map<String, dynamic>?> open(BuildContext context) =>
      Navigator.of(context).push<Map<String, dynamic>>(MaterialPageRoute(builder: (_) => const ProductPicker()));

  @override
  State<ProductPicker> createState() => _ProductPickerState();
}

class _ProductPickerState extends State<ProductPicker> {
  final _search = TextEditingController();
  Timer? _debounce;
  List<Map<String, dynamic>> _products = [];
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
      _loading = _products.isEmpty;
      _error = null;
    });
    try {
      final res = await Session.api.get('$shopApi/products', {'q': _search.text.trim()});
      if (!mounted) return;
      setState(() => _products = List<Map<String, dynamic>>.from(res['products'] ?? []));
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final list = widget.onlyInStock ? _products.where((p) => (p['stock'] as num) > 0).toList() : _products;
    return Scaffold(
      appBar: AppBar(title: Text(widget.title ?? tr('add_item'))),
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
          child: TextField(
            controller: _search,
            autofocus: widget.onlyInStock,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(hintText: tr('search_product'), prefixIcon: const Icon(Icons.search)),
            onChanged: (_) {
              _debounce?.cancel();
              _debounce = Timer(const Duration(milliseconds: 350), _load);
            },
          ),
        ),
        Expanded(
          child: Loader(
            loading: _loading,
            error: _error,
            onRetry: _load,
            child: list.isEmpty
                ? ListView(children: [EmptyNote(Icons.search_off, tr('nothing_found'))])
                : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView.separated(
                      padding: const EdgeInsets.only(bottom: 24),
                      itemCount: list.length,
                      separatorBuilder: (_, _) => const Divider(height: 1, indent: 16, endIndent: 16),
                      itemBuilder: (context, i) => _tile(list[i]),
                    ),
                  ),
          ),
        ),
      ]),
    );
  }

  Widget _tile(Map<String, dynamic> p) {
    final stock = (p['stock'] as num).toDouble();
    final out = stock <= 0;
    return ListTile(
      minTileHeight: 64,
      onTap: widget.onlyInStock ? () => Navigator.pop(context, p) : null,
      leading: InitialsAvatar('${p['name']}', size: 44),
      title: Text('${p['name']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w700)),
      subtitle: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(
          out ? tr('out_of_stock') : '${tr('in_stock')}: ${qtyText(stock)} ${p['unit'] ?? ''}',
          style: TextStyle(color: out ? OppahTheme.red : OppahTheme.muted, fontWeight: out ? FontWeight.w600 : FontWeight.w400),
        ),
        // Sold and paid for, but the customer has not taken them (Excess).
        if (((p['in_yard'] ?? 0) as num) > 0)
          Text('+${qtyText(p['in_yard'] as num)} ${tr('in_yard_sold')}', style: const TextStyle(color: Color(0xFFB85C12), fontWeight: FontWeight.w600, fontSize: 13)),
      ]),
      trailing: Text('${tr('tsh')} ${money(p['price'])}', style: OppahTheme.outfit(size: 16, weight: FontWeight.w600, color: OppahTheme.green)),
    );
  }
}

/// Card showing one cart line with − / + and tap-to-edit.
class CartLineCard extends StatelessWidget {
  final CartLine line;
  final VoidCallback onChanged;
  final VoidCallback onRemove;
  final bool priceEditable;

  /// A row inside a shared card (Uza) instead of its own card.
  final bool flat;

  const CartLineCard({super.key, required this.line, required this.onChanged, required this.onRemove, this.priceEditable = true, this.flat = false});

  @override
  Widget build(BuildContext context) {
    final body = _body(context);
    return flat ? body : Card(child: body);
  }

  Widget _body(BuildContext context) {
    final over = line.qty > line.stock;
    return Padding(
        padding: const EdgeInsets.fromLTRB(14, 10, 6, 10),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            InitialsAvatar(line.name, size: 38),
            const SizedBox(width: 10),
            Expanded(child: Text(line.name, style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w700))),
            IconButton(onPressed: onRemove, icon: const Icon(Icons.close, color: OppahTheme.muted), tooltip: tr('remove')),
          ]),
          Row(children: [
            _round(Icons.remove, line.qty > 1 ? () { line.qty = (line.qty - 1).clamp(1, double.infinity); onChanged(); } : null),
            InkWell(
              onTap: () => _editQty(context),
              child: Container(
                constraints: const BoxConstraints(minWidth: 56),
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                alignment: Alignment.center,
                child: Text(qtyText(line.qty), style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: over ? OppahTheme.red : OppahTheme.ink)),
              ),
            ),
            _round(Icons.add, () { line.qty += 1; onChanged(); }),
            const Spacer(),
            InkWell(
              onTap: priceEditable ? () => _editPrice(context) : null,
              borderRadius: BorderRadius.circular(8),
              child: Padding(
                padding: const EdgeInsets.all(8),
                child: Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                  Text('× ${money(line.price)}${priceEditable ? '  ✎' : ''}',
                      style: TextStyle(color: line.discounted ? OppahTheme.yellowInk : (line.raised ? OppahTheme.green : OppahTheme.muted), fontWeight: FontWeight.w600)),
                  Text('${tr('tsh')} ${money(line.total)}', style: OppahTheme.outfit(size: 18)),
                ]),
              ),
            ),
          ]),
          if (over) Text('${tr('more_than_stock')} (${qtyText(line.stock)} ${tr('stock_left')})', style: const TextStyle(color: OppahTheme.red, fontSize: 13)),
          if (line.discounted)
            Text('${tr('discount')}: ${money(line.normalPrice - line.price)} × ${qtyText(line.qty)}', style: const TextStyle(color: OppahTheme.yellowInk, fontSize: 13)),
          if (line.raised)
            Text('${tr('price_up')}: +${money(line.price - line.normalPrice)} × ${qtyText(line.qty)}', style: const TextStyle(color: OppahTheme.green, fontSize: 13)),
        ]),
    );
  }

  Widget _round(IconData icon, VoidCallback? onTap) => IconButton.filledTonal(
        onPressed: onTap,
        icon: Icon(icon),
        iconSize: 24,
        style: IconButton.styleFrom(minimumSize: const Size(46, 46)),
      );

  Future<void> _editQty(BuildContext context) async {
    final c = TextEditingController(text: qtyText(line.qty));
    final v = await _ask(context, line.name, TextField(
      controller: c,
      autofocus: true,
      keyboardType: const TextInputType.numberWithOptions(decimal: true),
      style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700),
      decoration: InputDecoration(labelText: tr('qty'), helperText: '${tr('in_stock')}: ${qtyText(line.stock)}'),
    ), () => parseQty(c.text));
    if (v != null && v > 0) {
      line.qty = v;
      onChanged();
    }
  }

  Future<void> _editPrice(BuildContext context) async {
    final c = TextEditingController(text: money(line.price));
    final v = await _ask(context, tr('edit_price'), Column(mainAxisSize: MainAxisSize.min, children: [
      MoneyField(controller: c, label: tr('price'), autofocus: true),
      const SizedBox(height: 8),
      Text('${tr('price_normal')}: ${money(line.normalPrice)}', style: const TextStyle(color: OppahTheme.muted)),
    ]), () => parseMoney(c.text));
    if (v == null || v <= 0 || !context.mounted) return;
    // Far above the normal price is usually a typo (an extra 0): ask first.
    if (line.normalPrice > 0 && v > line.normalPrice * 2) {
      final ok = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(tr('price_high_q')),
          content: Text('${tr('tsh')} ${money(v)}\n${tr('price_normal')}: ${tr('tsh')} ${money(line.normalPrice)}'),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context, false), child: Text(tr('cancel'))),
            FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr('yes_price'))),
          ],
        ),
      );
      if (ok != true) return;
    }
    line.price = v;
    onChanged();
  }

  Future<double?> _ask(BuildContext context, String title, Widget field, double Function() read) => showDialog<double>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(title),
          content: field,
          actions: [
            TextButton(onPressed: () => Navigator.pop(context), child: Text(tr('cancel'))),
            FilledButton(onPressed: () => Navigator.pop(context, read()), style: FilledButton.styleFrom(minimumSize: const Size(100, 48)), child: Text(tr('done'))),
          ],
        ),
      );
}
