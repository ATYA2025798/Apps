import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// Material 3 theme from the brand tokens: yellow actions with black text, black app bar, warm paper surface.
/// Yellow is never used for text on light surfaces (1.5:1) — primaryText (#7E5200) is used instead.
abstract final class AppTheme {
  static ThemeData light() => _build(Brightness.light);

  static ThemeData dark() => _build(Brightness.dark);

  static ThemeData _build(Brightness b) {
    final isDark = b == Brightness.dark;
    final base = ColorScheme.fromSeed(seedColor: AppTokens.primary, brightness: b);
    final scheme = base.copyWith(
      primary: AppTokens.primary,
      onPrimary: AppTokens.onPrimary,
      primaryContainer: isDark ? const Color(0xFF3A3110) : AppTokens.primary100,
      onPrimaryContainer: isDark ? AppTokens.primary : AppTokens.primary900,
      secondary: isDark ? AppTokens.onSurfaceDark : AppTokens.accent,
      onSecondary: isDark ? AppTokens.surfaceDark : AppTokens.onAccent,
      tertiary: AppTokens.success,
      surface: isDark ? AppTokens.surfaceDark : AppTokens.surface,
      onSurface: isDark ? AppTokens.onSurfaceDark : AppTokens.onSurface,
      error: AppTokens.danger,
    );
    final radius = BorderRadius.circular(AppTokens.radiusMD);
    final card = isDark ? const Color(0xFF1C1A10) : Colors.white;
    final line = isDark ? const Color(0xFF3A3522) : const Color(0xFFE8E2C4);

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      brightness: b,
      fontFamily: AppTokens.fontFamily,
      scaffoldBackgroundColor: scheme.surface,
      appBarTheme: const AppBarTheme(
        backgroundColor: AppTokens.accent,
        foregroundColor: AppTokens.primary,
        centerTitle: false,
        titleTextStyle: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 20, fontWeight: FontWeight.w900, color: AppTokens.primary),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: card,
        indicatorColor: AppTokens.primary,
        labelTextStyle: WidgetStateProperty.all(
          const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 12, fontWeight: FontWeight.w600),
        ),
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
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppTokens.primary,
          foregroundColor: AppTokens.onPrimary,
          minimumSize: const Size(64, 56),
          textStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 17, fontWeight: FontWeight.w700),
          shape: RoundedRectangleBorder(borderRadius: radius),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: isDark ? AppTokens.onSurfaceDark : AppTokens.onSurface,
          minimumSize: const Size(64, 52),
          side: BorderSide(color: isDark ? AppTokens.onSurfaceDark : AppTokens.accent),
          shape: RoundedRectangleBorder(borderRadius: radius),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: isDark ? AppTokens.primary : AppTokens.primaryText),
      ),
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? AppTokens.accent : null),
        trackColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? AppTokens.primary : null),
      ),
      inputDecorationTheme: InputDecorationTheme(
        border: OutlineInputBorder(borderRadius: radius),
        filled: true,
        fillColor: card,
      ),
      chipTheme: ChipThemeData(shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999))),
      textTheme: const TextTheme(
        displaySmall: TextStyle(fontSize: 34, fontWeight: FontWeight.w900),
        headlineSmall: TextStyle(fontSize: 24, fontWeight: FontWeight.w700),
        titleLarge: TextStyle(fontSize: 21, fontWeight: FontWeight.w700),
        titleMedium: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
        bodyLarge: TextStyle(fontSize: 17, height: 1.6),
        bodyMedium: TextStyle(fontSize: 15, height: 1.6),
        labelLarge: TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
      ),
    );
  }
}
