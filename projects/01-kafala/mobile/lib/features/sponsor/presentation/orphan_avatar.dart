import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_tokens.dart';

/// Photo only when the privacy level allows it (the API sends photo_url = null otherwise).
class OrphanAvatar extends StatelessWidget {
  const OrphanAvatar({super.key, required this.orphan, this.radius = 24});

  final Map<String, dynamic> orphan;
  final double radius;

  @override
  Widget build(BuildContext context) {
    final url = orphan['photo_url'] as String?;
    return CircleAvatar(
      radius: radius,
      backgroundColor: AppTokens.primary100,
      foregroundImage: url != null ? NetworkImage(url) : null,
      child: const Icon(Icons.star_rounded, color: AppTokens.accent),
    );
  }
}
