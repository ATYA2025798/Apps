import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_theme.dart';

/// Photo only when the privacy level allows it (the API sends photo_url = null otherwise).
class OrphanAvatar extends StatelessWidget {
  const OrphanAvatar({super.key, required this.orphan, this.size = 48});

  final Map<String, dynamic> orphan;
  final double size;

  @override
  Widget build(BuildContext context) {
    final url = orphan['photo_url'] as String?;
    final c = context.ui;
    return ClipRRect(
      borderRadius: BorderRadius.circular(AppTheme.control),
      child: Container(
        width: size,
        height: size,
        color: c.select,
        child: url != null
            ? Image.network(
                url,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => Icon(Icons.person_rounded, color: c.link),
              )
            : Icon(Icons.person_rounded, color: c.link, size: size * .55),
      ),
    );
  }
}
