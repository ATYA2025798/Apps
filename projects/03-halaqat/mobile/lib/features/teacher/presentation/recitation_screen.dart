import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/quran/quran_meta.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/grade_marks.dart' show knownGreen, weakRed;
import '../../../core/widgets/one_line_label.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../auth/data/auth_repository.dart' show normalizeDigits;

/// Record a recitation: type, surah/ayah range (quick picker), covered pages, grade, mistakes.
/// Saved to the outbox first, so it works without internet.
class RecitationScreen extends ConsumerStatefulWidget {
  const RecitationScreen({super.key, required this.studentId, this.studentName});

  final int studentId;
  final String? studentName;

  @override
  ConsumerState<RecitationScreen> createState() => _RecitationScreenState();
}

class _RecitationScreenState extends ConsumerState<RecitationScreen> {
  String _type = 'new';
  int _fromSurah = 1, _fromAyah = 1, _toSurah = 1, _toAyah = 7;
  int _grade = 0;
  int _mistakes = 0;
  final _note = TextEditingController();
  bool _saving = false;
  bool _tried = false;

  @override
  void dispose() {
    _note.dispose();
    super.dispose();
  }

  Future<void> _save(QuranMeta meta) async {
    final t = AppLocalizations.of(context);
    setState(() => _tried = true);
    if (meta.pagesForRange(_fromSurah, _fromAyah, _toSurah, _toAyah) == null || _grade == 0) return;
    setState(() => _saving = true);
    await ref
        .read(teacherRepositoryProvider)
        .recordRecitation(
          studentId: widget.studentId,
          type: _type,
          fromSurah: _fromSurah,
          fromAyah: _fromAyah,
          toSurah: _toSurah,
          toAyah: _toAyah,
          grade: _grade,
          mistakes: _mistakes,
          note: _note.text,
        );
    unawaited(ref.read(syncNowProvider)());
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.recitationSaved)));
    await Navigator.of(context).maybePop(true);
  }

  Future<void> _pickSurah(QuranMeta meta, bool from) async {
    final lang = Localizations.localeOf(context).languageCode;
    final picked = await showModalBottomSheet<int>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (_) => _SurahPicker(meta: meta, lang: lang),
    );
    if (picked == null) return;
    setState(() {
      if (from) {
        _fromSurah = picked;
        _fromAyah = 1;
        if (_toSurah < picked) {
          _toSurah = picked;
          _toAyah = meta.surah(picked).ayahCount;
        }
      } else {
        _toSurah = picked;
        _toAyah = meta.surah(picked).ayahCount;
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final metaAsync = ref.watch(quranMetaProvider);
    final lang = Localizations.localeOf(context).languageCode;
    return Scaffold(
      appBar: AppBar(title: TitleWithName(t.recordRecitation, widget.studentName)),
      bottomNavigationBar: ActionDock(
        children: [
          FilledButton(
            key: const ValueKey('save-recitation'),
            onPressed: _saving || metaAsync.value == null ? null : () => _save(metaAsync.value!),
            child: Text(t.save),
          ),
        ],
      ),
      body: switch (metaAsync) {
        AsyncData(value: final meta) => _form(context, t, meta, lang),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(quranMetaProvider)),
        _ => const LoadingList(),
      },
    );
  }

  Widget _form(BuildContext context, AppLocalizations t, QuranMeta meta, String lang) {
    final range = meta.pagesForRange(_fromSurah, _fromAyah, _toSurah, _toAyah);
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        SegmentedButton<String>(
          // No check icon: it costs ~54dp per segment and wrapped «مراجعة قريبة» on 360dp phones.
          showSelectedIcon: false,
          style: const ButtonStyle(padding: WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 8))),
          segments: [
            ButtonSegment(value: 'new', label: OneLineLabel(t.typeNew)),
            ButtonSegment(value: 'near_review', label: OneLineLabel(t.typeNear)),
            ButtonSegment(value: 'far_review', label: OneLineLabel(t.typeFar)),
          ],
          selected: {_type},
          onSelectionChanged: (s) => setState(() => _type = s.first),
        ),
        const SizedBox(height: 16),
        Sheet(
          children: [
            _RangeRow(
              label: t.from,
              surah: meta.surah(_fromSurah),
              ayah: _fromAyah,
              lang: lang,
              onSurah: () => _pickSurah(meta, true),
              onAyah: (v) => setState(() => _fromAyah = v),
              keyPrefix: 'from',
            ),
            _RangeRow(
              label: t.to,
              surah: meta.surah(_toSurah),
              ayah: _toAyah,
              lang: lang,
              onSurah: () => _pickSurah(meta, false),
              onAyah: (v) => setState(() => _toAyah = v),
              keyPrefix: 'to',
            ),
            Row(
              children: [
                Expanded(
                  child: Padding(
                    padding: const EdgeInsetsDirectional.fromSTEB(16, 12, 8, 12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      key: const ValueKey('pages-preview'),
                      children: [
                        Text(
                          range == null
                              ? t.invalidRange
                              : range.count == 1
                              ? t.coversPage(range.from)
                              : t.coversPages(range.from, range.to, range.count),
                          style: UiType.label.copyWith(color: range == null ? context.ui.bad : context.ui.ink),
                        ),
                        if (range != null) Text(t.juzN(meta.juzOfPage(range.from)), style: UiType.label.copyWith(color: context.ui.mute)),
                      ],
                    ),
                  ),
                ),
                TextButton(
                  onPressed: () => setState(() {
                    _toSurah = _fromSurah;
                    _fromAyah = 1;
                    _toAyah = meta.surah(_fromSurah).ayahCount;
                  }),
                  child: Text(t.wholeSurah),
                ),
              ],
            ),
          ],
        ),
        const SizedBox(height: 20),
        Text(t.grade, style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 4),
        Row(
          children: [
            for (var i = 1; i <= 5; i++) ...[
              if (i > 1) const SizedBox(width: 8),
              Expanded(
                child: Tooltip(
                  message: t.gradeOf(i),
                  child: OutlinedButton(
                    key: ValueKey('star-$i'),
                    style: OutlinedButton.styleFrom(
                      padding: EdgeInsets.zero,
                      textStyle: UiType.figure.copyWith(fontFamily: AppTokens.fontFamily, fontSize: 20),
                      backgroundColor: i > _grade ? null : (_grade <= 2 ? weakRed : knownGreen),
                      foregroundColor: i > _grade ? null : Colors.white,
                      side: i > _grade ? null : BorderSide.none,
                    ),
                    onPressed: () => setState(() => _grade = i),
                    child: Text('$i'),
                  ),
                ),
              ),
            ],
          ],
        ),
        const SizedBox(height: 8),
        if (_grade > 0 || _tried)
          Text(
            _grade == 0 ? t.gradeRequired : t.gradeHint('$_grade'),
            style: UiType.label.copyWith(color: _grade == 0 ? context.ui.bad : context.ui.text),
          ),
        const SizedBox(height: 16),
        Row(
          children: [
            Expanded(child: Text(t.mistakes, style: Theme.of(context).textTheme.titleMedium)),
            IconButton.outlined(
              tooltip: t.decrease,
              onPressed: _mistakes == 0 ? null : () => setState(() => _mistakes--),
              icon: const Icon(Icons.remove_rounded),
            ),
            SizedBox(
              width: 48,
              child: Text(
                '$_mistakes',
                key: const ValueKey('mistakes'),
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.headlineSmall,
              ),
            ),
            IconButton.filled(
              key: const ValueKey('mistake-plus'),
              tooltip: t.increase,
              onPressed: () {
                HapticFeedback.selectionClick();
                setState(() => _mistakes++);
              },
              icon: const Icon(Icons.add_rounded),
            ),
          ],
        ),
        const SizedBox(height: 16),
        TextField(
          controller: _note,
          maxLength: 500,
          decoration: InputDecoration(labelText: t.note),
        ),
      ],
    );
  }
}

class _RangeRow extends StatelessWidget {
  const _RangeRow({
    required this.label,
    required this.surah,
    required this.ayah,
    required this.lang,
    required this.onSurah,
    required this.onAyah,
    required this.keyPrefix,
  });

  final String label;
  final SurahInfo surah;
  final int ayah;
  final String lang;
  final VoidCallback onSurah;
  final ValueChanged<int> onAyah;
  final String keyPrefix;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsetsDirectional.fromSTEB(16, 10, 4, 10),
      child: Row(
        children: [
          SizedBox(
            width: 32,
            child: Text(label, style: UiType.label.copyWith(color: context.ui.mute)),
          ),
          Expanded(
            flex: 3,
            child: OutlinedButton(key: ValueKey('$keyPrefix-surah'), onPressed: onSurah, child: OneLineLabel(surah.name(lang))),
          ),
          const SizedBox(width: 6),
          IconButton(
            tooltip: t.decrease,
            onPressed: ayah > 1 ? () => onAyah(ayah - 1) : null,
            icon: const Icon(Icons.remove_circle_outline_rounded),
          ),
          SizedBox(
            width: 52,
            // Typing the number: reaching ayah 141 with the plus button alone takes 140 taps.
            child: InkWell(
              borderRadius: BorderRadius.circular(8),
              onTap: () async {
                final v = await showDialog<int>(
                  context: context,
                  builder: (_) => _AyahDialog(surah: surah.name(lang), max: surah.ayahCount),
                );
                if (v != null) onAyah(v);
              },
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    '$ayah',
                    key: ValueKey('$keyPrefix-ayah'),
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      decoration: TextDecoration.underline,
                      decorationColor: context.ui.link,
                    ),
                  ),
                  Text(t.ayahOf(surah.ayahCount), style: Theme.of(context).textTheme.labelSmall),
                ],
              ),
            ),
          ),
          IconButton(
            key: ValueKey('$keyPrefix-ayah-plus'),
            tooltip: t.increase,
            onPressed: ayah < surah.ayahCount ? () => onAyah(ayah + 1) : null,
            icon: const Icon(Icons.add_circle_outline_rounded),
          ),
        ],
      ),
    );
  }
}

class _AyahDialog extends StatefulWidget {
  const _AyahDialog({required this.surah, required this.max});

  final String surah;
  final int max;

  @override
  State<_AyahDialog> createState() => _AyahDialogState();
}

class _AyahDialogState extends State<_AyahDialog> {
  final _c = TextEditingController();
  bool _wrong = false;

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  void _submit() {
    final v = int.tryParse(normalizeDigits(_c.text));
    if (v == null || v < 1 || v > widget.max) {
      setState(() => _wrong = true);
      return;
    }
    Navigator.pop(context, v);
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(widget.surah),
      content: TextField(
        key: const ValueKey('ayah-number'),
        controller: _c,
        autofocus: true,
        keyboardType: TextInputType.number,
        decoration: InputDecoration(labelText: t.ayahNumber(widget.max), errorText: _wrong ? t.ayahNumberWrong(widget.max) : null),
        onSubmitted: (_) => _submit(),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(t.cancel)),
        FilledButton(key: const ValueKey('ayah-ok'), onPressed: _submit, child: Text(t.confirm)),
      ],
    );
  }
}

class _SurahPicker extends StatefulWidget {
  const _SurahPicker({required this.meta, required this.lang});

  final QuranMeta meta;
  final String lang;

  @override
  State<_SurahPicker> createState() => _SurahPickerState();
}

class _SurahPickerState extends State<_SurahPicker> {
  String _q = '';

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final q = _q.trim();
    final list = widget.meta.surahs
        .where((s) => q.isEmpty || s.nameAr.contains(q) || s.nameEn.toLowerCase().contains(q.toLowerCase()) || '${s.number}' == q)
        .toList();
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: TextField(
              autofocus: true,
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search_rounded), hintText: t.searchSurah),
              onChanged: (v) => setState(() => _q = v),
            ),
          ),
          Expanded(
            child: ListView.builder(
              itemCount: list.length,
              itemBuilder: (_, i) {
                final s = list[i];
                return ListTile(
                  leading: SizedBox(
                    width: 32,
                    child: Text('${s.number}', style: UiType.amount.copyWith(color: context.ui.mute)),
                  ),
                  title: Text(s.name(widget.lang)),
                  subtitle: Text(t.surahMeta(s.ayahCount, s.startPage)),
                  onTap: () => Navigator.pop(context, s.number),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
