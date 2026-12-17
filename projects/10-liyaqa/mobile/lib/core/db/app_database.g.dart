// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $MembersTable extends Members with TableInfo<$MembersTable, Member> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $MembersTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>('id', aliasedName, false, type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _membershipNoMeta = const VerificationMeta('membershipNo');
  @override
  late final GeneratedColumn<String> membershipNo = GeneratedColumn<String>(
    'membership_no',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _nameMeta = const VerificationMeta('name');
  @override
  late final GeneratedColumn<String> name = GeneratedColumn<String>(
    'name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _phoneMeta = const VerificationMeta('phone');
  @override
  late final GeneratedColumn<String> phone = GeneratedColumn<String>(
    'phone',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _genderMeta = const VerificationMeta('gender');
  @override
  late final GeneratedColumn<String> gender = GeneratedColumn<String>(
    'gender',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _sectionIdMeta = const VerificationMeta('sectionId');
  @override
  late final GeneratedColumn<int> sectionId = GeneratedColumn<int>(
    'section_id',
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
  static const VerificationMeta _photoUrlMeta = const VerificationMeta('photoUrl');
  @override
  late final GeneratedColumn<String> photoUrl = GeneratedColumn<String>(
    'photo_url',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _isActiveMeta = const VerificationMeta('isActive');
  @override
  late final GeneratedColumn<bool> isActive = GeneratedColumn<bool>(
    'is_active',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways('CHECK ("is_active" IN (0, 1))'),
    defaultValue: const Constant(true),
  );
  static const VerificationMeta _subscriptionsJsonMeta = const VerificationMeta('subscriptionsJson');
  @override
  late final GeneratedColumn<String> subscriptionsJson = GeneratedColumn<String>(
    'subscriptions_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant('[]'),
  );
  @override
  List<GeneratedColumn> get $columns => [id, membershipNo, name, phone, gender, sectionId, qrToken, photoUrl, isActive, subscriptionsJson];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'members';
  @override
  VerificationContext validateIntegrity(Insertable<Member> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('membership_no')) {
      context.handle(_membershipNoMeta, membershipNo.isAcceptableOrUnknown(data['membership_no']!, _membershipNoMeta));
    } else if (isInserting) {
      context.missing(_membershipNoMeta);
    }
    if (data.containsKey('name')) {
      context.handle(_nameMeta, name.isAcceptableOrUnknown(data['name']!, _nameMeta));
    } else if (isInserting) {
      context.missing(_nameMeta);
    }
    if (data.containsKey('phone')) {
      context.handle(_phoneMeta, phone.isAcceptableOrUnknown(data['phone']!, _phoneMeta));
    } else if (isInserting) {
      context.missing(_phoneMeta);
    }
    if (data.containsKey('gender')) {
      context.handle(_genderMeta, gender.isAcceptableOrUnknown(data['gender']!, _genderMeta));
    } else if (isInserting) {
      context.missing(_genderMeta);
    }
    if (data.containsKey('section_id')) {
      context.handle(_sectionIdMeta, sectionId.isAcceptableOrUnknown(data['section_id']!, _sectionIdMeta));
    } else if (isInserting) {
      context.missing(_sectionIdMeta);
    }
    if (data.containsKey('qr_token')) {
      context.handle(_qrTokenMeta, qrToken.isAcceptableOrUnknown(data['qr_token']!, _qrTokenMeta));
    } else if (isInserting) {
      context.missing(_qrTokenMeta);
    }
    if (data.containsKey('photo_url')) {
      context.handle(_photoUrlMeta, photoUrl.isAcceptableOrUnknown(data['photo_url']!, _photoUrlMeta));
    }
    if (data.containsKey('is_active')) {
      context.handle(_isActiveMeta, isActive.isAcceptableOrUnknown(data['is_active']!, _isActiveMeta));
    }
    if (data.containsKey('subscriptions_json')) {
      context.handle(_subscriptionsJsonMeta, subscriptionsJson.isAcceptableOrUnknown(data['subscriptions_json']!, _subscriptionsJsonMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Member map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Member(
      id: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      membershipNo: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}membership_no'])!,
      name: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}name'])!,
      phone: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}phone'])!,
      gender: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}gender'])!,
      sectionId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}section_id'])!,
      qrToken: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}qr_token'])!,
      photoUrl: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}photo_url']),
      isActive: attachedDatabase.typeMapping.read(DriftSqlType.bool, data['${effectivePrefix}is_active'])!,
      subscriptionsJson: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}subscriptions_json'])!,
    );
  }

  @override
  $MembersTable createAlias(String alias) {
    return $MembersTable(attachedDatabase, alias);
  }
}

class Member extends DataClass implements Insertable<Member> {
  final int id;
  final String membershipNo;
  final String name;
  final String phone;
  final String gender;
  final int sectionId;
  final String qrToken;
  final String? photoUrl;
  final bool isActive;

  /// JSON list of subscription snapshots: [{id,status,start_date,end_date,freezes:[[from,to]],plan}]
  final String subscriptionsJson;
  const Member({
    required this.id,
    required this.membershipNo,
    required this.name,
    required this.phone,
    required this.gender,
    required this.sectionId,
    required this.qrToken,
    this.photoUrl,
    required this.isActive,
    required this.subscriptionsJson,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['membership_no'] = Variable<String>(membershipNo);
    map['name'] = Variable<String>(name);
    map['phone'] = Variable<String>(phone);
    map['gender'] = Variable<String>(gender);
    map['section_id'] = Variable<int>(sectionId);
    map['qr_token'] = Variable<String>(qrToken);
    if (!nullToAbsent || photoUrl != null) {
      map['photo_url'] = Variable<String>(photoUrl);
    }
    map['is_active'] = Variable<bool>(isActive);
    map['subscriptions_json'] = Variable<String>(subscriptionsJson);
    return map;
  }

  MembersCompanion toCompanion(bool nullToAbsent) {
    return MembersCompanion(
      id: Value(id),
      membershipNo: Value(membershipNo),
      name: Value(name),
      phone: Value(phone),
      gender: Value(gender),
      sectionId: Value(sectionId),
      qrToken: Value(qrToken),
      photoUrl: photoUrl == null && nullToAbsent ? const Value.absent() : Value(photoUrl),
      isActive: Value(isActive),
      subscriptionsJson: Value(subscriptionsJson),
    );
  }

  factory Member.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Member(
      id: serializer.fromJson<int>(json['id']),
      membershipNo: serializer.fromJson<String>(json['membershipNo']),
      name: serializer.fromJson<String>(json['name']),
      phone: serializer.fromJson<String>(json['phone']),
      gender: serializer.fromJson<String>(json['gender']),
      sectionId: serializer.fromJson<int>(json['sectionId']),
      qrToken: serializer.fromJson<String>(json['qrToken']),
      photoUrl: serializer.fromJson<String?>(json['photoUrl']),
      isActive: serializer.fromJson<bool>(json['isActive']),
      subscriptionsJson: serializer.fromJson<String>(json['subscriptionsJson']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'membershipNo': serializer.toJson<String>(membershipNo),
      'name': serializer.toJson<String>(name),
      'phone': serializer.toJson<String>(phone),
      'gender': serializer.toJson<String>(gender),
      'sectionId': serializer.toJson<int>(sectionId),
      'qrToken': serializer.toJson<String>(qrToken),
      'photoUrl': serializer.toJson<String?>(photoUrl),
      'isActive': serializer.toJson<bool>(isActive),
      'subscriptionsJson': serializer.toJson<String>(subscriptionsJson),
    };
  }

  Member copyWith({
    int? id,
    String? membershipNo,
    String? name,
    String? phone,
    String? gender,
    int? sectionId,
    String? qrToken,
    Value<String?> photoUrl = const Value.absent(),
    bool? isActive,
    String? subscriptionsJson,
  }) => Member(
    id: id ?? this.id,
    membershipNo: membershipNo ?? this.membershipNo,
    name: name ?? this.name,
    phone: phone ?? this.phone,
    gender: gender ?? this.gender,
    sectionId: sectionId ?? this.sectionId,
    qrToken: qrToken ?? this.qrToken,
    photoUrl: photoUrl.present ? photoUrl.value : this.photoUrl,
    isActive: isActive ?? this.isActive,
    subscriptionsJson: subscriptionsJson ?? this.subscriptionsJson,
  );
  Member copyWithCompanion(MembersCompanion data) {
    return Member(
      id: data.id.present ? data.id.value : this.id,
      membershipNo: data.membershipNo.present ? data.membershipNo.value : this.membershipNo,
      name: data.name.present ? data.name.value : this.name,
      phone: data.phone.present ? data.phone.value : this.phone,
      gender: data.gender.present ? data.gender.value : this.gender,
      sectionId: data.sectionId.present ? data.sectionId.value : this.sectionId,
      qrToken: data.qrToken.present ? data.qrToken.value : this.qrToken,
      photoUrl: data.photoUrl.present ? data.photoUrl.value : this.photoUrl,
      isActive: data.isActive.present ? data.isActive.value : this.isActive,
      subscriptionsJson: data.subscriptionsJson.present ? data.subscriptionsJson.value : this.subscriptionsJson,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Member(')
          ..write('id: $id, ')
          ..write('membershipNo: $membershipNo, ')
          ..write('name: $name, ')
          ..write('phone: $phone, ')
          ..write('gender: $gender, ')
          ..write('sectionId: $sectionId, ')
          ..write('qrToken: $qrToken, ')
          ..write('photoUrl: $photoUrl, ')
          ..write('isActive: $isActive, ')
          ..write('subscriptionsJson: $subscriptionsJson')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, membershipNo, name, phone, gender, sectionId, qrToken, photoUrl, isActive, subscriptionsJson);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Member &&
          other.id == this.id &&
          other.membershipNo == this.membershipNo &&
          other.name == this.name &&
          other.phone == this.phone &&
          other.gender == this.gender &&
          other.sectionId == this.sectionId &&
          other.qrToken == this.qrToken &&
          other.photoUrl == this.photoUrl &&
          other.isActive == this.isActive &&
          other.subscriptionsJson == this.subscriptionsJson);
}

class MembersCompanion extends UpdateCompanion<Member> {
  final Value<int> id;
  final Value<String> membershipNo;
  final Value<String> name;
  final Value<String> phone;
  final Value<String> gender;
  final Value<int> sectionId;
  final Value<String> qrToken;
  final Value<String?> photoUrl;
  final Value<bool> isActive;
  final Value<String> subscriptionsJson;
  const MembersCompanion({
    this.id = const Value.absent(),
    this.membershipNo = const Value.absent(),
    this.name = const Value.absent(),
    this.phone = const Value.absent(),
    this.gender = const Value.absent(),
    this.sectionId = const Value.absent(),
    this.qrToken = const Value.absent(),
    this.photoUrl = const Value.absent(),
    this.isActive = const Value.absent(),
    this.subscriptionsJson = const Value.absent(),
  });
  MembersCompanion.insert({
    this.id = const Value.absent(),
    required String membershipNo,
    required String name,
    required String phone,
    required String gender,
    required int sectionId,
    required String qrToken,
    this.photoUrl = const Value.absent(),
    this.isActive = const Value.absent(),
    this.subscriptionsJson = const Value.absent(),
  }) : membershipNo = Value(membershipNo),
       name = Value(name),
       phone = Value(phone),
       gender = Value(gender),
       sectionId = Value(sectionId),
       qrToken = Value(qrToken);
  static Insertable<Member> custom({
    Expression<int>? id,
    Expression<String>? membershipNo,
    Expression<String>? name,
    Expression<String>? phone,
    Expression<String>? gender,
    Expression<int>? sectionId,
    Expression<String>? qrToken,
    Expression<String>? photoUrl,
    Expression<bool>? isActive,
    Expression<String>? subscriptionsJson,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (membershipNo != null) 'membership_no': membershipNo,
      if (name != null) 'name': name,
      if (phone != null) 'phone': phone,
      if (gender != null) 'gender': gender,
      if (sectionId != null) 'section_id': sectionId,
      if (qrToken != null) 'qr_token': qrToken,
      if (photoUrl != null) 'photo_url': photoUrl,
      if (isActive != null) 'is_active': isActive,
      if (subscriptionsJson != null) 'subscriptions_json': subscriptionsJson,
    });
  }

  MembersCompanion copyWith({
    Value<int>? id,
    Value<String>? membershipNo,
    Value<String>? name,
    Value<String>? phone,
    Value<String>? gender,
    Value<int>? sectionId,
    Value<String>? qrToken,
    Value<String?>? photoUrl,
    Value<bool>? isActive,
    Value<String>? subscriptionsJson,
  }) {
    return MembersCompanion(
      id: id ?? this.id,
      membershipNo: membershipNo ?? this.membershipNo,
      name: name ?? this.name,
      phone: phone ?? this.phone,
      gender: gender ?? this.gender,
      sectionId: sectionId ?? this.sectionId,
      qrToken: qrToken ?? this.qrToken,
      photoUrl: photoUrl ?? this.photoUrl,
      isActive: isActive ?? this.isActive,
      subscriptionsJson: subscriptionsJson ?? this.subscriptionsJson,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (membershipNo.present) {
      map['membership_no'] = Variable<String>(membershipNo.value);
    }
    if (name.present) {
      map['name'] = Variable<String>(name.value);
    }
    if (phone.present) {
      map['phone'] = Variable<String>(phone.value);
    }
    if (gender.present) {
      map['gender'] = Variable<String>(gender.value);
    }
    if (sectionId.present) {
      map['section_id'] = Variable<int>(sectionId.value);
    }
    if (qrToken.present) {
      map['qr_token'] = Variable<String>(qrToken.value);
    }
    if (photoUrl.present) {
      map['photo_url'] = Variable<String>(photoUrl.value);
    }
    if (isActive.present) {
      map['is_active'] = Variable<bool>(isActive.value);
    }
    if (subscriptionsJson.present) {
      map['subscriptions_json'] = Variable<String>(subscriptionsJson.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('MembersCompanion(')
          ..write('id: $id, ')
          ..write('membershipNo: $membershipNo, ')
          ..write('name: $name, ')
          ..write('phone: $phone, ')
          ..write('gender: $gender, ')
          ..write('sectionId: $sectionId, ')
          ..write('qrToken: $qrToken, ')
          ..write('photoUrl: $photoUrl, ')
          ..write('isActive: $isActive, ')
          ..write('subscriptionsJson: $subscriptionsJson')
          ..write(')'))
        .toString();
  }
}

class $SectionsTable extends Sections with TableInfo<$SectionsTable, Section> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $SectionsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>('id', aliasedName, false, type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _nameMeta = const VerificationMeta('name');
  @override
  late final GeneratedColumn<String> name = GeneratedColumn<String>(
    'name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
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
  static const VerificationMeta _hoursJsonMeta = const VerificationMeta('hoursJson');
  @override
  late final GeneratedColumn<String> hoursJson = GeneratedColumn<String>(
    'hours_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [id, name, kind, hoursJson];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'sections';
  @override
  VerificationContext validateIntegrity(Insertable<Section> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('name')) {
      context.handle(_nameMeta, name.isAcceptableOrUnknown(data['name']!, _nameMeta));
    } else if (isInserting) {
      context.missing(_nameMeta);
    }
    if (data.containsKey('kind')) {
      context.handle(_kindMeta, kind.isAcceptableOrUnknown(data['kind']!, _kindMeta));
    } else if (isInserting) {
      context.missing(_kindMeta);
    }
    if (data.containsKey('hours_json')) {
      context.handle(_hoursJsonMeta, hoursJson.isAcceptableOrUnknown(data['hours_json']!, _hoursJsonMeta));
    } else if (isInserting) {
      context.missing(_hoursJsonMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Section map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Section(
      id: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      name: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}name'])!,
      kind: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}kind'])!,
      hoursJson: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}hours_json'])!,
    );
  }

  @override
  $SectionsTable createAlias(String alias) {
    return $SectionsTable(attachedDatabase, alias);
  }
}

class Section extends DataClass implements Insertable<Section> {
  final int id;
  final String name;
  final String kind;
  final String hoursJson;
  const Section({required this.id, required this.name, required this.kind, required this.hoursJson});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['name'] = Variable<String>(name);
    map['kind'] = Variable<String>(kind);
    map['hours_json'] = Variable<String>(hoursJson);
    return map;
  }

  SectionsCompanion toCompanion(bool nullToAbsent) {
    return SectionsCompanion(id: Value(id), name: Value(name), kind: Value(kind), hoursJson: Value(hoursJson));
  }

  factory Section.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Section(
      id: serializer.fromJson<int>(json['id']),
      name: serializer.fromJson<String>(json['name']),
      kind: serializer.fromJson<String>(json['kind']),
      hoursJson: serializer.fromJson<String>(json['hoursJson']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'name': serializer.toJson<String>(name),
      'kind': serializer.toJson<String>(kind),
      'hoursJson': serializer.toJson<String>(hoursJson),
    };
  }

  Section copyWith({int? id, String? name, String? kind, String? hoursJson}) =>
      Section(id: id ?? this.id, name: name ?? this.name, kind: kind ?? this.kind, hoursJson: hoursJson ?? this.hoursJson);
  Section copyWithCompanion(SectionsCompanion data) {
    return Section(
      id: data.id.present ? data.id.value : this.id,
      name: data.name.present ? data.name.value : this.name,
      kind: data.kind.present ? data.kind.value : this.kind,
      hoursJson: data.hoursJson.present ? data.hoursJson.value : this.hoursJson,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Section(')
          ..write('id: $id, ')
          ..write('name: $name, ')
          ..write('kind: $kind, ')
          ..write('hoursJson: $hoursJson')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, name, kind, hoursJson);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Section && other.id == this.id && other.name == this.name && other.kind == this.kind && other.hoursJson == this.hoursJson);
}

class SectionsCompanion extends UpdateCompanion<Section> {
  final Value<int> id;
  final Value<String> name;
  final Value<String> kind;
  final Value<String> hoursJson;
  const SectionsCompanion({
    this.id = const Value.absent(),
    this.name = const Value.absent(),
    this.kind = const Value.absent(),
    this.hoursJson = const Value.absent(),
  });
  SectionsCompanion.insert({this.id = const Value.absent(), required String name, required String kind, required String hoursJson})
    : name = Value(name),
      kind = Value(kind),
      hoursJson = Value(hoursJson);
  static Insertable<Section> custom({
    Expression<int>? id,
    Expression<String>? name,
    Expression<String>? kind,
    Expression<String>? hoursJson,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (name != null) 'name': name,
      if (kind != null) 'kind': kind,
      if (hoursJson != null) 'hours_json': hoursJson,
    });
  }

  SectionsCompanion copyWith({Value<int>? id, Value<String>? name, Value<String>? kind, Value<String>? hoursJson}) {
    return SectionsCompanion(id: id ?? this.id, name: name ?? this.name, kind: kind ?? this.kind, hoursJson: hoursJson ?? this.hoursJson);
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (name.present) {
      map['name'] = Variable<String>(name.value);
    }
    if (kind.present) {
      map['kind'] = Variable<String>(kind.value);
    }
    if (hoursJson.present) {
      map['hours_json'] = Variable<String>(hoursJson.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('SectionsCompanion(')
          ..write('id: $id, ')
          ..write('name: $name, ')
          ..write('kind: $kind, ')
          ..write('hoursJson: $hoursJson')
          ..write(')'))
        .toString();
  }
}

class $CheckInsTable extends CheckIns with TableInfo<$CheckInsTable, CheckIn> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $CheckInsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _clientUuidMeta = const VerificationMeta('clientUuid');
  @override
  late final GeneratedColumn<String> clientUuid = GeneratedColumn<String>(
    'client_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _qrTokenMeta = const VerificationMeta('qrToken');
  @override
  late final GeneratedColumn<String> qrToken = GeneratedColumn<String>(
    'qr_token',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _memberIdMeta = const VerificationMeta('memberId');
  @override
  late final GeneratedColumn<int> memberId = GeneratedColumn<int>(
    'member_id',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _memberNameMeta = const VerificationMeta('memberName');
  @override
  late final GeneratedColumn<String> memberName = GeneratedColumn<String>(
    'member_name',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _sectionIdMeta = const VerificationMeta('sectionId');
  @override
  late final GeneratedColumn<int> sectionId = GeneratedColumn<int>(
    'section_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _checkedAtMeta = const VerificationMeta('checkedAt');
  @override
  late final GeneratedColumn<DateTime> checkedAt = GeneratedColumn<DateTime>(
    'checked_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _localResultMeta = const VerificationMeta('localResult');
  @override
  late final GeneratedColumn<String> localResult = GeneratedColumn<String>(
    'local_result',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _localReasonMeta = const VerificationMeta('localReason');
  @override
  late final GeneratedColumn<String> localReason = GeneratedColumn<String>(
    'local_reason',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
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
  static const VerificationMeta _serverResultMeta = const VerificationMeta('serverResult');
  @override
  late final GeneratedColumn<String> serverResult = GeneratedColumn<String>(
    'server_result',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _serverReasonMeta = const VerificationMeta('serverReason');
  @override
  late final GeneratedColumn<String> serverReason = GeneratedColumn<String>(
    'server_reason',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _countedMeta = const VerificationMeta('counted');
  @override
  late final GeneratedColumn<bool> counted = GeneratedColumn<bool>(
    'counted',
    aliasedName,
    true,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways('CHECK ("counted" IN (0, 1))'),
  );
  static const VerificationMeta _mismatchMeta = const VerificationMeta('mismatch');
  @override
  late final GeneratedColumn<bool> mismatch = GeneratedColumn<bool>(
    'mismatch',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways('CHECK ("mismatch" IN (0, 1))'),
    defaultValue: const Constant(false),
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
  @override
  List<GeneratedColumn> get $columns => [
    clientUuid,
    qrToken,
    memberId,
    memberName,
    sectionId,
    checkedAt,
    localResult,
    localReason,
    syncStatus,
    serverResult,
    serverReason,
    counted,
    mismatch,
    attempts,
    lastError,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'check_ins';
  @override
  VerificationContext validateIntegrity(Insertable<CheckIn> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('client_uuid')) {
      context.handle(_clientUuidMeta, clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta));
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('qr_token')) {
      context.handle(_qrTokenMeta, qrToken.isAcceptableOrUnknown(data['qr_token']!, _qrTokenMeta));
    }
    if (data.containsKey('member_id')) {
      context.handle(_memberIdMeta, memberId.isAcceptableOrUnknown(data['member_id']!, _memberIdMeta));
    }
    if (data.containsKey('member_name')) {
      context.handle(_memberNameMeta, memberName.isAcceptableOrUnknown(data['member_name']!, _memberNameMeta));
    }
    if (data.containsKey('section_id')) {
      context.handle(_sectionIdMeta, sectionId.isAcceptableOrUnknown(data['section_id']!, _sectionIdMeta));
    } else if (isInserting) {
      context.missing(_sectionIdMeta);
    }
    if (data.containsKey('checked_at')) {
      context.handle(_checkedAtMeta, checkedAt.isAcceptableOrUnknown(data['checked_at']!, _checkedAtMeta));
    } else if (isInserting) {
      context.missing(_checkedAtMeta);
    }
    if (data.containsKey('local_result')) {
      context.handle(_localResultMeta, localResult.isAcceptableOrUnknown(data['local_result']!, _localResultMeta));
    } else if (isInserting) {
      context.missing(_localResultMeta);
    }
    if (data.containsKey('local_reason')) {
      context.handle(_localReasonMeta, localReason.isAcceptableOrUnknown(data['local_reason']!, _localReasonMeta));
    }
    if (data.containsKey('sync_status')) {
      context.handle(_syncStatusMeta, syncStatus.isAcceptableOrUnknown(data['sync_status']!, _syncStatusMeta));
    }
    if (data.containsKey('server_result')) {
      context.handle(_serverResultMeta, serverResult.isAcceptableOrUnknown(data['server_result']!, _serverResultMeta));
    }
    if (data.containsKey('server_reason')) {
      context.handle(_serverReasonMeta, serverReason.isAcceptableOrUnknown(data['server_reason']!, _serverReasonMeta));
    }
    if (data.containsKey('counted')) {
      context.handle(_countedMeta, counted.isAcceptableOrUnknown(data['counted']!, _countedMeta));
    }
    if (data.containsKey('mismatch')) {
      context.handle(_mismatchMeta, mismatch.isAcceptableOrUnknown(data['mismatch']!, _mismatchMeta));
    }
    if (data.containsKey('attempts')) {
      context.handle(_attemptsMeta, attempts.isAcceptableOrUnknown(data['attempts']!, _attemptsMeta));
    }
    if (data.containsKey('last_error')) {
      context.handle(_lastErrorMeta, lastError.isAcceptableOrUnknown(data['last_error']!, _lastErrorMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  CheckIn map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return CheckIn(
      clientUuid: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}client_uuid'])!,
      qrToken: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}qr_token']),
      memberId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}member_id']),
      memberName: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}member_name']),
      sectionId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}section_id'])!,
      checkedAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}checked_at'])!,
      localResult: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}local_result'])!,
      localReason: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}local_reason']),
      syncStatus: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}sync_status'])!,
      serverResult: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}server_result']),
      serverReason: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}server_reason']),
      counted: attachedDatabase.typeMapping.read(DriftSqlType.bool, data['${effectivePrefix}counted']),
      mismatch: attachedDatabase.typeMapping.read(DriftSqlType.bool, data['${effectivePrefix}mismatch'])!,
      attempts: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}attempts'])!,
      lastError: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}last_error']),
    );
  }

  @override
  $CheckInsTable createAlias(String alias) {
    return $CheckInsTable(attachedDatabase, alias);
  }
}

class CheckIn extends DataClass implements Insertable<CheckIn> {
  final String clientUuid;
  final String? qrToken;
  final int? memberId;
  final String? memberName;
  final int sectionId;
  final DateTime checkedAt;

  /// What this device decided offline: allowed | denied (+ reason).
  final String localResult;
  final String? localReason;

  /// pending → created | duplicate | error.
  final String syncStatus;
  final String? serverResult;
  final String? serverReason;
  final bool? counted;
  final bool mismatch;
  final int attempts;
  final String? lastError;
  const CheckIn({
    required this.clientUuid,
    this.qrToken,
    this.memberId,
    this.memberName,
    required this.sectionId,
    required this.checkedAt,
    required this.localResult,
    this.localReason,
    required this.syncStatus,
    this.serverResult,
    this.serverReason,
    this.counted,
    required this.mismatch,
    required this.attempts,
    this.lastError,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    if (!nullToAbsent || qrToken != null) {
      map['qr_token'] = Variable<String>(qrToken);
    }
    if (!nullToAbsent || memberId != null) {
      map['member_id'] = Variable<int>(memberId);
    }
    if (!nullToAbsent || memberName != null) {
      map['member_name'] = Variable<String>(memberName);
    }
    map['section_id'] = Variable<int>(sectionId);
    map['checked_at'] = Variable<DateTime>(checkedAt);
    map['local_result'] = Variable<String>(localResult);
    if (!nullToAbsent || localReason != null) {
      map['local_reason'] = Variable<String>(localReason);
    }
    map['sync_status'] = Variable<String>(syncStatus);
    if (!nullToAbsent || serverResult != null) {
      map['server_result'] = Variable<String>(serverResult);
    }
    if (!nullToAbsent || serverReason != null) {
      map['server_reason'] = Variable<String>(serverReason);
    }
    if (!nullToAbsent || counted != null) {
      map['counted'] = Variable<bool>(counted);
    }
    map['mismatch'] = Variable<bool>(mismatch);
    map['attempts'] = Variable<int>(attempts);
    if (!nullToAbsent || lastError != null) {
      map['last_error'] = Variable<String>(lastError);
    }
    return map;
  }

  CheckInsCompanion toCompanion(bool nullToAbsent) {
    return CheckInsCompanion(
      clientUuid: Value(clientUuid),
      qrToken: qrToken == null && nullToAbsent ? const Value.absent() : Value(qrToken),
      memberId: memberId == null && nullToAbsent ? const Value.absent() : Value(memberId),
      memberName: memberName == null && nullToAbsent ? const Value.absent() : Value(memberName),
      sectionId: Value(sectionId),
      checkedAt: Value(checkedAt),
      localResult: Value(localResult),
      localReason: localReason == null && nullToAbsent ? const Value.absent() : Value(localReason),
      syncStatus: Value(syncStatus),
      serverResult: serverResult == null && nullToAbsent ? const Value.absent() : Value(serverResult),
      serverReason: serverReason == null && nullToAbsent ? const Value.absent() : Value(serverReason),
      counted: counted == null && nullToAbsent ? const Value.absent() : Value(counted),
      mismatch: Value(mismatch),
      attempts: Value(attempts),
      lastError: lastError == null && nullToAbsent ? const Value.absent() : Value(lastError),
    );
  }

  factory CheckIn.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return CheckIn(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      qrToken: serializer.fromJson<String?>(json['qrToken']),
      memberId: serializer.fromJson<int?>(json['memberId']),
      memberName: serializer.fromJson<String?>(json['memberName']),
      sectionId: serializer.fromJson<int>(json['sectionId']),
      checkedAt: serializer.fromJson<DateTime>(json['checkedAt']),
      localResult: serializer.fromJson<String>(json['localResult']),
      localReason: serializer.fromJson<String?>(json['localReason']),
      syncStatus: serializer.fromJson<String>(json['syncStatus']),
      serverResult: serializer.fromJson<String?>(json['serverResult']),
      serverReason: serializer.fromJson<String?>(json['serverReason']),
      counted: serializer.fromJson<bool?>(json['counted']),
      mismatch: serializer.fromJson<bool>(json['mismatch']),
      attempts: serializer.fromJson<int>(json['attempts']),
      lastError: serializer.fromJson<String?>(json['lastError']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'qrToken': serializer.toJson<String?>(qrToken),
      'memberId': serializer.toJson<int?>(memberId),
      'memberName': serializer.toJson<String?>(memberName),
      'sectionId': serializer.toJson<int>(sectionId),
      'checkedAt': serializer.toJson<DateTime>(checkedAt),
      'localResult': serializer.toJson<String>(localResult),
      'localReason': serializer.toJson<String?>(localReason),
      'syncStatus': serializer.toJson<String>(syncStatus),
      'serverResult': serializer.toJson<String?>(serverResult),
      'serverReason': serializer.toJson<String?>(serverReason),
      'counted': serializer.toJson<bool?>(counted),
      'mismatch': serializer.toJson<bool>(mismatch),
      'attempts': serializer.toJson<int>(attempts),
      'lastError': serializer.toJson<String?>(lastError),
    };
  }

  CheckIn copyWith({
    String? clientUuid,
    Value<String?> qrToken = const Value.absent(),
    Value<int?> memberId = const Value.absent(),
    Value<String?> memberName = const Value.absent(),
    int? sectionId,
    DateTime? checkedAt,
    String? localResult,
    Value<String?> localReason = const Value.absent(),
    String? syncStatus,
    Value<String?> serverResult = const Value.absent(),
    Value<String?> serverReason = const Value.absent(),
    Value<bool?> counted = const Value.absent(),
    bool? mismatch,
    int? attempts,
    Value<String?> lastError = const Value.absent(),
  }) => CheckIn(
    clientUuid: clientUuid ?? this.clientUuid,
    qrToken: qrToken.present ? qrToken.value : this.qrToken,
    memberId: memberId.present ? memberId.value : this.memberId,
    memberName: memberName.present ? memberName.value : this.memberName,
    sectionId: sectionId ?? this.sectionId,
    checkedAt: checkedAt ?? this.checkedAt,
    localResult: localResult ?? this.localResult,
    localReason: localReason.present ? localReason.value : this.localReason,
    syncStatus: syncStatus ?? this.syncStatus,
    serverResult: serverResult.present ? serverResult.value : this.serverResult,
    serverReason: serverReason.present ? serverReason.value : this.serverReason,
    counted: counted.present ? counted.value : this.counted,
    mismatch: mismatch ?? this.mismatch,
    attempts: attempts ?? this.attempts,
    lastError: lastError.present ? lastError.value : this.lastError,
  );
  CheckIn copyWithCompanion(CheckInsCompanion data) {
    return CheckIn(
      clientUuid: data.clientUuid.present ? data.clientUuid.value : this.clientUuid,
      qrToken: data.qrToken.present ? data.qrToken.value : this.qrToken,
      memberId: data.memberId.present ? data.memberId.value : this.memberId,
      memberName: data.memberName.present ? data.memberName.value : this.memberName,
      sectionId: data.sectionId.present ? data.sectionId.value : this.sectionId,
      checkedAt: data.checkedAt.present ? data.checkedAt.value : this.checkedAt,
      localResult: data.localResult.present ? data.localResult.value : this.localResult,
      localReason: data.localReason.present ? data.localReason.value : this.localReason,
      syncStatus: data.syncStatus.present ? data.syncStatus.value : this.syncStatus,
      serverResult: data.serverResult.present ? data.serverResult.value : this.serverResult,
      serverReason: data.serverReason.present ? data.serverReason.value : this.serverReason,
      counted: data.counted.present ? data.counted.value : this.counted,
      mismatch: data.mismatch.present ? data.mismatch.value : this.mismatch,
      attempts: data.attempts.present ? data.attempts.value : this.attempts,
      lastError: data.lastError.present ? data.lastError.value : this.lastError,
    );
  }

  @override
  String toString() {
    return (StringBuffer('CheckIn(')
          ..write('clientUuid: $clientUuid, ')
          ..write('qrToken: $qrToken, ')
          ..write('memberId: $memberId, ')
          ..write('memberName: $memberName, ')
          ..write('sectionId: $sectionId, ')
          ..write('checkedAt: $checkedAt, ')
          ..write('localResult: $localResult, ')
          ..write('localReason: $localReason, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('serverResult: $serverResult, ')
          ..write('serverReason: $serverReason, ')
          ..write('counted: $counted, ')
          ..write('mismatch: $mismatch, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    clientUuid,
    qrToken,
    memberId,
    memberName,
    sectionId,
    checkedAt,
    localResult,
    localReason,
    syncStatus,
    serverResult,
    serverReason,
    counted,
    mismatch,
    attempts,
    lastError,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is CheckIn &&
          other.clientUuid == this.clientUuid &&
          other.qrToken == this.qrToken &&
          other.memberId == this.memberId &&
          other.memberName == this.memberName &&
          other.sectionId == this.sectionId &&
          other.checkedAt == this.checkedAt &&
          other.localResult == this.localResult &&
          other.localReason == this.localReason &&
          other.syncStatus == this.syncStatus &&
          other.serverResult == this.serverResult &&
          other.serverReason == this.serverReason &&
          other.counted == this.counted &&
          other.mismatch == this.mismatch &&
          other.attempts == this.attempts &&
          other.lastError == this.lastError);
}

class CheckInsCompanion extends UpdateCompanion<CheckIn> {
  final Value<String> clientUuid;
  final Value<String?> qrToken;
  final Value<int?> memberId;
  final Value<String?> memberName;
  final Value<int> sectionId;
  final Value<DateTime> checkedAt;
  final Value<String> localResult;
  final Value<String?> localReason;
  final Value<String> syncStatus;
  final Value<String?> serverResult;
  final Value<String?> serverReason;
  final Value<bool?> counted;
  final Value<bool> mismatch;
  final Value<int> attempts;
  final Value<String?> lastError;
  final Value<int> rowid;
  const CheckInsCompanion({
    this.clientUuid = const Value.absent(),
    this.qrToken = const Value.absent(),
    this.memberId = const Value.absent(),
    this.memberName = const Value.absent(),
    this.sectionId = const Value.absent(),
    this.checkedAt = const Value.absent(),
    this.localResult = const Value.absent(),
    this.localReason = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.serverResult = const Value.absent(),
    this.serverReason = const Value.absent(),
    this.counted = const Value.absent(),
    this.mismatch = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  CheckInsCompanion.insert({
    required String clientUuid,
    this.qrToken = const Value.absent(),
    this.memberId = const Value.absent(),
    this.memberName = const Value.absent(),
    required int sectionId,
    required DateTime checkedAt,
    required String localResult,
    this.localReason = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.serverResult = const Value.absent(),
    this.serverReason = const Value.absent(),
    this.counted = const Value.absent(),
    this.mismatch = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       sectionId = Value(sectionId),
       checkedAt = Value(checkedAt),
       localResult = Value(localResult);
  static Insertable<CheckIn> custom({
    Expression<String>? clientUuid,
    Expression<String>? qrToken,
    Expression<int>? memberId,
    Expression<String>? memberName,
    Expression<int>? sectionId,
    Expression<DateTime>? checkedAt,
    Expression<String>? localResult,
    Expression<String>? localReason,
    Expression<String>? syncStatus,
    Expression<String>? serverResult,
    Expression<String>? serverReason,
    Expression<bool>? counted,
    Expression<bool>? mismatch,
    Expression<int>? attempts,
    Expression<String>? lastError,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (qrToken != null) 'qr_token': qrToken,
      if (memberId != null) 'member_id': memberId,
      if (memberName != null) 'member_name': memberName,
      if (sectionId != null) 'section_id': sectionId,
      if (checkedAt != null) 'checked_at': checkedAt,
      if (localResult != null) 'local_result': localResult,
      if (localReason != null) 'local_reason': localReason,
      if (syncStatus != null) 'sync_status': syncStatus,
      if (serverResult != null) 'server_result': serverResult,
      if (serverReason != null) 'server_reason': serverReason,
      if (counted != null) 'counted': counted,
      if (mismatch != null) 'mismatch': mismatch,
      if (attempts != null) 'attempts': attempts,
      if (lastError != null) 'last_error': lastError,
      if (rowid != null) 'rowid': rowid,
    });
  }

  CheckInsCompanion copyWith({
    Value<String>? clientUuid,
    Value<String?>? qrToken,
    Value<int?>? memberId,
    Value<String?>? memberName,
    Value<int>? sectionId,
    Value<DateTime>? checkedAt,
    Value<String>? localResult,
    Value<String?>? localReason,
    Value<String>? syncStatus,
    Value<String?>? serverResult,
    Value<String?>? serverReason,
    Value<bool?>? counted,
    Value<bool>? mismatch,
    Value<int>? attempts,
    Value<String?>? lastError,
    Value<int>? rowid,
  }) {
    return CheckInsCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      qrToken: qrToken ?? this.qrToken,
      memberId: memberId ?? this.memberId,
      memberName: memberName ?? this.memberName,
      sectionId: sectionId ?? this.sectionId,
      checkedAt: checkedAt ?? this.checkedAt,
      localResult: localResult ?? this.localResult,
      localReason: localReason ?? this.localReason,
      syncStatus: syncStatus ?? this.syncStatus,
      serverResult: serverResult ?? this.serverResult,
      serverReason: serverReason ?? this.serverReason,
      counted: counted ?? this.counted,
      mismatch: mismatch ?? this.mismatch,
      attempts: attempts ?? this.attempts,
      lastError: lastError ?? this.lastError,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (qrToken.present) {
      map['qr_token'] = Variable<String>(qrToken.value);
    }
    if (memberId.present) {
      map['member_id'] = Variable<int>(memberId.value);
    }
    if (memberName.present) {
      map['member_name'] = Variable<String>(memberName.value);
    }
    if (sectionId.present) {
      map['section_id'] = Variable<int>(sectionId.value);
    }
    if (checkedAt.present) {
      map['checked_at'] = Variable<DateTime>(checkedAt.value);
    }
    if (localResult.present) {
      map['local_result'] = Variable<String>(localResult.value);
    }
    if (localReason.present) {
      map['local_reason'] = Variable<String>(localReason.value);
    }
    if (syncStatus.present) {
      map['sync_status'] = Variable<String>(syncStatus.value);
    }
    if (serverResult.present) {
      map['server_result'] = Variable<String>(serverResult.value);
    }
    if (serverReason.present) {
      map['server_reason'] = Variable<String>(serverReason.value);
    }
    if (counted.present) {
      map['counted'] = Variable<bool>(counted.value);
    }
    if (mismatch.present) {
      map['mismatch'] = Variable<bool>(mismatch.value);
    }
    if (attempts.present) {
      map['attempts'] = Variable<int>(attempts.value);
    }
    if (lastError.present) {
      map['last_error'] = Variable<String>(lastError.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('CheckInsCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('qrToken: $qrToken, ')
          ..write('memberId: $memberId, ')
          ..write('memberName: $memberName, ')
          ..write('sectionId: $sectionId, ')
          ..write('checkedAt: $checkedAt, ')
          ..write('localResult: $localResult, ')
          ..write('localReason: $localReason, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('serverResult: $serverResult, ')
          ..write('serverReason: $serverReason, ')
          ..write('counted: $counted, ')
          ..write('mismatch: $mismatch, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $MembersTable members = $MembersTable(this);
  late final $SectionsTable sections = $SectionsTable(this);
  late final $CheckInsTable checkIns = $CheckInsTable(this);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables => allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [members, sections, checkIns];
}

typedef $$MembersTableCreateCompanionBuilder = MembersCompanion Function({
  Value<int> id,
  required String membershipNo,
  required String name,
  required String phone,
  required String gender,
  required int sectionId,
  required String qrToken,
  Value<String?> photoUrl,
  Value<bool> isActive,
  Value<String> subscriptionsJson,
});
typedef $$MembersTableUpdateCompanionBuilder = MembersCompanion Function({
  Value<int> id,
  Value<String> membershipNo,
  Value<String> name,
  Value<String> phone,
  Value<String> gender,
  Value<int> sectionId,
  Value<String> qrToken,
  Value<String?> photoUrl,
  Value<bool> isActive,
  Value<String> subscriptionsJson,
});

class $$MembersTableFilterComposer extends Composer<_$AppDatabase, $MembersTable> {
  $$MembersTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get membershipNo => $composableBuilder(column: $table.membershipNo, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get name => $composableBuilder(column: $table.name, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get gender => $composableBuilder(column: $table.gender, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get sectionId => $composableBuilder(column: $table.sectionId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get photoUrl => $composableBuilder(column: $table.photoUrl, builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get isActive => $composableBuilder(column: $table.isActive, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get subscriptionsJson =>
      $composableBuilder(column: $table.subscriptionsJson, builder: (column) => ColumnFilters(column));
}

class $$MembersTableOrderingComposer extends Composer<_$AppDatabase, $MembersTable> {
  $$MembersTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get membershipNo => $composableBuilder(column: $table.membershipNo, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get name => $composableBuilder(column: $table.name, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get gender => $composableBuilder(column: $table.gender, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get sectionId => $composableBuilder(column: $table.sectionId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get photoUrl => $composableBuilder(column: $table.photoUrl, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get isActive => $composableBuilder(column: $table.isActive, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get subscriptionsJson =>
      $composableBuilder(column: $table.subscriptionsJson, builder: (column) => ColumnOrderings(column));
}

class $$MembersTableAnnotationComposer extends Composer<_$AppDatabase, $MembersTable> {
  $$MembersTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id => $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get membershipNo => $composableBuilder(column: $table.membershipNo, builder: (column) => column);

  GeneratedColumn<String> get name => $composableBuilder(column: $table.name, builder: (column) => column);

  GeneratedColumn<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => column);

  GeneratedColumn<String> get gender => $composableBuilder(column: $table.gender, builder: (column) => column);

  GeneratedColumn<int> get sectionId => $composableBuilder(column: $table.sectionId, builder: (column) => column);

  GeneratedColumn<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => column);

  GeneratedColumn<String> get photoUrl => $composableBuilder(column: $table.photoUrl, builder: (column) => column);

  GeneratedColumn<bool> get isActive => $composableBuilder(column: $table.isActive, builder: (column) => column);

  GeneratedColumn<String> get subscriptionsJson => $composableBuilder(column: $table.subscriptionsJson, builder: (column) => column);
}

class $$MembersTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $MembersTable,
          Member,
          $$MembersTableFilterComposer,
          $$MembersTableOrderingComposer,
          $$MembersTableAnnotationComposer,
          $$MembersTableCreateCompanionBuilder,
          $$MembersTableUpdateCompanionBuilder,
          (Member, BaseReferences<_$AppDatabase, $MembersTable, Member>),
          Member,
          PrefetchHooks Function()
        > {
  $$MembersTableTableManager(_$AppDatabase db, $MembersTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$MembersTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$MembersTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$MembersTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> membershipNo = const Value.absent(),
                Value<String> name = const Value.absent(),
                Value<String> phone = const Value.absent(),
                Value<String> gender = const Value.absent(),
                Value<int> sectionId = const Value.absent(),
                Value<String> qrToken = const Value.absent(),
                Value<String?> photoUrl = const Value.absent(),
                Value<bool> isActive = const Value.absent(),
                Value<String> subscriptionsJson = const Value.absent(),
              }) => MembersCompanion(
                id: id,
                membershipNo: membershipNo,
                name: name,
                phone: phone,
                gender: gender,
                sectionId: sectionId,
                qrToken: qrToken,
                photoUrl: photoUrl,
                isActive: isActive,
                subscriptionsJson: subscriptionsJson,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String membershipNo,
                required String name,
                required String phone,
                required String gender,
                required int sectionId,
                required String qrToken,
                Value<String?> photoUrl = const Value.absent(),
                Value<bool> isActive = const Value.absent(),
                Value<String> subscriptionsJson = const Value.absent(),
              }) => MembersCompanion.insert(
                id: id,
                membershipNo: membershipNo,
                name: name,
                phone: phone,
                gender: gender,
                sectionId: sectionId,
                qrToken: qrToken,
                photoUrl: photoUrl,
                isActive: isActive,
                subscriptionsJson: subscriptionsJson,
              ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable<$MembersTable, Member>(table), BaseReferences<_$AppDatabase, $MembersTable, Member>(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$MembersTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $MembersTable,
      Member,
      $$MembersTableFilterComposer,
      $$MembersTableOrderingComposer,
      $$MembersTableAnnotationComposer,
      $$MembersTableCreateCompanionBuilder,
      $$MembersTableUpdateCompanionBuilder,
      (Member, BaseReferences<_$AppDatabase, $MembersTable, Member>),
      Member,
      PrefetchHooks Function()
    >;
typedef $$SectionsTableCreateCompanionBuilder = SectionsCompanion Function({
  Value<int> id,
  required String name,
  required String kind,
  required String hoursJson,
});
typedef $$SectionsTableUpdateCompanionBuilder = SectionsCompanion Function({
  Value<int> id,
  Value<String> name,
  Value<String> kind,
  Value<String> hoursJson,
});

class $$SectionsTableFilterComposer extends Composer<_$AppDatabase, $SectionsTable> {
  $$SectionsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get name => $composableBuilder(column: $table.name, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get kind => $composableBuilder(column: $table.kind, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get hoursJson => $composableBuilder(column: $table.hoursJson, builder: (column) => ColumnFilters(column));
}

class $$SectionsTableOrderingComposer extends Composer<_$AppDatabase, $SectionsTable> {
  $$SectionsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get name => $composableBuilder(column: $table.name, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get kind => $composableBuilder(column: $table.kind, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get hoursJson => $composableBuilder(column: $table.hoursJson, builder: (column) => ColumnOrderings(column));
}

class $$SectionsTableAnnotationComposer extends Composer<_$AppDatabase, $SectionsTable> {
  $$SectionsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id => $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get name => $composableBuilder(column: $table.name, builder: (column) => column);

  GeneratedColumn<String> get kind => $composableBuilder(column: $table.kind, builder: (column) => column);

  GeneratedColumn<String> get hoursJson => $composableBuilder(column: $table.hoursJson, builder: (column) => column);
}

class $$SectionsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $SectionsTable,
          Section,
          $$SectionsTableFilterComposer,
          $$SectionsTableOrderingComposer,
          $$SectionsTableAnnotationComposer,
          $$SectionsTableCreateCompanionBuilder,
          $$SectionsTableUpdateCompanionBuilder,
          (Section, BaseReferences<_$AppDatabase, $SectionsTable, Section>),
          Section,
          PrefetchHooks Function()
        > {
  $$SectionsTableTableManager(_$AppDatabase db, $SectionsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$SectionsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$SectionsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$SectionsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<String> name = const Value.absent(),
            Value<String> kind = const Value.absent(),
            Value<String> hoursJson = const Value.absent(),
          }) => SectionsCompanion(id: id, name: name, kind: kind, hoursJson: hoursJson),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required String name,
            required String kind,
            required String hoursJson,
          }) => SectionsCompanion.insert(id: id, name: name, kind: kind, hoursJson: hoursJson),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (e.readTable<$SectionsTable, Section>(table), BaseReferences<_$AppDatabase, $SectionsTable, Section>(db, table, e)),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$SectionsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $SectionsTable,
      Section,
      $$SectionsTableFilterComposer,
      $$SectionsTableOrderingComposer,
      $$SectionsTableAnnotationComposer,
      $$SectionsTableCreateCompanionBuilder,
      $$SectionsTableUpdateCompanionBuilder,
      (Section, BaseReferences<_$AppDatabase, $SectionsTable, Section>),
      Section,
      PrefetchHooks Function()
    >;
typedef $$CheckInsTableCreateCompanionBuilder = CheckInsCompanion Function({
  required String clientUuid,
  Value<String?> qrToken,
  Value<int?> memberId,
  Value<String?> memberName,
  required int sectionId,
  required DateTime checkedAt,
  required String localResult,
  Value<String?> localReason,
  Value<String> syncStatus,
  Value<String?> serverResult,
  Value<String?> serverReason,
  Value<bool?> counted,
  Value<bool> mismatch,
  Value<int> attempts,
  Value<String?> lastError,
  Value<int> rowid,
});
typedef $$CheckInsTableUpdateCompanionBuilder = CheckInsCompanion Function({
  Value<String> clientUuid,
  Value<String?> qrToken,
  Value<int?> memberId,
  Value<String?> memberName,
  Value<int> sectionId,
  Value<DateTime> checkedAt,
  Value<String> localResult,
  Value<String?> localReason,
  Value<String> syncStatus,
  Value<String?> serverResult,
  Value<String?> serverReason,
  Value<bool?> counted,
  Value<bool> mismatch,
  Value<int> attempts,
  Value<String?> lastError,
  Value<int> rowid,
});

class $$CheckInsTableFilterComposer extends Composer<_$AppDatabase, $CheckInsTable> {
  $$CheckInsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get memberId => $composableBuilder(column: $table.memberId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get memberName => $composableBuilder(column: $table.memberName, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get sectionId => $composableBuilder(column: $table.sectionId, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get checkedAt => $composableBuilder(column: $table.checkedAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get localResult => $composableBuilder(column: $table.localResult, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get localReason => $composableBuilder(column: $table.localReason, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get syncStatus => $composableBuilder(column: $table.syncStatus, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get serverResult => $composableBuilder(column: $table.serverResult, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get serverReason => $composableBuilder(column: $table.serverReason, builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get counted => $composableBuilder(column: $table.counted, builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get mismatch => $composableBuilder(column: $table.mismatch, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => ColumnFilters(column));
}

class $$CheckInsTableOrderingComposer extends Composer<_$AppDatabase, $CheckInsTable> {
  $$CheckInsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get memberId => $composableBuilder(column: $table.memberId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get memberName => $composableBuilder(column: $table.memberName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get sectionId => $composableBuilder(column: $table.sectionId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get checkedAt => $composableBuilder(column: $table.checkedAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get localResult => $composableBuilder(column: $table.localResult, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get localReason => $composableBuilder(column: $table.localReason, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get syncStatus => $composableBuilder(column: $table.syncStatus, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get serverResult => $composableBuilder(column: $table.serverResult, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get serverReason => $composableBuilder(column: $table.serverReason, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get counted => $composableBuilder(column: $table.counted, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get mismatch => $composableBuilder(column: $table.mismatch, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => ColumnOrderings(column));
}

class $$CheckInsTableAnnotationComposer extends Composer<_$AppDatabase, $CheckInsTable> {
  $$CheckInsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => column);

  GeneratedColumn<String> get qrToken => $composableBuilder(column: $table.qrToken, builder: (column) => column);

  GeneratedColumn<int> get memberId => $composableBuilder(column: $table.memberId, builder: (column) => column);

  GeneratedColumn<String> get memberName => $composableBuilder(column: $table.memberName, builder: (column) => column);

  GeneratedColumn<int> get sectionId => $composableBuilder(column: $table.sectionId, builder: (column) => column);

  GeneratedColumn<DateTime> get checkedAt => $composableBuilder(column: $table.checkedAt, builder: (column) => column);

  GeneratedColumn<String> get localResult => $composableBuilder(column: $table.localResult, builder: (column) => column);

  GeneratedColumn<String> get localReason => $composableBuilder(column: $table.localReason, builder: (column) => column);

  GeneratedColumn<String> get syncStatus => $composableBuilder(column: $table.syncStatus, builder: (column) => column);

  GeneratedColumn<String> get serverResult => $composableBuilder(column: $table.serverResult, builder: (column) => column);

  GeneratedColumn<String> get serverReason => $composableBuilder(column: $table.serverReason, builder: (column) => column);

  GeneratedColumn<bool> get counted => $composableBuilder(column: $table.counted, builder: (column) => column);

  GeneratedColumn<bool> get mismatch => $composableBuilder(column: $table.mismatch, builder: (column) => column);

  GeneratedColumn<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => column);

  GeneratedColumn<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => column);
}

class $$CheckInsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $CheckInsTable,
          CheckIn,
          $$CheckInsTableFilterComposer,
          $$CheckInsTableOrderingComposer,
          $$CheckInsTableAnnotationComposer,
          $$CheckInsTableCreateCompanionBuilder,
          $$CheckInsTableUpdateCompanionBuilder,
          (CheckIn, BaseReferences<_$AppDatabase, $CheckInsTable, CheckIn>),
          CheckIn,
          PrefetchHooks Function()
        > {
  $$CheckInsTableTableManager(_$AppDatabase db, $CheckInsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$CheckInsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$CheckInsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$CheckInsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<String?> qrToken = const Value.absent(),
                Value<int?> memberId = const Value.absent(),
                Value<String?> memberName = const Value.absent(),
                Value<int> sectionId = const Value.absent(),
                Value<DateTime> checkedAt = const Value.absent(),
                Value<String> localResult = const Value.absent(),
                Value<String?> localReason = const Value.absent(),
                Value<String> syncStatus = const Value.absent(),
                Value<String?> serverResult = const Value.absent(),
                Value<String?> serverReason = const Value.absent(),
                Value<bool?> counted = const Value.absent(),
                Value<bool> mismatch = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => CheckInsCompanion(
                clientUuid: clientUuid,
                qrToken: qrToken,
                memberId: memberId,
                memberName: memberName,
                sectionId: sectionId,
                checkedAt: checkedAt,
                localResult: localResult,
                localReason: localReason,
                syncStatus: syncStatus,
                serverResult: serverResult,
                serverReason: serverReason,
                counted: counted,
                mismatch: mismatch,
                attempts: attempts,
                lastError: lastError,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                Value<String?> qrToken = const Value.absent(),
                Value<int?> memberId = const Value.absent(),
                Value<String?> memberName = const Value.absent(),
                required int sectionId,
                required DateTime checkedAt,
                required String localResult,
                Value<String?> localReason = const Value.absent(),
                Value<String> syncStatus = const Value.absent(),
                Value<String?> serverResult = const Value.absent(),
                Value<String?> serverReason = const Value.absent(),
                Value<bool?> counted = const Value.absent(),
                Value<bool> mismatch = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => CheckInsCompanion.insert(
                clientUuid: clientUuid,
                qrToken: qrToken,
                memberId: memberId,
                memberName: memberName,
                sectionId: sectionId,
                checkedAt: checkedAt,
                localResult: localResult,
                localReason: localReason,
                syncStatus: syncStatus,
                serverResult: serverResult,
                serverReason: serverReason,
                counted: counted,
                mismatch: mismatch,
                attempts: attempts,
                lastError: lastError,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (e.readTable<$CheckInsTable, CheckIn>(table), BaseReferences<_$AppDatabase, $CheckInsTable, CheckIn>(db, table, e)),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$CheckInsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $CheckInsTable,
      CheckIn,
      $$CheckInsTableFilterComposer,
      $$CheckInsTableOrderingComposer,
      $$CheckInsTableAnnotationComposer,
      $$CheckInsTableCreateCompanionBuilder,
      $$CheckInsTableUpdateCompanionBuilder,
      (CheckIn, BaseReferences<_$AppDatabase, $CheckInsTable, CheckIn>),
      CheckIn,
      PrefetchHooks Function()
    >;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$MembersTableTableManager get members => $$MembersTableTableManager(_db, _db.members);
  $$SectionsTableTableManager get sections => $$SectionsTableTableManager(_db, _db.sections);
  $$CheckInsTableTableManager get checkIns => $$CheckInsTableTableManager(_db, _db.checkIns);
}
