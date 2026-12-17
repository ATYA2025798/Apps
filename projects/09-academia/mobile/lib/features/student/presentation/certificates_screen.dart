import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../academy/data/models.dart';

/// "شهاداتي": view (public verify page), share (link + serial) and the PDF (downloaded with the token, then shared).
class CertificatesScreen extends ConsumerWidget {
  const CertificatesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.certificates)),
      body: StaleAsyncView<List<Certificate>>(
        value: ref.watch(certificatesProvider),
        onRefresh: () async {
          ref.invalidate(certificatesProvider);
          await ref.read(certificatesProvider.future);
        },
        builder: (items) => items.isEmpty
            ? ListView(children: [EmptyView(icon: Icons.workspace_premium_rounded, message: t.noCertificates)])
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: items.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (_, i) => _CertificateCard(c: items[i]),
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
      await SharePlus.instance.share(ShareParams(files: [XFile(file.path, mimeType: 'application/pdf')], title: c.courseTitle));
    } catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(errorMessage(t, e))));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final color = c.revoked ? AppTokens.danger : AppTokens.success;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(Icons.workspace_premium_rounded, color: c.revoked ? AppTokens.muted : AppTokens.certificateGold, size: 32),
                const SizedBox(width: 8),
                Expanded(child: Text(c.courseTitle, style: Theme.of(context).textTheme.titleMedium)),
                StatusChip(label: c.revoked ? t.revoked : t.valid, color: color),
              ],
            ),
            const SizedBox(height: 8),
            Text('${t.serial}: ${c.serial}', textDirection: TextDirection.rtl),
            Text(t.issuedOn(DateFormat('yyyy/MM/dd').format(c.issuedAt.toLocal())), style: const TextStyle(color: AppTokens.muted)),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                OutlinedButton.icon(
                  onPressed: () => launchUrl(Uri.parse(c.verifyUrl), mode: LaunchMode.externalApplication),
                  icon: const Icon(Icons.verified_rounded),
                  label: Text(t.verify),
                ),
                OutlinedButton.icon(
                  onPressed: c.revoked
                      ? null
                      : () => SharePlus.instance.share(ShareParams(text: t.shareText(c.courseTitle, c.serial, c.verifyUrl))),
                  icon: const Icon(Icons.share_rounded),
                  label: Text(t.share),
                ),
                OutlinedButton.icon(onPressed: () => _pdf(context, ref), icon: const Icon(Icons.picture_as_pdf_rounded), label: Text(t.downloadPdf)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
