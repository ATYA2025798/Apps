import 'package:material_ui/material_ui.dart';

import 'app_tokens.dart';

/// The colours a screen needs beyond Material's scheme. Same values as the dashboard (backend/public/ui/theme.css).
/// Yellow ([runout]) is the shelf card: a product is about to run out. Nothing else in the product is yellow.
@immutable
class UiColors extends ThemeExtension<UiColors> {
  const UiColors({
    required this.action,
    required this.onAction,
    required this.link,
    required this.select,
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

  static const stage = Color(0xFF26344A);
  static const night = Color(0xFF1B2535);
  static const nightRaised = Color(0xFF29364A);
  static const nightLine = Color(0xFF35435A);
  static const nightText = Color(0xFFC3CCD8);
  static const runout = Color(0xFFFFD23F);

  static const light = UiColors(
    action: Color(0xFFB14514),
    onAction: Color(0xFFFFFFFF),
    link: Color(0xFFA13F10),
    select: Color(0xFFF6E9E3),
    ground: Color(0xFFEEF1F4),
    card: Color(0xFFFFFFFF),
    line: Color(0xFFD7DDE4),
    edge: Color(0xFF828C99),
    lineSoft: Color(0xFFE6EAEF),
    fill: Color(0xFFF4F6F8),
    ink: Color(0xFF1B2535),
    text: Color(0xFF364255),
    mute: Color(0xFF5F6B7C),
    bad: Color(0xFFB3261E),
    good: Color(0xFF17784A),
    warn: Color(0xFF8A5A06),
  );

  static const dark = UiColors(
    action: Color(0xFFC9480C),
    onAction: Color(0xFFFFFFFF),
    link: Color(0xFFF59A6C),
    select: Color(0xFF35435A),
    ground: Color(0xFF10161F),
    card: Color(0xFF19212D),
    line: Color(0xFF2C3747),
    edge: Color(0xFF788493),
    lineSoft: Color(0xFF232D3B),
    fill: Color(0xFF1F2835),
    ink: Color(0xFFEEF1F5),
    text: Color(0xFFC9D1DC),
    mute: Color(0xFF93A0B0),
    bad: Color(0xFFF58B82),
    good: Color(0xFF5FCB98),
    warn: Color(0xFFEDBC58),
  );

  /// [line] divides; [edge] outlines something you can press or type in (at least 3:1 on a card).
  final Color action, onAction, link, select, ground, card, line, edge, lineSoft, fill, ink, text, mute, bad, good, warn;

  @override
  UiColors copyWith() => this;

  @override
  UiColors lerp(UiColors? other, double t) => t < .5 || other == null ? this : other;
}

extension UiContext on BuildContext {
  UiColors get ui => Theme.of(this).extension<UiColors>()!;
}

/// Type scale: 13 label, 15 body, 17 row title, 20 screen title, 34 the one number of the screen.
abstract final class UiType {
  static const digits = [FontFeature.tabularFigures()];
  static const label = TextStyle(fontSize: 13, height: 1.5);
  static const row = TextStyle(fontSize: 16, height: 1.4, fontWeight: FontWeight.w600);
  static const amount = TextStyle(fontSize: 16, height: 1.4, fontWeight: FontWeight.w600, fontFeatures: digits);
  static const figure = TextStyle(fontSize: 34, height: 1.25, fontWeight: FontWeight.w700, fontFeatures: digits);
}

abstract final class AppTheme {
  static const double card = 8;
  static const double control = 6;

  static ThemeData light() => _build(Brightness.light);

  static ThemeData dark() => _build(Brightness.dark);

  static ThemeData _build(Brightness b) {
    final isDark = b == Brightness.dark;
    final c = isDark ? UiColors.dark : UiColors.light;
    final primary = c.action;
    final onPrimary = c.onAction;
    final scheme = ColorScheme.fromSeed(seedColor: AppTokens.primary, brightness: b).copyWith(
      primary: primary,
      onPrimary: onPrimary,
      primaryContainer: c.fill,
      onPrimaryContainer: c.ink,
      secondary: primary,
      onSecondary: onPrimary,
      secondaryContainer: c.select,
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
          foregroundColor: c.link,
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
        selectedColor: c.select,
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
        indicatorColor: c.select,
        indicatorShape: shape,
        iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(color: s.contains(WidgetState.selected) ? c.link : c.mute)),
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
        backgroundColor: isDark ? UiColors.nightLine : UiColors.night,
        contentTextStyle: const TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 15, color: Colors.white),
        shape: shape,
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: c.card,
        modalBackgroundColor: c.card,
        surfaceTintColor: Colors.transparent,
        dragHandleColor: c.edge,
        shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(12))),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: c.card,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(card)),
        titleTextStyle: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: 18, height: 1.5, fontWeight: FontWeight.w600, color: c.ink),
      ),
      listTileTheme: ListTileThemeData(
        contentPadding: const EdgeInsets.symmetric(horizontal: 16),
        iconColor: c.mute,
        titleTextStyle: UiType.row.copyWith(fontFamily: AppTokens.fontFamily, color: c.ink, fontWeight: FontWeight.w500),
        subtitleTextStyle: UiType.label.copyWith(fontFamily: AppTokens.fontFamily, color: c.mute),
      ),
      textTheme: TextTheme(
        titleMedium: TextStyle(fontSize: 17, height: 1.4, fontWeight: FontWeight.w600, color: c.ink),
        bodyMedium: TextStyle(fontSize: 15, height: 1.55, color: c.text),
      ),
    );
  }
}
