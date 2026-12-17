import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// Material 3 theme built from the brand tokens (exact primary/accent, not just a seed).
abstract final class AppTheme {
  /// Muted text on the dark surface (the brand `muted` token is tuned for light backgrounds: ~2.8:1 on surfaceDark).
  static const _mutedDark = Color(0xFFC9B2B2);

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
      onSurfaceVariant: isDark ? _mutedDark : AppTokens.muted, // secondary text: ≥ 5:1 in both modes
      error: AppTokens.danger,
      onError: const Color(0xFFFFFFFF),
    );
    final radius = BorderRadius.circular(AppTokens.radiusMD);
    final appBarForeground = isDark ? AppTokens.onSurfaceDark : AppTokens.onPrimary;

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      brightness: b,
      fontFamily: AppTokens.fontFamily,
      scaffoldBackgroundColor: scheme.surface,
      appBarTheme: AppBarTheme(
        backgroundColor: isDark ? AppTokens.surfaceDark : AppTokens.primary,
        foregroundColor: appBarForeground,
        centerTitle: false,
        // A theme titleTextStyle replaces the AppBar default, so it has to carry the foreground colour itself.
        titleTextStyle: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 20, fontWeight: FontWeight.w600, color: appBarForeground),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: isDark ? const Color(0xFF2A1414) : Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTokens.radiusLG),
          side: BorderSide(color: isDark ? const Color(0xFF4A2626) : const Color(0xFFF3D6D6)),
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
        fillColor: isDark ? const Color(0xFF2A1414) : Colors.white,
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
