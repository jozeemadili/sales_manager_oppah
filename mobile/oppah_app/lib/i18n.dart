import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Swahili first, English on request. Every word the app shows lives here,
/// so a missing translation is easy to spot.
class Lang {
  static final ValueNotifier<String> code = ValueNotifier('sw');

  static bool get isSwahili => code.value == 'sw';

  static Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    code.value = prefs.getString('lang') ?? 'sw';
  }

  /// True until the user has picked a language once.
  static Future<bool> needsChoice() async => !(await SharedPreferences.getInstance()).containsKey('lang');

  static Future<void> set(String value) async {
    code.value = value;
    await (await SharedPreferences.getInstance()).setString('lang', value);
  }
}

String tr(String key) => (_words[key] ?? const {})[Lang.code.value] ?? _words[key]?['en'] ?? key;

/// Server messages come as "English / Kiswahili": keep the user's half.
String pickLanguage(String text) {
  final parts = text.split(' / ');
  if (parts.length != 2) return text;
  return Lang.isSwahili ? parts[1].trim() : parts[0].trim();
}

const Map<String, Map<String, String>> _words = {
  // Language
  'choose_language': {'sw': 'Chagua lugha', 'en': 'Choose your language'},
  'continue': {'sw': 'Endelea', 'en': 'Continue'},

  // Login
  'login_title': {'sw': 'Karibu Oppah', 'en': 'Welcome to Oppah'},
  'login_hint': {'sw': 'Ingia kwa akaunti yako ya portal', 'en': 'Log in with your portal account'},
  'login_field': {'sw': 'Namba ya simu au barua pepe', 'en': 'Phone number or email'},
  'login_field_example': {'sw': 'mfano 0712 345 678', 'en': 'e.g. 0712 345 678'},
  'password': {'sw': 'Nenosiri', 'en': 'Password'},
  'login_button': {'sw': 'Ingia', 'en': 'Log in'},
  'need_login': {'sw': 'Weka namba ya simu au barua pepe', 'en': 'Enter your phone number or email'},
  'need_password': {'sw': 'Weka nenosiri', 'en': 'Enter your password'},
  'forgot_password': {'sw': 'Umesahau nenosiri? Muulize msimamizi wako.', 'en': 'Forgot your password? Ask your admin.'},

  // PIN
  'pin_create': {'sw': 'Tengeneza PIN yako', 'en': 'Create your PIN'},
  'pin_create_hint': {'sw': 'Namba 4 utakazotumia kufungua programu kila siku', 'en': '4 numbers you will use to open the app every day'},
  'pin_confirm': {'sw': 'Rudia PIN', 'en': 'Enter the PIN again'},
  'pin_confirm_hint': {'sw': 'Hakikisha umeikumbuka', 'en': 'To make sure you remember it'},
  'pin_mismatch': {'sw': 'PIN hazilingani. Anza tena.', 'en': 'The PINs do not match. Start again.'},
  'pin_too_easy': {'sw': 'PIN hii ni rahisi mno. Chagua nyingine.', 'en': 'This PIN is too easy to guess. Choose another.'},
  'pin_enter': {'sw': 'Weka PIN yako', 'en': 'Enter your PIN'},
  'pin_wrong': {'sw': 'PIN si sahihi. Majaribio yaliyobaki:', 'en': 'Wrong PIN. Tries left:'},
  'pin_locked_out': {'sw': 'Umekosea PIN mara nyingi. Ingia tena kwa nenosiri.', 'en': 'Too many wrong PINs. Log in again with your password.'},
  'pin_forgot': {'sw': 'Umesahau PIN? Ingia kwa nenosiri', 'en': 'Forgot PIN? Log in with password'},
  'pin_saved': {'sw': 'PIN imehifadhiwa', 'en': 'PIN saved'},
  'use_fingerprint': {'sw': 'Tumia alama ya kidole', 'en': 'Use fingerprint'},
  'fingerprint_question': {'sw': 'Ufungue programu kwa alama ya kidole?', 'en': 'Open the app with your fingerprint?'},
  'fingerprint_hint': {'sw': 'Ni haraka zaidi. PIN bado itafanya kazi.', 'en': 'It is faster. Your PIN still works too.'},
  'fingerprint_reason': {'sw': 'Fungua Oppah', 'en': 'Unlock Oppah'},
  'yes_use_it': {'sw': 'Ndiyo, tumia', 'en': 'Yes, use it'},
  'not_now': {'sw': 'Sio sasa', 'en': 'Not now'},

  // Home
  'good_morning': {'sw': 'Habari za asubuhi', 'en': 'Good morning'},
  'good_afternoon': {'sw': 'Habari za mchana', 'en': 'Good afternoon'},
  'good_evening': {'sw': 'Habari za jioni', 'en': 'Good evening'},
  'what_today': {'sw': 'Unataka kufanya nini leo?', 'en': 'What do you want to do today?'},
  'day_open': {'sw': 'Siku iko wazi', 'en': 'Day is open'},
  'day_closed': {'sw': 'Siku imefungwa, itafunguliwa saa 12 asubuhi', 'en': 'Day closed, opens at 06:00'},
  'switch_store': {'sw': 'Badilisha duka', 'en': 'Switch store'},
  'no_store': {'sw': 'Hujapangiwa duka. Muulize msimamizi.', 'en': 'You have no store yet. Ask your admin.'},
  'store_changed': {'sw': 'Sasa unaangalia', 'en': 'Now looking at'},

  // Tiles
  'tile_sell': {'sw': 'Uza sasa', 'en': 'Sell now'},
  'tile_sell_sub': {'sw': 'Mauzo ya taslimu', 'en': 'Cash sale'},
  'tile_invoice': {'sw': 'Ankara mpya', 'en': 'New invoice'},
  'tile_invoice_sub': {'sw': 'Mauzo ya mkopo', 'en': 'Sale on credit'},
  'tile_payment': {'sw': 'Pokea malipo', 'en': 'Receive payment'},
  'tile_payment_sub': {'sw': 'Mteja analipa deni', 'en': 'Customer pays a debt'},
  'tile_expense': {'sw': 'Matumizi', 'en': 'Expenses'},
  'tile_expense_sub': {'sw': 'Andika matumizi ya leo', 'en': "Record today's spending"},
  'tile_stock': {'sw': 'Stoo', 'en': 'Stock'},
  'tile_stock_sub': {'sw': 'Bidhaa zilizopo', 'en': 'What is in the store'},
  'tile_end_day': {'sw': 'Funga siku', 'en': 'End Day'},
  'tile_end_day_sub': {'sw': 'Muhtasari na kuweka benki', 'en': 'Summary and bank deposit'},
  'tile_profit': {'sw': 'Faida ya siku', 'en': 'Daily profit'},
  'tile_profit_sub': {'sw': 'Tumepata faida?', 'en': 'Did we make money?'},
  'tile_top_products': {'sw': 'Bidhaa bora', 'en': 'Top products'},
  'tile_top_products_sub': {'sw': 'Zinazotoka na zenye faida', 'en': 'Best sellers and earners'},
  'tile_trips': {'sw': 'Safari zangu', 'en': 'My trips'},
  'tile_trips_sub': {'sw': 'Safari na hali zake', 'en': 'Trips and their status'},
  'tile_start_trip': {'sw': 'Anza safari', 'en': 'Start trip'},
  'tile_start_trip_sub': {'sw': 'Safari mpya', 'en': 'New trip'},
  'tile_trip_expense': {'sw': 'Gharama za safari', 'en': 'Trip expense'},
  'tile_trip_expense_sub': {'sw': 'Mafuta, ushuru...', 'en': 'Fuel, tolls...'},
  'tile_today': {'sw': 'Leo kwa ufupi', 'en': 'Today at a glance'},
  'tile_today_sub': {'sw': 'Mbao, Hardware, Magari', 'en': 'Mbao, Hardware, Trucks'},
  'tile_stores': {'sw': 'Maduka', 'en': 'Stores'},
  'tile_stores_sub': {'sw': 'Maduka yote', 'en': 'All stores'},
  'tile_approvals': {'sw': 'Idhinisha', 'en': 'Approvals'},
  'tile_approvals_sub': {'sw': 'Yanayosubiri wewe', 'en': 'Waiting for you'},
  'tile_reports': {'sw': 'Ripoti', 'en': 'Reports'},
  'tile_reports_sub': {'sw': 'Mauzo, ankara, matumizi', 'en': 'Sales, invoices, expenses'},
  'tile_trucks': {'sw': 'Magari', 'en': 'Trucks'},
  'tile_trucks_sub': {'sw': 'Safari na ramani', 'en': 'Trips and map'},
  'tile_users': {'sw': 'Watumiaji', 'en': 'Users'},
  'tile_users_sub': {'sw': 'Akaunti na majukumu', 'en': 'Accounts and roles'},

  // Coming soon
  'coming_title': {'sw': 'Inakuja hivi karibuni', 'en': 'Coming soon'},
  'coming_body': {
    'sw': 'Sehemu hii itaongezwa kwenye toleo lijalo la programu. Kwa sasa tumia portal kwenye kivinjari.',
    'en': 'This part arrives in the next app update. For now, use the portal in the browser.'
  },
  'open_portal': {'sw': 'Fungua portal', 'en': 'Open the portal'},
  'back_home': {'sw': 'Rudi mwanzo', 'en': 'Back to home'},

  // Settings
  'settings': {'sw': 'Mipangilio', 'en': 'Settings'},
  'language': {'sw': 'Lugha', 'en': 'Language'},
  'change_pin': {'sw': 'Badilisha PIN', 'en': 'Change PIN'},
  'logout': {'sw': 'Toka', 'en': 'Log out'},
  'logout_question': {'sw': 'Utoke kwenye programu?', 'en': 'Log out of the app?'},
  'logout_hint': {'sw': 'Utahitaji nenosiri kuingia tena.', 'en': 'You will need your password to log in again.'},
  'cancel': {'sw': 'Ghairi', 'en': 'Cancel'},
  'app_version': {'sw': 'Toleo la programu', 'en': 'App version'},
  'role': {'sw': 'Kazi', 'en': 'Role'},
  'store': {'sw': 'Duka', 'en': 'Store'},
  'help': {'sw': 'Msaada', 'en': 'Help'},
  'help_hint': {'sw': 'Tuma ujumbe WhatsApp kwa msimamizi', 'en': 'Send a WhatsApp message to the admin'},

  // Roles
  'role_SUPER_ADMIN': {'sw': 'Msimamizi mkuu', 'en': 'Super admin'},
  'role_ADMIN': {'sw': 'Msimamizi', 'en': 'Admin'},
  'role_Mbao': {'sw': 'Keshia wa Mbao', 'en': 'Mbao cashier'},
  'role_Hardware': {'sw': 'Keshia wa Hardware', 'en': 'Hardware cashier'},
  'role_Driver': {'sw': 'Dereva', 'en': 'Driver'},

  // Errors
  'err_offline': {'sw': 'Hakuna mtandao. Angalia data au Wi-Fi.', 'en': 'No internet connection. Check data or Wi-Fi.'},
  'err_slow': {'sw': 'Seva imechelewa kujibu. Jaribu tena.', 'en': 'The server took too long. Try again.'},
  'err_login_again': {'sw': 'Tafadhali ingia tena.', 'en': 'Please log in again.'},
  'err_not_allowed': {'sw': 'Hairuhusiwi.', 'en': 'Not allowed.'},
  'err_server': {'sw': 'Hitilafu ya seva', 'en': 'Server error'},
  'offline_banner': {'sw': 'Hakuna mtandao: unaona taarifa za mwisho', 'en': 'Offline: showing the last saved details'},
  'try_again': {'sw': 'Jaribu tena', 'en': 'Try again'},
  // Mbao: common
  'search': {'sw': 'Tafuta', 'en': 'Search'},
  'search_product': {'sw': 'Tafuta bidhaa au barcode', 'en': 'Search product or barcode'},
  'search_customer': {'sw': 'Tafuta mteja kwa jina au simu', 'en': 'Search customer by name or phone'},
  'nothing_found': {'sw': 'Hakuna kilichopatikana', 'en': 'Nothing found'},
  'in_stock': {'sw': 'Stoo', 'en': 'In stock'},
  'out_of_stock': {'sw': 'Imeisha', 'en': 'Out of stock'},
  'qty': {'sw': 'Idadi', 'en': 'Quantity'},
  'price': {'sw': 'Bei', 'en': 'Price'},
  'total': {'sw': 'Jumla', 'en': 'Total'},
  'tsh': {'sw': 'TSh', 'en': 'TSh'},
  'add': {'sw': 'Ongeza', 'en': 'Add'},
  'save': {'sw': 'Hifadhi', 'en': 'Save'},
  'remove': {'sw': 'Ondoa', 'en': 'Remove'},
  'delete': {'sw': 'Futa', 'en': 'Delete'},
  'done': {'sw': 'Sawa', 'en': 'Done'},
  'today': {'sw': 'Leo', 'en': 'Today'},
  'yesterday': {'sw': 'Jana', 'en': 'Yesterday'},
  'pick_date': {'sw': 'Chagua tarehe', 'en': 'Pick a date'},
  'by': {'sw': 'na', 'en': 'by'},
  'share_whatsapp': {'sw': 'Tuma WhatsApp', 'en': 'Send on WhatsApp'},
  'no_whatsapp': {'sw': 'Imeshindwa kufungua WhatsApp', 'en': 'Could not open WhatsApp'},
  'day_closed_note': {'sw': 'Siku imefungwa (Funga siku). Unaweza kuangalia tu hadi saa 12 asubuhi.', 'en': 'The day is closed (End Day). You can only look until 06:00.'},
  'stock_left': {'sw': 'zimebaki', 'en': 'left'},
  'more_than_stock': {'sw': 'Idadi imezidi iliyopo stoo', 'en': 'More than what is in stock'},
  'enter_amount': {'sw': 'Weka kiasi', 'en': 'Enter an amount'},
  'items_count': {'sw': 'bidhaa', 'en': 'items'},

  // Mbao: cash sale
  'sell_title': {'sw': 'Uza sasa (taslimu)', 'en': 'Cash sale'},
  'cart_empty': {'sw': 'Bado hujaongeza bidhaa', 'en': 'No items yet'},
  'cart_empty_hint': {'sw': 'Bonyeza "Ongeza bidhaa" kuanza mauzo', 'en': 'Tap "Add item" to start the sale'},
  'add_item': {'sw': 'Ongeza bidhaa', 'en': 'Add item'},
  'received': {'sw': 'Fedha uliyopokea', 'en': 'Money received'},
  'change': {'sw': 'Chenji', 'en': 'Change'},
  'short': {'sw': 'Pungufu', 'en': 'Short by'},
  'exact': {'sw': 'Kamili', 'en': 'Exact'},
  'complete_sale': {'sw': 'Kamilisha mauzo', 'en': 'Complete sale'},
  'sale_question': {'sw': 'Kamilisha mauzo haya?', 'en': 'Complete this sale?'},
  'sale_done': {'sw': 'Mauzo yamekamilika', 'en': 'Sale completed'},
  'new_sale': {'sw': 'Mauzo mapya', 'en': 'New sale'},
  'edit_price': {'sw': 'Badilisha bei (punguzo)', 'en': 'Change price (discount)'},
  'discount': {'sw': 'Punguzo', 'en': 'Discount'},
  'price_rule': {'sw': 'Bei isizidi bei ya kawaida', 'en': 'Price cannot be above the normal price'},
  'sales_today': {'sw': 'Mauzo ya leo', 'en': "Today's sales"},
  'no_sales_today': {'sw': 'Hakuna mauzo ya taslimu leo', 'en': 'No cash sales today'},
  'receipt': {'sw': 'Risiti', 'en': 'Receipt'},
  'thanks': {'sw': 'Asante kwa kununua!', 'en': 'Thank you for buying!'},

  // Mbao: customers & invoices
  'customers': {'sw': 'Wateja', 'en': 'Customers'},
  'customer': {'sw': 'Mteja', 'en': 'Customer'},
  'pick_customer': {'sw': 'Chagua mteja', 'en': 'Choose a customer'},
  'new_customer': {'sw': 'Mteja mpya', 'en': 'New customer'},
  'customer_name': {'sw': 'Jina la mteja', 'en': 'Customer name'},
  'phone': {'sw': 'Namba ya simu', 'en': 'Phone number'},
  'tin_optional': {'sw': 'TIN (si lazima)', 'en': 'TIN (optional)'},
  'address_optional': {'sw': 'Mahali (si lazima)', 'en': 'Address (optional)'},
  'need_name': {'sw': 'Weka jina', 'en': 'Enter a name'},
  'owes': {'sw': 'Anadaiwa', 'en': 'Owes'},
  'invoice_title': {'sw': 'Ankara mpya (mkopo)', 'en': 'New invoice (credit)'},
  'confirm_now': {'sw': 'Toa mzigo sasa (thibitisha)', 'en': 'Goods leave now (confirm)'},
  'confirm_now_hint': {'sw': 'Stoo itapunguzwa sasa hivi', 'en': 'Stock is taken out right away'},
  'paid_now': {'sw': 'Amelipa sasa (si lazima)', 'en': 'Paid now (optional)'},
  'create_invoice': {'sw': 'Tengeneza ankara', 'en': 'Create invoice'},
  'invoice': {'sw': 'Ankara', 'en': 'Invoice'},
  'invoices': {'sw': 'Ankara', 'en': 'Invoices'},
  'invoice_created': {'sw': 'Ankara imetengenezwa', 'en': 'Invoice created'},
  'payment_title': {'sw': 'Pokea malipo', 'en': 'Receive payment'},
  'filter_unpaid': {'sw': 'Madeni', 'en': 'Unpaid'},
  'filter_today': {'sw': 'Za leo', 'en': 'Today'},
  'filter_pending': {'sw': 'Hazijathibitishwa', 'en': 'Not confirmed'},
  'filter_all': {'sw': 'Zote', 'en': 'All'},
  'total_owed': {'sw': 'Jumla ya madeni', 'en': 'Total owed'},
  'paid': {'sw': 'Imelipwa', 'en': 'Paid'},
  'remaining': {'sw': 'Imebaki', 'en': 'Remaining'},
  'days_old': {'sw': 'siku', 'en': 'days'},
  'status_Pending': {'sw': 'Haijathibitishwa', 'en': 'Not confirmed'},
  'status_Confirmed': {'sw': 'Imethibitishwa', 'en': 'Confirmed'},
  'status_Partial_Paid': {'sw': 'Imelipwa sehemu', 'en': 'Part paid'},
  'status_Paid': {'sw': 'Imelipwa yote', 'en': 'Fully paid'},
  'status_Expired': {'sw': 'Imeisha muda', 'en': 'Expired'},
  'confirm_invoice': {'sw': 'Thibitisha (toa mzigo)', 'en': 'Confirm (goods leave)'},
  'confirm_invoice_q': {'sw': 'Thibitisha ankara hii? Stoo itapunguzwa.', 'en': 'Confirm this invoice? Stock will be taken out.'},
  'take_payment': {'sw': 'Pokea malipo', 'en': 'Take payment'},
  'amount_paid_label': {'sw': 'Kiasi alicholipa', 'en': 'Amount paid'},
  'pay_all': {'sw': 'Lipa yote', 'en': 'Pay all'},
  'payment_saved': {'sw': 'Malipo yamehifadhiwa', 'en': 'Payment saved'},
  'payments': {'sw': 'Malipo', 'en': 'Payments'},
  'items': {'sw': 'Bidhaa', 'en': 'Items'},
  'open_pdf': {'sw': 'Fungua PDF', 'en': 'Open PDF'},
  'no_invoices': {'sw': 'Hakuna ankara', 'en': 'No invoices'},

  // Mbao: expenses
  'expenses_title': {'sw': 'Matumizi ya kila siku', 'en': 'Daily expenses'},
  'add_expense': {'sw': 'Andika matumizi', 'en': 'Record expense'},
  'expense_type': {'sw': 'Aina ya matumizi', 'en': 'Expense type'},
  'new_type': {'sw': 'Aina mpya', 'en': 'New type'},
  'type_name': {'sw': 'Jina la aina (mfano CHAKULA)', 'en': 'Type name (e.g. FOOD)'},
  'amount': {'sw': 'Kiasi', 'en': 'Amount'},
  'description_optional': {'sw': 'Maelezo (si lazima)', 'en': 'Note (optional)'},
  'need_type': {'sw': 'Chagua aina ya matumizi', 'en': 'Choose the expense type'},
  'no_expenses': {'sw': 'Hakuna matumizi siku hii', 'en': 'No expenses on this day'},
  'expense_saved': {'sw': 'Matumizi yamehifadhiwa', 'en': 'Expense saved'},
  'delete_expense_q': {'sw': 'Futa matumizi haya?', 'en': 'Delete this expense?'},

  // Mbao: stock
  'stock_title': {'sw': 'Bidhaa zilizopo stoo', 'en': 'Stock in the store'},

  // Mbao: End Day
  'end_day_title': {'sw': 'Funga siku', 'en': 'End Day'},
  'money_in': {'sw': 'Fedha iliyoingia leo', 'en': 'Money received today'},
  'money_in_hint': {'sw': 'Taslimu + malipo ya madeni', 'en': 'Cash sales + debt payments'},
  'sales_generated': {'sw': 'Mauzo yote ya leo', 'en': "All of today's sales"},
  'unpaid_today': {'sw': 'Madeni ya leo', 'en': "Today's unpaid"},
  'unpaid_all': {'sw': 'Madeni yote', 'en': 'All unpaid'},
  'expenses_today': {'sw': 'Matumizi ya leo', 'en': "Today's expenses"},
  'balance_today': {'sw': 'Salio la leo', 'en': "Today's balance"},
  'balance_hint': {'sw': 'Fedha iliyoingia − matumizi', 'en': 'Money in − expenses'},
  'deposited_today': {'sw': 'Imewekwa benki leo', 'en': 'Deposited today'},
  'to_deposit': {'sw': 'Ya kuweka benki', 'en': 'Left to deposit'},
  'deposit': {'sw': 'Weka benki', 'en': 'Bank deposit'},
  'bank': {'sw': 'Benki', 'en': 'Bank'},
  'account': {'sw': 'Namba ya akaunti', 'en': 'Account number'},
  'slip_photo': {'sw': 'Picha ya risiti ya benki', 'en': 'Bank slip photo'},
  'take_photo': {'sw': 'Piga picha', 'en': 'Take photo'},
  'from_gallery': {'sw': 'Kutoka galeri', 'en': 'From gallery'},
  'need_slip': {'sw': 'Weka picha ya risiti', 'en': 'Add a photo of the slip'},
  'need_bank': {'sw': 'Weka benki na namba ya akaunti', 'en': 'Enter the bank and account number'},
  'deposit_saved': {'sw': 'Imewekwa benki', 'en': 'Deposit saved'},
  'recent_deposits': {'sw': 'Ulivyoweka benki', 'en': 'Recent deposits'},
  'close_day': {'sw': 'Funga siku', 'en': 'Close the day'},
  'close_day_q': {'sw': 'Funga siku ya leo?', 'en': "Close today's day?"},
  'close_day_hint': {'sw': 'Baada ya kufunga, keshia hawezi kuuza wala kuandika chochote hadi saa 12 asubuhi.', 'en': 'After closing, cashiers cannot sell or record anything until 06:00.'},
  'day_closed_ok': {'sw': 'Siku imefungwa', 'en': 'The day is closed'},
  'closed_at': {'sw': 'Imefungwa', 'en': 'Closed'},
  'opens_at': {'sw': 'Itafunguliwa', 'en': 'Opens'},
  'reopen_day': {'sw': 'Fungua siku tena', 'en': 'Reopen the day'},
  'not_deposited_warn': {'sw': 'Bado kuna salio halijawekwa benki:', 'en': 'Some balance is not deposited yet:'},

  // ---- Hardware: Daily Profit ----
  'profit_title': {'sw': 'Faida ya siku', 'en': 'Daily profit'},
  'period_today': {'sw': 'Leo', 'en': 'Today'},
  'period_yesterday': {'sw': 'Jana', 'en': 'Yesterday'},
  'period_week': {'sw': 'Wiki hii', 'en': 'This week'},
  'period_month': {'sw': 'Mwezi huu', 'en': 'This month'},
  'no_sales_yet': {'sw': 'Bado hakuna mauzo', 'en': 'No sales yet'},
  'verdict_profit': {'sw': 'Tumepata faida', 'en': 'We made a profit'},
  'verdict_loss': {'sw': 'Tumepata hasara', 'en': 'We made a loss'},
  'profit_formula': {'sw': 'Mauzo − bei ya kununua bidhaa − matumizi', 'en': 'Sales − buying price of goods − expenses'},
  'margin': {'sw': 'Faida kwa kila 100', 'en': 'Profit per 100 sold'},
  'sales_value': {'sw': 'Mauzo', 'en': 'Sales'},
  'sales_value_hint': {'sw': 'Taslimu na ankara (zilizolipwa au la)', 'en': 'Cash and invoices (paid or not)'},
  'goods_cost': {'sw': 'Bei ya kununua bidhaa', 'en': 'Buying price of goods'},
  'goods_cost_hint': {'sw': 'Tulizonunulia bidhaa zilizouzwa', 'en': 'What the sold goods cost us'},
  'gross_profit': {'sw': 'Faida kabla ya matumizi', 'en': 'Profit before expenses'},
  'net_profit': {'sw': 'Faida halisi', 'en': 'Net profit'},
  'by_day': {'sw': 'Kila siku', 'en': 'Day by day'},
  'sold_items': {'sw': 'Bidhaa zilizouzwa', 'en': 'Goods sold'},
  'profit_short': {'sw': 'Faida', 'en': 'Profit'},

  // ---- Top products ----
  'top_title': {'sw': 'Bidhaa bora', 'en': 'Top products'},
  'tab_moving': {'sw': 'Zinazotoka sana', 'en': 'Sell the most'},
  'tab_profitable': {'sw': 'Faida zaidi', 'en': 'Earn the most'},
  'tab_not_moving': {'sw': 'Hazitoki', 'en': 'Not selling'},
  'moving_hint': {'sw': 'Zimepangwa kwa idadi iliyouzwa.', 'en': 'Ranked by quantity sold.'},
  'profitable_hint': {'sw': 'Zimepangwa kwa faida: mauzo − bei ya kununua (kabla ya matumizi).', 'en': 'Ranked by profit: sales − buying price (before expenses).'},
  'not_moving_hint': {'sw': 'Zipo stoo lakini hazijauzwa kipindi hiki. Pesa iliyokaa = stoo × bei ya kununua.', 'en': 'In stock but not sold in this period. Money tied up = stock × buying price.'},
  'all_selling': {'sw': 'Bidhaa zote zilizopo zimeuzwa', 'en': 'Every product in stock sold something'},
  'period_months3': {'sw': 'Miezi 3', 'en': '3 months'},
  'products_sold': {'sw': 'Aina za bidhaa zilizouzwa', 'en': 'Products sold'},
  'times_sold': {'sw': 'Mara zilizouzwa', 'en': 'Times sold'},
  'top_stock': {'sw': 'Stoo', 'en': 'Stock'},
  'at_cost': {'sw': 'kwa bei ya kununua', 'en': 'at buying price'},
};
