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
};
