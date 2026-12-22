import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_theme.dart';

class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: UiColors.go,
    body: Center(child: Image.asset('assets/brand/splash-mark.png', width: 120, height: 120, semanticLabel: 'Wassel')),
  );
}
