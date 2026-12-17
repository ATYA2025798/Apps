// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $DuePaymentsTable extends DuePayments
    with TableInfo<$DuePaymentsTable, DuePayment> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $DuePaymentsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _paymentIdMeta = const VerificationMeta(
    'paymentId',
  );
  @override
  late final GeneratedColumn<int> paymentId = GeneratedColumn<int>(
    'payment_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _sponsorshipIdMeta = const VerificationMeta(
    'sponsorshipId',
  );
  @override
  late final GeneratedColumn<int> sponsorshipId = GeneratedColumn<int>(
    'sponsorship_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _periodMonthMeta = const VerificationMeta(
    'periodMonth',
  );
  @override
  late final GeneratedColumn<String> periodMonth = GeneratedColumn<String>(
    'period_month',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _periodLabelMeta = const VerificationMeta(
    'periodLabel',
  );
  @override
  late final GeneratedColumn<String> periodLabel = GeneratedColumn<String>(
    'period_label',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _amountIlsMinorMeta = const VerificationMeta(
    'amountIlsMinor',
  );
  @override
  late final GeneratedColumn<int> amountIlsMinor = GeneratedColumn<int>(
    'amount_ils_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _amountIlsMeta = const VerificationMeta(
    'amountIls',
  );
  @override
  late final GeneratedColumn<String> amountIls = GeneratedColumn<String>(
    'amount_ils',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _isSharedMeta = const VerificationMeta(
    'isShared',
  );
  @override
  late final GeneratedColumn<bool> isShared = GeneratedColumn<bool>(
    'is_shared',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("is_shared" IN (0, 1))',
    ),
    defaultValue: const Constant(false),
  );
  static const VerificationMeta _orphanIdMeta = const VerificationMeta(
    'orphanId',
  );
  @override
  late final GeneratedColumn<int> orphanId = GeneratedColumn<int>(
    'orphan_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _orphanNameMeta = const VerificationMeta(
    'orphanName',
  );
  @override
  late final GeneratedColumn<String> orphanName = GeneratedColumn<String>(
    'orphan_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _orphanCodeMeta = const VerificationMeta(
    'orphanCode',
  );
  @override
  late final GeneratedColumn<String> orphanCode = GeneratedColumn<String>(
    'orphan_code',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _privacyLevelMeta = const VerificationMeta(
    'privacyLevel',
  );
  @override
  late final GeneratedColumn<String> privacyLevel = GeneratedColumn<String>(
    'privacy_level',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _guardianNameMeta = const VerificationMeta(
    'guardianName',
  );
  @override
  late final GeneratedColumn<String> guardianName = GeneratedColumn<String>(
    'guardian_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _guardianPhoneMeta = const VerificationMeta(
    'guardianPhone',
  );
  @override
  late final GeneratedColumn<String> guardianPhone = GeneratedColumn<String>(
    'guardian_phone',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _regionMeta = const VerificationMeta('region');
  @override
  late final GeneratedColumn<String> region = GeneratedColumn<String>(
    'region',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _addressMeta = const VerificationMeta(
    'address',
  );
  @override
  late final GeneratedColumn<String> address = GeneratedColumn<String>(
    'address',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    paymentId,
    sponsorshipId,
    periodMonth,
    periodLabel,
    amountIlsMinor,
    amountIls,
    isShared,
    orphanId,
    orphanName,
    orphanCode,
    privacyLevel,
    guardianName,
    guardianPhone,
    region,
    address,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'due_payments';
  @override
  VerificationContext validateIntegrity(
    Insertable<DuePayment> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('payment_id')) {
      context.handle(
        _paymentIdMeta,
        paymentId.isAcceptableOrUnknown(data['payment_id']!, _paymentIdMeta),
      );
    }
    if (data.containsKey('sponsorship_id')) {
      context.handle(
        _sponsorshipIdMeta,
        sponsorshipId.isAcceptableOrUnknown(
          data['sponsorship_id']!,
          _sponsorshipIdMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_sponsorshipIdMeta);
    }
    if (data.containsKey('period_month')) {
      context.handle(
        _periodMonthMeta,
        periodMonth.isAcceptableOrUnknown(
          data['period_month']!,
          _periodMonthMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_periodMonthMeta);
    }
    if (data.containsKey('period_label')) {
      context.handle(
        _periodLabelMeta,
        periodLabel.isAcceptableOrUnknown(
          data['period_label']!,
          _periodLabelMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_periodLabelMeta);
    }
    if (data.containsKey('amount_ils_minor')) {
      context.handle(
        _amountIlsMinorMeta,
        amountIlsMinor.isAcceptableOrUnknown(
          data['amount_ils_minor']!,
          _amountIlsMinorMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_amountIlsMinorMeta);
    }
    if (data.containsKey('amount_ils')) {
      context.handle(
        _amountIlsMeta,
        amountIls.isAcceptableOrUnknown(data['amount_ils']!, _amountIlsMeta),
      );
    } else if (isInserting) {
      context.missing(_amountIlsMeta);
    }
    if (data.containsKey('is_shared')) {
      context.handle(
        _isSharedMeta,
        isShared.isAcceptableOrUnknown(data['is_shared']!, _isSharedMeta),
      );
    }
    if (data.containsKey('orphan_id')) {
      context.handle(
        _orphanIdMeta,
        orphanId.isAcceptableOrUnknown(data['orphan_id']!, _orphanIdMeta),
      );
    } else if (isInserting) {
      context.missing(_orphanIdMeta);
    }
    if (data.containsKey('orphan_name')) {
      context.handle(
        _orphanNameMeta,
        orphanName.isAcceptableOrUnknown(data['orphan_name']!, _orphanNameMeta),
      );
    } else if (isInserting) {
      context.missing(_orphanNameMeta);
    }
    if (data.containsKey('orphan_code')) {
      context.handle(
        _orphanCodeMeta,
        orphanCode.isAcceptableOrUnknown(data['orphan_code']!, _orphanCodeMeta),
      );
    } else if (isInserting) {
      context.missing(_orphanCodeMeta);
    }
    if (data.containsKey('privacy_level')) {
      context.handle(
        _privacyLevelMeta,
        privacyLevel.isAcceptableOrUnknown(
          data['privacy_level']!,
          _privacyLevelMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_privacyLevelMeta);
    }
    if (data.containsKey('guardian_name')) {
      context.handle(
        _guardianNameMeta,
        guardianName.isAcceptableOrUnknown(
          data['guardian_name']!,
          _guardianNameMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_guardianNameMeta);
    }
    if (data.containsKey('guardian_phone')) {
      context.handle(
        _guardianPhoneMeta,
        guardianPhone.isAcceptableOrUnknown(
          data['guardian_phone']!,
          _guardianPhoneMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_guardianPhoneMeta);
    }
    if (data.containsKey('region')) {
      context.handle(
        _regionMeta,
        region.isAcceptableOrUnknown(data['region']!, _regionMeta),
      );
    } else if (isInserting) {
      context.missing(_regionMeta);
    }
    if (data.containsKey('address')) {
      context.handle(
        _addressMeta,
        address.isAcceptableOrUnknown(data['address']!, _addressMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {paymentId};
  @override
  DuePayment map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return DuePayment(
      paymentId: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}payment_id'],
      )!,
      sponsorshipId: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}sponsorship_id'],
      )!,
      periodMonth: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}period_month'],
      )!,
      periodLabel: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}period_label'],
      )!,
      amountIlsMinor: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}amount_ils_minor'],
      )!,
      amountIls: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}amount_ils'],
      )!,
      isShared: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}is_shared'],
      )!,
      orphanId: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}orphan_id'],
      )!,
      orphanName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}orphan_name'],
      )!,
      orphanCode: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}orphan_code'],
      )!,
      privacyLevel: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}privacy_level'],
      )!,
      guardianName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}guardian_name'],
      )!,
      guardianPhone: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}guardian_phone'],
      )!,
      region: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}region'],
      )!,
      address: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}address'],
      ),
    );
  }

  @override
  $DuePaymentsTable createAlias(String alias) {
    return $DuePaymentsTable(attachedDatabase, alias);
  }
}

class DuePayment extends DataClass implements Insertable<DuePayment> {
  final int paymentId;
  final int sponsorshipId;
  final String periodMonth;
  final String periodLabel;
  final int amountIlsMinor;
  final String amountIls;
  final bool isShared;
  final int orphanId;
  final String orphanName;
  final String orphanCode;
  final String privacyLevel;
  final String guardianName;
  final String guardianPhone;
  final String region;
  final String? address;
  const DuePayment({
    required this.paymentId,
    required this.sponsorshipId,
    required this.periodMonth,
    required this.periodLabel,
    required this.amountIlsMinor,
    required this.amountIls,
    required this.isShared,
    required this.orphanId,
    required this.orphanName,
    required this.orphanCode,
    required this.privacyLevel,
    required this.guardianName,
    required this.guardianPhone,
    required this.region,
    this.address,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['payment_id'] = Variable<int>(paymentId);
    map['sponsorship_id'] = Variable<int>(sponsorshipId);
    map['period_month'] = Variable<String>(periodMonth);
    map['period_label'] = Variable<String>(periodLabel);
    map['amount_ils_minor'] = Variable<int>(amountIlsMinor);
    map['amount_ils'] = Variable<String>(amountIls);
    map['is_shared'] = Variable<bool>(isShared);
    map['orphan_id'] = Variable<int>(orphanId);
    map['orphan_name'] = Variable<String>(orphanName);
    map['orphan_code'] = Variable<String>(orphanCode);
    map['privacy_level'] = Variable<String>(privacyLevel);
    map['guardian_name'] = Variable<String>(guardianName);
    map['guardian_phone'] = Variable<String>(guardianPhone);
    map['region'] = Variable<String>(region);
    if (!nullToAbsent || address != null) {
      map['address'] = Variable<String>(address);
    }
    return map;
  }

  DuePaymentsCompanion toCompanion(bool nullToAbsent) {
    return DuePaymentsCompanion(
      paymentId: Value(paymentId),
      sponsorshipId: Value(sponsorshipId),
      periodMonth: Value(periodMonth),
      periodLabel: Value(periodLabel),
      amountIlsMinor: Value(amountIlsMinor),
      amountIls: Value(amountIls),
      isShared: Value(isShared),
      orphanId: Value(orphanId),
      orphanName: Value(orphanName),
      orphanCode: Value(orphanCode),
      privacyLevel: Value(privacyLevel),
      guardianName: Value(guardianName),
      guardianPhone: Value(guardianPhone),
      region: Value(region),
      address: address == null && nullToAbsent
          ? const Value.absent()
          : Value(address),
    );
  }

  factory DuePayment.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return DuePayment(
      paymentId: serializer.fromJson<int>(json['paymentId']),
      sponsorshipId: serializer.fromJson<int>(json['sponsorshipId']),
      periodMonth: serializer.fromJson<String>(json['periodMonth']),
      periodLabel: serializer.fromJson<String>(json['periodLabel']),
      amountIlsMinor: serializer.fromJson<int>(json['amountIlsMinor']),
      amountIls: serializer.fromJson<String>(json['amountIls']),
      isShared: serializer.fromJson<bool>(json['isShared']),
      orphanId: serializer.fromJson<int>(json['orphanId']),
      orphanName: serializer.fromJson<String>(json['orphanName']),
      orphanCode: serializer.fromJson<String>(json['orphanCode']),
      privacyLevel: serializer.fromJson<String>(json['privacyLevel']),
      guardianName: serializer.fromJson<String>(json['guardianName']),
      guardianPhone: serializer.fromJson<String>(json['guardianPhone']),
      region: serializer.fromJson<String>(json['region']),
      address: serializer.fromJson<String?>(json['address']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'paymentId': serializer.toJson<int>(paymentId),
      'sponsorshipId': serializer.toJson<int>(sponsorshipId),
      'periodMonth': serializer.toJson<String>(periodMonth),
      'periodLabel': serializer.toJson<String>(periodLabel),
      'amountIlsMinor': serializer.toJson<int>(amountIlsMinor),
      'amountIls': serializer.toJson<String>(amountIls),
      'isShared': serializer.toJson<bool>(isShared),
      'orphanId': serializer.toJson<int>(orphanId),
      'orphanName': serializer.toJson<String>(orphanName),
      'orphanCode': serializer.toJson<String>(orphanCode),
      'privacyLevel': serializer.toJson<String>(privacyLevel),
      'guardianName': serializer.toJson<String>(guardianName),
      'guardianPhone': serializer.toJson<String>(guardianPhone),
      'region': serializer.toJson<String>(region),
      'address': serializer.toJson<String?>(address),
    };
  }

  DuePayment copyWith({
    int? paymentId,
    int? sponsorshipId,
    String? periodMonth,
    String? periodLabel,
    int? amountIlsMinor,
    String? amountIls,
    bool? isShared,
    int? orphanId,
    String? orphanName,
    String? orphanCode,
    String? privacyLevel,
    String? guardianName,
    String? guardianPhone,
    String? region,
    Value<String?> address = const Value.absent(),
  }) => DuePayment(
    paymentId: paymentId ?? this.paymentId,
    sponsorshipId: sponsorshipId ?? this.sponsorshipId,
    periodMonth: periodMonth ?? this.periodMonth,
    periodLabel: periodLabel ?? this.periodLabel,
    amountIlsMinor: amountIlsMinor ?? this.amountIlsMinor,
    amountIls: amountIls ?? this.amountIls,
    isShared: isShared ?? this.isShared,
    orphanId: orphanId ?? this.orphanId,
    orphanName: orphanName ?? this.orphanName,
    orphanCode: orphanCode ?? this.orphanCode,
    privacyLevel: privacyLevel ?? this.privacyLevel,
    guardianName: guardianName ?? this.guardianName,
    guardianPhone: guardianPhone ?? this.guardianPhone,
    region: region ?? this.region,
    address: address.present ? address.value : this.address,
  );
  DuePayment copyWithCompanion(DuePaymentsCompanion data) {
    return DuePayment(
      paymentId: data.paymentId.present ? data.paymentId.value : this.paymentId,
      sponsorshipId: data.sponsorshipId.present
          ? data.sponsorshipId.value
          : this.sponsorshipId,
      periodMonth: data.periodMonth.present
          ? data.periodMonth.value
          : this.periodMonth,
      periodLabel: data.periodLabel.present
          ? data.periodLabel.value
          : this.periodLabel,
      amountIlsMinor: data.amountIlsMinor.present
          ? data.amountIlsMinor.value
          : this.amountIlsMinor,
      amountIls: data.amountIls.present ? data.amountIls.value : this.amountIls,
      isShared: data.isShared.present ? data.isShared.value : this.isShared,
      orphanId: data.orphanId.present ? data.orphanId.value : this.orphanId,
      orphanName: data.orphanName.present
          ? data.orphanName.value
          : this.orphanName,
      orphanCode: data.orphanCode.present
          ? data.orphanCode.value
          : this.orphanCode,
      privacyLevel: data.privacyLevel.present
          ? data.privacyLevel.value
          : this.privacyLevel,
      guardianName: data.guardianName.present
          ? data.guardianName.value
          : this.guardianName,
      guardianPhone: data.guardianPhone.present
          ? data.guardianPhone.value
          : this.guardianPhone,
      region: data.region.present ? data.region.value : this.region,
      address: data.address.present ? data.address.value : this.address,
    );
  }

  @override
  String toString() {
    return (StringBuffer('DuePayment(')
          ..write('paymentId: $paymentId, ')
          ..write('sponsorshipId: $sponsorshipId, ')
          ..write('periodMonth: $periodMonth, ')
          ..write('periodLabel: $periodLabel, ')
          ..write('amountIlsMinor: $amountIlsMinor, ')
          ..write('amountIls: $amountIls, ')
          ..write('isShared: $isShared, ')
          ..write('orphanId: $orphanId, ')
          ..write('orphanName: $orphanName, ')
          ..write('orphanCode: $orphanCode, ')
          ..write('privacyLevel: $privacyLevel, ')
          ..write('guardianName: $guardianName, ')
          ..write('guardianPhone: $guardianPhone, ')
          ..write('region: $region, ')
          ..write('address: $address')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    paymentId,
    sponsorshipId,
    periodMonth,
    periodLabel,
    amountIlsMinor,
    amountIls,
    isShared,
    orphanId,
    orphanName,
    orphanCode,
    privacyLevel,
    guardianName,
    guardianPhone,
    region,
    address,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is DuePayment &&
          other.paymentId == this.paymentId &&
          other.sponsorshipId == this.sponsorshipId &&
          other.periodMonth == this.periodMonth &&
          other.periodLabel == this.periodLabel &&
          other.amountIlsMinor == this.amountIlsMinor &&
          other.amountIls == this.amountIls &&
          other.isShared == this.isShared &&
          other.orphanId == this.orphanId &&
          other.orphanName == this.orphanName &&
          other.orphanCode == this.orphanCode &&
          other.privacyLevel == this.privacyLevel &&
          other.guardianName == this.guardianName &&
          other.guardianPhone == this.guardianPhone &&
          other.region == this.region &&
          other.address == this.address);
}

class DuePaymentsCompanion extends UpdateCompanion<DuePayment> {
  final Value<int> paymentId;
  final Value<int> sponsorshipId;
  final Value<String> periodMonth;
  final Value<String> periodLabel;
  final Value<int> amountIlsMinor;
  final Value<String> amountIls;
  final Value<bool> isShared;
  final Value<int> orphanId;
  final Value<String> orphanName;
  final Value<String> orphanCode;
  final Value<String> privacyLevel;
  final Value<String> guardianName;
  final Value<String> guardianPhone;
  final Value<String> region;
  final Value<String?> address;
  const DuePaymentsCompanion({
    this.paymentId = const Value.absent(),
    this.sponsorshipId = const Value.absent(),
    this.periodMonth = const Value.absent(),
    this.periodLabel = const Value.absent(),
    this.amountIlsMinor = const Value.absent(),
    this.amountIls = const Value.absent(),
    this.isShared = const Value.absent(),
    this.orphanId = const Value.absent(),
    this.orphanName = const Value.absent(),
    this.orphanCode = const Value.absent(),
    this.privacyLevel = const Value.absent(),
    this.guardianName = const Value.absent(),
    this.guardianPhone = const Value.absent(),
    this.region = const Value.absent(),
    this.address = const Value.absent(),
  });
  DuePaymentsCompanion.insert({
    this.paymentId = const Value.absent(),
    required int sponsorshipId,
    required String periodMonth,
    required String periodLabel,
    required int amountIlsMinor,
    required String amountIls,
    this.isShared = const Value.absent(),
    required int orphanId,
    required String orphanName,
    required String orphanCode,
    required String privacyLevel,
    required String guardianName,
    required String guardianPhone,
    required String region,
    this.address = const Value.absent(),
  }) : sponsorshipId = Value(sponsorshipId),
       periodMonth = Value(periodMonth),
       periodLabel = Value(periodLabel),
       amountIlsMinor = Value(amountIlsMinor),
       amountIls = Value(amountIls),
       orphanId = Value(orphanId),
       orphanName = Value(orphanName),
       orphanCode = Value(orphanCode),
       privacyLevel = Value(privacyLevel),
       guardianName = Value(guardianName),
       guardianPhone = Value(guardianPhone),
       region = Value(region);
  static Insertable<DuePayment> custom({
    Expression<int>? paymentId,
    Expression<int>? sponsorshipId,
    Expression<String>? periodMonth,
    Expression<String>? periodLabel,
    Expression<int>? amountIlsMinor,
    Expression<String>? amountIls,
    Expression<bool>? isShared,
    Expression<int>? orphanId,
    Expression<String>? orphanName,
    Expression<String>? orphanCode,
    Expression<String>? privacyLevel,
    Expression<String>? guardianName,
    Expression<String>? guardianPhone,
    Expression<String>? region,
    Expression<String>? address,
  }) {
    return RawValuesInsertable({
      if (paymentId != null) 'payment_id': paymentId,
      if (sponsorshipId != null) 'sponsorship_id': sponsorshipId,
      if (periodMonth != null) 'period_month': periodMonth,
      if (periodLabel != null) 'period_label': periodLabel,
      if (amountIlsMinor != null) 'amount_ils_minor': amountIlsMinor,
      if (amountIls != null) 'amount_ils': amountIls,
      if (isShared != null) 'is_shared': isShared,
      if (orphanId != null) 'orphan_id': orphanId,
      if (orphanName != null) 'orphan_name': orphanName,
      if (orphanCode != null) 'orphan_code': orphanCode,
      if (privacyLevel != null) 'privacy_level': privacyLevel,
      if (guardianName != null) 'guardian_name': guardianName,
      if (guardianPhone != null) 'guardian_phone': guardianPhone,
      if (region != null) 'region': region,
      if (address != null) 'address': address,
    });
  }

  DuePaymentsCompanion copyWith({
    Value<int>? paymentId,
    Value<int>? sponsorshipId,
    Value<String>? periodMonth,
    Value<String>? periodLabel,
    Value<int>? amountIlsMinor,
    Value<String>? amountIls,
    Value<bool>? isShared,
    Value<int>? orphanId,
    Value<String>? orphanName,
    Value<String>? orphanCode,
    Value<String>? privacyLevel,
    Value<String>? guardianName,
    Value<String>? guardianPhone,
    Value<String>? region,
    Value<String?>? address,
  }) {
    return DuePaymentsCompanion(
      paymentId: paymentId ?? this.paymentId,
      sponsorshipId: sponsorshipId ?? this.sponsorshipId,
      periodMonth: periodMonth ?? this.periodMonth,
      periodLabel: periodLabel ?? this.periodLabel,
      amountIlsMinor: amountIlsMinor ?? this.amountIlsMinor,
      amountIls: amountIls ?? this.amountIls,
      isShared: isShared ?? this.isShared,
      orphanId: orphanId ?? this.orphanId,
      orphanName: orphanName ?? this.orphanName,
      orphanCode: orphanCode ?? this.orphanCode,
      privacyLevel: privacyLevel ?? this.privacyLevel,
      guardianName: guardianName ?? this.guardianName,
      guardianPhone: guardianPhone ?? this.guardianPhone,
      region: region ?? this.region,
      address: address ?? this.address,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (paymentId.present) {
      map['payment_id'] = Variable<int>(paymentId.value);
    }
    if (sponsorshipId.present) {
      map['sponsorship_id'] = Variable<int>(sponsorshipId.value);
    }
    if (periodMonth.present) {
      map['period_month'] = Variable<String>(periodMonth.value);
    }
    if (periodLabel.present) {
      map['period_label'] = Variable<String>(periodLabel.value);
    }
    if (amountIlsMinor.present) {
      map['amount_ils_minor'] = Variable<int>(amountIlsMinor.value);
    }
    if (amountIls.present) {
      map['amount_ils'] = Variable<String>(amountIls.value);
    }
    if (isShared.present) {
      map['is_shared'] = Variable<bool>(isShared.value);
    }
    if (orphanId.present) {
      map['orphan_id'] = Variable<int>(orphanId.value);
    }
    if (orphanName.present) {
      map['orphan_name'] = Variable<String>(orphanName.value);
    }
    if (orphanCode.present) {
      map['orphan_code'] = Variable<String>(orphanCode.value);
    }
    if (privacyLevel.present) {
      map['privacy_level'] = Variable<String>(privacyLevel.value);
    }
    if (guardianName.present) {
      map['guardian_name'] = Variable<String>(guardianName.value);
    }
    if (guardianPhone.present) {
      map['guardian_phone'] = Variable<String>(guardianPhone.value);
    }
    if (region.present) {
      map['region'] = Variable<String>(region.value);
    }
    if (address.present) {
      map['address'] = Variable<String>(address.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('DuePaymentsCompanion(')
          ..write('paymentId: $paymentId, ')
          ..write('sponsorshipId: $sponsorshipId, ')
          ..write('periodMonth: $periodMonth, ')
          ..write('periodLabel: $periodLabel, ')
          ..write('amountIlsMinor: $amountIlsMinor, ')
          ..write('amountIls: $amountIls, ')
          ..write('isShared: $isShared, ')
          ..write('orphanId: $orphanId, ')
          ..write('orphanName: $orphanName, ')
          ..write('orphanCode: $orphanCode, ')
          ..write('privacyLevel: $privacyLevel, ')
          ..write('guardianName: $guardianName, ')
          ..write('guardianPhone: $guardianPhone, ')
          ..write('region: $region, ')
          ..write('address: $address')
          ..write(')'))
        .toString();
  }
}

class $OrphansTable extends Orphans with TableInfo<$OrphansTable, Orphan> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $OrphansTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _codeMeta = const VerificationMeta('code');
  @override
  late final GeneratedColumn<String> code = GeneratedColumn<String>(
    'code',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _fullNameMeta = const VerificationMeta(
    'fullName',
  );
  @override
  late final GeneratedColumn<String> fullName = GeneratedColumn<String>(
    'full_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _ageMeta = const VerificationMeta('age');
  @override
  late final GeneratedColumn<int> age = GeneratedColumn<int>(
    'age',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _educationStageMeta = const VerificationMeta(
    'educationStage',
  );
  @override
  late final GeneratedColumn<String> educationStage = GeneratedColumn<String>(
    'education_stage',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _healthSummaryMeta = const VerificationMeta(
    'healthSummary',
  );
  @override
  late final GeneratedColumn<String> healthSummary = GeneratedColumn<String>(
    'health_summary',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _privacyLevelMeta = const VerificationMeta(
    'privacyLevel',
  );
  @override
  late final GeneratedColumn<String> privacyLevel = GeneratedColumn<String>(
    'privacy_level',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _guardianNameMeta = const VerificationMeta(
    'guardianName',
  );
  @override
  late final GeneratedColumn<String> guardianName = GeneratedColumn<String>(
    'guardian_name',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _guardianPhoneMeta = const VerificationMeta(
    'guardianPhone',
  );
  @override
  late final GeneratedColumn<String> guardianPhone = GeneratedColumn<String>(
    'guardian_phone',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _regionMeta = const VerificationMeta('region');
  @override
  late final GeneratedColumn<String> region = GeneratedColumn<String>(
    'region',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    code,
    fullName,
    age,
    educationStage,
    healthSummary,
    privacyLevel,
    guardianName,
    guardianPhone,
    region,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'orphans';
  @override
  VerificationContext validateIntegrity(
    Insertable<Orphan> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('code')) {
      context.handle(
        _codeMeta,
        code.isAcceptableOrUnknown(data['code']!, _codeMeta),
      );
    } else if (isInserting) {
      context.missing(_codeMeta);
    }
    if (data.containsKey('full_name')) {
      context.handle(
        _fullNameMeta,
        fullName.isAcceptableOrUnknown(data['full_name']!, _fullNameMeta),
      );
    } else if (isInserting) {
      context.missing(_fullNameMeta);
    }
    if (data.containsKey('age')) {
      context.handle(
        _ageMeta,
        age.isAcceptableOrUnknown(data['age']!, _ageMeta),
      );
    } else if (isInserting) {
      context.missing(_ageMeta);
    }
    if (data.containsKey('education_stage')) {
      context.handle(
        _educationStageMeta,
        educationStage.isAcceptableOrUnknown(
          data['education_stage']!,
          _educationStageMeta,
        ),
      );
    }
    if (data.containsKey('health_summary')) {
      context.handle(
        _healthSummaryMeta,
        healthSummary.isAcceptableOrUnknown(
          data['health_summary']!,
          _healthSummaryMeta,
        ),
      );
    }
    if (data.containsKey('privacy_level')) {
      context.handle(
        _privacyLevelMeta,
        privacyLevel.isAcceptableOrUnknown(
          data['privacy_level']!,
          _privacyLevelMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_privacyLevelMeta);
    }
    if (data.containsKey('guardian_name')) {
      context.handle(
        _guardianNameMeta,
        guardianName.isAcceptableOrUnknown(
          data['guardian_name']!,
          _guardianNameMeta,
        ),
      );
    }
    if (data.containsKey('guardian_phone')) {
      context.handle(
        _guardianPhoneMeta,
        guardianPhone.isAcceptableOrUnknown(
          data['guardian_phone']!,
          _guardianPhoneMeta,
        ),
      );
    }
    if (data.containsKey('region')) {
      context.handle(
        _regionMeta,
        region.isAcceptableOrUnknown(data['region']!, _regionMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Orphan map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Orphan(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      code: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}code'],
      )!,
      fullName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}full_name'],
      )!,
      age: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}age'],
      )!,
      educationStage: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}education_stage'],
      ),
      healthSummary: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}health_summary'],
      ),
      privacyLevel: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}privacy_level'],
      )!,
      guardianName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}guardian_name'],
      ),
      guardianPhone: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}guardian_phone'],
      ),
      region: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}region'],
      ),
    );
  }

  @override
  $OrphansTable createAlias(String alias) {
    return $OrphansTable(attachedDatabase, alias);
  }
}

class Orphan extends DataClass implements Insertable<Orphan> {
  final int id;
  final String code;
  final String fullName;
  final int age;
  final String? educationStage;
  final String? healthSummary;
  final String privacyLevel;
  final String? guardianName;
  final String? guardianPhone;
  final String? region;
  const Orphan({
    required this.id,
    required this.code,
    required this.fullName,
    required this.age,
    this.educationStage,
    this.healthSummary,
    required this.privacyLevel,
    this.guardianName,
    this.guardianPhone,
    this.region,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['code'] = Variable<String>(code);
    map['full_name'] = Variable<String>(fullName);
    map['age'] = Variable<int>(age);
    if (!nullToAbsent || educationStage != null) {
      map['education_stage'] = Variable<String>(educationStage);
    }
    if (!nullToAbsent || healthSummary != null) {
      map['health_summary'] = Variable<String>(healthSummary);
    }
    map['privacy_level'] = Variable<String>(privacyLevel);
    if (!nullToAbsent || guardianName != null) {
      map['guardian_name'] = Variable<String>(guardianName);
    }
    if (!nullToAbsent || guardianPhone != null) {
      map['guardian_phone'] = Variable<String>(guardianPhone);
    }
    if (!nullToAbsent || region != null) {
      map['region'] = Variable<String>(region);
    }
    return map;
  }

  OrphansCompanion toCompanion(bool nullToAbsent) {
    return OrphansCompanion(
      id: Value(id),
      code: Value(code),
      fullName: Value(fullName),
      age: Value(age),
      educationStage: educationStage == null && nullToAbsent
          ? const Value.absent()
          : Value(educationStage),
      healthSummary: healthSummary == null && nullToAbsent
          ? const Value.absent()
          : Value(healthSummary),
      privacyLevel: Value(privacyLevel),
      guardianName: guardianName == null && nullToAbsent
          ? const Value.absent()
          : Value(guardianName),
      guardianPhone: guardianPhone == null && nullToAbsent
          ? const Value.absent()
          : Value(guardianPhone),
      region: region == null && nullToAbsent
          ? const Value.absent()
          : Value(region),
    );
  }

  factory Orphan.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Orphan(
      id: serializer.fromJson<int>(json['id']),
      code: serializer.fromJson<String>(json['code']),
      fullName: serializer.fromJson<String>(json['fullName']),
      age: serializer.fromJson<int>(json['age']),
      educationStage: serializer.fromJson<String?>(json['educationStage']),
      healthSummary: serializer.fromJson<String?>(json['healthSummary']),
      privacyLevel: serializer.fromJson<String>(json['privacyLevel']),
      guardianName: serializer.fromJson<String?>(json['guardianName']),
      guardianPhone: serializer.fromJson<String?>(json['guardianPhone']),
      region: serializer.fromJson<String?>(json['region']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'code': serializer.toJson<String>(code),
      'fullName': serializer.toJson<String>(fullName),
      'age': serializer.toJson<int>(age),
      'educationStage': serializer.toJson<String?>(educationStage),
      'healthSummary': serializer.toJson<String?>(healthSummary),
      'privacyLevel': serializer.toJson<String>(privacyLevel),
      'guardianName': serializer.toJson<String?>(guardianName),
      'guardianPhone': serializer.toJson<String?>(guardianPhone),
      'region': serializer.toJson<String?>(region),
    };
  }

  Orphan copyWith({
    int? id,
    String? code,
    String? fullName,
    int? age,
    Value<String?> educationStage = const Value.absent(),
    Value<String?> healthSummary = const Value.absent(),
    String? privacyLevel,
    Value<String?> guardianName = const Value.absent(),
    Value<String?> guardianPhone = const Value.absent(),
    Value<String?> region = const Value.absent(),
  }) => Orphan(
    id: id ?? this.id,
    code: code ?? this.code,
    fullName: fullName ?? this.fullName,
    age: age ?? this.age,
    educationStage: educationStage.present
        ? educationStage.value
        : this.educationStage,
    healthSummary: healthSummary.present
        ? healthSummary.value
        : this.healthSummary,
    privacyLevel: privacyLevel ?? this.privacyLevel,
    guardianName: guardianName.present ? guardianName.value : this.guardianName,
    guardianPhone: guardianPhone.present
        ? guardianPhone.value
        : this.guardianPhone,
    region: region.present ? region.value : this.region,
  );
  Orphan copyWithCompanion(OrphansCompanion data) {
    return Orphan(
      id: data.id.present ? data.id.value : this.id,
      code: data.code.present ? data.code.value : this.code,
      fullName: data.fullName.present ? data.fullName.value : this.fullName,
      age: data.age.present ? data.age.value : this.age,
      educationStage: data.educationStage.present
          ? data.educationStage.value
          : this.educationStage,
      healthSummary: data.healthSummary.present
          ? data.healthSummary.value
          : this.healthSummary,
      privacyLevel: data.privacyLevel.present
          ? data.privacyLevel.value
          : this.privacyLevel,
      guardianName: data.guardianName.present
          ? data.guardianName.value
          : this.guardianName,
      guardianPhone: data.guardianPhone.present
          ? data.guardianPhone.value
          : this.guardianPhone,
      region: data.region.present ? data.region.value : this.region,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Orphan(')
          ..write('id: $id, ')
          ..write('code: $code, ')
          ..write('fullName: $fullName, ')
          ..write('age: $age, ')
          ..write('educationStage: $educationStage, ')
          ..write('healthSummary: $healthSummary, ')
          ..write('privacyLevel: $privacyLevel, ')
          ..write('guardianName: $guardianName, ')
          ..write('guardianPhone: $guardianPhone, ')
          ..write('region: $region')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    code,
    fullName,
    age,
    educationStage,
    healthSummary,
    privacyLevel,
    guardianName,
    guardianPhone,
    region,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Orphan &&
          other.id == this.id &&
          other.code == this.code &&
          other.fullName == this.fullName &&
          other.age == this.age &&
          other.educationStage == this.educationStage &&
          other.healthSummary == this.healthSummary &&
          other.privacyLevel == this.privacyLevel &&
          other.guardianName == this.guardianName &&
          other.guardianPhone == this.guardianPhone &&
          other.region == this.region);
}

class OrphansCompanion extends UpdateCompanion<Orphan> {
  final Value<int> id;
  final Value<String> code;
  final Value<String> fullName;
  final Value<int> age;
  final Value<String?> educationStage;
  final Value<String?> healthSummary;
  final Value<String> privacyLevel;
  final Value<String?> guardianName;
  final Value<String?> guardianPhone;
  final Value<String?> region;
  const OrphansCompanion({
    this.id = const Value.absent(),
    this.code = const Value.absent(),
    this.fullName = const Value.absent(),
    this.age = const Value.absent(),
    this.educationStage = const Value.absent(),
    this.healthSummary = const Value.absent(),
    this.privacyLevel = const Value.absent(),
    this.guardianName = const Value.absent(),
    this.guardianPhone = const Value.absent(),
    this.region = const Value.absent(),
  });
  OrphansCompanion.insert({
    this.id = const Value.absent(),
    required String code,
    required String fullName,
    required int age,
    this.educationStage = const Value.absent(),
    this.healthSummary = const Value.absent(),
    required String privacyLevel,
    this.guardianName = const Value.absent(),
    this.guardianPhone = const Value.absent(),
    this.region = const Value.absent(),
  }) : code = Value(code),
       fullName = Value(fullName),
       age = Value(age),
       privacyLevel = Value(privacyLevel);
  static Insertable<Orphan> custom({
    Expression<int>? id,
    Expression<String>? code,
    Expression<String>? fullName,
    Expression<int>? age,
    Expression<String>? educationStage,
    Expression<String>? healthSummary,
    Expression<String>? privacyLevel,
    Expression<String>? guardianName,
    Expression<String>? guardianPhone,
    Expression<String>? region,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (code != null) 'code': code,
      if (fullName != null) 'full_name': fullName,
      if (age != null) 'age': age,
      if (educationStage != null) 'education_stage': educationStage,
      if (healthSummary != null) 'health_summary': healthSummary,
      if (privacyLevel != null) 'privacy_level': privacyLevel,
      if (guardianName != null) 'guardian_name': guardianName,
      if (guardianPhone != null) 'guardian_phone': guardianPhone,
      if (region != null) 'region': region,
    });
  }

  OrphansCompanion copyWith({
    Value<int>? id,
    Value<String>? code,
    Value<String>? fullName,
    Value<int>? age,
    Value<String?>? educationStage,
    Value<String?>? healthSummary,
    Value<String>? privacyLevel,
    Value<String?>? guardianName,
    Value<String?>? guardianPhone,
    Value<String?>? region,
  }) {
    return OrphansCompanion(
      id: id ?? this.id,
      code: code ?? this.code,
      fullName: fullName ?? this.fullName,
      age: age ?? this.age,
      educationStage: educationStage ?? this.educationStage,
      healthSummary: healthSummary ?? this.healthSummary,
      privacyLevel: privacyLevel ?? this.privacyLevel,
      guardianName: guardianName ?? this.guardianName,
      guardianPhone: guardianPhone ?? this.guardianPhone,
      region: region ?? this.region,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (code.present) {
      map['code'] = Variable<String>(code.value);
    }
    if (fullName.present) {
      map['full_name'] = Variable<String>(fullName.value);
    }
    if (age.present) {
      map['age'] = Variable<int>(age.value);
    }
    if (educationStage.present) {
      map['education_stage'] = Variable<String>(educationStage.value);
    }
    if (healthSummary.present) {
      map['health_summary'] = Variable<String>(healthSummary.value);
    }
    if (privacyLevel.present) {
      map['privacy_level'] = Variable<String>(privacyLevel.value);
    }
    if (guardianName.present) {
      map['guardian_name'] = Variable<String>(guardianName.value);
    }
    if (guardianPhone.present) {
      map['guardian_phone'] = Variable<String>(guardianPhone.value);
    }
    if (region.present) {
      map['region'] = Variable<String>(region.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('OrphansCompanion(')
          ..write('id: $id, ')
          ..write('code: $code, ')
          ..write('fullName: $fullName, ')
          ..write('age: $age, ')
          ..write('educationStage: $educationStage, ')
          ..write('healthSummary: $healthSummary, ')
          ..write('privacyLevel: $privacyLevel, ')
          ..write('guardianName: $guardianName, ')
          ..write('guardianPhone: $guardianPhone, ')
          ..write('region: $region')
          ..write(')'))
        .toString();
  }
}

class $SessionsTable extends Sessions with TableInfo<$SessionsTable, Session> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $SessionsTable(this.attachedDatabase, [this._alias]);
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
  static const VerificationMeta _dateMeta = const VerificationMeta('date');
  @override
  late final GeneratedColumn<String> date = GeneratedColumn<String>(
    'date',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _regionMeta = const VerificationMeta('region');
  @override
  late final GeneratedColumn<String> region = GeneratedColumn<String>(
    'region',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
    'status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('open'),
  );
  @override
  List<GeneratedColumn> get $columns => [clientUuid, date, region, status];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'sessions';
  @override
  VerificationContext validateIntegrity(
    Insertable<Session> instance, {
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
    if (data.containsKey('date')) {
      context.handle(
        _dateMeta,
        date.isAcceptableOrUnknown(data['date']!, _dateMeta),
      );
    } else if (isInserting) {
      context.missing(_dateMeta);
    }
    if (data.containsKey('region')) {
      context.handle(
        _regionMeta,
        region.isAcceptableOrUnknown(data['region']!, _regionMeta),
      );
    } else if (isInserting) {
      context.missing(_regionMeta);
    }
    if (data.containsKey('status')) {
      context.handle(
        _statusMeta,
        status.isAcceptableOrUnknown(data['status']!, _statusMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  Session map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Session(
      clientUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}client_uuid'],
      )!,
      date: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}date'],
      )!,
      region: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}region'],
      )!,
      status: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}status'],
      )!,
    );
  }

  @override
  $SessionsTable createAlias(String alias) {
    return $SessionsTable(attachedDatabase, alias);
  }
}

class Session extends DataClass implements Insertable<Session> {
  final String clientUuid;
  final String date;
  final String region;
  final String status;
  const Session({
    required this.clientUuid,
    required this.date,
    required this.region,
    required this.status,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    map['date'] = Variable<String>(date);
    map['region'] = Variable<String>(region);
    map['status'] = Variable<String>(status);
    return map;
  }

  SessionsCompanion toCompanion(bool nullToAbsent) {
    return SessionsCompanion(
      clientUuid: Value(clientUuid),
      date: Value(date),
      region: Value(region),
      status: Value(status),
    );
  }

  factory Session.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Session(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      date: serializer.fromJson<String>(json['date']),
      region: serializer.fromJson<String>(json['region']),
      status: serializer.fromJson<String>(json['status']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'date': serializer.toJson<String>(date),
      'region': serializer.toJson<String>(region),
      'status': serializer.toJson<String>(status),
    };
  }

  Session copyWith({
    String? clientUuid,
    String? date,
    String? region,
    String? status,
  }) => Session(
    clientUuid: clientUuid ?? this.clientUuid,
    date: date ?? this.date,
    region: region ?? this.region,
    status: status ?? this.status,
  );
  Session copyWithCompanion(SessionsCompanion data) {
    return Session(
      clientUuid: data.clientUuid.present
          ? data.clientUuid.value
          : this.clientUuid,
      date: data.date.present ? data.date.value : this.date,
      region: data.region.present ? data.region.value : this.region,
      status: data.status.present ? data.status.value : this.status,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Session(')
          ..write('clientUuid: $clientUuid, ')
          ..write('date: $date, ')
          ..write('region: $region, ')
          ..write('status: $status')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(clientUuid, date, region, status);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Session &&
          other.clientUuid == this.clientUuid &&
          other.date == this.date &&
          other.region == this.region &&
          other.status == this.status);
}

class SessionsCompanion extends UpdateCompanion<Session> {
  final Value<String> clientUuid;
  final Value<String> date;
  final Value<String> region;
  final Value<String> status;
  final Value<int> rowid;
  const SessionsCompanion({
    this.clientUuid = const Value.absent(),
    this.date = const Value.absent(),
    this.region = const Value.absent(),
    this.status = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  SessionsCompanion.insert({
    required String clientUuid,
    required String date,
    required String region,
    this.status = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       date = Value(date),
       region = Value(region);
  static Insertable<Session> custom({
    Expression<String>? clientUuid,
    Expression<String>? date,
    Expression<String>? region,
    Expression<String>? status,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (date != null) 'date': date,
      if (region != null) 'region': region,
      if (status != null) 'status': status,
      if (rowid != null) 'rowid': rowid,
    });
  }

  SessionsCompanion copyWith({
    Value<String>? clientUuid,
    Value<String>? date,
    Value<String>? region,
    Value<String>? status,
    Value<int>? rowid,
  }) {
    return SessionsCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      date: date ?? this.date,
      region: region ?? this.region,
      status: status ?? this.status,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (date.present) {
      map['date'] = Variable<String>(date.value);
    }
    if (region.present) {
      map['region'] = Variable<String>(region.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('SessionsCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('date: $date, ')
          ..write('region: $region, ')
          ..write('status: $status, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $LocalDeliveriesTable extends LocalDeliveries
    with TableInfo<$LocalDeliveriesTable, LocalDelivery> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $LocalDeliveriesTable(this.attachedDatabase, [this._alias]);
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
  static const VerificationMeta _sessionUuidMeta = const VerificationMeta(
    'sessionUuid',
  );
  @override
  late final GeneratedColumn<String> sessionUuid = GeneratedColumn<String>(
    'session_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _paymentIdMeta = const VerificationMeta(
    'paymentId',
  );
  @override
  late final GeneratedColumn<int> paymentId = GeneratedColumn<int>(
    'payment_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _orphanNameMeta = const VerificationMeta(
    'orphanName',
  );
  @override
  late final GeneratedColumn<String> orphanName = GeneratedColumn<String>(
    'orphan_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _periodMonthMeta = const VerificationMeta(
    'periodMonth',
  );
  @override
  late final GeneratedColumn<String> periodMonth = GeneratedColumn<String>(
    'period_month',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _deliveredAtMeta = const VerificationMeta(
    'deliveredAt',
  );
  @override
  late final GeneratedColumn<DateTime> deliveredAt = GeneratedColumn<DateTime>(
    'delivered_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _signaturePathMeta = const VerificationMeta(
    'signaturePath',
  );
  @override
  late final GeneratedColumn<String> signaturePath = GeneratedColumn<String>(
    'signature_path',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _videoPathMeta = const VerificationMeta(
    'videoPath',
  );
  @override
  late final GeneratedColumn<String> videoPath = GeneratedColumn<String>(
    'video_path',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
    'status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('local'),
  );
  static const VerificationMeta _rejectionReasonMeta = const VerificationMeta(
    'rejectionReason',
  );
  @override
  late final GeneratedColumn<String> rejectionReason = GeneratedColumn<String>(
    'rejection_reason',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    clientUuid,
    sessionUuid,
    paymentId,
    orphanName,
    periodMonth,
    deliveredAt,
    signaturePath,
    videoPath,
    status,
    rejectionReason,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'local_deliveries';
  @override
  VerificationContext validateIntegrity(
    Insertable<LocalDelivery> instance, {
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
    if (data.containsKey('session_uuid')) {
      context.handle(
        _sessionUuidMeta,
        sessionUuid.isAcceptableOrUnknown(
          data['session_uuid']!,
          _sessionUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_sessionUuidMeta);
    }
    if (data.containsKey('payment_id')) {
      context.handle(
        _paymentIdMeta,
        paymentId.isAcceptableOrUnknown(data['payment_id']!, _paymentIdMeta),
      );
    } else if (isInserting) {
      context.missing(_paymentIdMeta);
    }
    if (data.containsKey('orphan_name')) {
      context.handle(
        _orphanNameMeta,
        orphanName.isAcceptableOrUnknown(data['orphan_name']!, _orphanNameMeta),
      );
    } else if (isInserting) {
      context.missing(_orphanNameMeta);
    }
    if (data.containsKey('period_month')) {
      context.handle(
        _periodMonthMeta,
        periodMonth.isAcceptableOrUnknown(
          data['period_month']!,
          _periodMonthMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_periodMonthMeta);
    }
    if (data.containsKey('delivered_at')) {
      context.handle(
        _deliveredAtMeta,
        deliveredAt.isAcceptableOrUnknown(
          data['delivered_at']!,
          _deliveredAtMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_deliveredAtMeta);
    }
    if (data.containsKey('signature_path')) {
      context.handle(
        _signaturePathMeta,
        signaturePath.isAcceptableOrUnknown(
          data['signature_path']!,
          _signaturePathMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_signaturePathMeta);
    }
    if (data.containsKey('video_path')) {
      context.handle(
        _videoPathMeta,
        videoPath.isAcceptableOrUnknown(data['video_path']!, _videoPathMeta),
      );
    }
    if (data.containsKey('status')) {
      context.handle(
        _statusMeta,
        status.isAcceptableOrUnknown(data['status']!, _statusMeta),
      );
    }
    if (data.containsKey('rejection_reason')) {
      context.handle(
        _rejectionReasonMeta,
        rejectionReason.isAcceptableOrUnknown(
          data['rejection_reason']!,
          _rejectionReasonMeta,
        ),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  LocalDelivery map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return LocalDelivery(
      clientUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}client_uuid'],
      )!,
      sessionUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}session_uuid'],
      )!,
      paymentId: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}payment_id'],
      )!,
      orphanName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}orphan_name'],
      )!,
      periodMonth: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}period_month'],
      )!,
      deliveredAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}delivered_at'],
      )!,
      signaturePath: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}signature_path'],
      )!,
      videoPath: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}video_path'],
      ),
      status: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}status'],
      )!,
      rejectionReason: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}rejection_reason'],
      ),
    );
  }

  @override
  $LocalDeliveriesTable createAlias(String alias) {
    return $LocalDeliveriesTable(attachedDatabase, alias);
  }
}

class LocalDelivery extends DataClass implements Insertable<LocalDelivery> {
  final String clientUuid;
  final String sessionUuid;
  final int paymentId;
  final String orphanName;
  final String periodMonth;
  final DateTime deliveredAt;
  final String signaturePath;
  final String? videoPath;

  /// local → pending_upload → uploaded → approved | rejected (server statuses after sync)
  final String status;
  final String? rejectionReason;
  const LocalDelivery({
    required this.clientUuid,
    required this.sessionUuid,
    required this.paymentId,
    required this.orphanName,
    required this.periodMonth,
    required this.deliveredAt,
    required this.signaturePath,
    this.videoPath,
    required this.status,
    this.rejectionReason,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    map['session_uuid'] = Variable<String>(sessionUuid);
    map['payment_id'] = Variable<int>(paymentId);
    map['orphan_name'] = Variable<String>(orphanName);
    map['period_month'] = Variable<String>(periodMonth);
    map['delivered_at'] = Variable<DateTime>(deliveredAt);
    map['signature_path'] = Variable<String>(signaturePath);
    if (!nullToAbsent || videoPath != null) {
      map['video_path'] = Variable<String>(videoPath);
    }
    map['status'] = Variable<String>(status);
    if (!nullToAbsent || rejectionReason != null) {
      map['rejection_reason'] = Variable<String>(rejectionReason);
    }
    return map;
  }

  LocalDeliveriesCompanion toCompanion(bool nullToAbsent) {
    return LocalDeliveriesCompanion(
      clientUuid: Value(clientUuid),
      sessionUuid: Value(sessionUuid),
      paymentId: Value(paymentId),
      orphanName: Value(orphanName),
      periodMonth: Value(periodMonth),
      deliveredAt: Value(deliveredAt),
      signaturePath: Value(signaturePath),
      videoPath: videoPath == null && nullToAbsent
          ? const Value.absent()
          : Value(videoPath),
      status: Value(status),
      rejectionReason: rejectionReason == null && nullToAbsent
          ? const Value.absent()
          : Value(rejectionReason),
    );
  }

  factory LocalDelivery.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return LocalDelivery(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      sessionUuid: serializer.fromJson<String>(json['sessionUuid']),
      paymentId: serializer.fromJson<int>(json['paymentId']),
      orphanName: serializer.fromJson<String>(json['orphanName']),
      periodMonth: serializer.fromJson<String>(json['periodMonth']),
      deliveredAt: serializer.fromJson<DateTime>(json['deliveredAt']),
      signaturePath: serializer.fromJson<String>(json['signaturePath']),
      videoPath: serializer.fromJson<String?>(json['videoPath']),
      status: serializer.fromJson<String>(json['status']),
      rejectionReason: serializer.fromJson<String?>(json['rejectionReason']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'sessionUuid': serializer.toJson<String>(sessionUuid),
      'paymentId': serializer.toJson<int>(paymentId),
      'orphanName': serializer.toJson<String>(orphanName),
      'periodMonth': serializer.toJson<String>(periodMonth),
      'deliveredAt': serializer.toJson<DateTime>(deliveredAt),
      'signaturePath': serializer.toJson<String>(signaturePath),
      'videoPath': serializer.toJson<String?>(videoPath),
      'status': serializer.toJson<String>(status),
      'rejectionReason': serializer.toJson<String?>(rejectionReason),
    };
  }

  LocalDelivery copyWith({
    String? clientUuid,
    String? sessionUuid,
    int? paymentId,
    String? orphanName,
    String? periodMonth,
    DateTime? deliveredAt,
    String? signaturePath,
    Value<String?> videoPath = const Value.absent(),
    String? status,
    Value<String?> rejectionReason = const Value.absent(),
  }) => LocalDelivery(
    clientUuid: clientUuid ?? this.clientUuid,
    sessionUuid: sessionUuid ?? this.sessionUuid,
    paymentId: paymentId ?? this.paymentId,
    orphanName: orphanName ?? this.orphanName,
    periodMonth: periodMonth ?? this.periodMonth,
    deliveredAt: deliveredAt ?? this.deliveredAt,
    signaturePath: signaturePath ?? this.signaturePath,
    videoPath: videoPath.present ? videoPath.value : this.videoPath,
    status: status ?? this.status,
    rejectionReason: rejectionReason.present
        ? rejectionReason.value
        : this.rejectionReason,
  );
  LocalDelivery copyWithCompanion(LocalDeliveriesCompanion data) {
    return LocalDelivery(
      clientUuid: data.clientUuid.present
          ? data.clientUuid.value
          : this.clientUuid,
      sessionUuid: data.sessionUuid.present
          ? data.sessionUuid.value
          : this.sessionUuid,
      paymentId: data.paymentId.present ? data.paymentId.value : this.paymentId,
      orphanName: data.orphanName.present
          ? data.orphanName.value
          : this.orphanName,
      periodMonth: data.periodMonth.present
          ? data.periodMonth.value
          : this.periodMonth,
      deliveredAt: data.deliveredAt.present
          ? data.deliveredAt.value
          : this.deliveredAt,
      signaturePath: data.signaturePath.present
          ? data.signaturePath.value
          : this.signaturePath,
      videoPath: data.videoPath.present ? data.videoPath.value : this.videoPath,
      status: data.status.present ? data.status.value : this.status,
      rejectionReason: data.rejectionReason.present
          ? data.rejectionReason.value
          : this.rejectionReason,
    );
  }

  @override
  String toString() {
    return (StringBuffer('LocalDelivery(')
          ..write('clientUuid: $clientUuid, ')
          ..write('sessionUuid: $sessionUuid, ')
          ..write('paymentId: $paymentId, ')
          ..write('orphanName: $orphanName, ')
          ..write('periodMonth: $periodMonth, ')
          ..write('deliveredAt: $deliveredAt, ')
          ..write('signaturePath: $signaturePath, ')
          ..write('videoPath: $videoPath, ')
          ..write('status: $status, ')
          ..write('rejectionReason: $rejectionReason')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    clientUuid,
    sessionUuid,
    paymentId,
    orphanName,
    periodMonth,
    deliveredAt,
    signaturePath,
    videoPath,
    status,
    rejectionReason,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is LocalDelivery &&
          other.clientUuid == this.clientUuid &&
          other.sessionUuid == this.sessionUuid &&
          other.paymentId == this.paymentId &&
          other.orphanName == this.orphanName &&
          other.periodMonth == this.periodMonth &&
          other.deliveredAt == this.deliveredAt &&
          other.signaturePath == this.signaturePath &&
          other.videoPath == this.videoPath &&
          other.status == this.status &&
          other.rejectionReason == this.rejectionReason);
}

class LocalDeliveriesCompanion extends UpdateCompanion<LocalDelivery> {
  final Value<String> clientUuid;
  final Value<String> sessionUuid;
  final Value<int> paymentId;
  final Value<String> orphanName;
  final Value<String> periodMonth;
  final Value<DateTime> deliveredAt;
  final Value<String> signaturePath;
  final Value<String?> videoPath;
  final Value<String> status;
  final Value<String?> rejectionReason;
  final Value<int> rowid;
  const LocalDeliveriesCompanion({
    this.clientUuid = const Value.absent(),
    this.sessionUuid = const Value.absent(),
    this.paymentId = const Value.absent(),
    this.orphanName = const Value.absent(),
    this.periodMonth = const Value.absent(),
    this.deliveredAt = const Value.absent(),
    this.signaturePath = const Value.absent(),
    this.videoPath = const Value.absent(),
    this.status = const Value.absent(),
    this.rejectionReason = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  LocalDeliveriesCompanion.insert({
    required String clientUuid,
    required String sessionUuid,
    required int paymentId,
    required String orphanName,
    required String periodMonth,
    required DateTime deliveredAt,
    required String signaturePath,
    this.videoPath = const Value.absent(),
    this.status = const Value.absent(),
    this.rejectionReason = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       sessionUuid = Value(sessionUuid),
       paymentId = Value(paymentId),
       orphanName = Value(orphanName),
       periodMonth = Value(periodMonth),
       deliveredAt = Value(deliveredAt),
       signaturePath = Value(signaturePath);
  static Insertable<LocalDelivery> custom({
    Expression<String>? clientUuid,
    Expression<String>? sessionUuid,
    Expression<int>? paymentId,
    Expression<String>? orphanName,
    Expression<String>? periodMonth,
    Expression<DateTime>? deliveredAt,
    Expression<String>? signaturePath,
    Expression<String>? videoPath,
    Expression<String>? status,
    Expression<String>? rejectionReason,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (sessionUuid != null) 'session_uuid': sessionUuid,
      if (paymentId != null) 'payment_id': paymentId,
      if (orphanName != null) 'orphan_name': orphanName,
      if (periodMonth != null) 'period_month': periodMonth,
      if (deliveredAt != null) 'delivered_at': deliveredAt,
      if (signaturePath != null) 'signature_path': signaturePath,
      if (videoPath != null) 'video_path': videoPath,
      if (status != null) 'status': status,
      if (rejectionReason != null) 'rejection_reason': rejectionReason,
      if (rowid != null) 'rowid': rowid,
    });
  }

  LocalDeliveriesCompanion copyWith({
    Value<String>? clientUuid,
    Value<String>? sessionUuid,
    Value<int>? paymentId,
    Value<String>? orphanName,
    Value<String>? periodMonth,
    Value<DateTime>? deliveredAt,
    Value<String>? signaturePath,
    Value<String?>? videoPath,
    Value<String>? status,
    Value<String?>? rejectionReason,
    Value<int>? rowid,
  }) {
    return LocalDeliveriesCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      sessionUuid: sessionUuid ?? this.sessionUuid,
      paymentId: paymentId ?? this.paymentId,
      orphanName: orphanName ?? this.orphanName,
      periodMonth: periodMonth ?? this.periodMonth,
      deliveredAt: deliveredAt ?? this.deliveredAt,
      signaturePath: signaturePath ?? this.signaturePath,
      videoPath: videoPath ?? this.videoPath,
      status: status ?? this.status,
      rejectionReason: rejectionReason ?? this.rejectionReason,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (sessionUuid.present) {
      map['session_uuid'] = Variable<String>(sessionUuid.value);
    }
    if (paymentId.present) {
      map['payment_id'] = Variable<int>(paymentId.value);
    }
    if (orphanName.present) {
      map['orphan_name'] = Variable<String>(orphanName.value);
    }
    if (periodMonth.present) {
      map['period_month'] = Variable<String>(periodMonth.value);
    }
    if (deliveredAt.present) {
      map['delivered_at'] = Variable<DateTime>(deliveredAt.value);
    }
    if (signaturePath.present) {
      map['signature_path'] = Variable<String>(signaturePath.value);
    }
    if (videoPath.present) {
      map['video_path'] = Variable<String>(videoPath.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (rejectionReason.present) {
      map['rejection_reason'] = Variable<String>(rejectionReason.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('LocalDeliveriesCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('sessionUuid: $sessionUuid, ')
          ..write('paymentId: $paymentId, ')
          ..write('orphanName: $orphanName, ')
          ..write('periodMonth: $periodMonth, ')
          ..write('deliveredAt: $deliveredAt, ')
          ..write('signaturePath: $signaturePath, ')
          ..write('videoPath: $videoPath, ')
          ..write('status: $status, ')
          ..write('rejectionReason: $rejectionReason, ')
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
  );
  static const VerificationMeta _methodMeta = const VerificationMeta('method');
  @override
  late final GeneratedColumn<String> method = GeneratedColumn<String>(
    'method',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _endpointMeta = const VerificationMeta(
    'endpoint',
  );
  @override
  late final GeneratedColumn<String> endpoint = GeneratedColumn<String>(
    'endpoint',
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
  static const VerificationMeta _failedMeta = const VerificationMeta('failed');
  @override
  late final GeneratedColumn<bool> failed = GeneratedColumn<bool>(
    'failed',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways(
      'CHECK ("failed" IN (0, 1))',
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
    requiredDuringInsert: false,
    defaultValue: currentDateAndTime,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    clientUuid,
    method,
    endpoint,
    payloadJson,
    attempts,
    lastError,
    failed,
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
    if (data.containsKey('method')) {
      context.handle(
        _methodMeta,
        method.isAcceptableOrUnknown(data['method']!, _methodMeta),
      );
    } else if (isInserting) {
      context.missing(_methodMeta);
    }
    if (data.containsKey('endpoint')) {
      context.handle(
        _endpointMeta,
        endpoint.isAcceptableOrUnknown(data['endpoint']!, _endpointMeta),
      );
    } else if (isInserting) {
      context.missing(_endpointMeta);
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
    if (data.containsKey('failed')) {
      context.handle(
        _failedMeta,
        failed.isAcceptableOrUnknown(data['failed']!, _failedMeta),
      );
    }
    if (data.containsKey('created_at')) {
      context.handle(
        _createdAtMeta,
        createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta),
      );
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
      method: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}method'],
      )!,
      endpoint: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}endpoint'],
      )!,
      payloadJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}payload_json'],
      )!,
      attempts: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}attempts'],
      )!,
      lastError: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}last_error'],
      ),
      failed: attachedDatabase.typeMapping.read(
        DriftSqlType.bool,
        data['${effectivePrefix}failed'],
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
  final String method;
  final String endpoint;
  final String payloadJson;
  final int attempts;
  final String? lastError;

  /// Permanently refused by the server (validation/permission) — kept for the user to see.
  final bool failed;
  final DateTime createdAt;
  const OutboxData({
    required this.id,
    required this.clientUuid,
    required this.method,
    required this.endpoint,
    required this.payloadJson,
    required this.attempts,
    this.lastError,
    required this.failed,
    required this.createdAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['client_uuid'] = Variable<String>(clientUuid);
    map['method'] = Variable<String>(method);
    map['endpoint'] = Variable<String>(endpoint);
    map['payload_json'] = Variable<String>(payloadJson);
    map['attempts'] = Variable<int>(attempts);
    if (!nullToAbsent || lastError != null) {
      map['last_error'] = Variable<String>(lastError);
    }
    map['failed'] = Variable<bool>(failed);
    map['created_at'] = Variable<DateTime>(createdAt);
    return map;
  }

  OutboxCompanion toCompanion(bool nullToAbsent) {
    return OutboxCompanion(
      id: Value(id),
      clientUuid: Value(clientUuid),
      method: Value(method),
      endpoint: Value(endpoint),
      payloadJson: Value(payloadJson),
      attempts: Value(attempts),
      lastError: lastError == null && nullToAbsent
          ? const Value.absent()
          : Value(lastError),
      failed: Value(failed),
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
      method: serializer.fromJson<String>(json['method']),
      endpoint: serializer.fromJson<String>(json['endpoint']),
      payloadJson: serializer.fromJson<String>(json['payloadJson']),
      attempts: serializer.fromJson<int>(json['attempts']),
      lastError: serializer.fromJson<String?>(json['lastError']),
      failed: serializer.fromJson<bool>(json['failed']),
      createdAt: serializer.fromJson<DateTime>(json['createdAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'clientUuid': serializer.toJson<String>(clientUuid),
      'method': serializer.toJson<String>(method),
      'endpoint': serializer.toJson<String>(endpoint),
      'payloadJson': serializer.toJson<String>(payloadJson),
      'attempts': serializer.toJson<int>(attempts),
      'lastError': serializer.toJson<String?>(lastError),
      'failed': serializer.toJson<bool>(failed),
      'createdAt': serializer.toJson<DateTime>(createdAt),
    };
  }

  OutboxData copyWith({
    int? id,
    String? clientUuid,
    String? method,
    String? endpoint,
    String? payloadJson,
    int? attempts,
    Value<String?> lastError = const Value.absent(),
    bool? failed,
    DateTime? createdAt,
  }) => OutboxData(
    id: id ?? this.id,
    clientUuid: clientUuid ?? this.clientUuid,
    method: method ?? this.method,
    endpoint: endpoint ?? this.endpoint,
    payloadJson: payloadJson ?? this.payloadJson,
    attempts: attempts ?? this.attempts,
    lastError: lastError.present ? lastError.value : this.lastError,
    failed: failed ?? this.failed,
    createdAt: createdAt ?? this.createdAt,
  );
  OutboxData copyWithCompanion(OutboxCompanion data) {
    return OutboxData(
      id: data.id.present ? data.id.value : this.id,
      clientUuid: data.clientUuid.present
          ? data.clientUuid.value
          : this.clientUuid,
      method: data.method.present ? data.method.value : this.method,
      endpoint: data.endpoint.present ? data.endpoint.value : this.endpoint,
      payloadJson: data.payloadJson.present
          ? data.payloadJson.value
          : this.payloadJson,
      attempts: data.attempts.present ? data.attempts.value : this.attempts,
      lastError: data.lastError.present ? data.lastError.value : this.lastError,
      failed: data.failed.present ? data.failed.value : this.failed,
      createdAt: data.createdAt.present ? data.createdAt.value : this.createdAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('OutboxData(')
          ..write('id: $id, ')
          ..write('clientUuid: $clientUuid, ')
          ..write('method: $method, ')
          ..write('endpoint: $endpoint, ')
          ..write('payloadJson: $payloadJson, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('failed: $failed, ')
          ..write('createdAt: $createdAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    clientUuid,
    method,
    endpoint,
    payloadJson,
    attempts,
    lastError,
    failed,
    createdAt,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is OutboxData &&
          other.id == this.id &&
          other.clientUuid == this.clientUuid &&
          other.method == this.method &&
          other.endpoint == this.endpoint &&
          other.payloadJson == this.payloadJson &&
          other.attempts == this.attempts &&
          other.lastError == this.lastError &&
          other.failed == this.failed &&
          other.createdAt == this.createdAt);
}

class OutboxCompanion extends UpdateCompanion<OutboxData> {
  final Value<int> id;
  final Value<String> clientUuid;
  final Value<String> method;
  final Value<String> endpoint;
  final Value<String> payloadJson;
  final Value<int> attempts;
  final Value<String?> lastError;
  final Value<bool> failed;
  final Value<DateTime> createdAt;
  const OutboxCompanion({
    this.id = const Value.absent(),
    this.clientUuid = const Value.absent(),
    this.method = const Value.absent(),
    this.endpoint = const Value.absent(),
    this.payloadJson = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.failed = const Value.absent(),
    this.createdAt = const Value.absent(),
  });
  OutboxCompanion.insert({
    this.id = const Value.absent(),
    required String clientUuid,
    required String method,
    required String endpoint,
    required String payloadJson,
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.failed = const Value.absent(),
    this.createdAt = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       method = Value(method),
       endpoint = Value(endpoint),
       payloadJson = Value(payloadJson);
  static Insertable<OutboxData> custom({
    Expression<int>? id,
    Expression<String>? clientUuid,
    Expression<String>? method,
    Expression<String>? endpoint,
    Expression<String>? payloadJson,
    Expression<int>? attempts,
    Expression<String>? lastError,
    Expression<bool>? failed,
    Expression<DateTime>? createdAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (method != null) 'method': method,
      if (endpoint != null) 'endpoint': endpoint,
      if (payloadJson != null) 'payload_json': payloadJson,
      if (attempts != null) 'attempts': attempts,
      if (lastError != null) 'last_error': lastError,
      if (failed != null) 'failed': failed,
      if (createdAt != null) 'created_at': createdAt,
    });
  }

  OutboxCompanion copyWith({
    Value<int>? id,
    Value<String>? clientUuid,
    Value<String>? method,
    Value<String>? endpoint,
    Value<String>? payloadJson,
    Value<int>? attempts,
    Value<String?>? lastError,
    Value<bool>? failed,
    Value<DateTime>? createdAt,
  }) {
    return OutboxCompanion(
      id: id ?? this.id,
      clientUuid: clientUuid ?? this.clientUuid,
      method: method ?? this.method,
      endpoint: endpoint ?? this.endpoint,
      payloadJson: payloadJson ?? this.payloadJson,
      attempts: attempts ?? this.attempts,
      lastError: lastError ?? this.lastError,
      failed: failed ?? this.failed,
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
    if (method.present) {
      map['method'] = Variable<String>(method.value);
    }
    if (endpoint.present) {
      map['endpoint'] = Variable<String>(endpoint.value);
    }
    if (payloadJson.present) {
      map['payload_json'] = Variable<String>(payloadJson.value);
    }
    if (attempts.present) {
      map['attempts'] = Variable<int>(attempts.value);
    }
    if (lastError.present) {
      map['last_error'] = Variable<String>(lastError.value);
    }
    if (failed.present) {
      map['failed'] = Variable<bool>(failed.value);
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
          ..write('method: $method, ')
          ..write('endpoint: $endpoint, ')
          ..write('payloadJson: $payloadJson, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('failed: $failed, ')
          ..write('createdAt: $createdAt')
          ..write(')'))
        .toString();
  }
}

class $UploadsTable extends Uploads with TableInfo<$UploadsTable, Upload> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $UploadsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _deliveryUuidMeta = const VerificationMeta(
    'deliveryUuid',
  );
  @override
  late final GeneratedColumn<String> deliveryUuid = GeneratedColumn<String>(
    'delivery_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _sourcePathMeta = const VerificationMeta(
    'sourcePath',
  );
  @override
  late final GeneratedColumn<String> sourcePath = GeneratedColumn<String>(
    'source_path',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _compressedPathMeta = const VerificationMeta(
    'compressedPath',
  );
  @override
  late final GeneratedColumn<String> compressedPath = GeneratedColumn<String>(
    'compressed_path',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _uploadUrlMeta = const VerificationMeta(
    'uploadUrl',
  );
  @override
  late final GeneratedColumn<String> uploadUrl = GeneratedColumn<String>(
    'upload_url',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _offsetMeta = const VerificationMeta('offset');
  @override
  late final GeneratedColumn<int> offset = GeneratedColumn<int>(
    'offset',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _lengthMeta = const VerificationMeta('length');
  @override
  late final GeneratedColumn<int> length = GeneratedColumn<int>(
    'length',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _stateMeta = const VerificationMeta('state');
  @override
  late final GeneratedColumn<String> state = GeneratedColumn<String>(
    'state',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('queued'),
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
  static const VerificationMeta _updatedAtMeta = const VerificationMeta(
    'updatedAt',
  );
  @override
  late final GeneratedColumn<DateTime> updatedAt = GeneratedColumn<DateTime>(
    'updated_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
    defaultValue: currentDateAndTime,
  );
  @override
  List<GeneratedColumn> get $columns => [
    deliveryUuid,
    sourcePath,
    compressedPath,
    uploadUrl,
    offset,
    length,
    state,
    attempts,
    lastError,
    updatedAt,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'uploads';
  @override
  VerificationContext validateIntegrity(
    Insertable<Upload> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('delivery_uuid')) {
      context.handle(
        _deliveryUuidMeta,
        deliveryUuid.isAcceptableOrUnknown(
          data['delivery_uuid']!,
          _deliveryUuidMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_deliveryUuidMeta);
    }
    if (data.containsKey('source_path')) {
      context.handle(
        _sourcePathMeta,
        sourcePath.isAcceptableOrUnknown(data['source_path']!, _sourcePathMeta),
      );
    } else if (isInserting) {
      context.missing(_sourcePathMeta);
    }
    if (data.containsKey('compressed_path')) {
      context.handle(
        _compressedPathMeta,
        compressedPath.isAcceptableOrUnknown(
          data['compressed_path']!,
          _compressedPathMeta,
        ),
      );
    }
    if (data.containsKey('upload_url')) {
      context.handle(
        _uploadUrlMeta,
        uploadUrl.isAcceptableOrUnknown(data['upload_url']!, _uploadUrlMeta),
      );
    }
    if (data.containsKey('offset')) {
      context.handle(
        _offsetMeta,
        offset.isAcceptableOrUnknown(data['offset']!, _offsetMeta),
      );
    }
    if (data.containsKey('length')) {
      context.handle(
        _lengthMeta,
        length.isAcceptableOrUnknown(data['length']!, _lengthMeta),
      );
    }
    if (data.containsKey('state')) {
      context.handle(
        _stateMeta,
        state.isAcceptableOrUnknown(data['state']!, _stateMeta),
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
    if (data.containsKey('updated_at')) {
      context.handle(
        _updatedAtMeta,
        updatedAt.isAcceptableOrUnknown(data['updated_at']!, _updatedAtMeta),
      );
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {deliveryUuid};
  @override
  Upload map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Upload(
      deliveryUuid: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}delivery_uuid'],
      )!,
      sourcePath: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}source_path'],
      )!,
      compressedPath: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}compressed_path'],
      ),
      uploadUrl: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}upload_url'],
      ),
      offset: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}offset'],
      )!,
      length: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}length'],
      )!,
      state: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}state'],
      )!,
      attempts: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}attempts'],
      )!,
      lastError: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}last_error'],
      ),
      updatedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}updated_at'],
      )!,
    );
  }

  @override
  $UploadsTable createAlias(String alias) {
    return $UploadsTable(attachedDatabase, alias);
  }
}

class Upload extends DataClass implements Insertable<Upload> {
  final String deliveryUuid;
  final String sourcePath;
  final String? compressedPath;
  final String? uploadUrl;
  final int offset;
  final int length;
  final String state;
  final int attempts;
  final String? lastError;
  final DateTime updatedAt;
  const Upload({
    required this.deliveryUuid,
    required this.sourcePath,
    this.compressedPath,
    this.uploadUrl,
    required this.offset,
    required this.length,
    required this.state,
    required this.attempts,
    this.lastError,
    required this.updatedAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['delivery_uuid'] = Variable<String>(deliveryUuid);
    map['source_path'] = Variable<String>(sourcePath);
    if (!nullToAbsent || compressedPath != null) {
      map['compressed_path'] = Variable<String>(compressedPath);
    }
    if (!nullToAbsent || uploadUrl != null) {
      map['upload_url'] = Variable<String>(uploadUrl);
    }
    map['offset'] = Variable<int>(offset);
    map['length'] = Variable<int>(length);
    map['state'] = Variable<String>(state);
    map['attempts'] = Variable<int>(attempts);
    if (!nullToAbsent || lastError != null) {
      map['last_error'] = Variable<String>(lastError);
    }
    map['updated_at'] = Variable<DateTime>(updatedAt);
    return map;
  }

  UploadsCompanion toCompanion(bool nullToAbsent) {
    return UploadsCompanion(
      deliveryUuid: Value(deliveryUuid),
      sourcePath: Value(sourcePath),
      compressedPath: compressedPath == null && nullToAbsent
          ? const Value.absent()
          : Value(compressedPath),
      uploadUrl: uploadUrl == null && nullToAbsent
          ? const Value.absent()
          : Value(uploadUrl),
      offset: Value(offset),
      length: Value(length),
      state: Value(state),
      attempts: Value(attempts),
      lastError: lastError == null && nullToAbsent
          ? const Value.absent()
          : Value(lastError),
      updatedAt: Value(updatedAt),
    );
  }

  factory Upload.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Upload(
      deliveryUuid: serializer.fromJson<String>(json['deliveryUuid']),
      sourcePath: serializer.fromJson<String>(json['sourcePath']),
      compressedPath: serializer.fromJson<String?>(json['compressedPath']),
      uploadUrl: serializer.fromJson<String?>(json['uploadUrl']),
      offset: serializer.fromJson<int>(json['offset']),
      length: serializer.fromJson<int>(json['length']),
      state: serializer.fromJson<String>(json['state']),
      attempts: serializer.fromJson<int>(json['attempts']),
      lastError: serializer.fromJson<String?>(json['lastError']),
      updatedAt: serializer.fromJson<DateTime>(json['updatedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'deliveryUuid': serializer.toJson<String>(deliveryUuid),
      'sourcePath': serializer.toJson<String>(sourcePath),
      'compressedPath': serializer.toJson<String?>(compressedPath),
      'uploadUrl': serializer.toJson<String?>(uploadUrl),
      'offset': serializer.toJson<int>(offset),
      'length': serializer.toJson<int>(length),
      'state': serializer.toJson<String>(state),
      'attempts': serializer.toJson<int>(attempts),
      'lastError': serializer.toJson<String?>(lastError),
      'updatedAt': serializer.toJson<DateTime>(updatedAt),
    };
  }

  Upload copyWith({
    String? deliveryUuid,
    String? sourcePath,
    Value<String?> compressedPath = const Value.absent(),
    Value<String?> uploadUrl = const Value.absent(),
    int? offset,
    int? length,
    String? state,
    int? attempts,
    Value<String?> lastError = const Value.absent(),
    DateTime? updatedAt,
  }) => Upload(
    deliveryUuid: deliveryUuid ?? this.deliveryUuid,
    sourcePath: sourcePath ?? this.sourcePath,
    compressedPath: compressedPath.present
        ? compressedPath.value
        : this.compressedPath,
    uploadUrl: uploadUrl.present ? uploadUrl.value : this.uploadUrl,
    offset: offset ?? this.offset,
    length: length ?? this.length,
    state: state ?? this.state,
    attempts: attempts ?? this.attempts,
    lastError: lastError.present ? lastError.value : this.lastError,
    updatedAt: updatedAt ?? this.updatedAt,
  );
  Upload copyWithCompanion(UploadsCompanion data) {
    return Upload(
      deliveryUuid: data.deliveryUuid.present
          ? data.deliveryUuid.value
          : this.deliveryUuid,
      sourcePath: data.sourcePath.present
          ? data.sourcePath.value
          : this.sourcePath,
      compressedPath: data.compressedPath.present
          ? data.compressedPath.value
          : this.compressedPath,
      uploadUrl: data.uploadUrl.present ? data.uploadUrl.value : this.uploadUrl,
      offset: data.offset.present ? data.offset.value : this.offset,
      length: data.length.present ? data.length.value : this.length,
      state: data.state.present ? data.state.value : this.state,
      attempts: data.attempts.present ? data.attempts.value : this.attempts,
      lastError: data.lastError.present ? data.lastError.value : this.lastError,
      updatedAt: data.updatedAt.present ? data.updatedAt.value : this.updatedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Upload(')
          ..write('deliveryUuid: $deliveryUuid, ')
          ..write('sourcePath: $sourcePath, ')
          ..write('compressedPath: $compressedPath, ')
          ..write('uploadUrl: $uploadUrl, ')
          ..write('offset: $offset, ')
          ..write('length: $length, ')
          ..write('state: $state, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('updatedAt: $updatedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    deliveryUuid,
    sourcePath,
    compressedPath,
    uploadUrl,
    offset,
    length,
    state,
    attempts,
    lastError,
    updatedAt,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Upload &&
          other.deliveryUuid == this.deliveryUuid &&
          other.sourcePath == this.sourcePath &&
          other.compressedPath == this.compressedPath &&
          other.uploadUrl == this.uploadUrl &&
          other.offset == this.offset &&
          other.length == this.length &&
          other.state == this.state &&
          other.attempts == this.attempts &&
          other.lastError == this.lastError &&
          other.updatedAt == this.updatedAt);
}

class UploadsCompanion extends UpdateCompanion<Upload> {
  final Value<String> deliveryUuid;
  final Value<String> sourcePath;
  final Value<String?> compressedPath;
  final Value<String?> uploadUrl;
  final Value<int> offset;
  final Value<int> length;
  final Value<String> state;
  final Value<int> attempts;
  final Value<String?> lastError;
  final Value<DateTime> updatedAt;
  final Value<int> rowid;
  const UploadsCompanion({
    this.deliveryUuid = const Value.absent(),
    this.sourcePath = const Value.absent(),
    this.compressedPath = const Value.absent(),
    this.uploadUrl = const Value.absent(),
    this.offset = const Value.absent(),
    this.length = const Value.absent(),
    this.state = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.updatedAt = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  UploadsCompanion.insert({
    required String deliveryUuid,
    required String sourcePath,
    this.compressedPath = const Value.absent(),
    this.uploadUrl = const Value.absent(),
    this.offset = const Value.absent(),
    this.length = const Value.absent(),
    this.state = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.updatedAt = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : deliveryUuid = Value(deliveryUuid),
       sourcePath = Value(sourcePath);
  static Insertable<Upload> custom({
    Expression<String>? deliveryUuid,
    Expression<String>? sourcePath,
    Expression<String>? compressedPath,
    Expression<String>? uploadUrl,
    Expression<int>? offset,
    Expression<int>? length,
    Expression<String>? state,
    Expression<int>? attempts,
    Expression<String>? lastError,
    Expression<DateTime>? updatedAt,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (deliveryUuid != null) 'delivery_uuid': deliveryUuid,
      if (sourcePath != null) 'source_path': sourcePath,
      if (compressedPath != null) 'compressed_path': compressedPath,
      if (uploadUrl != null) 'upload_url': uploadUrl,
      if (offset != null) 'offset': offset,
      if (length != null) 'length': length,
      if (state != null) 'state': state,
      if (attempts != null) 'attempts': attempts,
      if (lastError != null) 'last_error': lastError,
      if (updatedAt != null) 'updated_at': updatedAt,
      if (rowid != null) 'rowid': rowid,
    });
  }

  UploadsCompanion copyWith({
    Value<String>? deliveryUuid,
    Value<String>? sourcePath,
    Value<String?>? compressedPath,
    Value<String?>? uploadUrl,
    Value<int>? offset,
    Value<int>? length,
    Value<String>? state,
    Value<int>? attempts,
    Value<String?>? lastError,
    Value<DateTime>? updatedAt,
    Value<int>? rowid,
  }) {
    return UploadsCompanion(
      deliveryUuid: deliveryUuid ?? this.deliveryUuid,
      sourcePath: sourcePath ?? this.sourcePath,
      compressedPath: compressedPath ?? this.compressedPath,
      uploadUrl: uploadUrl ?? this.uploadUrl,
      offset: offset ?? this.offset,
      length: length ?? this.length,
      state: state ?? this.state,
      attempts: attempts ?? this.attempts,
      lastError: lastError ?? this.lastError,
      updatedAt: updatedAt ?? this.updatedAt,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (deliveryUuid.present) {
      map['delivery_uuid'] = Variable<String>(deliveryUuid.value);
    }
    if (sourcePath.present) {
      map['source_path'] = Variable<String>(sourcePath.value);
    }
    if (compressedPath.present) {
      map['compressed_path'] = Variable<String>(compressedPath.value);
    }
    if (uploadUrl.present) {
      map['upload_url'] = Variable<String>(uploadUrl.value);
    }
    if (offset.present) {
      map['offset'] = Variable<int>(offset.value);
    }
    if (length.present) {
      map['length'] = Variable<int>(length.value);
    }
    if (state.present) {
      map['state'] = Variable<String>(state.value);
    }
    if (attempts.present) {
      map['attempts'] = Variable<int>(attempts.value);
    }
    if (lastError.present) {
      map['last_error'] = Variable<String>(lastError.value);
    }
    if (updatedAt.present) {
      map['updated_at'] = Variable<DateTime>(updatedAt.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('UploadsCompanion(')
          ..write('deliveryUuid: $deliveryUuid, ')
          ..write('sourcePath: $sourcePath, ')
          ..write('compressedPath: $compressedPath, ')
          ..write('uploadUrl: $uploadUrl, ')
          ..write('offset: $offset, ')
          ..write('length: $length, ')
          ..write('state: $state, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('updatedAt: $updatedAt, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $DuePaymentsTable duePayments = $DuePaymentsTable(this);
  late final $OrphansTable orphans = $OrphansTable(this);
  late final $SessionsTable sessions = $SessionsTable(this);
  late final $LocalDeliveriesTable localDeliveries = $LocalDeliveriesTable(
    this,
  );
  late final $OutboxTable outbox = $OutboxTable(this);
  late final $UploadsTable uploads = $UploadsTable(this);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables =>
      allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [
    duePayments,
    orphans,
    sessions,
    localDeliveries,
    outbox,
    uploads,
  ];
}

typedef $$DuePaymentsTableCreateCompanionBuilder =
    DuePaymentsCompanion Function({
      Value<int> paymentId,
      required int sponsorshipId,
      required String periodMonth,
      required String periodLabel,
      required int amountIlsMinor,
      required String amountIls,
      Value<bool> isShared,
      required int orphanId,
      required String orphanName,
      required String orphanCode,
      required String privacyLevel,
      required String guardianName,
      required String guardianPhone,
      required String region,
      Value<String?> address,
    });
typedef $$DuePaymentsTableUpdateCompanionBuilder =
    DuePaymentsCompanion Function({
      Value<int> paymentId,
      Value<int> sponsorshipId,
      Value<String> periodMonth,
      Value<String> periodLabel,
      Value<int> amountIlsMinor,
      Value<String> amountIls,
      Value<bool> isShared,
      Value<int> orphanId,
      Value<String> orphanName,
      Value<String> orphanCode,
      Value<String> privacyLevel,
      Value<String> guardianName,
      Value<String> guardianPhone,
      Value<String> region,
      Value<String?> address,
    });

class $$DuePaymentsTableFilterComposer
    extends Composer<_$AppDatabase, $DuePaymentsTable> {
  $$DuePaymentsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get paymentId => $composableBuilder(
    column: $table.paymentId,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get sponsorshipId => $composableBuilder(
    column: $table.sponsorshipId,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get periodMonth => $composableBuilder(
    column: $table.periodMonth,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get periodLabel => $composableBuilder(
    column: $table.periodLabel,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get amountIlsMinor => $composableBuilder(
    column: $table.amountIlsMinor,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get amountIls => $composableBuilder(
    column: $table.amountIls,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<bool> get isShared => $composableBuilder(
    column: $table.isShared,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get orphanId => $composableBuilder(
    column: $table.orphanId,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get orphanName => $composableBuilder(
    column: $table.orphanName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get orphanCode => $composableBuilder(
    column: $table.orphanCode,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get privacyLevel => $composableBuilder(
    column: $table.privacyLevel,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get guardianName => $composableBuilder(
    column: $table.guardianName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get guardianPhone => $composableBuilder(
    column: $table.guardianPhone,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get region => $composableBuilder(
    column: $table.region,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get address => $composableBuilder(
    column: $table.address,
    builder: (column) => ColumnFilters(column),
  );
}

class $$DuePaymentsTableOrderingComposer
    extends Composer<_$AppDatabase, $DuePaymentsTable> {
  $$DuePaymentsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get paymentId => $composableBuilder(
    column: $table.paymentId,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get sponsorshipId => $composableBuilder(
    column: $table.sponsorshipId,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get periodMonth => $composableBuilder(
    column: $table.periodMonth,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get periodLabel => $composableBuilder(
    column: $table.periodLabel,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get amountIlsMinor => $composableBuilder(
    column: $table.amountIlsMinor,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get amountIls => $composableBuilder(
    column: $table.amountIls,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<bool> get isShared => $composableBuilder(
    column: $table.isShared,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get orphanId => $composableBuilder(
    column: $table.orphanId,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get orphanName => $composableBuilder(
    column: $table.orphanName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get orphanCode => $composableBuilder(
    column: $table.orphanCode,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get privacyLevel => $composableBuilder(
    column: $table.privacyLevel,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get guardianName => $composableBuilder(
    column: $table.guardianName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get guardianPhone => $composableBuilder(
    column: $table.guardianPhone,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get region => $composableBuilder(
    column: $table.region,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get address => $composableBuilder(
    column: $table.address,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$DuePaymentsTableAnnotationComposer
    extends Composer<_$AppDatabase, $DuePaymentsTable> {
  $$DuePaymentsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get paymentId =>
      $composableBuilder(column: $table.paymentId, builder: (column) => column);

  GeneratedColumn<int> get sponsorshipId => $composableBuilder(
    column: $table.sponsorshipId,
    builder: (column) => column,
  );

  GeneratedColumn<String> get periodMonth => $composableBuilder(
    column: $table.periodMonth,
    builder: (column) => column,
  );

  GeneratedColumn<String> get periodLabel => $composableBuilder(
    column: $table.periodLabel,
    builder: (column) => column,
  );

  GeneratedColumn<int> get amountIlsMinor => $composableBuilder(
    column: $table.amountIlsMinor,
    builder: (column) => column,
  );

  GeneratedColumn<String> get amountIls =>
      $composableBuilder(column: $table.amountIls, builder: (column) => column);

  GeneratedColumn<bool> get isShared =>
      $composableBuilder(column: $table.isShared, builder: (column) => column);

  GeneratedColumn<int> get orphanId =>
      $composableBuilder(column: $table.orphanId, builder: (column) => column);

  GeneratedColumn<String> get orphanName => $composableBuilder(
    column: $table.orphanName,
    builder: (column) => column,
  );

  GeneratedColumn<String> get orphanCode => $composableBuilder(
    column: $table.orphanCode,
    builder: (column) => column,
  );

  GeneratedColumn<String> get privacyLevel => $composableBuilder(
    column: $table.privacyLevel,
    builder: (column) => column,
  );

  GeneratedColumn<String> get guardianName => $composableBuilder(
    column: $table.guardianName,
    builder: (column) => column,
  );

  GeneratedColumn<String> get guardianPhone => $composableBuilder(
    column: $table.guardianPhone,
    builder: (column) => column,
  );

  GeneratedColumn<String> get region =>
      $composableBuilder(column: $table.region, builder: (column) => column);

  GeneratedColumn<String> get address =>
      $composableBuilder(column: $table.address, builder: (column) => column);
}

class $$DuePaymentsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $DuePaymentsTable,
          DuePayment,
          $$DuePaymentsTableFilterComposer,
          $$DuePaymentsTableOrderingComposer,
          $$DuePaymentsTableAnnotationComposer,
          $$DuePaymentsTableCreateCompanionBuilder,
          $$DuePaymentsTableUpdateCompanionBuilder,
          (
            DuePayment,
            BaseReferences<_$AppDatabase, $DuePaymentsTable, DuePayment>,
          ),
          DuePayment,
          PrefetchHooks Function()
        > {
  $$DuePaymentsTableTableManager(_$AppDatabase db, $DuePaymentsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$DuePaymentsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$DuePaymentsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$DuePaymentsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> paymentId = const Value.absent(),
                Value<int> sponsorshipId = const Value.absent(),
                Value<String> periodMonth = const Value.absent(),
                Value<String> periodLabel = const Value.absent(),
                Value<int> amountIlsMinor = const Value.absent(),
                Value<String> amountIls = const Value.absent(),
                Value<bool> isShared = const Value.absent(),
                Value<int> orphanId = const Value.absent(),
                Value<String> orphanName = const Value.absent(),
                Value<String> orphanCode = const Value.absent(),
                Value<String> privacyLevel = const Value.absent(),
                Value<String> guardianName = const Value.absent(),
                Value<String> guardianPhone = const Value.absent(),
                Value<String> region = const Value.absent(),
                Value<String?> address = const Value.absent(),
              }) => DuePaymentsCompanion(
                paymentId: paymentId,
                sponsorshipId: sponsorshipId,
                periodMonth: periodMonth,
                periodLabel: periodLabel,
                amountIlsMinor: amountIlsMinor,
                amountIls: amountIls,
                isShared: isShared,
                orphanId: orphanId,
                orphanName: orphanName,
                orphanCode: orphanCode,
                privacyLevel: privacyLevel,
                guardianName: guardianName,
                guardianPhone: guardianPhone,
                region: region,
                address: address,
              ),
          createCompanionCallback:
              ({
                Value<int> paymentId = const Value.absent(),
                required int sponsorshipId,
                required String periodMonth,
                required String periodLabel,
                required int amountIlsMinor,
                required String amountIls,
                Value<bool> isShared = const Value.absent(),
                required int orphanId,
                required String orphanName,
                required String orphanCode,
                required String privacyLevel,
                required String guardianName,
                required String guardianPhone,
                required String region,
                Value<String?> address = const Value.absent(),
              }) => DuePaymentsCompanion.insert(
                paymentId: paymentId,
                sponsorshipId: sponsorshipId,
                periodMonth: periodMonth,
                periodLabel: periodLabel,
                amountIlsMinor: amountIlsMinor,
                amountIls: amountIls,
                isShared: isShared,
                orphanId: orphanId,
                orphanName: orphanName,
                orphanCode: orphanCode,
                privacyLevel: privacyLevel,
                guardianName: guardianName,
                guardianPhone: guardianPhone,
                region: region,
                address: address,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$DuePaymentsTable, DuePayment>(table),
                  BaseReferences<_$AppDatabase, $DuePaymentsTable, DuePayment>(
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

typedef $$DuePaymentsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $DuePaymentsTable,
      DuePayment,
      $$DuePaymentsTableFilterComposer,
      $$DuePaymentsTableOrderingComposer,
      $$DuePaymentsTableAnnotationComposer,
      $$DuePaymentsTableCreateCompanionBuilder,
      $$DuePaymentsTableUpdateCompanionBuilder,
      (
        DuePayment,
        BaseReferences<_$AppDatabase, $DuePaymentsTable, DuePayment>,
      ),
      DuePayment,
      PrefetchHooks Function()
    >;
typedef $$OrphansTableCreateCompanionBuilder = OrphansCompanion Function({
  Value<int> id,
  required String code,
  required String fullName,
  required int age,
  Value<String?> educationStage,
  Value<String?> healthSummary,
  required String privacyLevel,
  Value<String?> guardianName,
  Value<String?> guardianPhone,
  Value<String?> region,
});
typedef $$OrphansTableUpdateCompanionBuilder = OrphansCompanion Function({
  Value<int> id,
  Value<String> code,
  Value<String> fullName,
  Value<int> age,
  Value<String?> educationStage,
  Value<String?> healthSummary,
  Value<String> privacyLevel,
  Value<String?> guardianName,
  Value<String?> guardianPhone,
  Value<String?> region,
});

class $$OrphansTableFilterComposer
    extends Composer<_$AppDatabase, $OrphansTable> {
  $$OrphansTableFilterComposer({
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

  ColumnFilters<String> get code => $composableBuilder(
    column: $table.code,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get fullName => $composableBuilder(
    column: $table.fullName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get age => $composableBuilder(
    column: $table.age,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get educationStage => $composableBuilder(
    column: $table.educationStage,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get healthSummary => $composableBuilder(
    column: $table.healthSummary,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get privacyLevel => $composableBuilder(
    column: $table.privacyLevel,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get guardianName => $composableBuilder(
    column: $table.guardianName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get guardianPhone => $composableBuilder(
    column: $table.guardianPhone,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get region => $composableBuilder(
    column: $table.region,
    builder: (column) => ColumnFilters(column),
  );
}

class $$OrphansTableOrderingComposer
    extends Composer<_$AppDatabase, $OrphansTable> {
  $$OrphansTableOrderingComposer({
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

  ColumnOrderings<String> get code => $composableBuilder(
    column: $table.code,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get fullName => $composableBuilder(
    column: $table.fullName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get age => $composableBuilder(
    column: $table.age,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get educationStage => $composableBuilder(
    column: $table.educationStage,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get healthSummary => $composableBuilder(
    column: $table.healthSummary,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get privacyLevel => $composableBuilder(
    column: $table.privacyLevel,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get guardianName => $composableBuilder(
    column: $table.guardianName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get guardianPhone => $composableBuilder(
    column: $table.guardianPhone,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get region => $composableBuilder(
    column: $table.region,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$OrphansTableAnnotationComposer
    extends Composer<_$AppDatabase, $OrphansTable> {
  $$OrphansTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get code =>
      $composableBuilder(column: $table.code, builder: (column) => column);

  GeneratedColumn<String> get fullName =>
      $composableBuilder(column: $table.fullName, builder: (column) => column);

  GeneratedColumn<int> get age =>
      $composableBuilder(column: $table.age, builder: (column) => column);

  GeneratedColumn<String> get educationStage => $composableBuilder(
    column: $table.educationStage,
    builder: (column) => column,
  );

  GeneratedColumn<String> get healthSummary => $composableBuilder(
    column: $table.healthSummary,
    builder: (column) => column,
  );

  GeneratedColumn<String> get privacyLevel => $composableBuilder(
    column: $table.privacyLevel,
    builder: (column) => column,
  );

  GeneratedColumn<String> get guardianName => $composableBuilder(
    column: $table.guardianName,
    builder: (column) => column,
  );

  GeneratedColumn<String> get guardianPhone => $composableBuilder(
    column: $table.guardianPhone,
    builder: (column) => column,
  );

  GeneratedColumn<String> get region =>
      $composableBuilder(column: $table.region, builder: (column) => column);
}

class $$OrphansTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $OrphansTable,
          Orphan,
          $$OrphansTableFilterComposer,
          $$OrphansTableOrderingComposer,
          $$OrphansTableAnnotationComposer,
          $$OrphansTableCreateCompanionBuilder,
          $$OrphansTableUpdateCompanionBuilder,
          (Orphan, BaseReferences<_$AppDatabase, $OrphansTable, Orphan>),
          Orphan,
          PrefetchHooks Function()
        > {
  $$OrphansTableTableManager(_$AppDatabase db, $OrphansTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$OrphansTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$OrphansTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$OrphansTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> code = const Value.absent(),
                Value<String> fullName = const Value.absent(),
                Value<int> age = const Value.absent(),
                Value<String?> educationStage = const Value.absent(),
                Value<String?> healthSummary = const Value.absent(),
                Value<String> privacyLevel = const Value.absent(),
                Value<String?> guardianName = const Value.absent(),
                Value<String?> guardianPhone = const Value.absent(),
                Value<String?> region = const Value.absent(),
              }) => OrphansCompanion(
                id: id,
                code: code,
                fullName: fullName,
                age: age,
                educationStage: educationStage,
                healthSummary: healthSummary,
                privacyLevel: privacyLevel,
                guardianName: guardianName,
                guardianPhone: guardianPhone,
                region: region,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String code,
                required String fullName,
                required int age,
                Value<String?> educationStage = const Value.absent(),
                Value<String?> healthSummary = const Value.absent(),
                required String privacyLevel,
                Value<String?> guardianName = const Value.absent(),
                Value<String?> guardianPhone = const Value.absent(),
                Value<String?> region = const Value.absent(),
              }) => OrphansCompanion.insert(
                id: id,
                code: code,
                fullName: fullName,
                age: age,
                educationStage: educationStage,
                healthSummary: healthSummary,
                privacyLevel: privacyLevel,
                guardianName: guardianName,
                guardianPhone: guardianPhone,
                region: region,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$OrphansTable, Orphan>(table),
                  BaseReferences<_$AppDatabase, $OrphansTable, Orphan>(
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

typedef $$OrphansTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $OrphansTable,
      Orphan,
      $$OrphansTableFilterComposer,
      $$OrphansTableOrderingComposer,
      $$OrphansTableAnnotationComposer,
      $$OrphansTableCreateCompanionBuilder,
      $$OrphansTableUpdateCompanionBuilder,
      (Orphan, BaseReferences<_$AppDatabase, $OrphansTable, Orphan>),
      Orphan,
      PrefetchHooks Function()
    >;
typedef $$SessionsTableCreateCompanionBuilder = SessionsCompanion Function({
  required String clientUuid,
  required String date,
  required String region,
  Value<String> status,
  Value<int> rowid,
});
typedef $$SessionsTableUpdateCompanionBuilder = SessionsCompanion Function({
  Value<String> clientUuid,
  Value<String> date,
  Value<String> region,
  Value<String> status,
  Value<int> rowid,
});

class $$SessionsTableFilterComposer
    extends Composer<_$AppDatabase, $SessionsTable> {
  $$SessionsTableFilterComposer({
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

  ColumnFilters<String> get date => $composableBuilder(
    column: $table.date,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get region => $composableBuilder(
    column: $table.region,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnFilters(column),
  );
}

class $$SessionsTableOrderingComposer
    extends Composer<_$AppDatabase, $SessionsTable> {
  $$SessionsTableOrderingComposer({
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

  ColumnOrderings<String> get date => $composableBuilder(
    column: $table.date,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get region => $composableBuilder(
    column: $table.region,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$SessionsTableAnnotationComposer
    extends Composer<_$AppDatabase, $SessionsTable> {
  $$SessionsTableAnnotationComposer({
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

  GeneratedColumn<String> get date =>
      $composableBuilder(column: $table.date, builder: (column) => column);

  GeneratedColumn<String> get region =>
      $composableBuilder(column: $table.region, builder: (column) => column);

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);
}

class $$SessionsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $SessionsTable,
          Session,
          $$SessionsTableFilterComposer,
          $$SessionsTableOrderingComposer,
          $$SessionsTableAnnotationComposer,
          $$SessionsTableCreateCompanionBuilder,
          $$SessionsTableUpdateCompanionBuilder,
          (Session, BaseReferences<_$AppDatabase, $SessionsTable, Session>),
          Session,
          PrefetchHooks Function()
        > {
  $$SessionsTableTableManager(_$AppDatabase db, $SessionsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$SessionsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$SessionsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$SessionsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<String> date = const Value.absent(),
                Value<String> region = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => SessionsCompanion(
                clientUuid: clientUuid,
                date: date,
                region: region,
                status: status,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                required String date,
                required String region,
                Value<String> status = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => SessionsCompanion.insert(
                clientUuid: clientUuid,
                date: date,
                region: region,
                status: status,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$SessionsTable, Session>(table),
                  BaseReferences<_$AppDatabase, $SessionsTable, Session>(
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

typedef $$SessionsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $SessionsTable,
      Session,
      $$SessionsTableFilterComposer,
      $$SessionsTableOrderingComposer,
      $$SessionsTableAnnotationComposer,
      $$SessionsTableCreateCompanionBuilder,
      $$SessionsTableUpdateCompanionBuilder,
      (Session, BaseReferences<_$AppDatabase, $SessionsTable, Session>),
      Session,
      PrefetchHooks Function()
    >;
typedef $$LocalDeliveriesTableCreateCompanionBuilder =
    LocalDeliveriesCompanion Function({
      required String clientUuid,
      required String sessionUuid,
      required int paymentId,
      required String orphanName,
      required String periodMonth,
      required DateTime deliveredAt,
      required String signaturePath,
      Value<String?> videoPath,
      Value<String> status,
      Value<String?> rejectionReason,
      Value<int> rowid,
    });
typedef $$LocalDeliveriesTableUpdateCompanionBuilder =
    LocalDeliveriesCompanion Function({
      Value<String> clientUuid,
      Value<String> sessionUuid,
      Value<int> paymentId,
      Value<String> orphanName,
      Value<String> periodMonth,
      Value<DateTime> deliveredAt,
      Value<String> signaturePath,
      Value<String?> videoPath,
      Value<String> status,
      Value<String?> rejectionReason,
      Value<int> rowid,
    });

class $$LocalDeliveriesTableFilterComposer
    extends Composer<_$AppDatabase, $LocalDeliveriesTable> {
  $$LocalDeliveriesTableFilterComposer({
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

  ColumnFilters<String> get sessionUuid => $composableBuilder(
    column: $table.sessionUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get paymentId => $composableBuilder(
    column: $table.paymentId,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get orphanName => $composableBuilder(
    column: $table.orphanName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get periodMonth => $composableBuilder(
    column: $table.periodMonth,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get deliveredAt => $composableBuilder(
    column: $table.deliveredAt,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get signaturePath => $composableBuilder(
    column: $table.signaturePath,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get videoPath => $composableBuilder(
    column: $table.videoPath,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get rejectionReason => $composableBuilder(
    column: $table.rejectionReason,
    builder: (column) => ColumnFilters(column),
  );
}

class $$LocalDeliveriesTableOrderingComposer
    extends Composer<_$AppDatabase, $LocalDeliveriesTable> {
  $$LocalDeliveriesTableOrderingComposer({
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

  ColumnOrderings<String> get sessionUuid => $composableBuilder(
    column: $table.sessionUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get paymentId => $composableBuilder(
    column: $table.paymentId,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get orphanName => $composableBuilder(
    column: $table.orphanName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get periodMonth => $composableBuilder(
    column: $table.periodMonth,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get deliveredAt => $composableBuilder(
    column: $table.deliveredAt,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get signaturePath => $composableBuilder(
    column: $table.signaturePath,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get videoPath => $composableBuilder(
    column: $table.videoPath,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get rejectionReason => $composableBuilder(
    column: $table.rejectionReason,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$LocalDeliveriesTableAnnotationComposer
    extends Composer<_$AppDatabase, $LocalDeliveriesTable> {
  $$LocalDeliveriesTableAnnotationComposer({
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

  GeneratedColumn<String> get sessionUuid => $composableBuilder(
    column: $table.sessionUuid,
    builder: (column) => column,
  );

  GeneratedColumn<int> get paymentId =>
      $composableBuilder(column: $table.paymentId, builder: (column) => column);

  GeneratedColumn<String> get orphanName => $composableBuilder(
    column: $table.orphanName,
    builder: (column) => column,
  );

  GeneratedColumn<String> get periodMonth => $composableBuilder(
    column: $table.periodMonth,
    builder: (column) => column,
  );

  GeneratedColumn<DateTime> get deliveredAt => $composableBuilder(
    column: $table.deliveredAt,
    builder: (column) => column,
  );

  GeneratedColumn<String> get signaturePath => $composableBuilder(
    column: $table.signaturePath,
    builder: (column) => column,
  );

  GeneratedColumn<String> get videoPath =>
      $composableBuilder(column: $table.videoPath, builder: (column) => column);

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<String> get rejectionReason => $composableBuilder(
    column: $table.rejectionReason,
    builder: (column) => column,
  );
}

class $$LocalDeliveriesTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $LocalDeliveriesTable,
          LocalDelivery,
          $$LocalDeliveriesTableFilterComposer,
          $$LocalDeliveriesTableOrderingComposer,
          $$LocalDeliveriesTableAnnotationComposer,
          $$LocalDeliveriesTableCreateCompanionBuilder,
          $$LocalDeliveriesTableUpdateCompanionBuilder,
          (
            LocalDelivery,
            BaseReferences<_$AppDatabase, $LocalDeliveriesTable, LocalDelivery>,
          ),
          LocalDelivery,
          PrefetchHooks Function()
        > {
  $$LocalDeliveriesTableTableManager(
    _$AppDatabase db,
    $LocalDeliveriesTable table,
  ) : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$LocalDeliveriesTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$LocalDeliveriesTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$LocalDeliveriesTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<String> sessionUuid = const Value.absent(),
                Value<int> paymentId = const Value.absent(),
                Value<String> orphanName = const Value.absent(),
                Value<String> periodMonth = const Value.absent(),
                Value<DateTime> deliveredAt = const Value.absent(),
                Value<String> signaturePath = const Value.absent(),
                Value<String?> videoPath = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<String?> rejectionReason = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => LocalDeliveriesCompanion(
                clientUuid: clientUuid,
                sessionUuid: sessionUuid,
                paymentId: paymentId,
                orphanName: orphanName,
                periodMonth: periodMonth,
                deliveredAt: deliveredAt,
                signaturePath: signaturePath,
                videoPath: videoPath,
                status: status,
                rejectionReason: rejectionReason,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                required String sessionUuid,
                required int paymentId,
                required String orphanName,
                required String periodMonth,
                required DateTime deliveredAt,
                required String signaturePath,
                Value<String?> videoPath = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<String?> rejectionReason = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => LocalDeliveriesCompanion.insert(
                clientUuid: clientUuid,
                sessionUuid: sessionUuid,
                paymentId: paymentId,
                orphanName: orphanName,
                periodMonth: periodMonth,
                deliveredAt: deliveredAt,
                signaturePath: signaturePath,
                videoPath: videoPath,
                status: status,
                rejectionReason: rejectionReason,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$LocalDeliveriesTable, LocalDelivery>(table),
                  BaseReferences<
                    _$AppDatabase,
                    $LocalDeliveriesTable,
                    LocalDelivery
                  >(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$LocalDeliveriesTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $LocalDeliveriesTable,
      LocalDelivery,
      $$LocalDeliveriesTableFilterComposer,
      $$LocalDeliveriesTableOrderingComposer,
      $$LocalDeliveriesTableAnnotationComposer,
      $$LocalDeliveriesTableCreateCompanionBuilder,
      $$LocalDeliveriesTableUpdateCompanionBuilder,
      (
        LocalDelivery,
        BaseReferences<_$AppDatabase, $LocalDeliveriesTable, LocalDelivery>,
      ),
      LocalDelivery,
      PrefetchHooks Function()
    >;
typedef $$OutboxTableCreateCompanionBuilder = OutboxCompanion Function({
  Value<int> id,
  required String clientUuid,
  required String method,
  required String endpoint,
  required String payloadJson,
  Value<int> attempts,
  Value<String?> lastError,
  Value<bool> failed,
  Value<DateTime> createdAt,
});
typedef $$OutboxTableUpdateCompanionBuilder = OutboxCompanion Function({
  Value<int> id,
  Value<String> clientUuid,
  Value<String> method,
  Value<String> endpoint,
  Value<String> payloadJson,
  Value<int> attempts,
  Value<String?> lastError,
  Value<bool> failed,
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

  ColumnFilters<String> get method => $composableBuilder(
    column: $table.method,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get endpoint => $composableBuilder(
    column: $table.endpoint,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get payloadJson => $composableBuilder(
    column: $table.payloadJson,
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

  ColumnFilters<bool> get failed => $composableBuilder(
    column: $table.failed,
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

  ColumnOrderings<String> get method => $composableBuilder(
    column: $table.method,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get endpoint => $composableBuilder(
    column: $table.endpoint,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get payloadJson => $composableBuilder(
    column: $table.payloadJson,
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

  ColumnOrderings<bool> get failed => $composableBuilder(
    column: $table.failed,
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

  GeneratedColumn<String> get method =>
      $composableBuilder(column: $table.method, builder: (column) => column);

  GeneratedColumn<String> get endpoint =>
      $composableBuilder(column: $table.endpoint, builder: (column) => column);

  GeneratedColumn<String> get payloadJson => $composableBuilder(
    column: $table.payloadJson,
    builder: (column) => column,
  );

  GeneratedColumn<int> get attempts =>
      $composableBuilder(column: $table.attempts, builder: (column) => column);

  GeneratedColumn<String> get lastError =>
      $composableBuilder(column: $table.lastError, builder: (column) => column);

  GeneratedColumn<bool> get failed =>
      $composableBuilder(column: $table.failed, builder: (column) => column);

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
                Value<String> method = const Value.absent(),
                Value<String> endpoint = const Value.absent(),
                Value<String> payloadJson = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<bool> failed = const Value.absent(),
                Value<DateTime> createdAt = const Value.absent(),
              }) => OutboxCompanion(
                id: id,
                clientUuid: clientUuid,
                method: method,
                endpoint: endpoint,
                payloadJson: payloadJson,
                attempts: attempts,
                lastError: lastError,
                failed: failed,
                createdAt: createdAt,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String clientUuid,
                required String method,
                required String endpoint,
                required String payloadJson,
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<bool> failed = const Value.absent(),
                Value<DateTime> createdAt = const Value.absent(),
              }) => OutboxCompanion.insert(
                id: id,
                clientUuid: clientUuid,
                method: method,
                endpoint: endpoint,
                payloadJson: payloadJson,
                attempts: attempts,
                lastError: lastError,
                failed: failed,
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
typedef $$UploadsTableCreateCompanionBuilder = UploadsCompanion Function({
  required String deliveryUuid,
  required String sourcePath,
  Value<String?> compressedPath,
  Value<String?> uploadUrl,
  Value<int> offset,
  Value<int> length,
  Value<String> state,
  Value<int> attempts,
  Value<String?> lastError,
  Value<DateTime> updatedAt,
  Value<int> rowid,
});
typedef $$UploadsTableUpdateCompanionBuilder = UploadsCompanion Function({
  Value<String> deliveryUuid,
  Value<String> sourcePath,
  Value<String?> compressedPath,
  Value<String?> uploadUrl,
  Value<int> offset,
  Value<int> length,
  Value<String> state,
  Value<int> attempts,
  Value<String?> lastError,
  Value<DateTime> updatedAt,
  Value<int> rowid,
});

class $$UploadsTableFilterComposer
    extends Composer<_$AppDatabase, $UploadsTable> {
  $$UploadsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get deliveryUuid => $composableBuilder(
    column: $table.deliveryUuid,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get sourcePath => $composableBuilder(
    column: $table.sourcePath,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get compressedPath => $composableBuilder(
    column: $table.compressedPath,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get uploadUrl => $composableBuilder(
    column: $table.uploadUrl,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get offset => $composableBuilder(
    column: $table.offset,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<int> get length => $composableBuilder(
    column: $table.length,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get state => $composableBuilder(
    column: $table.state,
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

  ColumnFilters<DateTime> get updatedAt => $composableBuilder(
    column: $table.updatedAt,
    builder: (column) => ColumnFilters(column),
  );
}

class $$UploadsTableOrderingComposer
    extends Composer<_$AppDatabase, $UploadsTable> {
  $$UploadsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get deliveryUuid => $composableBuilder(
    column: $table.deliveryUuid,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get sourcePath => $composableBuilder(
    column: $table.sourcePath,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get compressedPath => $composableBuilder(
    column: $table.compressedPath,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get uploadUrl => $composableBuilder(
    column: $table.uploadUrl,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get offset => $composableBuilder(
    column: $table.offset,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<int> get length => $composableBuilder(
    column: $table.length,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get state => $composableBuilder(
    column: $table.state,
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

  ColumnOrderings<DateTime> get updatedAt => $composableBuilder(
    column: $table.updatedAt,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$UploadsTableAnnotationComposer
    extends Composer<_$AppDatabase, $UploadsTable> {
  $$UploadsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get deliveryUuid => $composableBuilder(
    column: $table.deliveryUuid,
    builder: (column) => column,
  );

  GeneratedColumn<String> get sourcePath => $composableBuilder(
    column: $table.sourcePath,
    builder: (column) => column,
  );

  GeneratedColumn<String> get compressedPath => $composableBuilder(
    column: $table.compressedPath,
    builder: (column) => column,
  );

  GeneratedColumn<String> get uploadUrl =>
      $composableBuilder(column: $table.uploadUrl, builder: (column) => column);

  GeneratedColumn<int> get offset =>
      $composableBuilder(column: $table.offset, builder: (column) => column);

  GeneratedColumn<int> get length =>
      $composableBuilder(column: $table.length, builder: (column) => column);

  GeneratedColumn<String> get state =>
      $composableBuilder(column: $table.state, builder: (column) => column);

  GeneratedColumn<int> get attempts =>
      $composableBuilder(column: $table.attempts, builder: (column) => column);

  GeneratedColumn<String> get lastError =>
      $composableBuilder(column: $table.lastError, builder: (column) => column);

  GeneratedColumn<DateTime> get updatedAt =>
      $composableBuilder(column: $table.updatedAt, builder: (column) => column);
}

class $$UploadsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $UploadsTable,
          Upload,
          $$UploadsTableFilterComposer,
          $$UploadsTableOrderingComposer,
          $$UploadsTableAnnotationComposer,
          $$UploadsTableCreateCompanionBuilder,
          $$UploadsTableUpdateCompanionBuilder,
          (Upload, BaseReferences<_$AppDatabase, $UploadsTable, Upload>),
          Upload,
          PrefetchHooks Function()
        > {
  $$UploadsTableTableManager(_$AppDatabase db, $UploadsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$UploadsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$UploadsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$UploadsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> deliveryUuid = const Value.absent(),
                Value<String> sourcePath = const Value.absent(),
                Value<String?> compressedPath = const Value.absent(),
                Value<String?> uploadUrl = const Value.absent(),
                Value<int> offset = const Value.absent(),
                Value<int> length = const Value.absent(),
                Value<String> state = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<DateTime> updatedAt = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => UploadsCompanion(
                deliveryUuid: deliveryUuid,
                sourcePath: sourcePath,
                compressedPath: compressedPath,
                uploadUrl: uploadUrl,
                offset: offset,
                length: length,
                state: state,
                attempts: attempts,
                lastError: lastError,
                updatedAt: updatedAt,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String deliveryUuid,
                required String sourcePath,
                Value<String?> compressedPath = const Value.absent(),
                Value<String?> uploadUrl = const Value.absent(),
                Value<int> offset = const Value.absent(),
                Value<int> length = const Value.absent(),
                Value<String> state = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<DateTime> updatedAt = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => UploadsCompanion.insert(
                deliveryUuid: deliveryUuid,
                sourcePath: sourcePath,
                compressedPath: compressedPath,
                uploadUrl: uploadUrl,
                offset: offset,
                length: length,
                state: state,
                attempts: attempts,
                lastError: lastError,
                updatedAt: updatedAt,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$UploadsTable, Upload>(table),
                  BaseReferences<_$AppDatabase, $UploadsTable, Upload>(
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

typedef $$UploadsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $UploadsTable,
      Upload,
      $$UploadsTableFilterComposer,
      $$UploadsTableOrderingComposer,
      $$UploadsTableAnnotationComposer,
      $$UploadsTableCreateCompanionBuilder,
      $$UploadsTableUpdateCompanionBuilder,
      (Upload, BaseReferences<_$AppDatabase, $UploadsTable, Upload>),
      Upload,
      PrefetchHooks Function()
    >;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$DuePaymentsTableTableManager get duePayments =>
      $$DuePaymentsTableTableManager(_db, _db.duePayments);
  $$OrphansTableTableManager get orphans =>
      $$OrphansTableTableManager(_db, _db.orphans);
  $$SessionsTableTableManager get sessions =>
      $$SessionsTableTableManager(_db, _db.sessions);
  $$LocalDeliveriesTableTableManager get localDeliveries =>
      $$LocalDeliveriesTableTableManager(_db, _db.localDeliveries);
  $$OutboxTableTableManager get outbox =>
      $$OutboxTableTableManager(_db, _db.outbox);
  $$UploadsTableTableManager get uploads =>
      $$UploadsTableTableManager(_db, _db.uploads);
}
