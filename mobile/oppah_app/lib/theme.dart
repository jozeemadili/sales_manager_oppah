import 'package:flutter/material.dart';

/// Oppah look, in the DukaFlow style: a light grey page, white cards with
/// thin lines instead of shadows, Outfit for headings and money, Karla for
/// text. The logo green carries actions and profit; red only for loss,
/// debts and delete; yellow for warnings. Buttons stay at least 52 px tall
/// so anyone can tap them.
class OppahTheme {
  static const green = Color(0xFF1E7A4C);
  static const greenLight = Color(0xFF2E9E44);
  static const greenSoft = Color(0xFFE5F4E4);
  static const blue = Color(0xFF3B6FB6);
  static const red = Color(0xFFD64545);
  static const yellow = Color(0xFFF9EEDA);
  static const yellowInk = Color(0xFF7A4B00);
  static const ink = Color(0xFF13211A);
  static const muted = Color(0xFF6B7280);
  static const line = Color(0xFFE9EAEE);
  static const soft = Color(0xFFF7F8FA);

  // Status colours, one muted value per meaning.
  static const success = Color(0xFF1B9E5A);
  static const warning = Color(0xFFD9822B);
  static const info = Color(0xFF3B6FB6);
  static const neutral = Color(0xFF64748B);
  static const gold = Color(0xFFC9972E);

  static const heading = 'Outfit';
  static const body = 'Karla';

  static TextStyle outfit({double? size, FontWeight weight = FontWeight.w700, Color color = ink}) =>
      TextStyle(fontFamily: heading, fontSize: size, fontWeight: weight, color: color);

  static ThemeData get light {
    final scheme = ColorScheme.fromSeed(seedColor: green).copyWith(
      primary: green,
      onPrimary: Colors.white,
      secondary: green,
      surface: Colors.white,
      onSurface: ink,
      error: red,
    );
    final base = ThemeData(useMaterial3: true, colorScheme: scheme, fontFamily: body, scaffoldBackgroundColor: soft);
    final t = base.textTheme;
    TextStyle h(TextStyle? s, FontWeight w) => (s ?? const TextStyle()).copyWith(fontFamily: heading, fontWeight: w, color: ink);

    return base.copyWith(
      textTheme: t.copyWith(
        displayLarge: h(t.displayLarge, FontWeight.w700),
        displayMedium: h(t.displayMedium, FontWeight.w700),
        displaySmall: h(t.displaySmall, FontWeight.w600),
        headlineLarge: h(t.headlineLarge, FontWeight.w700),
        headlineMedium: h(t.headlineMedium, FontWeight.w700),
        headlineSmall: h(t.headlineSmall, FontWeight.w600),
        titleLarge: h(t.titleLarge, FontWeight.w600),
        titleMedium: h(t.titleMedium, FontWeight.w600),
        titleSmall: t.titleSmall?.copyWith(fontWeight: FontWeight.w700, color: ink),
        bodyLarge: t.bodyLarge?.copyWith(color: ink),
        bodyMedium: t.bodyMedium?.copyWith(color: ink),
        bodySmall: t.bodySmall?.copyWith(color: muted),
        labelLarge: t.labelLarge?.copyWith(fontWeight: FontWeight.w700, color: ink),
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: soft,
        foregroundColor: ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        centerTitle: false,
        titleTextStyle: TextStyle(fontFamily: heading, color: ink, fontSize: 20, fontWeight: FontWeight.w700),
        iconTheme: IconThemeData(color: ink),
      ),
      cardTheme: CardThemeData(
        color: Colors.white,
        elevation: 0,
        margin: EdgeInsets.zero,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: const BorderSide(color: line)),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: green,
          foregroundColor: Colors.white,
          minimumSize: const Size.fromHeight(52),
          textStyle: const TextStyle(fontFamily: body, fontSize: 16, fontWeight: FontWeight.w700),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: green,
          minimumSize: const Size.fromHeight(50),
          side: const BorderSide(color: line),
          backgroundColor: Colors.white,
          textStyle: const TextStyle(fontFamily: body, fontSize: 15.5, fontWeight: FontWeight.w700),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: green,
          minimumSize: const Size(48, 48),
          textStyle: const TextStyle(fontFamily: body, fontWeight: FontWeight.w700),
        ),
      ),
      floatingActionButtonTheme: const FloatingActionButtonThemeData(backgroundColor: green, foregroundColor: Colors.white, elevation: 1),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: line)),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: line)),
        focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: green, width: 1.5)),
        hintStyle: const TextStyle(color: muted),
        labelStyle: const TextStyle(color: muted),
      ),
      listTileTheme: const ListTileThemeData(
        iconColor: ink,
        titleTextStyle: TextStyle(fontFamily: body, fontWeight: FontWeight.w700, fontSize: 16, color: ink),
        subtitleTextStyle: TextStyle(fontFamily: body, fontSize: 13.5, color: muted),
      ),
      dividerTheme: const DividerThemeData(color: line, space: 1, thickness: 1),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: Colors.white,
        indicatorColor: green.withValues(alpha: .12),
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        height: 66,
        labelTextStyle: WidgetStateProperty.resolveWith((s) => TextStyle(
              fontFamily: body,
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: s.contains(WidgetState.selected) ? green : muted,
            )),
        iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(color: s.contains(WidgetState.selected) ? green : muted)),
      ),
      chipTheme: base.chipTheme.copyWith(
        backgroundColor: Colors.white,
        selectedColor: greenSoft,
        labelStyle: const TextStyle(fontFamily: body, fontWeight: FontWeight.w600, color: ink),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999), side: const BorderSide(color: line)),
        side: const BorderSide(color: line),
      ),
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? Colors.white : null),
        trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? green : null),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: ink,
        contentTextStyle: const TextStyle(fontFamily: body, color: Colors.white),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }
}
