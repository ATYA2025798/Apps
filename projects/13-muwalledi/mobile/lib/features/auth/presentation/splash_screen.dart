import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_tokens.dart';

class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: Theme.of(context).brightness == Brightness.dark
        ? AppTokens.surfaceDark
        : AppTokens.surface, // same as the native splash
    body: Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Image.asset('assets/brand/splash-mark.png', width: 120, height: 120, semanticLabel: 'مولّدي'),
          const SizedBox(height: 24),
          const SizedBox.square(dimension: 28, child: CircularProgressIndicator(color: AppTokens.primary)),
        ],
      ),
    ),
  );
}
