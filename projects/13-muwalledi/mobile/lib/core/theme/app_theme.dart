import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// The colours a screen needs beyond Material's scheme. Same values as the dashboard (backend/public/mw/theme.css).
/// Yellow ([live]) has one meaning in the whole product: electricity is on right now. Nothing else is yellow.
@immutable
class MwColors extends ThemeExtension<MwColors> {
  const MwColors({
    required this.ground,
    required this.card,
    required this.line,
    required this.edge,
    required this.lineSoft,
    required this.fill,
    required this.ink,
    required this.text,
    required this.mute,
    required this.bad,
    required this.good,
    required this.warn,
  });

  static const night = Color(0xFF0B1533);
  static const nightRaised = Color(0xFF14224D);
  static const nightLine = Color(0xFF22336A);
  static const nightText = Color(0xFFB4C1E4);
  static const live = Color(0xFFFACC15);

  static const light = MwColors(
    ground: Color(0xFFF3F5FA),
    card: Color(0xFFFFFFFF),
    line: Color(0xFFE1E6F0),
    edge: Color(0xFF7F8AA6),
    lineSoft: Color(0xFFEDF0F6),
    fill: Color(0xFFF6F8FC),
    ink: Color(0xFF0B1220),
    text: Color(0xFF2C3650),
    mute: Color(0xFF5A657F),
    bad: Color(0xFFB91C1C),
    good: Color(0xFF15803D),
    warn: Color(0xFFA24A08),
  );

  static const dark = MwColors(
    ground: Color(0xFF0A1022),
    card: Color(0xFF111A33),
    line: Color(0xFF24304F),
    edge: Color(0xFF6577A8),
    lineSoft: Color(0xFF1B2643),
    fill: Color(0xFF16203C),
    ink: Color(0xFFEEF2FB),
    text: Color(0xFFCBD5EC),
    mute: Color(0xFF94A2C4),
    bad: Color(0xFFF98080),
    good: Color(0xFF5FD08A),
    warn: Color(0xFFF5B35C),
  );

  /// [line] divides; [edge] outlines something you can press or type in (at least 3:1 on a card).
  final Color ground, card, line, edge, lineSoft, fill, ink, text, mute, bad, good, warn;

  @override
  MwColors copyWith() => this;

  @override
  MwColors lerp(MwColors? other, double t) => t < .5 || other == null ? this : other;
}

extension MwContext on BuildContext {
  MwColors get mw => Theme.of(this).extension<MwColors>()!;
}

/// Type scale: 13 label, 15 body, 17 row title, 20 screen title, 34 the one number of the screen.
abstract final class MwType {
  static const digits = [FontFeature.tabularFigures()];
  static const label = TextStyle(fontSize: 13, height: 1.5);
  static const row = TextStyle(fontSize: 16, height: 1.4, fontWeight: FontWeight.w600);
  static const amount = TextStyle(fontSize: 16, height: 1.4, fontWeight: FontWeight.w600, fontFeatures: digits);
  static const figure = TextStyle(fontSize: 34, height: 1.25, fontWeight: FontWeight.w700, fontFeatures: digits);
}

abstract final class AppTheme {
  static const double card = 10;
  static const double control = 8;

  static ThemeData light() => _build(Brightness.light);

  static ThemeData dark() => _build(Brightness.dark);

  static ThemeData _build(Brightness b) {
    final isDark = b == Brightness.dark;
    final c = isDark ? MwColors.dark : MwColors.light;
    final primary = isDark ? const Color(0xFFA4BFFF) : AppTokens.primary;
    final onPrimary = isDark ? AppTokens.ink : Colors.white;
    final scheme = ColorScheme.fromSeed(seedColor: AppTokens.primary, brightness: b).copyWith(
      primary: primary,
      onPrimary: onPrimary,
      primaryContainer: c.fill,
      onPrimaryContainer: c.ink,
      secondary: primary,
      onSecondary: onPrimary,
      secondaryContainer: isDark ? MwColors.nightLine : const Color(0xFFE4EAF7),
      onSecondaryContainer: c.ink,
      tertiary: c.good,
      surface: c.card,
      onSurface: c.ink,
      onSurfaceVariant: c.mute,
      outline: c.mute,
      outlineVariant: c.line,
      error: c.bad,
      surfaceTint: Colors.transparent,
    );
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(control));
    const buttonText = TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 16, fontWeight: FontWeight.w600);
    OutlineInputBorder border(Color color, [double width = 1]) => OutlineInputBorder(
      borderRadius: BorderRadius.circular(control),
      borderSide: BorderSide(color: color, width: width),
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      brightness: b,
      fontFamily: AppTokens.fontFamily,
      scaffoldBackgroundColor: c.ground,
      extensions: [c],
      splashFactory: InkSparkle.splashFactory,
      appBarTheme: AppBarTheme(
        backgroundColor: c.card,
        foregroundColor: c.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        shape: Border(bottom: BorderSide(color: c.line)),
        titleTextStyle: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 20, fontWeight: FontWeight.w700, color: c.ink),
      ),
      dividerTheme: DividerThemeData(color: c.lineSoft, space: 1, thickness: 1),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(minimumSize: const Size(64, 52), shape: shape, textStyle: buttonText),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size(64, 52),
          shape: shape,
          textStyle: buttonText,
          foregroundColor: c.ink,
          backgroundColor: c.card,
          side: BorderSide(color: c.edge),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          minimumSize: const Size(48, 48),
          shape: shape,
          foregroundColor: primary,
          textStyle: buttonText.copyWith(fontSize: 15),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: c.card,
        labelStyle: TextStyle(color: c.mute),
        hintStyle: TextStyle(color: c.mute),
        helperStyle: TextStyle(color: c.mute, fontSize: 13),
        prefixIconColor: c.mute,
        suffixIconColor: c.mute,
        border: border(c.edge),
        enabledBorder: border(c.edge),
        focusedBorder: border(primary, 2),
        errorBorder: border(c.bad),
        focusedErrorBorder: border(c.bad, 2),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: c.card,
        selectedColor: isDark ? MwColors.nightLine : const Color(0xFFE4EAF7),
        checkmarkColor: primary,
        side: BorderSide(color: c.edge),
        shape: shape,
        labelStyle: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 14, fontWeight: FontWeight.w500, color: c.text),
      ),
      segmentedButtonTheme: SegmentedButtonThemeData(
        style: SegmentedButton.styleFrom(
          minimumSize: const Size(48, 48),
          shape: shape,
          side: BorderSide(color: c.edge),
          backgroundColor: c.card,
          foregroundColor: c.text,
          selectedBackgroundColor: primary,
          selectedForegroundColor: onPrimary,
          textStyle: buttonText.copyWith(fontSize: 14),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        height: 68,
        backgroundColor: c.card,
        indicatorColor: isDark ? MwColors.nightLine : const Color(0xFFE4EAF7),
        indicatorShape: shape,
        iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(color: s.contains(WidgetState.selected) ? primary : c.mute)),
        labelTextStyle: WidgetStateProperty.resolveWith(
          (s) => TextStyle(
            fontFamily: AppTokens.fontFamily,
            fontSize: 12.5,
            fontWeight: s.contains(WidgetState.selected) ? FontWeight.w600 : FontWeight.w500,
            color: s.contains(WidgetState.selected) ? c.ink : c.mute,
          ),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: isDark ? MwColors.nightLine : MwColors.night,
        contentTextStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 15, color: Colors.white),
        shape: shape,
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: c.card,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(card)),
        titleTextStyle: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 18, height: 1.5, fontWeight: FontWeight.w600, color: c.ink),
      ),
      listTileTheme: ListTileThemeData(
        contentPadding: const EdgeInsets.symmetric(horizontal: 16),
        iconColor: c.mute,
        titleTextStyle: MwType.row.copyWith(fontFamily: AppTokens.fontFamily, color: c.ink, fontWeight: FontWeight.w500),
        subtitleTextStyle: MwType.label.copyWith(fontFamily: AppTokens.fontFamily, color: c.mute),
      ),
      textTheme: TextTheme(
        titleMedium: TextStyle(fontSize: 17, height: 1.4, fontWeight: FontWeight.w600, color: c.ink),
        bodyMedium: TextStyle(fontSize: 15, height: 1.55, color: c.text),
      ),
    );
  }
}
