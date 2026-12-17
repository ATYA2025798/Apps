import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/money.dart';
import '../../auth/data/auth_repository.dart';

Future<Customer?> showNewCustomerDialog(BuildContext context, WidgetRef ref, {String initialName = ''}) async {
  final t = AppLocalizations.of(context);
  final form = GlobalKey<FormState>();
  final name = TextEditingController(text: initialName);
  final phone = TextEditingController();
  final ok = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(t.newCustomer),
      content: Form(
        key: form,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextFormField(
              key: const Key('newCustomerName'),
              controller: name,
              autofocus: true,
              decoration: InputDecoration(labelText: t.name),
              validator: (v) => v == null || v.trim().isEmpty ? t.requiredField : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: phone,
              keyboardType: TextInputType.phone,
              textDirection: TextDirection.ltr,
              decoration: InputDecoration(labelText: t.phoneOptional, hintText: t.phoneHint),
              validator: (v) => v == null || v.trim().isEmpty || isValidPhone(normalizeDigits(v)) ? null : t.invalidPhone,
            ),
            const SizedBox(height: 8),
            Text(t.newCustomerLimitNote, style: Theme.of(ctx).textTheme.bodySmall),
          ],
        ),
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(t.cancel)),
        FilledButton(
          key: const Key('saveCustomer'),
          onPressed: () => form.currentState!.validate() ? Navigator.pop(ctx, true) : null,
          child: Text(t.save),
        ),
      ],
    ),
  );
  if (ok != true) return null;
  final p = normalizeDigits(phone.text);
  return ref.read(debtsRepositoryProvider).addCustomer(name: name.text.trim(), phone: p.isEmpty ? null : p);
}
