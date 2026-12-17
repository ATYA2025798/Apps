// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $MedicinesTable extends Medicines
    with TableInfo<$MedicinesTable, Medicine> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $MedicinesTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _nameArMeta = const VerificationMeta('nameAr');
  @override
  late final GeneratedColumn<String> nameAr = GeneratedColumn<String>(
    'name_ar',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _nameEnMeta = const VerificationMeta('nameEn');
  @override
  late final GeneratedColumn<String> nameEn = GeneratedColumn<String>(
    'name_en',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _ingredientIdMeta = const VerificationMeta(
    'ingredientId',
  );
  @override
  late final GeneratedColumn<int> ingredientId = GeneratedColumn<int>(
    'ingredient_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _ingredientNameMeta = const VerificationMeta(
    'ingredientName',
  );
  @override
  late final GeneratedColumn<String> ingredientName = GeneratedColumn<String>(
    'ingredient_name',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _ingredientNameArMeta = const VerificationMeta(
    'ingredientNameAr',
  );
  @override
  late final GeneratedColumn<String> ingredientNameAr = GeneratedColumn<String>(
    'ingredient_name_ar',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _strengthMeta = const VerificationMeta(
    'strength',
  );
  @override
  late final GeneratedColumn<String> strength = GeneratedColumn<String>(
    'strength',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _formMeta = const VerificationMeta('form');
  @override
  late final GeneratedColumn<String> form = GeneratedColumn<String>(
    'form',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _formLabelMeta = const VerificationMeta(
    'formLabel',
  );
  @override
  late final GeneratedColumn<String> formLabel = GeneratedColumn<String>(
    'form_label',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _packSizeMeta = const VerificationMeta(
    'packSize',
  );
  @override
  late final GeneratedColumn<String> packSize = GeneratedColumn<String>(
    'pack_size',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _barcodeMeta = const VerificationMeta(
    'barcode',
  );
  @override
  late final GeneratedColumn<String> barcode = GeneratedColumn<String>(
    'barcode',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _prescriptionOnlyMeta = const VerificationMeta(
    'prescriptionOnly',
  );
  @override
  late final GeneratedColumn<bool> prescriptionOnly = GeneratedColumn<bool>(
    'prescription_only',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("prescription_only" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _isChronicMeta = const VerificationMeta(
    'isChronic',
  );
  @override
  late final GeneratedColumn<bool> isChronic = GeneratedColumn<bool>(
    'is_chronic',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("is_chronic" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    nameAr,
    nameEn,
    ingredientId,
    ingredientName,
    ingredientNameAr,
    strength,
    form,
    formLabel,
    packSize,
    barcode,
    prescriptionOnly,
    isChronic,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'medicines';
  @override
  VerificationContext validateIntegrity(
    Insertable<Medicine> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('name_ar')) {
      context.handle(
        _nameArMeta,
        nameAr.isAcceptableOrUnknown(data['name_ar']!, _nameArMeta),
      );
    } else if (isInserting) {
      context.missing(_nameArMeta);
    }
    if (data.containsKey('name_en')) {
      context.handle(
        _nameEnMeta,
        nameEn.isAcceptableOrUnknown(data['name_en']!, _nameEnMeta),
      );
    } else if (isInserting) {
      context.missing(_nameEnMeta);
    }
    if (data.containsKey('ingredient_id')) {
      context.handle(
        _ingredientIdMeta,
        ingredientId.isAcceptableOrUnknown(
          data['ingredient_id']!,
          _ingredientIdMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_ingredientIdMeta);
    }
    if (data.containsKey('ingredient_name')) {
      context.handle(
        _ingredientNameMeta,
        ingredientName.isAcceptableOrUnknown(
          data['ingredient_name']!,
          _ingredientNameMeta,
        ),
      );
    }
    if (data.containsKey('ingredient_name_ar')) {
      context.handle(
        _ingredientNameArMeta,
        ingredientNameAr.isAcceptableOrUnknown(
          data['ingredient_name_ar']!,
          _ingredientNameArMeta,
        ),
      );
    }
    if (data.containsKey('strength')) {
      context.handle(
        _strengthMeta,
        strength.isAcceptableOrUnknown(data['strength']!, _strengthMeta),
      );
    } else if (isInserting) {
      context.missing(_strengthMeta);
    }
    if (data.containsKey('form')) {
      context.handle(
        _formMeta,
        form.isAcceptableOrUnknown(data['form']!, _formMeta),
      );
    } else if (isInserting) {
      context.missing(_formMeta);
    }
    if (data.containsKey('form_label')) {
      context.handle(
        _formLabelMeta,
        formLabel.isAcceptableOrUnknown(data['form_label']!, _formLabelMeta),
      );
    }
    if (data.containsKey('pack_size')) {
      context.handle(
        _packSizeMeta,
        packSize.isAcceptableOrUnknown(data['pack_size']!, _packSizeMeta),
      );
    }
    if (data.containsKey('barcode')) {
      context.handle(
        _barcodeMeta,
        barcode.isAcceptableOrUnknown(data['barcode']!, _barcodeMeta),
      );
    }
    if (data.containsKey('prescription_only')) {
      context.handle(
        _prescriptionOnlyMeta,
        prescriptionOnly.isAcceptableOrUnknown(
          data['prescription_only']!,
          _prescriptionOnlyMeta,
        ),
      );
    }
    if (data.containsKey('is_chronic')) {
      context.handle(
        _isChronicMeta,
        isChronic.isAcceptableOrUnknown(data['is_chronic']!, _isChronicMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Medicine map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Medicine(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      nameAr: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}name_ar'],
      )!,
      nameEn: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}name_en'],
      )!,
      ingredientId: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}ingredient_id'],
      )!,
      ingredientName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}ingredient_name'],
      ),
      ingredientNameAr: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}ingredient_name_ar'],
      ),
      strength: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}strength'],
      )!,
      form: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form'],
      )!,
      formLabel: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}form_label'],
      ),
      packSize: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}pack_size'],
      ),
      barcode: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}barcode'],
      ),
      prescriptionOnly: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}prescription_only'],
      )!,
      isChronic: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}is_chronic'],
      )!,
    );
  }

  @override
  $MedicinesTable createAlias(String alias) {
    return $MedicinesTable(attachedDatabase, alias);
  }
}

class Medicine extends DataClass implements Insertable<Medicine> {
  final int id;
  final String nameAr;
  final String nameEn;
  final int ingredientId;
  final String? ingredientName;
  final String? ingredientNameAr;
  final String strength;
  final String form;
  final String? formLabel;
  final String? packSize;
  final String? barcode;
  final bool prescriptionOnly;
  final bool isChronic;
  const Medicine({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.ingredientId,
    this.ingredientName,
    this.ingredientNameAr,
    required this.strength,
    required this.form,
    this.formLabel,
    this.packSize,
    this.barcode,
    required this.prescriptionOnly,
    required this.isChronic,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['name_ar'] = Variable<String>(nameAr);
    map['name_en'] = Variable<String>(nameEn);
    map['ingredient_id'] = Variable<int>(ingredientId);
    if (!nullToAbsent || ingredientName != null) {
      map['ingredient_name'] = Variable<String>(ingredientName);
    }
    if (!nullToAbsent || ingredientNameAr != null) {
      map['ingredient_name_ar'] = Variable<String>(ingredientNameAr);
    }
    map['strength'] = Variable<String>(strength);
    map['form'] = Variable<String>(form);
    if (!nullToAbsent || formLabel != null) {
      map['form_label'] = Variable<String>(formLabel);
    }
    if (!nullToAbsent || packSize != null) {
      map['pack_size'] = Variable<String>(packSize);
    }
    if (!nullToAbsent || barcode != null) {
      map['barcode'] = Variable<String>(barcode);
    }
    map['prescription_only'] = Variable<bool>(prescriptionOnly);
    map['is_chronic'] = Variable<bool>(isChronic);
    return map;
  }

  MedicinesCompanion toCompanion(bool nullToAbsent) {
    return MedicinesCompanion(
      id: Value(id),
      nameAr: Value(nameAr),
      nameEn: Value(nameEn),
      ingredientId: Value(ingredientId),
      ingredientName: ingredientName == null && nullToAbsent
          ? const Value.absent()
          : Value(ingredientName),
      ingredientNameAr: ingredientNameAr == null && nullToAbsent
          ? const Value.absent()
          : Value(ingredientNameAr),
      strength: Value(strength),
      form: Value(form),
      formLabel: formLabel == null && nullToAbsent
          ? const Value.absent()
          : Value(formLabel),
      packSize: packSize == null && nullToAbsent
          ? const Value.absent()
          : Value(packSize),
      barcode: barcode == null && nullToAbsent
          ? const Value.absent()
          : Value(barcode),
      prescriptionOnly: Value(prescriptionOnly),
      isChronic: Value(isChronic),
    );
  }

  factory Medicine.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Medicine(
      id: serializer.fromJson<int>(json['id']),
      nameAr: serializer.fromJson<String>(json['nameAr']),
      nameEn: serializer.fromJson<String>(json['nameEn']),
      ingredientId: serializer.fromJson<int>(json['ingredientId']),
      ingredientName: serializer.fromJson<String?>(json['ingredientName']),
      ingredientNameAr: serializer.fromJson<String?>(json['ingredientNameAr']),
      strength: serializer.fromJson<String>(json['strength']),
      form: serializer.fromJson<String>(json['form']),
      formLabel: serializer.fromJson<String?>(json['formLabel']),
      packSize: serializer.fromJson<String?>(json['packSize']),
      barcode: serializer.fromJson<String?>(json['barcode']),
      prescriptionOnly: serializer.fromJson<bool>(json['prescriptionOnly']),
      isChronic: serializer.fromJson<bool>(json['isChronic']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'nameAr': serializer.toJson<String>(nameAr),
      'nameEn': serializer.toJson<String>(nameEn),
      'ingredientId': serializer.toJson<int>(ingredientId),
      'ingredientName': serializer.toJson<String?>(ingredientName),
      'ingredientNameAr': serializer.toJson<String?>(ingredientNameAr),
      'strength': serializer.toJson<String>(strength),
      'form': serializer.toJson<String>(form),
      'formLabel': serializer.toJson<String?>(formLabel),
      'packSize': serializer.toJson<String?>(packSize),
      'barcode': serializer.toJson<String?>(barcode),
      'prescriptionOnly': serializer.toJson<bool>(prescriptionOnly),
      'isChronic': serializer.toJson<bool>(isChronic),
    };
  }

  Medicine copyWith({
    int? id,
    String? nameAr,
    String? nameEn,
    int? ingredientId,
    Value<String?> ingredientName = const Value.absent(),
    Value<String?> ingredientNameAr = const Value.absent(),
    String? strength,
    String? form,
    Value<String?> formLabel = const Value.absent(),
    Value<String?> packSize = const Value.absent(),
    Value<String?> barcode = const Value.absent(),
    bool? prescriptionOnly,
    bool? isChronic,
  }) => Medicine(
    id: id ?? this.id,
    nameAr: nameAr ?? this.nameAr,
    nameEn: nameEn ?? this.nameEn,
    ingredientId: ingredientId ?? this.ingredientId,
    ingredientName: ingredientName.present
        ? ingredientName.value
        : this.ingredientName,
    ingredientNameAr: ingredientNameAr.present
        ? ingredientNameAr.value
        : this.ingredientNameAr,
    strength: strength ?? this.strength,
    form: form ?? this.form,
    formLabel: formLabel.present ? formLabel.value : this.formLabel,
    packSize: packSize.present ? packSize.value : this.packSize,
    barcode: barcode.present ? barcode.value : this.barcode,
    prescriptionOnly: prescriptionOnly ?? this.prescriptionOnly,
    isChronic: isChronic ?? this.isChronic,
  );
  Medicine copyWithCompanion(MedicinesCompanion data) {
    return Medicine(
      id: data.id.present ? data.id.value : this.id,
      nameAr: data.nameAr.present ? data.nameAr.value : this.nameAr,
      nameEn: data.nameEn.present ? data.nameEn.value : this.nameEn,
      ingredientId: data.ingredientId.present
          ? data.ingredientId.value
          : this.ingredientId,
      ingredientName: data.ingredientName.present
          ? data.ingredientName.value
          : this.ingredientName,
      ingredientNameAr: data.ingredientNameAr.present
          ? data.ingredientNameAr.value
          : this.ingredientNameAr,
      strength: data.strength.present ? data.strength.value : this.strength,
      form: data.form.present ? data.form.value : this.form,
      formLabel: data.formLabel.present ? data.formLabel.value : this.formLabel,
      packSize: data.packSize.present ? data.packSize.value : this.packSize,
      barcode: data.barcode.present ? data.barcode.value : this.barcode,
      prescriptionOnly: data.prescriptionOnly.present
          ? data.prescriptionOnly.value
          : this.prescriptionOnly,
      isChronic: data.isChronic.present ? data.isChronic.value : this.isChronic,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Medicine(')
          ..write('id: $id, ')
          ..write('nameAr: $nameAr, ')
          ..write('nameEn: $nameEn, ')
          ..write('ingredientId: $ingredientId, ')
          ..write('ingredientName: $ingredientName, ')
          ..write('ingredientNameAr: $ingredientNameAr, ')
          ..write('strength: $strength, ')
          ..write('form: $form, ')
          ..write('formLabel: $formLabel, ')
          ..write('packSize: $packSize, ')
          ..write('barcode: $barcode, ')
          ..write('prescriptionOnly: $prescriptionOnly, ')
          ..write('isChronic: $isChronic')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    nameAr,
    nameEn,
    ingredientId,
    ingredientName,
    ingredientNameAr,
    strength,
    form,
    formLabel,
    packSize,
    barcode,
    prescriptionOnly,
    isChronic,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Medicine &&
          other.id == this.id &&
          other.nameAr == this.nameAr &&
          other.nameEn == this.nameEn &&
          other.ingredientId == this.ingredientId &&
          other.ingredientName == this.ingredientName &&
          other.ingredientNameAr == this.ingredientNameAr &&
          other.strength == this.strength &&
          other.form == this.form &&
          other.formLabel == this.formLabel &&
          other.packSize == this.packSize &&
          other.barcode == this.barcode &&
          other.prescriptionOnly == this.prescriptionOnly &&
          other.isChronic == this.isChronic);
}

class MedicinesCompanion extends UpdateCompanion<Medicine> {
  final Value<int> id;
  final Value<String> nameAr;
  final Value<String> nameEn;
  final Value<int> ingredientId;
  final Value<String?> ingredientName;
  final Value<String?> ingredientNameAr;
  final Value<String> strength;
  final Value<String> form;
  final Value<String?> formLabel;
  final Value<String?> packSize;
  final Value<String?> barcode;
  final Value<bool> prescriptionOnly;
  final Value<bool> isChronic;
  const MedicinesCompanion({
    this.id = const Value.absent(),
    this.nameAr = const Value.absent(),
    this.nameEn = const Value.absent(),
    this.ingredientId = const Value.absent(),
    this.ingredientName = const Value.absent(),
    this.ingredientNameAr = const Value.absent(),
    this.strength = const Value.absent(),
    this.form = const Value.absent(),
    this.formLabel = const Value.absent(),
    this.packSize = const Value.absent(),
    this.barcode = const Value.absent(),
    this.prescriptionOnly = const Value.absent(),
    this.isChronic = const Value.absent(),
  });
  MedicinesCompanion.insert({
    this.id = const Value.absent(),
    required String nameAr,
    required String nameEn,
    required int ingredientId,
    this.ingredientName = const Value.absent(),
    this.ingredientNameAr = const Value.absent(),
    required String strength,
    required String form,
    this.formLabel = const Value.absent(),
    this.packSize = const Value.absent(),
    this.barcode = const Value.absent(),
    this.prescriptionOnly = const Value.absent(),
    this.isChronic = const Value.absent(),
  }) : nameAr = Value(nameAr),
       nameEn = Value(nameEn),
       ingredientId = Value(ingredientId),
       strength = Value(strength),
       form = Value(form);
  static Insertable<Medicine> custom({
    Expression<int>? id,
    Expression<String>? nameAr,
    Expression<String>? nameEn,
    Expression<int>? ingredientId,
    Expression<String>? ingredientName,
    Expression<String>? ingredientNameAr,
    Expression<String>? strength,
    Expression<String>? form,
    Expression<String>? formLabel,
    Expression<String>? packSize,
    Expression<String>? barcode,
    Expression<bool>? prescriptionOnly,
    Expression<bool>? isChronic,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (nameAr != null) 'name_ar': nameAr,
      if (nameEn != null) 'name_en': nameEn,
      if (ingredientId != null) 'ingredient_id': ingredientId,
      if (ingredientName != null) 'ingredient_name': ingredientName,
      if (ingredientNameAr != null) 'ingredient_name_ar': ingredientNameAr,
      if (strength != null) 'strength': strength,
      if (form != null) 'form': form,
      if (formLabel != null) 'form_label': formLabel,
      if (packSize != null) 'pack_size': packSize,
      if (barcode != null) 'barcode': barcode,
      if (prescriptionOnly != null) 'prescription_only': prescriptionOnly,
      if (isChronic != null) 'is_chronic': isChronic,
    });
  }

  MedicinesCompanion copyWith({
    Value<int>? id,
    Value<String>? nameAr,
    Value<String>? nameEn,
    Value<int>? ingredientId,
    Value<String?>? ingredientName,
    Value<String?>? ingredientNameAr,
    Value<String>? strength,
    Value<String>? form,
    Value<String?>? formLabel,
    Value<String?>? packSize,
    Value<String?>? barcode,
    Value<bool>? prescriptionOnly,
    Value<bool>? isChronic,
  }) {
    return MedicinesCompanion(
      id: id ?? this.id,
      nameAr: nameAr ?? this.nameAr,
      nameEn: nameEn ?? this.nameEn,
      ingredientId: ingredientId ?? this.ingredientId,
      ingredientName: ingredientName ?? this.ingredientName,
      ingredientNameAr: ingredientNameAr ?? this.ingredientNameAr,
      strength: strength ?? this.strength,
      form: form ?? this.form,
      formLabel: formLabel ?? this.formLabel,
      packSize: packSize ?? this.packSize,
      barcode: barcode ?? this.barcode,
      prescriptionOnly: prescriptionOnly ?? this.prescriptionOnly,
      isChronic: isChronic ?? this.isChronic,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (nameAr.present) {
      map['name_ar'] = Variable<String>(nameAr.value);
    }
    if (nameEn.present) {
      map['name_en'] = Variable<String>(nameEn.value);
    }
    if (ingredientId.present) {
      map['ingredient_id'] = Variable<int>(ingredientId.value);
    }
    if (ingredientName.present) {
      map['ingredient_name'] = Variable<String>(ingredientName.value);
    }
    if (ingredientNameAr.present) {
      map['ingredient_name_ar'] = Variable<String>(ingredientNameAr.value);
    }
    if (strength.present) {
      map['strength'] = Variable<String>(strength.value);
    }
    if (form.present) {
      map['form'] = Variable<String>(form.value);
    }
    if (formLabel.present) {
      map['form_label'] = Variable<String>(formLabel.value);
    }
    if (packSize.present) {
      map['pack_size'] = Variable<String>(packSize.value);
    }
    if (barcode.present) {
      map['barcode'] = Variable<String>(barcode.value);
    }
    if (prescriptionOnly.present) {
      map['prescription_only'] = Variable<bool>(prescriptionOnly.value);
    }
    if (isChronic.present) {
      map['is_chronic'] = Variable<bool>(isChronic.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('MedicinesCompanion(')
          ..write('id: $id, ')
          ..write('nameAr: $nameAr, ')
          ..write('nameEn: $nameEn, ')
          ..write('ingredientId: $ingredientId, ')
          ..write('ingredientName: $ingredientName, ')
          ..write('ingredientNameAr: $ingredientNameAr, ')
          ..write('strength: $strength, ')
          ..write('form: $form, ')
          ..write('formLabel: $formLabel, ')
          ..write('packSize: $packSize, ')
          ..write('barcode: $barcode, ')
          ..write('prescriptionOnly: $prescriptionOnly, ')
          ..write('isChronic: $isChronic')
          ..write(')'))
        .toString();
  }
}

class $BatchesTable extends Batches with TableInfo<$BatchesTable, Batche> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $BatchesTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _medicineIdMeta = const VerificationMeta(
    'medicineId',
  );
  @override
  late final GeneratedColumn<int> medicineId = GeneratedColumn<int>(
    'medicine_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _batchNoMeta = const VerificationMeta(
    'batchNo',
  );
  @override
  late final GeneratedColumn<String> batchNo = GeneratedColumn<String>(
    'batch_no',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _expiryDateMeta = const VerificationMeta(
    'expiryDate',
  );
  @override
  late final GeneratedColumn<String> expiryDate = GeneratedColumn<String>(
    'expiry_date',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _quantityMeta = const VerificationMeta(
    'quantity',
  );
  @override
  late final GeneratedColumn<int> quantity = GeneratedColumn<int>(
    'quantity',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _reservedQtyMeta = const VerificationMeta(
    'reservedQty',
  );
  @override
  late final GeneratedColumn<int> reservedQty = GeneratedColumn<int>(
    'reserved_qty',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _purchasePriceMinorMeta =
      const VerificationMeta('purchasePriceMinor');
  @override
  late final GeneratedColumn<int> purchasePriceMinor = GeneratedColumn<int>(
    'purchase_price_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _salePriceMinorMeta = const VerificationMeta(
    'salePriceMinor',
  );
  @override
  late final GeneratedColumn<int> salePriceMinor = GeneratedColumn<int>(
    'sale_price_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _supplierMeta = const VerificationMeta(
    'supplier',
  );
  @override
  late final GeneratedColumn<String> supplier = GeneratedColumn<String>(
    'supplier',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    medicineId,
    batchNo,
    expiryDate,
    quantity,
    reservedQty,
    purchasePriceMinor,
    salePriceMinor,
    supplier,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'batches';
  @override
  VerificationContext validateIntegrity(
    Insertable<Batche> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('medicine_id')) {
      context.handle(
        _medicineIdMeta,
        medicineId.isAcceptableOrUnknown(data['medicine_id']!, _medicineIdMeta),
      );
    } else if (isInserting) {
      context.missing(_medicineIdMeta);
    }
    if (data.containsKey('batch_no')) {
      context.handle(
        _batchNoMeta,
        batchNo.isAcceptableOrUnknown(data['batch_no']!, _batchNoMeta),
      );
    } else if (isInserting) {
      context.missing(_batchNoMeta);
    }
    if (data.containsKey('expiry_date')) {
      context.handle(
        _expiryDateMeta,
        expiryDate.isAcceptableOrUnknown(data['expiry_date']!, _expiryDateMeta),
      );
    } else if (isInserting) {
      context.missing(_expiryDateMeta);
    }
    if (data.containsKey('quantity')) {
      context.handle(
        _quantityMeta,
        quantity.isAcceptableOrUnknown(data['quantity']!, _quantityMeta),
      );
    } else if (isInserting) {
      context.missing(_quantityMeta);
    }
    if (data.containsKey('reserved_qty')) {
      context.handle(
        _reservedQtyMeta,
        reservedQty.isAcceptableOrUnknown(
          data['reserved_qty']!,
          _reservedQtyMeta,
        ),
      );
    }
    if (data.containsKey('purchase_price_minor')) {
      context.handle(
        _purchasePriceMinorMeta,
        purchasePriceMinor.isAcceptableOrUnknown(
          data['purchase_price_minor']!,
          _purchasePriceMinorMeta,
        ),
      );
    }
    if (data.containsKey('sale_price_minor')) {
      context.handle(
        _salePriceMinorMeta,
        salePriceMinor.isAcceptableOrUnknown(
          data['sale_price_minor']!,
          _salePriceMinorMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_salePriceMinorMeta);
    }
    if (data.containsKey('supplier')) {
      context.handle(
        _supplierMeta,
        supplier.isAcceptableOrUnknown(data['supplier']!, _supplierMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Batche map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Batche(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      medicineId: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}medicine_id'],
      )!,
      batchNo: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}batch_no'],
      )!,
      expiryDate: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}expiry_date'],
      )!,
      quantity: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}quantity'],
      )!,
      reservedQty: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}reserved_qty'],
      )!,
      purchasePriceMinor: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}purchase_price_minor'],
      )!,
      salePriceMinor: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}sale_price_minor'],
      )!,
      supplier: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}supplier'],
      ),
    );
  }

  @override
  $BatchesTable createAlias(String alias) {
    return $BatchesTable(attachedDatabase, alias);
  }
}

class Batche extends DataClass implements Insertable<Batche> {
  final int id;
  final int medicineId;
  final String batchNo;

  /// yyyy-mm-dd
  final String expiryDate;
  final int quantity;
  final int reservedQty;
  final int purchasePriceMinor;
  final int salePriceMinor;
  final String? supplier;
  const Batche({
    required this.id,
    required this.medicineId,
    required this.batchNo,
    required this.expiryDate,
    required this.quantity,
    required this.reservedQty,
    required this.purchasePriceMinor,
    required this.salePriceMinor,
    this.supplier,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['medicine_id'] = Variable<int>(medicineId);
    map['batch_no'] = Variable<String>(batchNo);
    map['expiry_date'] = Variable<String>(expiryDate);
    map['quantity'] = Variable<int>(quantity);
    map['reserved_qty'] = Variable<int>(reservedQty);
    map['purchase_price_minor'] = Variable<int>(purchasePriceMinor);
    map['sale_price_minor'] = Variable<int>(salePriceMinor);
    if (!nullToAbsent || supplier != null) {
      map['supplier'] = Variable<String>(supplier);
    }
    return map;
  }

  BatchesCompanion toCompanion(bool nullToAbsent) {
    return BatchesCompanion(
      id: Value(id),
      medicineId: Value(medicineId),
      batchNo: Value(batchNo),
      expiryDate: Value(expiryDate),
      quantity: Value(quantity),
      reservedQty: Value(reservedQty),
      purchasePriceMinor: Value(purchasePriceMinor),
      salePriceMinor: Value(salePriceMinor),
      supplier: supplier == null && nullToAbsent
          ? const Value.absent()
          : Value(supplier),
    );
  }

  factory Batche.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Batche(
      id: serializer.fromJson<int>(json['id']),
      medicineId: serializer.fromJson<int>(json['medicineId']),
      batchNo: serializer.fromJson<String>(json['batchNo']),
      expiryDate: serializer.fromJson<String>(json['expiryDate']),
      quantity: serializer.fromJson<int>(json['quantity']),
      reservedQty: serializer.fromJson<int>(json['reservedQty']),
      purchasePriceMinor: serializer.fromJson<int>(json['purchasePriceMinor']),
      salePriceMinor: serializer.fromJson<int>(json['salePriceMinor']),
      supplier: serializer.fromJson<String?>(json['supplier']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'medicineId': serializer.toJson<int>(medicineId),
      'batchNo': serializer.toJson<String>(batchNo),
      'expiryDate': serializer.toJson<String>(expiryDate),
      'quantity': serializer.toJson<int>(quantity),
      'reservedQty': serializer.toJson<int>(reservedQty),
      'purchasePriceMinor': serializer.toJson<int>(purchasePriceMinor),
      'salePriceMinor': serializer.toJson<int>(salePriceMinor),
      'supplier': serializer.toJson<String?>(supplier),
    };
  }

  Batche copyWith({
    int? id,
    int? medicineId,
    String? batchNo,
    String? expiryDate,
    int? quantity,
    int? reservedQty,
    int? purchasePriceMinor,
    int? salePriceMinor,
    Value<String?> supplier = const Value.absent(),
  }) => Batche(
    id: id ?? this.id,
    medicineId: medicineId ?? this.medicineId,
    batchNo: batchNo ?? this.batchNo,
    expiryDate: expiryDate ?? this.expiryDate,
    quantity: quantity ?? this.quantity,
    reservedQty: reservedQty ?? this.reservedQty,
    purchasePriceMinor: purchasePriceMinor ?? this.purchasePriceMinor,
    salePriceMinor: salePriceMinor ?? this.salePriceMinor,
    supplier: supplier.present ? supplier.value : this.supplier,
  );
  Batche copyWithCompanion(BatchesCompanion data) {
    return Batche(
      id: data.id.present ? data.id.value : this.id,
      medicineId: data.medicineId.present
          ? data.medicineId.value
          : this.medicineId,
      batchNo: data.batchNo.present ? data.batchNo.value : this.batchNo,
      expiryDate: data.expiryDate.present
          ? data.expiryDate.value
          : this.expiryDate,
      quantity: data.quantity.present ? data.quantity.value : this.quantity,
      reservedQty: data.reservedQty.present
          ? data.reservedQty.value
          : this.reservedQty,
      purchasePriceMinor: data.purchasePriceMinor.present
          ? data.purchasePriceMinor.value
          : this.purchasePriceMinor,
      salePriceMinor: data.salePriceMinor.present
          ? data.salePriceMinor.value
          : this.salePriceMinor,
      supplier: data.supplier.present ? data.supplier.value : this.supplier,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Batche(')
          ..write('id: $id, ')
          ..write('medicineId: $medicineId, ')
          ..write('batchNo: $batchNo, ')
          ..write('expiryDate: $expiryDate, ')
          ..write('quantity: $quantity, ')
          ..write('reservedQty: $reservedQty, ')
          ..write('purchasePriceMinor: $purchasePriceMinor, ')
          ..write('salePriceMinor: $salePriceMinor, ')
          ..write('supplier: $supplier')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    medicineId,
    batchNo,
    expiryDate,
    quantity,
    reservedQty,
    purchasePriceMinor,
    salePriceMinor,
    supplier,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Batche &&
          other.id == this.id &&
          other.medicineId == this.medicineId &&
          other.batchNo == this.batchNo &&
          other.expiryDate == this.expiryDate &&
          other.quantity == this.quantity &&
          other.reservedQty == this.reservedQty &&
          other.purchasePriceMinor == this.purchasePriceMinor &&
          other.salePriceMinor == this.salePriceMinor &&
          other.supplier == this.supplier);
}

class BatchesCompanion extends UpdateCompanion<Batche> {
  final Value<int> id;
  final Value<int> medicineId;
  final Value<String> batchNo;
  final Value<String> expiryDate;
  final Value<int> quantity;
  final Value<int> reservedQty;
  final Value<int> purchasePriceMinor;
  final Value<int> salePriceMinor;
  final Value<String?> supplier;
  const BatchesCompanion({
    this.id = const Value.absent(),
    this.medicineId = const Value.absent(),
    this.batchNo = const Value.absent(),
    this.expiryDate = const Value.absent(),
    this.quantity = const Value.absent(),
    this.reservedQty = const Value.absent(),
    this.purchasePriceMinor = const Value.absent(),
    this.salePriceMinor = const Value.absent(),
    this.supplier = const Value.absent(),
  });
  BatchesCompanion.insert({
    this.id = const Value.absent(),
    required int medicineId,
    required String batchNo,
    required String expiryDate,
    required int quantity,
    this.reservedQty = const Value.absent(),
    this.purchasePriceMinor = const Value.absent(),
    required int salePriceMinor,
    this.supplier = const Value.absent(),
  }) : medicineId = Value(medicineId),
       batchNo = Value(batchNo),
       expiryDate = Value(expiryDate),
       quantity = Value(quantity),
       salePriceMinor = Value(salePriceMinor);
  static Insertable<Batche> custom({
    Expression<int>? id,
    Expression<int>? medicineId,
    Expression<String>? batchNo,
    Expression<String>? expiryDate,
    Expression<int>? quantity,
    Expression<int>? reservedQty,
    Expression<int>? purchasePriceMinor,
    Expression<int>? salePriceMinor,
    Expression<String>? supplier,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (medicineId != null) 'medicine_id': medicineId,
      if (batchNo != null) 'batch_no': batchNo,
      if (expiryDate != null) 'expiry_date': expiryDate,
      if (quantity != null) 'quantity': quantity,
      if (reservedQty != null) 'reserved_qty': reservedQty,
      if (purchasePriceMinor != null)
        'purchase_price_minor': purchasePriceMinor,
      if (salePriceMinor != null) 'sale_price_minor': salePriceMinor,
      if (supplier != null) 'supplier': supplier,
    });
  }

  BatchesCompanion copyWith({
    Value<int>? id,
    Value<int>? medicineId,
    Value<String>? batchNo,
    Value<String>? expiryDate,
    Value<int>? quantity,
    Value<int>? reservedQty,
    Value<int>? purchasePriceMinor,
    Value<int>? salePriceMinor,
    Value<String?>? supplier,
  }) {
    return BatchesCompanion(
      id: id ?? this.id,
      medicineId: medicineId ?? this.medicineId,
      batchNo: batchNo ?? this.batchNo,
      expiryDate: expiryDate ?? this.expiryDate,
      quantity: quantity ?? this.quantity,
      reservedQty: reservedQty ?? this.reservedQty,
      purchasePriceMinor: purchasePriceMinor ?? this.purchasePriceMinor,
      salePriceMinor: salePriceMinor ?? this.salePriceMinor,
      supplier: supplier ?? this.supplier,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (medicineId.present) {
      map['medicine_id'] = Variable<int>(medicineId.value);
    }
    if (batchNo.present) {
      map['batch_no'] = Variable<String>(batchNo.value);
    }
    if (expiryDate.present) {
      map['expiry_date'] = Variable<String>(expiryDate.value);
    }
    if (quantity.present) {
      map['quantity'] = Variable<int>(quantity.value);
    }
    if (reservedQty.present) {
      map['reserved_qty'] = Variable<int>(reservedQty.value);
    }
    if (purchasePriceMinor.present) {
      map['purchase_price_minor'] = Variable<int>(purchasePriceMinor.value);
    }
    if (salePriceMinor.present) {
      map['sale_price_minor'] = Variable<int>(salePriceMinor.value);
    }
    if (supplier.present) {
      map['supplier'] = Variable<String>(supplier.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('BatchesCompanion(')
          ..write('id: $id, ')
          ..write('medicineId: $medicineId, ')
          ..write('batchNo: $batchNo, ')
          ..write('expiryDate: $expiryDate, ')
          ..write('quantity: $quantity, ')
          ..write('reservedQty: $reservedQty, ')
          ..write('purchasePriceMinor: $purchasePriceMinor, ')
          ..write('salePriceMinor: $salePriceMinor, ')
          ..write('supplier: $supplier')
          ..write(')'))
        .toString();
  }
}

class $ReceiptsTable extends Receipts with TableInfo<$ReceiptsTable, Receipt> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $ReceiptsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _clientUuidMeta = const VerificationMeta(
    'clientUuid',
  );
  @override
  late final GeneratedColumn<String> clientUuid = GeneratedColumn<String>(
    'client_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _numberMeta = const VerificationMeta('number');
  @override
  late final GeneratedColumn<String> number = GeneratedColumn<String>(
    'number',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _totalMinorMeta = const VerificationMeta(
    'totalMinor',
  );
  @override
  late final GeneratedColumn<int> totalMinor = GeneratedColumn<int>(
    'total_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _paymentMethodMeta = const VerificationMeta(
    'paymentMethod',
  );
  @override
  late final GeneratedColumn<String> paymentMethod = GeneratedColumn<String>(
    'payment_method',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _withPrescriptionMeta = const VerificationMeta(
    'withPrescription',
  );
  @override
  late final GeneratedColumn<bool> withPrescription = GeneratedColumn<bool>(
    'with_prescription',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("with_prescription" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _hasConflictMeta = const VerificationMeta(
    'hasConflict',
  );
  @override
  late final GeneratedColumn<bool> hasConflict = GeneratedColumn<bool>(
    'has_conflict',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("has_conflict" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _itemsJsonMeta = const VerificationMeta(
    'itemsJson',
  );
  @override
  late final GeneratedColumn<String> itemsJson = GeneratedColumn<String>(
    'items_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _dispensedAtMeta = const VerificationMeta(
    'dispensedAt',
  );
  @override
  late final GeneratedColumn<DateTime> dispensedAt = GeneratedColumn<DateTime>(
    'dispensed_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [
    clientUuid,
    number,
    totalMinor,
    paymentMethod,
    withPrescription,
    hasConflict,
    itemsJson,
    dispensedAt,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'receipts';
  @override
  VerificationContext validateIntegrity(
    Insertable<Receipt> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('client_uuid')) {
      context.handle(
        _clientUuidMeta,
        clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('number')) {
      context.handle(
        _numberMeta,
        number.isAcceptableOrUnknown(data['number']!, _numberMeta),
      );
    }
    if (data.containsKey('total_minor')) {
      context.handle(
        _totalMinorMeta,
        totalMinor.isAcceptableOrUnknown(data['total_minor']!, _totalMinorMeta),
      );
    } else if (isInserting) {
      context.missing(_totalMinorMeta);
    }
    if (data.containsKey('payment_method')) {
      context.handle(
        _paymentMethodMeta,
        paymentMethod.isAcceptableOrUnknown(
          data['payment_method']!,
          _paymentMethodMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_paymentMethodMeta);
    }
    if (data.containsKey('with_prescription')) {
      context.handle(
        _withPrescriptionMeta,
        withPrescription.isAcceptableOrUnknown(
          data['with_prescription']!,
          _withPrescriptionMeta,
        ),
      );
    }
    if (data.containsKey('has_conflict')) {
      context.handle(
        _hasConflictMeta,
        hasConflict.isAcceptableOrUnknown(
          data['has_conflict']!,
          _hasConflictMeta,
        ),
      );
    }
    if (data.containsKey('items_json')) {
      context.handle(
        _itemsJsonMeta,
        itemsJson.isAcceptableOrUnknown(data['items_json']!, _itemsJsonMeta),
      );
    } else if (isInserting) {
      context.missing(_itemsJsonMeta);
    }
    if (data.containsKey('dispensed_at')) {
      context.handle(
        _dispensedAtMeta,
        dispensedAt.isAcceptableOrUnknown(
          data['dispensed_at']!,
          _dispensedAtMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_dispensedAtMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  Receipt map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Receipt(
      clientUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}client_uuid'],
      )!,
      number: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}number'],
      ),
      totalMinor: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}total_minor'],
      )!,
      paymentMethod: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}payment_method'],
      )!,
      withPrescription: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}with_prescription'],
      )!,
      hasConflict: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}has_conflict'],
      )!,
      itemsJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}items_json'],
      )!,
      dispensedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}dispensed_at'],
      )!,
    );
  }

  @override
  $ReceiptsTable createAlias(String alias) {
    return $ReceiptsTable(attachedDatabase, alias);
  }
}

class Receipt extends DataClass implements Insertable<Receipt> {
  final String clientUuid;
  final String? number;
  final int totalMinor;
  final String paymentMethod;
  final bool withPrescription;
  final bool hasConflict;
  final String itemsJson;
  final DateTime dispensedAt;
  const Receipt({
    required this.clientUuid,
    this.number,
    required this.totalMinor,
    required this.paymentMethod,
    required this.withPrescription,
    required this.hasConflict,
    required this.itemsJson,
    required this.dispensedAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    if (!nullToAbsent || number != null) {
      map['number'] = Variable<String>(number);
    }
    map['total_minor'] = Variable<int>(totalMinor);
    map['payment_method'] = Variable<String>(paymentMethod);
    map['with_prescription'] = Variable<bool>(withPrescription);
    map['has_conflict'] = Variable<bool>(hasConflict);
    map['items_json'] = Variable<String>(itemsJson);
    map['dispensed_at'] = Variable<DateTime>(dispensedAt);
    return map;
  }

  ReceiptsCompanion toCompanion(bool nullToAbsent) {
    return ReceiptsCompanion(
      clientUuid: Value(clientUuid),
      number: number == null && nullToAbsent
          ? const Value.absent()
          : Value(number),
      totalMinor: Value(totalMinor),
      paymentMethod: Value(paymentMethod),
      withPrescription: Value(withPrescription),
      hasConflict: Value(hasConflict),
      itemsJson: Value(itemsJson),
      dispensedAt: Value(dispensedAt),
    );
  }

  factory Receipt.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Receipt(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      number: serializer.fromJson<String?>(json['number']),
      totalMinor: serializer.fromJson<int>(json['totalMinor']),
      paymentMethod: serializer.fromJson<String>(json['paymentMethod']),
      withPrescription: serializer.fromJson<bool>(json['withPrescription']),
      hasConflict: serializer.fromJson<bool>(json['hasConflict']),
      itemsJson: serializer.fromJson<String>(json['itemsJson']),
      dispensedAt: serializer.fromJson<DateTime>(json['dispensedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'number': serializer.toJson<String?>(number),
      'totalMinor': serializer.toJson<int>(totalMinor),
      'paymentMethod': serializer.toJson<String>(paymentMethod),
      'withPrescription': serializer.toJson<bool>(withPrescription),
      'hasConflict': serializer.toJson<bool>(hasConflict),
      'itemsJson': serializer.toJson<String>(itemsJson),
      'dispensedAt': serializer.toJson<DateTime>(dispensedAt),
    };
  }

  Receipt copyWith({
    String? clientUuid,
    Value<String?> number = const Value.absent(),
    int? totalMinor,
    String? paymentMethod,
    bool? withPrescription,
    bool? hasConflict,
    String? itemsJson,
    DateTime? dispensedAt,
  }) => Receipt(
    clientUuid: clientUuid ?? this.clientUuid,
    number: number.present ? number.value : this.number,
    totalMinor: totalMinor ?? this.totalMinor,
    paymentMethod: paymentMethod ?? this.paymentMethod,
    withPrescription: withPrescription ?? this.withPrescription,
    hasConflict: hasConflict ?? this.hasConflict,
    itemsJson: itemsJson ?? this.itemsJson,
    dispensedAt: dispensedAt ?? this.dispensedAt,
  );
  Receipt copyWithCompanion(ReceiptsCompanion data) {
    return Receipt(
      clientUuid: data.clientUuid.present
          ? data.clientUuid.value
          : this.clientUuid,
      number: data.number.present ? data.number.value : this.number,
      totalMinor: data.totalMinor.present
          ? data.totalMinor.value
          : this.totalMinor,
      paymentMethod: data.paymentMethod.present
          ? data.paymentMethod.value
          : this.paymentMethod,
      withPrescription: data.withPrescription.present
          ? data.withPrescription.value
          : this.withPrescription,
      hasConflict: data.hasConflict.present
          ? data.hasConflict.value
          : this.hasConflict,
      itemsJson: data.itemsJson.present ? data.itemsJson.value : this.itemsJson,
      dispensedAt: data.dispensedAt.present
          ? data.dispensedAt.value
          : this.dispensedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Receipt(')
          ..write('clientUuid: $clientUuid, ')
          ..write('number: $number, ')
          ..write('totalMinor: $totalMinor, ')
          ..write('paymentMethod: $paymentMethod, ')
          ..write('withPrescription: $withPrescription, ')
          ..write('hasConflict: $hasConflict, ')
          ..write('itemsJson: $itemsJson, ')
          ..write('dispensedAt: $dispensedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    clientUuid,
    number,
    totalMinor,
    paymentMethod,
    withPrescription,
    hasConflict,
    itemsJson,
    dispensedAt,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Receipt &&
          other.clientUuid == this.clientUuid &&
          other.number == this.number &&
          other.totalMinor == this.totalMinor &&
          other.paymentMethod == this.paymentMethod &&
          other.withPrescription == this.withPrescription &&
          other.hasConflict == this.hasConflict &&
          other.itemsJson == this.itemsJson &&
          other.dispensedAt == this.dispensedAt);
}

class ReceiptsCompanion extends UpdateCompanion<Receipt> {
  final Value<String> clientUuid;
  final Value<String?> number;
  final Value<int> totalMinor;
  final Value<String> paymentMethod;
  final Value<bool> withPrescription;
  final Value<bool> hasConflict;
  final Value<String> itemsJson;
  final Value<DateTime> dispensedAt;
  final Value<int> rowid;
  const ReceiptsCompanion({
    this.clientUuid = const Value.absent(),
    this.number = const Value.absent(),
    this.totalMinor = const Value.absent(),
    this.paymentMethod = const Value.absent(),
    this.withPrescription = const Value.absent(),
    this.hasConflict = const Value.absent(),
    this.itemsJson = const Value.absent(),
    this.dispensedAt = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  ReceiptsCompanion.insert({
    required String clientUuid,
    this.number = const Value.absent(),
    required int totalMinor,
    required String paymentMethod,
    this.withPrescription = const Value.absent(),
    this.hasConflict = const Value.absent(),
    required String itemsJson,
    required DateTime dispensedAt,
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       totalMinor = Value(totalMinor),
       paymentMethod = Value(paymentMethod),
       itemsJson = Value(itemsJson),
       dispensedAt = Value(dispensedAt);
  static Insertable<Receipt> custom({
    Expression<String>? clientUuid,
    Expression<String>? number,
    Expression<int>? totalMinor,
    Expression<String>? paymentMethod,
    Expression<bool>? withPrescription,
    Expression<bool>? hasConflict,
    Expression<String>? itemsJson,
    Expression<DateTime>? dispensedAt,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (number != null) 'number': number,
      if (totalMinor != null) 'total_minor': totalMinor,
      if (paymentMethod != null) 'payment_method': paymentMethod,
      if (withPrescription != null) 'with_prescription': withPrescription,
      if (hasConflict != null) 'has_conflict': hasConflict,
      if (itemsJson != null) 'items_json': itemsJson,
      if (dispensedAt != null) 'dispensed_at': dispensedAt,
      if (rowid != null) 'rowid': rowid,
    });
  }

  ReceiptsCompanion copyWith({
    Value<String>? clientUuid,
    Value<String?>? number,
    Value<int>? totalMinor,
    Value<String>? paymentMethod,
    Value<bool>? withPrescription,
    Value<bool>? hasConflict,
    Value<String>? itemsJson,
    Value<DateTime>? dispensedAt,
    Value<int>? rowid,
  }) {
    return ReceiptsCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      number: number ?? this.number,
      totalMinor: totalMinor ?? this.totalMinor,
      paymentMethod: paymentMethod ?? this.paymentMethod,
      withPrescription: withPrescription ?? this.withPrescription,
      hasConflict: hasConflict ?? this.hasConflict,
      itemsJson: itemsJson ?? this.itemsJson,
      dispensedAt: dispensedAt ?? this.dispensedAt,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (number.present) {
      map['number'] = Variable<String>(number.value);
    }
    if (totalMinor.present) {
      map['total_minor'] = Variable<int>(totalMinor.value);
    }
    if (paymentMethod.present) {
      map['payment_method'] = Variable<String>(paymentMethod.value);
    }
    if (withPrescription.present) {
      map['with_prescription'] = Variable<bool>(withPrescription.value);
    }
    if (hasConflict.present) {
      map['has_conflict'] = Variable<bool>(hasConflict.value);
    }
    if (itemsJson.present) {
      map['items_json'] = Variable<String>(itemsJson.value);
    }
    if (dispensedAt.present) {
      map['dispensed_at'] = Variable<DateTime>(dispensedAt.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('ReceiptsCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('number: $number, ')
          ..write('totalMinor: $totalMinor, ')
          ..write('paymentMethod: $paymentMethod, ')
          ..write('withPrescription: $withPrescription, ')
          ..write('hasConflict: $hasConflict, ')
          ..write('itemsJson: $itemsJson, ')
          ..write('dispensedAt: $dispensedAt, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $OutboxTable extends Outbox with TableInfo<$OutboxTable, OutboxData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $OutboxTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    hasAutoIncrement: true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'PRIMARY KEY AUTOINCREMENT',
    ),
  );
  static const VerificationMeta _clientUuidMeta = const VerificationMeta(
    'clientUuid',
  );
  @override
  late final GeneratedColumn<String> clientUuid = GeneratedColumn<String>(
    'client_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
    defaultConstraints: GeneratedColumn.constraintIsAlways('UNIQUE'),
  );
  static const VerificationMeta _kindMeta = const VerificationMeta('kind');
  @override
  late final GeneratedColumn<String> kind = GeneratedColumn<String>(
    'kind',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _payloadJsonMeta = const VerificationMeta(
    'payloadJson',
  );
  @override
  late final GeneratedColumn<String> payloadJson = GeneratedColumn<String>(
    'payload_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _labelMeta = const VerificationMeta('label');
  @override
  late final GeneratedColumn<String> label = GeneratedColumn<String>(
    'label',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant(''),
  );
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
    'status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('pending'),
  );
  static const VerificationMeta _attemptsMeta = const VerificationMeta(
    'attempts',
  );
  @override
  late final GeneratedColumn<int> attempts = GeneratedColumn<int>(
    'attempts',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _lastErrorMeta = const VerificationMeta(
    'lastError',
  );
  @override
  late final GeneratedColumn<String> lastError = GeneratedColumn<String>(
    'last_error',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _conflictMeta = const VerificationMeta(
    'conflict',
  );
  @override
  late final GeneratedColumn<bool> conflict = GeneratedColumn<bool>(
    'conflict',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("conflict" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _createdAtMeta = const VerificationMeta(
    'createdAt',
  );
  @override
  late final GeneratedColumn<DateTime> createdAt = GeneratedColumn<DateTime>(
    'created_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    clientUuid,
    kind,
    payloadJson,
    label,
    status,
    attempts,
    lastError,
    conflict,
    createdAt,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'outbox';
  @override
  VerificationContext validateIntegrity(
    Insertable<OutboxData> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('client_uuid')) {
      context.handle(
        _clientUuidMeta,
        clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta),
      );
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('kind')) {
      context.handle(
        _kindMeta,
        kind.isAcceptableOrUnknown(data['kind']!, _kindMeta),
      );
    } else if (isInserting) {
      context.missing(_kindMeta);
    }
    if (data.containsKey('payload_json')) {
      context.handle(
        _payloadJsonMeta,
        payloadJson.isAcceptableOrUnknown(
          data['payload_json']!,
          _payloadJsonMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_payloadJsonMeta);
    }
    if (data.containsKey('label')) {
      context.handle(
        _labelMeta,
        label.isAcceptableOrUnknown(data['label']!, _labelMeta),
      );
    }
    if (data.containsKey('status')) {
      context.handle(
        _statusMeta,
        status.isAcceptableOrUnknown(data['status']!, _statusMeta),
      );
    }
    if (data.containsKey('attempts')) {
      context.handle(
        _attemptsMeta,
        attempts.isAcceptableOrUnknown(data['attempts']!, _attemptsMeta),
      );
    }
    if (data.containsKey('last_error')) {
      context.handle(
        _lastErrorMeta,
        lastError.isAcceptableOrUnknown(data['last_error']!, _lastErrorMeta),
      );
    }
    if (data.containsKey('conflict')) {
      context.handle(
        _conflictMeta,
        conflict.isAcceptableOrUnknown(data['conflict']!, _conflictMeta),
      );
    }
    if (data.containsKey('created_at')) {
      context.handle(
        _createdAtMeta,
        createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta),
      );
    } else if (isInserting) {
      context.missing(_createdAtMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  OutboxData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return OutboxData(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      clientUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}client_uuid'],
      )!,
      kind: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}kind'],
      )!,
      payloadJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}payload_json'],
      )!,
      label: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}label'],
      )!,
      status: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}status'],
      )!,
      attempts: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}attempts'],
      )!,
      lastError: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}last_error'],
      ),
      conflict: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}conflict'],
      )!,
      createdAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}created_at'],
      )!,
    );
  }

  @override
  $OutboxTable createAlias(String alias) {
    return $OutboxTable(attachedDatabase, alias);
  }
}

class OutboxData extends DataClass implements Insertable<OutboxData> {
  final int id;
  final String clientUuid;

  /// dispense | receipt
  final String kind;
  final String payloadJson;

  /// Short human label for the sync queue screen (e.g. "3 أصناف · 45.00 ₪").
  final String label;
  final String status;
  final int attempts;
  final String? lastError;

  /// The server accepted it but raised a stock conflict (over-sale or expired batch).
  final bool conflict;
  final DateTime createdAt;
  const OutboxData({
    required this.id,
    required this.clientUuid,
    required this.kind,
    required this.payloadJson,
    required this.label,
    required this.status,
    required this.attempts,
    this.lastError,
    required this.conflict,
    required this.createdAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['client_uuid'] = Variable<String>(clientUuid);
    map['kind'] = Variable<String>(kind);
    map['payload_json'] = Variable<String>(payloadJson);
    map['label'] = Variable<String>(label);
    map['status'] = Variable<String>(status);
    map['attempts'] = Variable<int>(attempts);
    if (!nullToAbsent || lastError != null) {
      map['last_error'] = Variable<String>(lastError);
    }
    map['conflict'] = Variable<bool>(conflict);
    map['created_at'] = Variable<DateTime>(createdAt);
    return map;
  }

  OutboxCompanion toCompanion(bool nullToAbsent) {
    return OutboxCompanion(
      id: Value(id),
      clientUuid: Value(clientUuid),
      kind: Value(kind),
      payloadJson: Value(payloadJson),
      label: Value(label),
      status: Value(status),
      attempts: Value(attempts),
      lastError: lastError == null && nullToAbsent
          ? const Value.absent()
          : Value(lastError),
      conflict: Value(conflict),
      createdAt: Value(createdAt),
    );
  }

  factory OutboxData.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return OutboxData(
      id: serializer.fromJson<int>(json['id']),
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      kind: serializer.fromJson<String>(json['kind']),
      payloadJson: serializer.fromJson<String>(json['payloadJson']),
      label: serializer.fromJson<String>(json['label']),
      status: serializer.fromJson<String>(json['status']),
      attempts: serializer.fromJson<int>(json['attempts']),
      lastError: serializer.fromJson<String?>(json['lastError']),
      conflict: serializer.fromJson<bool>(json['conflict']),
      createdAt: serializer.fromJson<DateTime>(json['createdAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'clientUuid': serializer.toJson<String>(clientUuid),
      'kind': serializer.toJson<String>(kind),
      'payloadJson': serializer.toJson<String>(payloadJson),
      'label': serializer.toJson<String>(label),
      'status': serializer.toJson<String>(status),
      'attempts': serializer.toJson<int>(attempts),
      'lastError': serializer.toJson<String?>(lastError),
      'conflict': serializer.toJson<bool>(conflict),
      'createdAt': serializer.toJson<DateTime>(createdAt),
    };
  }

  OutboxData copyWith({
    int? id,
    String? clientUuid,
    String? kind,
    String? payloadJson,
    String? label,
    String? status,
    int? attempts,
    Value<String?> lastError = const Value.absent(),
    bool? conflict,
    DateTime? createdAt,
  }) => OutboxData(
    id: id ?? this.id,
    clientUuid: clientUuid ?? this.clientUuid,
    kind: kind ?? this.kind,
    payloadJson: payloadJson ?? this.payloadJson,
    label: label ?? this.label,
    status: status ?? this.status,
    attempts: attempts ?? this.attempts,
    lastError: lastError.present ? lastError.value : this.lastError,
    conflict: conflict ?? this.conflict,
    createdAt: createdAt ?? this.createdAt,
  );
  OutboxData copyWithCompanion(OutboxCompanion data) {
    return OutboxData(
      id: data.id.present ? data.id.value : this.id,
      clientUuid: data.clientUuid.present
          ? data.clientUuid.value
          : this.clientUuid,
      kind: data.kind.present ? data.kind.value : this.kind,
      payloadJson: data.payloadJson.present
          ? data.payloadJson.value
          : this.payloadJson,
      label: data.label.present ? data.label.value : this.label,
      status: data.status.present ? data.status.value : this.status,
      attempts: data.attempts.present ? data.attempts.value : this.attempts,
      lastError: data.lastError.present ? data.lastError.value : this.lastError,
      conflict: data.conflict.present ? data.conflict.value : this.conflict,
      createdAt: data.createdAt.present ? data.createdAt.value : this.createdAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('OutboxData(')
          ..write('id: $id, ')
          ..write('clientUuid: $clientUuid, ')
          ..write('kind: $kind, ')
          ..write('payloadJson: $payloadJson, ')
          ..write('label: $label, ')
          ..write('status: $status, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('conflict: $conflict, ')
          ..write('createdAt: $createdAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    clientUuid,
    kind,
    payloadJson,
    label,
    status,
    attempts,
    lastError,
    conflict,
    createdAt,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is OutboxData &&
          other.id == this.id &&
          other.clientUuid == this.clientUuid &&
          other.kind == this.kind &&
          other.payloadJson == this.payloadJson &&
          other.label == this.label &&
          other.status == this.status &&
          other.attempts == this.attempts &&
          other.lastError == this.lastError &&
          other.conflict == this.conflict &&
          other.createdAt == this.createdAt);
}

class OutboxCompanion extends UpdateCompanion<OutboxData> {
  final Value<int> id;
  final Value<String> clientUuid;
  final Value<String> kind;
  final Value<String> payloadJson;
  final Value<String> label;
  final Value<String> status;
  final Value<int> attempts;
  final Value<String?> lastError;
  final Value<bool> conflict;
  final Value<DateTime> createdAt;
  const OutboxCompanion({
    this.id = const Value.absent(),
    this.clientUuid = const Value.absent(),
    this.kind = const Value.absent(),
    this.payloadJson = const Value.absent(),
    this.label = const Value.absent(),
    this.status = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.conflict = const Value.absent(),
    this.createdAt = const Value.absent(),
  });
  OutboxCompanion.insert({
    this.id = const Value.absent(),
    required String clientUuid,
    required String kind,
    required String payloadJson,
    this.label = const Value.absent(),
    this.status = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.conflict = const Value.absent(),
    required DateTime createdAt,
  }) : clientUuid = Value(clientUuid),
       kind = Value(kind),
       payloadJson = Value(payloadJson),
       createdAt = Value(createdAt);
  static Insertable<OutboxData> custom({
    Expression<int>? id,
    Expression<String>? clientUuid,
    Expression<String>? kind,
    Expression<String>? payloadJson,
    Expression<String>? label,
    Expression<String>? status,
    Expression<int>? attempts,
    Expression<String>? lastError,
    Expression<bool>? conflict,
    Expression<DateTime>? createdAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (kind != null) 'kind': kind,
      if (payloadJson != null) 'payload_json': payloadJson,
      if (label != null) 'label': label,
      if (status != null) 'status': status,
      if (attempts != null) 'attempts': attempts,
      if (lastError != null) 'last_error': lastError,
      if (conflict != null) 'conflict': conflict,
      if (createdAt != null) 'created_at': createdAt,
    });
  }

  OutboxCompanion copyWith({
    Value<int>? id,
    Value<String>? clientUuid,
    Value<String>? kind,
    Value<String>? payloadJson,
    Value<String>? label,
    Value<String>? status,
    Value<int>? attempts,
    Value<String?>? lastError,
    Value<bool>? conflict,
    Value<DateTime>? createdAt,
  }) {
    return OutboxCompanion(
      id: id ?? this.id,
      clientUuid: clientUuid ?? this.clientUuid,
      kind: kind ?? this.kind,
      payloadJson: payloadJson ?? this.payloadJson,
      label: label ?? this.label,
      status: status ?? this.status,
      attempts: attempts ?? this.attempts,
      lastError: lastError ?? this.lastError,
      conflict: conflict ?? this.conflict,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (kind.present) {
      map['kind'] = Variable<String>(kind.value);
    }
    if (payloadJson.present) {
      map['payload_json'] = Variable<String>(payloadJson.value);
    }
    if (label.present) {
      map['label'] = Variable<String>(label.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (attempts.present) {
      map['attempts'] = Variable<int>(attempts.value);
    }
    if (lastError.present) {
      map['last_error'] = Variable<String>(lastError.value);
    }
    if (conflict.present) {
      map['conflict'] = Variable<bool>(conflict.value);
    }
    if (createdAt.present) {
      map['created_at'] = Variable<DateTime>(createdAt.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('OutboxCompanion(')
          ..write('id: $id, ')
          ..write('clientUuid: $clientUuid, ')
          ..write('kind: $kind, ')
          ..write('payloadJson: $payloadJson, ')
          ..write('label: $label, ')
          ..write('status: $status, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('conflict: $conflict, ')
          ..write('createdAt: $createdAt')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $MedicinesTable medicines = $MedicinesTable(this);
  late final $BatchesTable batches = $BatchesTable(this);
  late final $ReceiptsTable receipts = $ReceiptsTable(this);
  late final $OutboxTable outbox = $OutboxTable(this);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables =>
      allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [
    medicines,
    batches,
    receipts,
    outbox,
  ];
}

typedef $$MedicinesTableCreateCompanionBuilder = MedicinesCompanion Function({
  Value<int> id,
  required String nameAr,
  required String nameEn,
  required int ingredientId,
  Value<String?> ingredientName,
  Value<String?> ingredientNameAr,
  required String strength,
  required String form,
  Value<String?> formLabel,
  Value<String?> packSize,
  Value<String?> barcode,
  Value<bool> prescriptionOnly,
  Value<bool> isChronic,
});
typedef $$MedicinesTableUpdateCompanionBuilder = MedicinesCompanion Function({
  Value<int> id,
  Value<String> nameAr,
  Value<String> nameEn,
  Value<int> ingredientId,
  Value<String?> ingredientName,
  Value<String?> ingredientNameAr,
  Value<String> strength,
  Value<String> form,
  Value<String?> formLabel,
  Value<String?> packSize,
  Value<String?> barcode,
  Value<bool> prescriptionOnly,
  Value<bool> isChronic,
});

class $$MedicinesTableFilterComposer
    extends Composer<_$AppDatabase, $MedicinesTable> {
  $$MedicinesTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get nameAr => $composableBuilder(
    column: $table.nameAr,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get nameEn => $composableBuilder(
    column: $table.nameEn,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get ingredientId => $composableBuilder(
    column: $table.ingredientId,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get ingredientName => $composableBuilder(
    column: $table.ingredientName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get ingredientNameAr => $composableBuilder(
    column: $table.ingredientNameAr,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get strength => $composableBuilder(
    column: $table.strength,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get form => $composableBuilder(
    column: $table.form,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get formLabel => $composableBuilder(
    column: $table.formLabel,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get packSize => $composableBuilder(
    column: $table.packSize,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get barcode => $composableBuilder(
    column: $table.barcode,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get prescriptionOnly => $composableBuilder(
    column: $table.prescriptionOnly,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get isChronic => $composableBuilder(
    column: $table.isChronic,
    builder: (column) => ColumnFilters(column),
  );
}

class $$MedicinesTableOrderingComposer
    extends Composer<_$AppDatabase, $MedicinesTable> {
  $$MedicinesTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get nameAr => $composableBuilder(
    column: $table.nameAr,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get nameEn => $composableBuilder(
    column: $table.nameEn,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get ingredientId => $composableBuilder(
    column: $table.ingredientId,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get ingredientName => $composableBuilder(
    column: $table.ingredientName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get ingredientNameAr => $composableBuilder(
    column: $table.ingredientNameAr,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get strength => $composableBuilder(
    column: $table.strength,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get form => $composableBuilder(
    column: $table.form,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get formLabel => $composableBuilder(
    column: $table.formLabel,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get packSize => $composableBuilder(
    column: $table.packSize,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get barcode => $composableBuilder(
    column: $table.barcode,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get prescriptionOnly => $composableBuilder(
    column: $table.prescriptionOnly,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get isChronic => $composableBuilder(
    column: $table.isChronic,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$MedicinesTableAnnotationComposer
    extends Composer<_$AppDatabase, $MedicinesTable> {
  $$MedicinesTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get nameAr =>
      $composableBuilder(column: $table.nameAr, builder: (column) => column);

  GeneratedColumn<String> get nameEn =>
      $composableBuilder(column: $table.nameEn, builder: (column) => column);

  GeneratedColumn<int> get ingredientId => $composableBuilder(
    column: $table.ingredientId,
    builder: (column) => column,
  );

  GeneratedColumn<String> get ingredientName => $composableBuilder(
    column: $table.ingredientName,
    builder: (column) => column,
  );

  GeneratedColumn<String> get ingredientNameAr => $composableBuilder(
    column: $table.ingredientNameAr,
    builder: (column) => column,
  );

  GeneratedColumn<String> get strength =>
      $composableBuilder(column: $table.strength, builder: (column) => column);

  GeneratedColumn<String> get form =>
      $composableBuilder(column: $table.form, builder: (column) => column);

  GeneratedColumn<String> get formLabel =>
      $composableBuilder(column: $table.formLabel, builder: (column) => column);

  GeneratedColumn<String> get packSize =>
      $composableBuilder(column: $table.packSize, builder: (column) => column);

  GeneratedColumn<String> get barcode =>
      $composableBuilder(column: $table.barcode, builder: (column) => column);

  GeneratedColumn<bool> get prescriptionOnly => $composableBuilder(
    column: $table.prescriptionOnly,
    builder: (column) => column,
  );

  GeneratedColumn<bool> get isChronic =>
      $composableBuilder(column: $table.isChronic, builder: (column) => column);
}

class $$MedicinesTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $MedicinesTable,
          Medicine,
          $$MedicinesTableFilterComposer,
          $$MedicinesTableOrderingComposer,
          $$MedicinesTableAnnotationComposer,
          $$MedicinesTableCreateCompanionBuilder,
          $$MedicinesTableUpdateCompanionBuilder,
          (Medicine, BaseReferences<_$AppDatabase, $MedicinesTable, Medicine>),
          Medicine,
          PrefetchHooks Function()
        > {
  $$MedicinesTableTableManager(_$AppDatabase db, $MedicinesTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$MedicinesTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$MedicinesTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$MedicinesTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> nameAr = const Value.absent(),
                Value<String> nameEn = const Value.absent(),
                Value<int> ingredientId = const Value.absent(),
                Value<String?> ingredientName = const Value.absent(),
                Value<String?> ingredientNameAr = const Value.absent(),
                Value<String> strength = const Value.absent(),
                Value<String> form = const Value.absent(),
                Value<String?> formLabel = const Value.absent(),
                Value<String?> packSize = const Value.absent(),
                Value<String?> barcode = const Value.absent(),
                Value<bool> prescriptionOnly = const Value.absent(),
                Value<bool> isChronic = const Value.absent(),
              }) => MedicinesCompanion(
                id: id,
                nameAr: nameAr,
                nameEn: nameEn,
                ingredientId: ingredientId,
                ingredientName: ingredientName,
                ingredientNameAr: ingredientNameAr,
                strength: strength,
                form: form,
                formLabel: formLabel,
                packSize: packSize,
                barcode: barcode,
                prescriptionOnly: prescriptionOnly,
                isChronic: isChronic,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String nameAr,
                required String nameEn,
                required int ingredientId,
                Value<String?> ingredientName = const Value.absent(),
                Value<String?> ingredientNameAr = const Value.absent(),
                required String strength,
                required String form,
                Value<String?> formLabel = const Value.absent(),
                Value<String?> packSize = const Value.absent(),
                Value<String?> barcode = const Value.absent(),
                Value<bool> prescriptionOnly = const Value.absent(),
                Value<bool> isChronic = const Value.absent(),
              }) => MedicinesCompanion.insert(
                id: id,
                nameAr: nameAr,
                nameEn: nameEn,
                ingredientId: ingredientId,
                ingredientName: ingredientName,
                ingredientNameAr: ingredientNameAr,
                strength: strength,
                form: form,
                formLabel: formLabel,
                packSize: packSize,
                barcode: barcode,
                prescriptionOnly: prescriptionOnly,
                isChronic: isChronic,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$MedicinesTable, Medicine>(table),
                  BaseReferences<_$AppDatabase, $MedicinesTable, Medicine>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$MedicinesTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $MedicinesTable,
      Medicine,
      $$MedicinesTableFilterComposer,
      $$MedicinesTableOrderingComposer,
      $$MedicinesTableAnnotationComposer,
      $$MedicinesTableCreateCompanionBuilder,
      $$MedicinesTableUpdateCompanionBuilder,
      (Medicine, BaseReferences<_$AppDatabase, $MedicinesTable, Medicine>),
      Medicine,
      PrefetchHooks Function()
    >;
typedef $$BatchesTableCreateCompanionBuilder = BatchesCompanion Function({
  Value<int> id,
  required int medicineId,
  required String batchNo,
  required String expiryDate,
  required int quantity,
  Value<int> reservedQty,
  Value<int> purchasePriceMinor,
  required int salePriceMinor,
  Value<String?> supplier,
});
typedef $$BatchesTableUpdateCompanionBuilder = BatchesCompanion Function({
  Value<int> id,
  Value<int> medicineId,
  Value<String> batchNo,
  Value<String> expiryDate,
  Value<int> quantity,
  Value<int> reservedQty,
  Value<int> purchasePriceMinor,
  Value<int> salePriceMinor,
  Value<String?> supplier,
});

class $$BatchesTableFilterComposer
    extends Composer<_$AppDatabase, $BatchesTable> {
  $$BatchesTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get medicineId => $composableBuilder(
    column: $table.medicineId,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get batchNo => $composableBuilder(
    column: $table.batchNo,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get expiryDate => $composableBuilder(
    column: $table.expiryDate,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get quantity => $composableBuilder(
    column: $table.quantity,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get reservedQty => $composableBuilder(
    column: $table.reservedQty,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get purchasePriceMinor => $composableBuilder(
    column: $table.purchasePriceMinor,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get salePriceMinor => $composableBuilder(
    column: $table.salePriceMinor,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get supplier => $composableBuilder(
    column: $table.supplier,
    builder: (column) => ColumnFilters(column),
  );
}

class $$BatchesTableOrderingComposer
    extends Composer<_$AppDatabase, $BatchesTable> {
  $$BatchesTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get medicineId => $composableBuilder(
    column: $table.medicineId,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get batchNo => $composableBuilder(
    column: $table.batchNo,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get expiryDate => $composableBuilder(
    column: $table.expiryDate,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get quantity => $composableBuilder(
    column: $table.quantity,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get reservedQty => $composableBuilder(
    column: $table.reservedQty,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get purchasePriceMinor => $composableBuilder(
    column: $table.purchasePriceMinor,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get salePriceMinor => $composableBuilder(
    column: $table.salePriceMinor,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get supplier => $composableBuilder(
    column: $table.supplier,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$BatchesTableAnnotationComposer
    extends Composer<_$AppDatabase, $BatchesTable> {
  $$BatchesTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<int> get medicineId => $composableBuilder(
    column: $table.medicineId,
    builder: (column) => column,
  );

  GeneratedColumn<String> get batchNo =>
      $composableBuilder(column: $table.batchNo, builder: (column) => column);

  GeneratedColumn<String> get expiryDate => $composableBuilder(
    column: $table.expiryDate,
    builder: (column) => column,
  );

  GeneratedColumn<int> get quantity =>
      $composableBuilder(column: $table.quantity, builder: (column) => column);

  GeneratedColumn<int> get reservedQty => $composableBuilder(
    column: $table.reservedQty,
    builder: (column) => column,
  );

  GeneratedColumn<int> get purchasePriceMinor => $composableBuilder(
    column: $table.purchasePriceMinor,
    builder: (column) => column,
  );

  GeneratedColumn<int> get salePriceMinor => $composableBuilder(
    column: $table.salePriceMinor,
    builder: (column) => column,
  );

  GeneratedColumn<String> get supplier =>
      $composableBuilder(column: $table.supplier, builder: (column) => column);
}

class $$BatchesTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $BatchesTable,
          Batche,
          $$BatchesTableFilterComposer,
          $$BatchesTableOrderingComposer,
          $$BatchesTableAnnotationComposer,
          $$BatchesTableCreateCompanionBuilder,
          $$BatchesTableUpdateCompanionBuilder,
          (Batche, BaseReferences<_$AppDatabase, $BatchesTable, Batche>),
          Batche,
          PrefetchHooks Function()
        > {
  $$BatchesTableTableManager(_$AppDatabase db, $BatchesTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$BatchesTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$BatchesTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$BatchesTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<int> medicineId = const Value.absent(),
                Value<String> batchNo = const Value.absent(),
                Value<String> expiryDate = const Value.absent(),
                Value<int> quantity = const Value.absent(),
                Value<int> reservedQty = const Value.absent(),
                Value<int> purchasePriceMinor = const Value.absent(),
                Value<int> salePriceMinor = const Value.absent(),
                Value<String?> supplier = const Value.absent(),
              }) => BatchesCompanion(
                id: id,
                medicineId: medicineId,
                batchNo: batchNo,
                expiryDate: expiryDate,
                quantity: quantity,
                reservedQty: reservedQty,
                purchasePriceMinor: purchasePriceMinor,
                salePriceMinor: salePriceMinor,
                supplier: supplier,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required int medicineId,
                required String batchNo,
                required String expiryDate,
                required int quantity,
                Value<int> reservedQty = const Value.absent(),
                Value<int> purchasePriceMinor = const Value.absent(),
                required int salePriceMinor,
                Value<String?> supplier = const Value.absent(),
              }) => BatchesCompanion.insert(
                id: id,
                medicineId: medicineId,
                batchNo: batchNo,
                expiryDate: expiryDate,
                quantity: quantity,
                reservedQty: reservedQty,
                purchasePriceMinor: purchasePriceMinor,
                salePriceMinor: salePriceMinor,
                supplier: supplier,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$BatchesTable, Batche>(table),
                  BaseReferences<_$AppDatabase, $BatchesTable, Batche>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$BatchesTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $BatchesTable,
      Batche,
      $$BatchesTableFilterComposer,
      $$BatchesTableOrderingComposer,
      $$BatchesTableAnnotationComposer,
      $$BatchesTableCreateCompanionBuilder,
      $$BatchesTableUpdateCompanionBuilder,
      (Batche, BaseReferences<_$AppDatabase, $BatchesTable, Batche>),
      Batche,
      PrefetchHooks Function()
    >;
typedef $$ReceiptsTableCreateCompanionBuilder = ReceiptsCompanion Function({
  required String clientUuid,
  Value<String?> number,
  required int totalMinor,
  required String paymentMethod,
  Value<bool> withPrescription,
  Value<bool> hasConflict,
  required String itemsJson,
  required DateTime dispensedAt,
  Value<int> rowid,
});
typedef $$ReceiptsTableUpdateCompanionBuilder = ReceiptsCompanion Function({
  Value<String> clientUuid,
  Value<String?> number,
  Value<int> totalMinor,
  Value<String> paymentMethod,
  Value<bool> withPrescription,
  Value<bool> hasConflict,
  Value<String> itemsJson,
  Value<DateTime> dispensedAt,
  Value<int> rowid,
});

class $$ReceiptsTableFilterComposer
    extends Composer<_$AppDatabase, $ReceiptsTable> {
  $$ReceiptsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get clientUuid => $composableBuilder(
    column: $table.clientUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get number => $composableBuilder(
    column: $table.number,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get totalMinor => $composableBuilder(
    column: $table.totalMinor,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get paymentMethod => $composableBuilder(
    column: $table.paymentMethod,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get withPrescription => $composableBuilder(
    column: $table.withPrescription,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get hasConflict => $composableBuilder(
    column: $table.hasConflict,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get itemsJson => $composableBuilder(
    column: $table.itemsJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get dispensedAt => $composableBuilder(
    column: $table.dispensedAt,
    builder: (column) => ColumnFilters(column),
  );
}

class $$ReceiptsTableOrderingComposer
    extends Composer<_$AppDatabase, $ReceiptsTable> {
  $$ReceiptsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get clientUuid => $composableBuilder(
    column: $table.clientUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get number => $composableBuilder(
    column: $table.number,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get totalMinor => $composableBuilder(
    column: $table.totalMinor,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get paymentMethod => $composableBuilder(
    column: $table.paymentMethod,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get withPrescription => $composableBuilder(
    column: $table.withPrescription,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get hasConflict => $composableBuilder(
    column: $table.hasConflict,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get itemsJson => $composableBuilder(
    column: $table.itemsJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get dispensedAt => $composableBuilder(
    column: $table.dispensedAt,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$ReceiptsTableAnnotationComposer
    extends Composer<_$AppDatabase, $ReceiptsTable> {
  $$ReceiptsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get clientUuid => $composableBuilder(
    column: $table.clientUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get number =>
      $composableBuilder(column: $table.number, builder: (column) => column);

  GeneratedColumn<int> get totalMinor => $composableBuilder(
    column: $table.totalMinor,
    builder: (column) => column,
  );

  GeneratedColumn<String> get paymentMethod => $composableBuilder(
    column: $table.paymentMethod,
    builder: (column) => column,
  );

  GeneratedColumn<bool> get withPrescription => $composableBuilder(
    column: $table.withPrescription,
    builder: (column) => column,
  );

  GeneratedColumn<bool> get hasConflict => $composableBuilder(
    column: $table.hasConflict,
    builder: (column) => column,
  );

  GeneratedColumn<String> get itemsJson =>
      $composableBuilder(column: $table.itemsJson, builder: (column) => column);

  GeneratedColumn<DateTime> get dispensedAt => $composableBuilder(
    column: $table.dispensedAt,
    builder: (column) => column,
  );
}

class $$ReceiptsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $ReceiptsTable,
          Receipt,
          $$ReceiptsTableFilterComposer,
          $$ReceiptsTableOrderingComposer,
          $$ReceiptsTableAnnotationComposer,
          $$ReceiptsTableCreateCompanionBuilder,
          $$ReceiptsTableUpdateCompanionBuilder,
          (Receipt, BaseReferences<_$AppDatabase, $ReceiptsTable, Receipt>),
          Receipt,
          PrefetchHooks Function()
        > {
  $$ReceiptsTableTableManager(_$AppDatabase db, $ReceiptsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$ReceiptsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$ReceiptsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$ReceiptsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<String?> number = const Value.absent(),
                Value<int> totalMinor = const Value.absent(),
                Value<String> paymentMethod = const Value.absent(),
                Value<bool> withPrescription = const Value.absent(),
                Value<bool> hasConflict = const Value.absent(),
                Value<String> itemsJson = const Value.absent(),
                Value<DateTime> dispensedAt = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => ReceiptsCompanion(
                clientUuid: clientUuid,
                number: number,
                totalMinor: totalMinor,
                paymentMethod: paymentMethod,
                withPrescription: withPrescription,
                hasConflict: hasConflict,
                itemsJson: itemsJson,
                dispensedAt: dispensedAt,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                Value<String?> number = const Value.absent(),
                required int totalMinor,
                required String paymentMethod,
                Value<bool> withPrescription = const Value.absent(),
                Value<bool> hasConflict = const Value.absent(),
                required String itemsJson,
                required DateTime dispensedAt,
                Value<int> rowid = const Value.absent(),
              }) => ReceiptsCompanion.insert(
                clientUuid: clientUuid,
                number: number,
                totalMinor: totalMinor,
                paymentMethod: paymentMethod,
                withPrescription: withPrescription,
                hasConflict: hasConflict,
                itemsJson: itemsJson,
                dispensedAt: dispensedAt,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$ReceiptsTable, Receipt>(table),
                  BaseReferences<_$AppDatabase, $ReceiptsTable, Receipt>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$ReceiptsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $ReceiptsTable,
      Receipt,
      $$ReceiptsTableFilterComposer,
      $$ReceiptsTableOrderingComposer,
      $$ReceiptsTableAnnotationComposer,
      $$ReceiptsTableCreateCompanionBuilder,
      $$ReceiptsTableUpdateCompanionBuilder,
      (Receipt, BaseReferences<_$AppDatabase, $ReceiptsTable, Receipt>),
      Receipt,
      PrefetchHooks Function()
    >;
typedef $$OutboxTableCreateCompanionBuilder = OutboxCompanion Function({
  Value<int> id,
  required String clientUuid,
  required String kind,
  required String payloadJson,
  Value<String> label,
  Value<String> status,
  Value<int> attempts,
  Value<String?> lastError,
  Value<bool> conflict,
  required DateTime createdAt,
});
typedef $$OutboxTableUpdateCompanionBuilder = OutboxCompanion Function({
  Value<int> id,
  Value<String> clientUuid,
  Value<String> kind,
  Value<String> payloadJson,
  Value<String> label,
  Value<String> status,
  Value<int> attempts,
  Value<String?> lastError,
  Value<bool> conflict,
  Value<DateTime> createdAt,
});

class $$OutboxTableFilterComposer
    extends Composer<_$AppDatabase, $OutboxTable> {
  $$OutboxTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get clientUuid => $composableBuilder(
    column: $table.clientUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get kind => $composableBuilder(
    column: $table.kind,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get payloadJson => $composableBuilder(
    column: $table.payloadJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get label => $composableBuilder(
    column: $table.label,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get attempts => $composableBuilder(
    column: $table.attempts,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get lastError => $composableBuilder(
    column: $table.lastError,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get conflict => $composableBuilder(
    column: $table.conflict,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get createdAt => $composableBuilder(
    column: $table.createdAt,
    builder: (column) => ColumnFilters(column),
  );
}

class $$OutboxTableOrderingComposer
    extends Composer<_$AppDatabase, $OutboxTable> {
  $$OutboxTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get clientUuid => $composableBuilder(
    column: $table.clientUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get kind => $composableBuilder(
    column: $table.kind,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get payloadJson => $composableBuilder(
    column: $table.payloadJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get label => $composableBuilder(
    column: $table.label,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get attempts => $composableBuilder(
    column: $table.attempts,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get lastError => $composableBuilder(
    column: $table.lastError,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get conflict => $composableBuilder(
    column: $table.conflict,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get createdAt => $composableBuilder(
    column: $table.createdAt,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$OutboxTableAnnotationComposer
    extends Composer<_$AppDatabase, $OutboxTable> {
  $$OutboxTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get clientUuid => $composableBuilder(
    column: $table.clientUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get kind =>
      $composableBuilder(column: $table.kind, builder: (column) => column);

  GeneratedColumn<String> get payloadJson => $composableBuilder(
    column: $table.payloadJson,
    builder: (column) => column,
  );

  GeneratedColumn<String> get label =>
      $composableBuilder(column: $table.label, builder: (column) => column);

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<int> get attempts =>
      $composableBuilder(column: $table.attempts, builder: (column) => column);

  GeneratedColumn<String> get lastError =>
      $composableBuilder(column: $table.lastError, builder: (column) => column);

  GeneratedColumn<bool> get conflict =>
      $composableBuilder(column: $table.conflict, builder: (column) => column);

  GeneratedColumn<DateTime> get createdAt =>
      $composableBuilder(column: $table.createdAt, builder: (column) => column);
}

class $$OutboxTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $OutboxTable,
          OutboxData,
          $$OutboxTableFilterComposer,
          $$OutboxTableOrderingComposer,
          $$OutboxTableAnnotationComposer,
          $$OutboxTableCreateCompanionBuilder,
          $$OutboxTableUpdateCompanionBuilder,
          (OutboxData, BaseReferences<_$AppDatabase, $OutboxTable, OutboxData>),
          OutboxData,
          PrefetchHooks Function()
        > {
  $$OutboxTableTableManager(_$AppDatabase db, $OutboxTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$OutboxTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$OutboxTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$OutboxTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> clientUuid = const Value.absent(),
                Value<String> kind = const Value.absent(),
                Value<String> payloadJson = const Value.absent(),
                Value<String> label = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<bool> conflict = const Value.absent(),
                Value<DateTime> createdAt = const Value.absent(),
              }) => OutboxCompanion(
                id: id,
                clientUuid: clientUuid,
                kind: kind,
                payloadJson: payloadJson,
                label: label,
                status: status,
                attempts: attempts,
                lastError: lastError,
                conflict: conflict,
                createdAt: createdAt,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String clientUuid,
                required String kind,
                required String payloadJson,
                Value<String> label = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<bool> conflict = const Value.absent(),
                required DateTime createdAt,
              }) => OutboxCompanion.insert(
                id: id,
                clientUuid: clientUuid,
                kind: kind,
                payloadJson: payloadJson,
                label: label,
                status: status,
                attempts: attempts,
                lastError: lastError,
                conflict: conflict,
                createdAt: createdAt,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$OutboxTable, OutboxData>(table),
                  BaseReferences<_$AppDatabase, $OutboxTable, OutboxData>(
                    db,
                    table,
                    e,
                  ),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$OutboxTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $OutboxTable,
      OutboxData,
      $$OutboxTableFilterComposer,
      $$OutboxTableOrderingComposer,
      $$OutboxTableAnnotationComposer,
      $$OutboxTableCreateCompanionBuilder,
      $$OutboxTableUpdateCompanionBuilder,
      (OutboxData, BaseReferences<_$AppDatabase, $OutboxTable, OutboxData>),
      OutboxData,
      PrefetchHooks Function()
    >;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$MedicinesTableTableManager get medicines =>
      $$MedicinesTableTableManager(_db, _db.medicines);
  $$BatchesTableTableManager get batches =>
      $$BatchesTableTableManager(_db, _db.batches);
  $$ReceiptsTableTableManager get receipts =>
      $$ReceiptsTableTableManager(_db, _db.receipts);
  $$OutboxTableTableManager get outbox =>
      $$OutboxTableTableManager(_db, _db.outbox);
}
