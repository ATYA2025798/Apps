import 'package:material_ui/material_ui.dart';

class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) => Scaffold(
    body: Center(child: Image.asset('assets/brand/splash-mark.png', width: 112, height: 112, semanticLabel: 'Halaqat')),
  );
}
