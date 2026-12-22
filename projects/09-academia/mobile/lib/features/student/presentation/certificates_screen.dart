import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/academy_scene.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../academy/data/models.dart';

/// "شهاداتي": view (public verify page), share (link + serial) and the PDF (downloaded with the token, then shared).
class CertificatesScreen extends ConsumerWidget {
  const CertificatesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      body: StaleAsyncView<List<Certificate>>(
        value: ref.watch(certificatesProvider),
        onRefresh: () async {
          ref.invalidate(certificatesProvider);
          await ref.read(certificatesProvider.future);
        },
        builder: (items) => ListView(
          padding: EdgeInsets.zero,
          children: [
            Stage(
              title: t.certificates,
              note: items.isEmpty ? null : t.certificateEdge,
              scene: items.isEmpty ? null : CertificateScene(items.first.token, revoked: items.first.revoked),
              sceneHeight: 240,
            ),
            if (items.isEmpty) EmptyView(icon: Icons.workspace_premium_rounded, message: t.noCertificates),
            for (final c in items)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                child: _CertificateCard(c: c),
              ),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }
}

class _CertificateCard extends ConsumerWidget {
  const _CertificateCard({required this.c});

  final Certificate c;

  Future<void> _pdf(BuildContext context, WidgetRef ref) async {
    final t = AppLocalizations.of(context);
    try {
      final bytes = await ref.read(studentRepositoryProvider).certificatePdf(c.id);
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/${c.serial}.pdf');
      await file.writeAsBytes(bytes, flush: true);
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path, mimeType: 'application/pdf')],
          title: c.courseTitle,
        ),
      );
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final ui = context.ui;
    return Sheet(
      children: [
        SheetRow(title: c.courseTitle, trailing: StateWord(c.revoked ? t.revoked : t.valid, c.revoked ? ui.bad : ui.good)),
        Fact(t.serial, c.serial, ltr: true),
        Fact(t.issued, DateFormat('yyyy/MM/dd').format(c.issuedAt.toLocal()), ltr: true),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
          child: Row(
            children: [
              Expanded(
                child: TextButton(onPressed: () => _pdf(context, ref), child: Text(t.downloadPdf)),
              ),
              Expanded(
                child: TextButton(
                  onPressed: c.revoked
                      ? null
                      : () => SharePlus.instance.share(ShareParams(text: t.shareText(c.courseTitle, c.serial, c.verifyUrl))),
                  child: Text(t.share),
                ),
              ),
              Expanded(
                child: TextButton(
                  onPressed: () => launchUrl(Uri.parse(c.verifyUrl), mode: LaunchMode.externalApplication),
                  child: Text(t.verify),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
