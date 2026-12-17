import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// Material 3 theme from the brand tokens: night navy for structure and buttons (10.4:1 with white),
/// electric yellow only as an accent (bolt, highlights) with ink text on it (12.2:1).
abstract final class AppTheme {
  static ThemeData light() => _build(Brightness.light);

  static ThemeData dark() => _build(Brightness.dark);

  static ThemeData _build(Brightness b) {
    final isDark = b == Brightness.dark;
    final base = ColorScheme.fromSeed(seedColor: AppTokens.primary, brightness: b);
    final scheme = base.copyWith(
      primary: isDark ? AppTokens.primary300 : AppTokens.primary,
      onPrimary: isDark ? AppTokens.ink : AppTokens.onPrimary,
      primaryContainer: isDark ? AppTokens.primary900 : AppTokens.primary100,
      onPrimaryContainer: isDark ? AppTokens.primary100 : AppTokens.primary900,
      secondary: AppTokens.accent,
      onSecondary: AppTokens.onAccent,
      tertiary: AppTokens.success,
      surface: isDark ? AppTokens.surfaceDark : AppTokens.surface,
      onSurface: isDark ? AppTokens.onSurfaceDark : AppTokens.onSurface,
      error: isDark ? const Color(0xFFF87171) : AppTokens.danger,
    );
    final radius = BorderRadius.circular(AppTokens.radiusMD);
    final card = isDark ? const Color(0xFF131C2E) : Colors.white;
    final line = isDark ? const Color(0xFF26324A) : AppTokens.primary100;

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      brightness: b,
      fontFamily: AppTokens.fontFamily,
      scaffoldBackgroundColor: scheme.surface,
      appBarTheme: AppBarTheme(
        backgroundColor: isDark ? AppTokens.surfaceDark : AppTokens.primary,
        foregroundColor: isDark ? AppTokens.onSurfaceDark : AppTokens.onPrimary,
        centerTitle: false,
        titleTextStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 20, fontWeight: FontWeight.w700),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: card,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusLG),
          side: BorderSide(color: line),
        ),
        margin: EdgeInsets.zero,
      ),
      dividerTheme: DividerThemeData(color: line, space: 1),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size(64, 52),
          shape: RoundedRectangleBorder(borderRadius: radius),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size(64, 52),
          shape: RoundedRectangleBorder(borderRadius: radius),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        border: OutlineInputBorder(borderRadius: radius),
        filled: true,
        fillColor: card,
      ),
      chipTheme: ChipThemeData(shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999))),
      navigationBarTheme: NavigationBarThemeData(indicatorColor: isDark ? AppTokens.primary800 : AppTokens.accent),
      textTheme: const TextTheme(
        displaySmall: TextStyle(fontSize: 36, fontWeight: FontWeight.w800),
        headlineSmall: TextStyle(fontSize: 24, fontWeight: FontWeight.w700),
        titleMedium: TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
        bodyMedium: TextStyle(fontSize: 15, height: 1.5),
        labelLarge: TextStyle(fontSize: 14, fontWeight: FontWeight.w500),
      ),
    );
  }
}
