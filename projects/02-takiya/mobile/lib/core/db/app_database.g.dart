// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $HouseholdsTable extends Households with TableInfo<$HouseholdsTable, Household> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $HouseholdsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>('id', aliasedName, false, type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _cardNumberMeta = const VerificationMeta('cardNumber');
  @override
  late final GeneratedColumn<String> cardNumber = GeneratedColumn<String>(
    'card_number',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _headNameMeta = const VerificationMeta('headName');
  @override
  late final GeneratedColumn<String> headName = GeneratedColumn<String>(
    'head_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _membersCountMeta = const VerificationMeta('membersCount');
  @override
  late final GeneratedColumn<int> membersCount = GeneratedColumn<int>(
    'members_count',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _pointIdMeta = const VerificationMeta('pointId');
  @override
  late final GeneratedColumn<int> pointId = GeneratedColumn<int>(
    'point_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _qrTokenMeta = const VerificationMeta('qrToken');
  @override
  late final GeneratedColumn<String> qrToken = GeneratedColumn<String>(
    'qr_token',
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
    requiredDuringInsert: true,
  );
  static const VerificationMeta _specialNeedsMeta = const VerificationMeta('specialNeeds');
  @override
  late final GeneratedColumn<String> specialNeeds = GeneratedColumn<String>(
    'special_needs',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [id, cardNumber, headName, membersCount, pointId, qrToken, status, specialNeeds];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'households';
  @override
  VerificationContext validateIntegrity(Insertable<Household> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('card_number')) {
      context.handle(_cardNumberMeta, cardNumber.isAcceptableOrUnknown(data['card_number']!, _cardNumberMeta));
    } else if (isInserting) {
      context.missing(_cardNumberMeta);
    }
    if (data.containsKey('head_name')) {
      context.handle(_headNameMeta, headName.isAcceptableOrUnknown(data['head_name']!, _headNameMeta));
    } else if (isInserting) {
      context.missing(_headNameMeta);
    }
    if (data.containsKey('members_count')) {
      context.handle(_membersCountMeta, membersCount.isAcceptableOrUnknown(data['members_count']!, _membersCountMeta));
    } else if (isInserting) {
      context.missing(_membersCountMeta);
    }
    if (data.containsKey('point_id')) {
      context.handle(_pointIdMeta, pointId.isAcceptableOrUnknown(data['point_id']!, _pointIdMeta));
    } else if (isInserting) {
      context.missing(_pointIdMeta);
    }
    if (data.containsKey('qr_token')) {
      context.handle(_qrTokenMeta, qrToken.isAcceptableOrUnknown(data['qr_token']!, _qrTokenMeta));
    } else if (isInserting) {
      context.missing(_qrTokenMeta);
    }
    if (data.containsKey('status')) {
      context.handle(_statusMeta, status.isAcceptableOrUnknown(data['status']!, _statusMeta));
    } else if (isInserting) {
      context.missing(_statusMeta);
    }
    if (data.containsKey('special_needs')) {
      context.handle(_specialNeedsMeta, specialNeeds.isAcceptableOrUnknown(data['special_needs']!, _specialNeedsMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Household map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Household(
      id: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      cardNumber: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}card_number'])!,
      headName: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}head_name'])!,
      membersCount: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}members_count'])!,
      pointId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}point_id'])!,
      qrToken: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}qr_token'])!,
      status: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}status'])!,
      specialNeeds: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}special_needs']),
    );
  }

  @override
  $HouseholdsTable createAlias(String alias) {
    return $HouseholdsTable(attachedDatabase, alias);
  }
}

class Household extends DataClass implements Insertable<Household> {
  final int id;
  final String cardNumber;
  final String headName;
  final int membersCount;
  final int pointId;
  final String qrToken;
  final String status;
  final String? specialNeeds;
  const Household({
    required this.id,
    required this.cardNumber,
    required this.headName,
    required this.membersCount,
    required this.pointId,
    required this.qrToken,
    required this.status,
    this.specialNeeds,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['card_number'] = Variable<String>(cardNumber);
    map['head_name'] = Variable<String>(headName);
    map['members_count'] = Variable<int>(membersCount);
    map['point_id'] = Variable<int>(pointId);
    map['qr_token'] = Variable<String>(qrToken);
    map['status'] = Variable<String>(status);
    if (!nullToAbsent || specialNeeds != null) {
      map['special_needs'] = Variable<String>(specialNeeds);
    }
    return map;
  }

  HouseholdsCompanion toCompanion(bool nullToAbsent) {
    return HouseholdsCompanion(
      id: Value(id),
      cardNumber: Value(cardNumber),
      headName: Value(headName),
      membersCount: Value(membersCount),
      pointId: Value(pointId),
      qrToken: Value(qrToken),
      status: Value(status),
      specialNeeds: specialNeeds == null && nullToAbsent ? const Value.absent() : Value(specialNeeds),
    );
  }

  factory Household.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Household(
      id: serializer.fromJson<int>(json['id']),
      cardNumber: serializer.fromJson<String>(json['cardNumber']),
      headName: serializer.fromJson<String>(json['headName']),
      membersCount: serializer.fromJson<int>(json['membersCount']),
      pointId: serializer.fromJson<int>(json['pointId']),
      qrToken: serializer.fromJson<String>(json['qrToken']),
      status: serializer.fromJson<String>(json['status']),
      specialNeeds: serializer.fromJson<String?>(json['specialNeeds']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'cardNumber': serializer.toJson<String>(cardNumber),
      'headName': serializer.toJson<String>(headName),
      'membersCount': serializer.toJson<int>(membersCount),
      'pointId': serializer.toJson<int>(pointId),
      'qrToken': serializer.toJson<String>(qrToken),
      'status': serializer.toJson<String>(status),
      'specialNeeds': serializer.toJson<String?>(specialNeeds),
    };
  }

  Household copyWith({
    int? id,
    String? cardNumber,
    String? headName,
    int? membersCount,
    int? pointId,
    String? qrToken,
    String? status,
    Value<String?> specialNeeds = const Value.absent(),
  }) => Household(
    id: id ?? this.id,
    cardNumber: cardNumber ?? this.cardNumber,
    headName: headName ?? this.headName,
    membersCount: membersCount ?? this.membersCount,
    pointId: pointId ?? this.pointId,
    qrToken: qrToken ?? this.qrToken,
    status: status ?? this.status,
    specialNeeds: specialNeeds.present ? specialNeeds.value : this.specialNeeds,
  );
  Household copyWithCompanion(HouseholdsCompanion data) {
    return Household(
      id: data.id.present ? data.id.value : this.id,
      cardNumber: data.cardNumber.present ? data.cardNumber.value : this.cardNumber,
      headName: data.headName.present ? data.headName.value : this.headName,
      membersCount: data.membersCount.present ? data.membersCount.value : this.membersCount,
      pointId: data.pointId.present ? data.pointId.value : this.pointId,
      qrToken: data.qrToken.present ? data.qrToken.value : this.qrToken,
      status: data.status.present ? data.status.value : this.status,
      specialNeeds: data.specialNeeds.present ? data.specialNeeds.value : this.specialNeeds,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Household(')
          ..write('id: $id, ')
          ..write('cardNumber: $cardNumber, ')
          ..write('headName: $headName, ')
          ..write('membersCount: $membersCount, ')
          ..write('pointId: $pointId, ')
          ..write('qrToken: $qrToken, ')
          ..write('status: $status, ')
          ..write('specialNeeds: $specialNeeds')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, cardNumber, headName, membersCount, pointId, qrToken, status, specialNeeds);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Household &&
          other.id == this.id &&
          other.cardNumber == this.cardNumber &&
          other.headName == this.headName &&
          other.membersCount == this.membersCount &&
          other.pointId == this.pointId &&
          other.qrToken == this.qrToken &&
          other.status == this.status &&
          other.specialNeeds == this.specialNeeds);
}

class HouseholdsCompanion extends UpdateCompanion<Household> {
  final Value<int> id;
  final Value<String> cardNumber;
  final Value<String> headName;
  final Value<int> membersCount;
  final Value<int> pointId;
  final Value<String> qrToken;
  final Value<String> status;
  final Value<String?> specialNeeds;
  const HouseholdsCompanion({
    this.id = const Value.absent(),
    this.cardNumber = const Value.absent(),
    this.headName = const Value.absent(),
    this.membersCount = const Value.absent(),
    this.pointId = const Value.absent(),
    this.qrToken = const Value.absent(),
    this.status = const Value.absent(),
    this.specialNeeds = const Value.absent(),
  });
  HouseholdsCompanion.insert({
    this.id = const Value.absent(),
    required String cardNumber,
    required String headName,
    required int membersCount,
    required int pointId,
    required String qrToken,
    required String status,
    this.specialNeeds = const Value.absent(),
  }) : cardNumber = Value(cardNumber),
       headName = Value(headName),
       membersCount = Value(membersCount),
       pointId = Value(pointId),
       qrToken = Value(qrToken),
       status = Value(status);
  static Insertable<Household> custom({
    Expression<int>? id,
    Expression<String>? cardNumber,
    Expression<String>? headName,
    Expression<int>? membersCount,
    Expression<int>? pointId,
    Expression<String>? qrToken,
    Expression<String>? status,
    Expression<String>? specialNeeds,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (cardNumber != null) 'card_number': cardNumber,
      if (headName != null) 'head_name': headName,
      if (membersCount != null) 'members_count': membersCount,
      if (pointId != null) 'point_id': pointId,
      if (qrToken != null) 'qr_token': qrToken,
      if (status != null) 'status': status,
      if (specialNeeds != null) 'special_needs': specialNeeds,
    });
  }

  HouseholdsCompanion copyWith({
    Value<int>? id,
    Value<String>? cardNumber,
    Value<String>? headName,
    Value<int>? membersCount,
    Value<int>? pointId,
    Value<String>? qrToken,
    Value<String>? status,
    Value<String?>? specialNeeds,
  }) {
    return HouseholdsCompanion(
      id: id ?? this.id,
      cardNumber: cardNumber ?? this.cardNumber,
      headName: headName ?? this.headName,
      membersCount: membersCount ?? this.membersCount,
      pointId: pointId ?? this.pointId,
      qrToken: qrToken ?? this.qrToken,
      status: status ?? this.status,
      specialNeeds: specialNeeds ?? this.specialNeeds,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (cardNumber.present) {
      map['card_number'] = Variable<String>(cardNumber.value);
    }
    if (headName.present) {
      map['head_name'] = Variable<String>(headName.value);
    }
    if (membersCount.present) {
      map['members_count'] = Variable<int>(membersCount.value);
    }
    if (pointId.present) {
      map['point_id'] = Variable<int>(pointId.value);
    }
    if (qrToken.present) {
      map['qr_token'] = Variable<String>(qrToken.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (specialNeeds.present) {
      map['special_needs'] = Variable<String>(specialNeeds.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('HouseholdsCompanion(')
          ..write('id: $id, ')
          ..write('cardNumber: $cardNumber, ')
          ..write('headName: $headName, ')
          ..write('membersCount: $membersCount, ')
          ..write('pointId: $pointId, ')
          ..write('qrToken: $qrToken, ')
          ..write('status: $status, ')
          ..write('specialNeeds: $specialNeeds')
          ..write(')'))
        .toString();
  }
}

class $ClaimsTable extends Claims with TableInfo<$ClaimsTable, Claim> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $ClaimsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _clientUuidMeta = const VerificationMeta('clientUuid');
  @override
  late final GeneratedColumn<String> clientUuid = GeneratedColumn<String>(
    'client_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _householdIdMeta = const VerificationMeta('householdId');
  @override
  late final GeneratedColumn<int> householdId = GeneratedColumn<int>(
    'household_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _batchIdMeta = const VerificationMeta('batchId');
  @override
  late final GeneratedColumn<int> batchId = GeneratedColumn<int>(
    'batch_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _pointIdMeta = const VerificationMeta('pointId');
  @override
  late final GeneratedColumn<int> pointId = GeneratedColumn<int>(
    'point_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _portionsMeta = const VerificationMeta('portions');
  @override
  late final GeneratedColumn<int> portions = GeneratedColumn<int>(
    'portions',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _claimedAtMeta = const VerificationMeta('claimedAt');
  @override
  late final GeneratedColumn<DateTime> claimedAt = GeneratedColumn<DateTime>(
    'claimed_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _originMeta = const VerificationMeta('origin');
  @override
  late final GeneratedColumn<String> origin = GeneratedColumn<String>(
    'origin',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('local'),
  );
  static const VerificationMeta _syncStatusMeta = const VerificationMeta('syncStatus');
  @override
  late final GeneratedColumn<String> syncStatus = GeneratedColumn<String>(
    'sync_status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('pending'),
  );
  static const VerificationMeta _attemptsMeta = const VerificationMeta('attempts');
  @override
  late final GeneratedColumn<int> attempts = GeneratedColumn<int>(
    'attempts',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _lastErrorMeta = const VerificationMeta('lastError');
  @override
  late final GeneratedColumn<String> lastError = GeneratedColumn<String>(
    'last_error',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _existingClaimedAtMeta = const VerificationMeta('existingClaimedAt');
  @override
  late final GeneratedColumn<DateTime> existingClaimedAt = GeneratedColumn<DateTime>(
    'existing_claimed_at',
    aliasedName,
    true,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    clientUuid,
    householdId,
    batchId,
    pointId,
    portions,
    claimedAt,
    origin,
    syncStatus,
    attempts,
    lastError,
    existingClaimedAt,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'claims';
  @override
  VerificationContext validateIntegrity(Insertable<Claim> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('client_uuid')) {
      context.handle(_clientUuidMeta, clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta));
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('household_id')) {
      context.handle(_householdIdMeta, householdId.isAcceptableOrUnknown(data['household_id']!, _householdIdMeta));
    } else if (isInserting) {
      context.missing(_householdIdMeta);
    }
    if (data.containsKey('batch_id')) {
      context.handle(_batchIdMeta, batchId.isAcceptableOrUnknown(data['batch_id']!, _batchIdMeta));
    } else if (isInserting) {
      context.missing(_batchIdMeta);
    }
    if (data.containsKey('point_id')) {
      context.handle(_pointIdMeta, pointId.isAcceptableOrUnknown(data['point_id']!, _pointIdMeta));
    } else if (isInserting) {
      context.missing(_pointIdMeta);
    }
    if (data.containsKey('portions')) {
      context.handle(_portionsMeta, portions.isAcceptableOrUnknown(data['portions']!, _portionsMeta));
    } else if (isInserting) {
      context.missing(_portionsMeta);
    }
    if (data.containsKey('claimed_at')) {
      context.handle(_claimedAtMeta, claimedAt.isAcceptableOrUnknown(data['claimed_at']!, _claimedAtMeta));
    } else if (isInserting) {
      context.missing(_claimedAtMeta);
    }
    if (data.containsKey('origin')) {
      context.handle(_originMeta, origin.isAcceptableOrUnknown(data['origin']!, _originMeta));
    }
    if (data.containsKey('sync_status')) {
      context.handle(_syncStatusMeta, syncStatus.isAcceptableOrUnknown(data['sync_status']!, _syncStatusMeta));
    }
    if (data.containsKey('attempts')) {
      context.handle(_attemptsMeta, attempts.isAcceptableOrUnknown(data['attempts']!, _attemptsMeta));
    }
    if (data.containsKey('last_error')) {
      context.handle(_lastErrorMeta, lastError.isAcceptableOrUnknown(data['last_error']!, _lastErrorMeta));
    }
    if (data.containsKey('existing_claimed_at')) {
      context.handle(_existingClaimedAtMeta, existingClaimedAt.isAcceptableOrUnknown(data['existing_claimed_at']!, _existingClaimedAtMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  Claim map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Claim(
      clientUuid: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}client_uuid'])!,
      householdId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}household_id'])!,
      batchId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}batch_id'])!,
      pointId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}point_id'])!,
      portions: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}portions'])!,
      claimedAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}claimed_at'])!,
      origin: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}origin'])!,
      syncStatus: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}sync_status'])!,
      attempts: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}attempts'])!,
      lastError: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}last_error']),
      existingClaimedAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}existing_claimed_at']),
    );
  }

  @override
  $ClaimsTable createAlias(String alias) {
    return $ClaimsTable(attachedDatabase, alias);
  }
}

class Claim extends DataClass implements Insertable<Claim> {
  final String clientUuid;
  final int householdId;
  final int batchId;
  final int pointId;
  final int portions;
  final DateTime claimedAt;
  final String origin;

  /// pending → created | exists | conflict | rejected (server result), or synced for server-origin rows.
  final String syncStatus;
  final int attempts;
  final String? lastError;
  final DateTime? existingClaimedAt;
  const Claim({
    required this.clientUuid,
    required this.householdId,
    required this.batchId,
    required this.pointId,
    required this.portions,
    required this.claimedAt,
    required this.origin,
    required this.syncStatus,
    required this.attempts,
    this.lastError,
    this.existingClaimedAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    map['household_id'] = Variable<int>(householdId);
    map['batch_id'] = Variable<int>(batchId);
    map['point_id'] = Variable<int>(pointId);
    map['portions'] = Variable<int>(portions);
    map['claimed_at'] = Variable<DateTime>(claimedAt);
    map['origin'] = Variable<String>(origin);
    map['sync_status'] = Variable<String>(syncStatus);
    map['attempts'] = Variable<int>(attempts);
    if (!nullToAbsent || lastError != null) {
      map['last_error'] = Variable<String>(lastError);
    }
    if (!nullToAbsent || existingClaimedAt != null) {
      map['existing_claimed_at'] = Variable<DateTime>(existingClaimedAt);
    }
    return map;
  }

  ClaimsCompanion toCompanion(bool nullToAbsent) {
    return ClaimsCompanion(
      clientUuid: Value(clientUuid),
      householdId: Value(householdId),
      batchId: Value(batchId),
      pointId: Value(pointId),
      portions: Value(portions),
      claimedAt: Value(claimedAt),
      origin: Value(origin),
      syncStatus: Value(syncStatus),
      attempts: Value(attempts),
      lastError: lastError == null && nullToAbsent ? const Value.absent() : Value(lastError),
      existingClaimedAt: existingClaimedAt == null && nullToAbsent ? const Value.absent() : Value(existingClaimedAt),
    );
  }

  factory Claim.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Claim(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      householdId: serializer.fromJson<int>(json['householdId']),
      batchId: serializer.fromJson<int>(json['batchId']),
      pointId: serializer.fromJson<int>(json['pointId']),
      portions: serializer.fromJson<int>(json['portions']),
      claimedAt: serializer.fromJson<DateTime>(json['claimedAt']),
      origin: serializer.fromJson<String>(json['origin']),
      syncStatus: serializer.fromJson<String>(json['syncStatus']),
      attempts: serializer.fromJson<int>(json['attempts']),
      lastError: serializer.fromJson<String?>(json['lastError']),
      existingClaimedAt: serializer.fromJson<DateTime?>(json['existingClaimedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'householdId': serializer.toJson<int>(householdId),
      'batchId': serializer.toJson<int>(batchId),
      'pointId': serializer.toJson<int>(pointId),
      'portions': serializer.toJson<int>(portions),
      'claimedAt': serializer.toJson<DateTime>(claimedAt),
      'origin': serializer.toJson<String>(origin),
      'syncStatus': serializer.toJson<String>(syncStatus),
      'attempts': serializer.toJson<int>(attempts),
      'lastError': serializer.toJson<String?>(lastError),
      'existingClaimedAt': serializer.toJson<DateTime?>(existingClaimedAt),
    };
  }

  Claim copyWith({
    String? clientUuid,
    int? householdId,
    int? batchId,
    int? pointId,
    int? portions,
    DateTime? claimedAt,
    String? origin,
    String? syncStatus,
    int? attempts,
    Value<String?> lastError = const Value.absent(),
    Value<DateTime?> existingClaimedAt = const Value.absent(),
  }) => Claim(
    clientUuid: clientUuid ?? this.clientUuid,
    householdId: householdId ?? this.householdId,
    batchId: batchId ?? this.batchId,
    pointId: pointId ?? this.pointId,
    portions: portions ?? this.portions,
    claimedAt: claimedAt ?? this.claimedAt,
    origin: origin ?? this.origin,
    syncStatus: syncStatus ?? this.syncStatus,
    attempts: attempts ?? this.attempts,
    lastError: lastError.present ? lastError.value : this.lastError,
    existingClaimedAt: existingClaimedAt.present ? existingClaimedAt.value : this.existingClaimedAt,
  );
  Claim copyWithCompanion(ClaimsCompanion data) {
    return Claim(
      clientUuid: data.clientUuid.present ? data.clientUuid.value : this.clientUuid,
      householdId: data.householdId.present ? data.householdId.value : this.householdId,
      batchId: data.batchId.present ? data.batchId.value : this.batchId,
      pointId: data.pointId.present ? data.pointId.value : this.pointId,
      portions: data.portions.present ? data.portions.value : this.portions,
      claimedAt: data.claimedAt.present ? data.claimedAt.value : this.claimedAt,
      origin: data.origin.present ? data.origin.value : this.origin,
      syncStatus: data.syncStatus.present ? data.syncStatus.value : this.syncStatus,
      attempts: data.attempts.present ? data.attempts.value : this.attempts,
      lastError: data.lastError.present ? data.lastError.value : this.lastError,
      existingClaimedAt: data.existingClaimedAt.present ? data.existingClaimedAt.value : this.existingClaimedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Claim(')
          ..write('clientUuid: $clientUuid, ')
          ..write('householdId: $householdId, ')
          ..write('batchId: $batchId, ')
          ..write('pointId: $pointId, ')
          ..write('portions: $portions, ')
          ..write('claimedAt: $claimedAt, ')
          ..write('origin: $origin, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('existingClaimedAt: $existingClaimedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    clientUuid,
    householdId,
    batchId,
    pointId,
    portions,
    claimedAt,
    origin,
    syncStatus,
    attempts,
    lastError,
    existingClaimedAt,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Claim &&
          other.clientUuid == this.clientUuid &&
          other.householdId == this.householdId &&
          other.batchId == this.batchId &&
          other.pointId == this.pointId &&
          other.portions == this.portions &&
          other.claimedAt == this.claimedAt &&
          other.origin == this.origin &&
          other.syncStatus == this.syncStatus &&
          other.attempts == this.attempts &&
          other.lastError == this.lastError &&
          other.existingClaimedAt == this.existingClaimedAt);
}

class ClaimsCompanion extends UpdateCompanion<Claim> {
  final Value<String> clientUuid;
  final Value<int> householdId;
  final Value<int> batchId;
  final Value<int> pointId;
  final Value<int> portions;
  final Value<DateTime> claimedAt;
  final Value<String> origin;
  final Value<String> syncStatus;
  final Value<int> attempts;
  final Value<String?> lastError;
  final Value<DateTime?> existingClaimedAt;
  final Value<int> rowid;
  const ClaimsCompanion({
    this.clientUuid = const Value.absent(),
    this.householdId = const Value.absent(),
    this.batchId = const Value.absent(),
    this.pointId = const Value.absent(),
    this.portions = const Value.absent(),
    this.claimedAt = const Value.absent(),
    this.origin = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.existingClaimedAt = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  ClaimsCompanion.insert({
    required String clientUuid,
    required int householdId,
    required int batchId,
    required int pointId,
    required int portions,
    required DateTime claimedAt,
    this.origin = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.existingClaimedAt = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       householdId = Value(householdId),
       batchId = Value(batchId),
       pointId = Value(pointId),
       portions = Value(portions),
       claimedAt = Value(claimedAt);
  static Insertable<Claim> custom({
    Expression<String>? clientUuid,
    Expression<int>? householdId,
    Expression<int>? batchId,
    Expression<int>? pointId,
    Expression<int>? portions,
    Expression<DateTime>? claimedAt,
    Expression<String>? origin,
    Expression<String>? syncStatus,
    Expression<int>? attempts,
    Expression<String>? lastError,
    Expression<DateTime>? existingClaimedAt,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (householdId != null) 'household_id': householdId,
      if (batchId != null) 'batch_id': batchId,
      if (pointId != null) 'point_id': pointId,
      if (portions != null) 'portions': portions,
      if (claimedAt != null) 'claimed_at': claimedAt,
      if (origin != null) 'origin': origin,
      if (syncStatus != null) 'sync_status': syncStatus,
      if (attempts != null) 'attempts': attempts,
      if (lastError != null) 'last_error': lastError,
      if (existingClaimedAt != null) 'existing_claimed_at': existingClaimedAt,
      if (rowid != null) 'rowid': rowid,
    });
  }

  ClaimsCompanion copyWith({
    Value<String>? clientUuid,
    Value<int>? householdId,
    Value<int>? batchId,
    Value<int>? pointId,
    Value<int>? portions,
    Value<DateTime>? claimedAt,
    Value<String>? origin,
    Value<String>? syncStatus,
    Value<int>? attempts,
    Value<String?>? lastError,
    Value<DateTime?>? existingClaimedAt,
    Value<int>? rowid,
  }) {
    return ClaimsCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      householdId: householdId ?? this.householdId,
      batchId: batchId ?? this.batchId,
      pointId: pointId ?? this.pointId,
      portions: portions ?? this.portions,
      claimedAt: claimedAt ?? this.claimedAt,
      origin: origin ?? this.origin,
      syncStatus: syncStatus ?? this.syncStatus,
      attempts: attempts ?? this.attempts,
      lastError: lastError ?? this.lastError,
      existingClaimedAt: existingClaimedAt ?? this.existingClaimedAt,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (householdId.present) {
      map['household_id'] = Variable<int>(householdId.value);
    }
    if (batchId.present) {
      map['batch_id'] = Variable<int>(batchId.value);
    }
    if (pointId.present) {
      map['point_id'] = Variable<int>(pointId.value);
    }
    if (portions.present) {
      map['portions'] = Variable<int>(portions.value);
    }
    if (claimedAt.present) {
      map['claimed_at'] = Variable<DateTime>(claimedAt.value);
    }
    if (origin.present) {
      map['origin'] = Variable<String>(origin.value);
    }
    if (syncStatus.present) {
      map['sync_status'] = Variable<String>(syncStatus.value);
    }
    if (attempts.present) {
      map['attempts'] = Variable<int>(attempts.value);
    }
    if (lastError.present) {
      map['last_error'] = Variable<String>(lastError.value);
    }
    if (existingClaimedAt.present) {
      map['existing_claimed_at'] = Variable<DateTime>(existingClaimedAt.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('ClaimsCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('householdId: $householdId, ')
          ..write('batchId: $batchId, ')
          ..write('pointId: $pointId, ')
          ..write('portions: $portions, ')
          ..write('claimedAt: $claimedAt, ')
          ..write('origin: $origin, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('existingClaimedAt: $existingClaimedAt, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $HouseholdsTable households = $HouseholdsTable(this);
  late final $ClaimsTable claims = $ClaimsTable(this);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables => allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [households, claims];
}

typedef $$HouseholdsTableCreateCompanionBuilder = HouseholdsCompanion Function({
  Value<int> id,
  required String cardNumber,
  required String headName,
  required int membersCount,
  required int pointId,
  required String qrToken,
  required String status,
  Value<String?> specialNeeds,
});
typedef $$HouseholdsTableUpdateCompanionBuilder = HouseholdsCompanion Function({
  Value<int> id,
  Value<String> cardNumber,
  Value<String> headName,
  Value<int> membersCount,
  Value<int> pointId,
  Value<String> qrToken,
  Value<String> status,
  Value<String?> specialNeeds,
});

class $$HouseholdsTableFilterComposer extends Composer<_$AppDatabase, $HouseholdsTable> {
  $$HouseholdsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get cardNumber => $composableBuilder(column: $table.cardNumber, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get headName => $composableBuilder(column: $table.headName, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get membersCount => $composableBuilder(column: $table.membersCount, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get pointId => $composableBuilder(column: $table.pointId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get specialNeeds => $composableBuilder(column: $table.specialNeeds, builder: (column) => ColumnFilters(column));
}

class $$HouseholdsTableOrderingComposer extends Composer<_$AppDatabase, $HouseholdsTable> {
  $$HouseholdsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get cardNumber => $composableBuilder(column: $table.cardNumber, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get headName => $composableBuilder(column: $table.headName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get membersCount => $composableBuilder(column: $table.membersCount, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get pointId => $composableBuilder(column: $table.pointId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get specialNeeds => $composableBuilder(column: $table.specialNeeds, builder: (column) => ColumnOrderings(column));
}

class $$HouseholdsTableAnnotationComposer extends Composer<_$AppDatabase, $HouseholdsTable> {
  $$HouseholdsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id => $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get cardNumber => $composableBuilder(column: $table.cardNumber, builder: (column) => column);

  GeneratedColumn<String> get headName => $composableBuilder(column: $table.headName, builder: (column) => column);

  GeneratedColumn<int> get membersCount => $composableBuilder(column: $table.membersCount, builder: (column) => column);

  GeneratedColumn<int> get pointId => $composableBuilder(column: $table.pointId, builder: (column) => column);

  GeneratedColumn<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => column);

  GeneratedColumn<String> get status => $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<String> get specialNeeds => $composableBuilder(column: $table.specialNeeds, builder: (column) => column);
}

class $$HouseholdsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $HouseholdsTable,
          Household,
          $$HouseholdsTableFilterComposer,
          $$HouseholdsTableOrderingComposer,
          $$HouseholdsTableAnnotationComposer,
          $$HouseholdsTableCreateCompanionBuilder,
          $$HouseholdsTableUpdateCompanionBuilder,
          (Household, BaseReferences<_$AppDatabase, $HouseholdsTable, Household>),
          Household,
          PrefetchHooks Function()
        > {
  $$HouseholdsTableTableManager(_$AppDatabase db, $HouseholdsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$HouseholdsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$HouseholdsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$HouseholdsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> cardNumber = const Value.absent(),
                Value<String> headName = const Value.absent(),
                Value<int> membersCount = const Value.absent(),
                Value<int> pointId = const Value.absent(),
                Value<String> qrToken = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<String?> specialNeeds = const Value.absent(),
              }) => HouseholdsCompanion(
                id: id,
                cardNumber: cardNumber,
                headName: headName,
                membersCount: membersCount,
                pointId: pointId,
                qrToken: qrToken,
                status: status,
                specialNeeds: specialNeeds,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String cardNumber,
                required String headName,
                required int membersCount,
                required int pointId,
                required String qrToken,
                required String status,
                Value<String?> specialNeeds = const Value.absent(),
              }) => HouseholdsCompanion.insert(
                id: id,
                cardNumber: cardNumber,
                headName: headName,
                membersCount: membersCount,
                pointId: pointId,
                qrToken: qrToken,
                status: status,
                specialNeeds: specialNeeds,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$HouseholdsTable, Household>(table),
                  BaseReferences<_$AppDatabase, $HouseholdsTable, Household>(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$HouseholdsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $HouseholdsTable,
      Household,
      $$HouseholdsTableFilterComposer,
      $$HouseholdsTableOrderingComposer,
      $$HouseholdsTableAnnotationComposer,
      $$HouseholdsTableCreateCompanionBuilder,
      $$HouseholdsTableUpdateCompanionBuilder,
      (Household, BaseReferences<_$AppDatabase, $HouseholdsTable, Household>),
      Household,
      PrefetchHooks Function()
    >;
typedef $$ClaimsTableCreateCompanionBuilder = ClaimsCompanion Function({
  required String clientUuid,
  required int householdId,
  required int batchId,
  required int pointId,
  required int portions,
  required DateTime claimedAt,
  Value<String> origin,
  Value<String> syncStatus,
  Value<int> attempts,
  Value<String?> lastError,
  Value<DateTime?> existingClaimedAt,
  Value<int> rowid,
});
typedef $$ClaimsTableUpdateCompanionBuilder = ClaimsCompanion Function({
  Value<String> clientUuid,
  Value<int> householdId,
  Value<int> batchId,
  Value<int> pointId,
  Value<int> portions,
  Value<DateTime> claimedAt,
  Value<String> origin,
  Value<String> syncStatus,
  Value<int> attempts,
  Value<String?> lastError,
  Value<DateTime?> existingClaimedAt,
  Value<int> rowid,
});

class $$ClaimsTableFilterComposer extends Composer<_$AppDatabase, $ClaimsTable> {
  $$ClaimsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get householdId => $composableBuilder(column: $table.householdId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get batchId => $composableBuilder(column: $table.batchId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get pointId => $composableBuilder(column: $table.pointId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get portions => $composableBuilder(column: $table.portions, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get claimedAt => $composableBuilder(column: $table.claimedAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get origin => $composableBuilder(column: $table.origin, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get syncStatus => $composableBuilder(column: $table.syncStatus, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get existingClaimedAt =>
      $composableBuilder(column: $table.existingClaimedAt, builder: (column) => ColumnFilters(column));
}

class $$ClaimsTableOrderingComposer extends Composer<_$AppDatabase, $ClaimsTable> {
  $$ClaimsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get householdId => $composableBuilder(column: $table.householdId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get batchId => $composableBuilder(column: $table.batchId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get pointId => $composableBuilder(column: $table.pointId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get portions => $composableBuilder(column: $table.portions, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get claimedAt => $composableBuilder(column: $table.claimedAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get origin => $composableBuilder(column: $table.origin, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get syncStatus => $composableBuilder(column: $table.syncStatus, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get existingClaimedAt =>
      $composableBuilder(column: $table.existingClaimedAt, builder: (column) => ColumnOrderings(column));
}

class $$ClaimsTableAnnotationComposer extends Composer<_$AppDatabase, $ClaimsTable> {
  $$ClaimsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => column);

  GeneratedColumn<int> get householdId => $composableBuilder(column: $table.householdId, builder: (column) => column);

  GeneratedColumn<int> get batchId => $composableBuilder(column: $table.batchId, builder: (column) => column);

  GeneratedColumn<int> get pointId => $composableBuilder(column: $table.pointId, builder: (column) => column);

  GeneratedColumn<int> get portions => $composableBuilder(column: $table.portions, builder: (column) => column);

  GeneratedColumn<DateTime> get claimedAt => $composableBuilder(column: $table.claimedAt, builder: (column) => column);

  GeneratedColumn<String> get origin => $composableBuilder(column: $table.origin, builder: (column) => column);

  GeneratedColumn<String> get syncStatus => $composableBuilder(column: $table.syncStatus, builder: (column) => column);

  GeneratedColumn<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => column);

  GeneratedColumn<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => column);

  GeneratedColumn<DateTime> get existingClaimedAt => $composableBuilder(column: $table.existingClaimedAt, builder: (column) => column);
}

class $$ClaimsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $ClaimsTable,
          Claim,
          $$ClaimsTableFilterComposer,
          $$ClaimsTableOrderingComposer,
          $$ClaimsTableAnnotationComposer,
          $$ClaimsTableCreateCompanionBuilder,
          $$ClaimsTableUpdateCompanionBuilder,
          (Claim, BaseReferences<_$AppDatabase, $ClaimsTable, Claim>),
          Claim,
          PrefetchHooks Function()
        > {
  $$ClaimsTableTableManager(_$AppDatabase db, $ClaimsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$ClaimsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$ClaimsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$ClaimsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<int> householdId = const Value.absent(),
                Value<int> batchId = const Value.absent(),
                Value<int> pointId = const Value.absent(),
                Value<int> portions = const Value.absent(),
                Value<DateTime> claimedAt = const Value.absent(),
                Value<String> origin = const Value.absent(),
                Value<String> syncStatus = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<DateTime?> existingClaimedAt = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => ClaimsCompanion(
                clientUuid: clientUuid,
                householdId: householdId,
                batchId: batchId,
                pointId: pointId,
                portions: portions,
                claimedAt: claimedAt,
                origin: origin,
                syncStatus: syncStatus,
                attempts: attempts,
                lastError: lastError,
                existingClaimedAt: existingClaimedAt,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                required int householdId,
                required int batchId,
                required int pointId,
                required int portions,
                required DateTime claimedAt,
                Value<String> origin = const Value.absent(),
                Value<String> syncStatus = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<DateTime?> existingClaimedAt = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => ClaimsCompanion.insert(
                clientUuid: clientUuid,
                householdId: householdId,
                batchId: batchId,
                pointId: pointId,
                portions: portions,
                claimedAt: claimedAt,
                origin: origin,
                syncStatus: syncStatus,
                attempts: attempts,
                lastError: lastError,
                existingClaimedAt: existingClaimedAt,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable<$ClaimsTable, Claim>(table), BaseReferences<_$AppDatabase, $ClaimsTable, Claim>(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$ClaimsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $ClaimsTable,
      Claim,
      $$ClaimsTableFilterComposer,
      $$ClaimsTableOrderingComposer,
      $$ClaimsTableAnnotationComposer,
      $$ClaimsTableCreateCompanionBuilder,
      $$ClaimsTableUpdateCompanionBuilder,
      (Claim, BaseReferences<_$AppDatabase, $ClaimsTable, Claim>),
      Claim,
      PrefetchHooks Function()
    >;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$HouseholdsTableTableManager get households => $$HouseholdsTableTableManager(_db, _db.households);
  $$ClaimsTableTableManager get claims => $$ClaimsTableTableManager(_db, _db.claims);
}
