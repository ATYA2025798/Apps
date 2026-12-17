import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// Material 3 theme built from the brand tokens (exact primary/accent, not just a seed).
abstract final class AppTheme {
  static ThemeData light() => _build(Brightness.light);

  static ThemeData dark() => _build(Brightness.dark);

  static ThemeData _build(Brightness b) {
    final isDark = b == Brightness.dark;
    final base = ColorScheme.fromSeed(seedColor: AppTokens.primary, brightness: b);
    final scheme = base.copyWith(
      primary: isDark ? AppTokens.primary300 : AppTokens.primary,
      onPrimary: isDark ? AppTokens.surfaceDark : AppTokens.onPrimary,
      secondary: AppTokens.accent,
      onSecondary: AppTokens.onAccent,
      tertiary: AppTokens.success,
      surface: isDark ? AppTokens.surfaceDark : AppTokens.surface,
      onSurface: isDark ? AppTokens.onSurfaceDark : AppTokens.onSurface,
      error: AppTokens.danger,
    );
    final radius = BorderRadius.circular(AppTokens.radiusMD);

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      brightness: b,
      fontFamily: AppTokens.fontFamily,
      // IBM Plex Sans Arabic has no ₪ glyph: fall back to the system font (Roboto on Android) for it.
      fontFamilyFallback: const ['Roboto', 'sans-serif'],
      scaffoldBackgroundColor: scheme.surface,
      appBarTheme: AppBarTheme(
        backgroundColor: isDark ? AppTokens.surfaceDark : AppTokens.primary,
        foregroundColor: isDark ? AppTokens.onSurfaceDark : AppTokens.onPrimary,
        centerTitle: false,
        titleTextStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 20, fontWeight: FontWeight.w600),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: isDark ? const Color(0xFF131C2E) : Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusLG),
          side: BorderSide(color: isDark ? const Color(0xFF26324A) : const Color(0xFFE2E8F0)),
        ),
        margin: EdgeInsets.zero,
      ),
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
        fillColor: isDark ? const Color(0xFF131C2E) : Colors.white,
      ),
      chipTheme: ChipThemeData(shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999))),
      textTheme: const TextTheme(
        displaySmall: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 32, fontWeight: FontWeight.w700),
        headlineSmall: TextStyle(fontSize: 24, fontWeight: FontWeight.w600),
        titleMedium: TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
        bodyMedium: TextStyle(fontSize: 15, height: 1.6),
        labelLarge: TextStyle(fontSize: 13, fontWeight: FontWeight.w500),
      ),
    );
  }
}
