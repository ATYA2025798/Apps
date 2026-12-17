// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $RouteSubscribersTable extends RouteSubscribers with TableInfo<$RouteSubscribersTable, RouteSubscriber> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $RouteSubscribersTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>('id', aliasedName, false, type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _accountNoMeta = const VerificationMeta('accountNo');
  @override
  late final GeneratedColumn<String> accountNo = GeneratedColumn<String>(
    'account_no',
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
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _addressMeta = const VerificationMeta('address');
  @override
  late final GeneratedColumn<String> address = GeneratedColumn<String>(
    'address',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _lineIdMeta = const VerificationMeta('lineId');
  @override
  late final GeneratedColumn<int> lineId = GeneratedColumn<int>(
    'line_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _lineNameMeta = const VerificationMeta('lineName');
  @override
  late final GeneratedColumn<String> lineName = GeneratedColumn<String>(
    'line_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
    defaultValue: const Constant(''),
  );
  static const VerificationMeta _lineOrderMeta = const VerificationMeta('lineOrder');
  @override
  late final GeneratedColumn<int> lineOrder = GeneratedColumn<int>(
    'line_order',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _routeOrderMeta = const VerificationMeta('routeOrder');
  @override
  late final GeneratedColumn<int> routeOrder = GeneratedColumn<int>(
    'route_order',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _categoryMeta = const VerificationMeta('category');
  @override
  late final GeneratedColumn<String> category = GeneratedColumn<String>(
    'category',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _billingTypeMeta = const VerificationMeta('billingType');
  @override
  late final GeneratedColumn<String> billingType = GeneratedColumn<String>(
    'billing_type',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _amperesMeta = const VerificationMeta('amperes');
  @override
  late final GeneratedColumn<int> amperes = GeneratedColumn<int>(
    'amperes',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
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
  static const VerificationMeta _meterIdMeta = const VerificationMeta('meterId');
  @override
  late final GeneratedColumn<int> meterId = GeneratedColumn<int>(
    'meter_id',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _meterSerialMeta = const VerificationMeta('meterSerial');
  @override
  late final GeneratedColumn<String> meterSerial = GeneratedColumn<String>(
    'meter_serial',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _meterDigitsMeta = const VerificationMeta('meterDigits');
  @override
  late final GeneratedColumn<int> meterDigits = GeneratedColumn<int>(
    'meter_digits',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(6),
  );
  static const VerificationMeta _lastValueMeta = const VerificationMeta('lastValue');
  @override
  late final GeneratedColumn<int> lastValue = GeneratedColumn<int>(
    'last_value',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _lastReadAtMeta = const VerificationMeta('lastReadAt');
  @override
  late final GeneratedColumn<DateTime> lastReadAt = GeneratedColumn<DateTime>(
    'last_read_at',
    aliasedName,
    true,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _lastFlagMeta = const VerificationMeta('lastFlag');
  @override
  late final GeneratedColumn<String> lastFlag = GeneratedColumn<String>(
    'last_flag',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _balanceMinorMeta = const VerificationMeta('balanceMinor');
  @override
  late final GeneratedColumn<int> balanceMinor = GeneratedColumn<int>(
    'balance_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _openBillsMeta = const VerificationMeta('openBills');
  @override
  late final GeneratedColumn<int> openBills = GeneratedColumn<int>(
    'open_bills',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
  );
  static const VerificationMeta _pendingOrderMeta = const VerificationMeta('pendingOrder');
  @override
  late final GeneratedColumn<String> pendingOrder = GeneratedColumn<String>(
    'pending_order',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    accountNo,
    name,
    phone,
    address,
    lineId,
    lineName,
    lineOrder,
    routeOrder,
    category,
    billingType,
    amperes,
    status,
    meterId,
    meterSerial,
    meterDigits,
    lastValue,
    lastReadAt,
    lastFlag,
    balanceMinor,
    openBills,
    pendingOrder,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'route_subscribers';
  @override
  VerificationContext validateIntegrity(Insertable<RouteSubscriber> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('account_no')) {
      context.handle(_accountNoMeta, accountNo.isAcceptableOrUnknown(data['account_no']!, _accountNoMeta));
    } else if (isInserting) {
      context.missing(_accountNoMeta);
    }
    if (data.containsKey('name')) {
      context.handle(_nameMeta, name.isAcceptableOrUnknown(data['name']!, _nameMeta));
    } else if (isInserting) {
      context.missing(_nameMeta);
    }
    if (data.containsKey('phone')) {
      context.handle(_phoneMeta, phone.isAcceptableOrUnknown(data['phone']!, _phoneMeta));
    }
    if (data.containsKey('address')) {
      context.handle(_addressMeta, address.isAcceptableOrUnknown(data['address']!, _addressMeta));
    }
    if (data.containsKey('line_id')) {
      context.handle(_lineIdMeta, lineId.isAcceptableOrUnknown(data['line_id']!, _lineIdMeta));
    } else if (isInserting) {
      context.missing(_lineIdMeta);
    }
    if (data.containsKey('line_name')) {
      context.handle(_lineNameMeta, lineName.isAcceptableOrUnknown(data['line_name']!, _lineNameMeta));
    }
    if (data.containsKey('line_order')) {
      context.handle(_lineOrderMeta, lineOrder.isAcceptableOrUnknown(data['line_order']!, _lineOrderMeta));
    }
    if (data.containsKey('route_order')) {
      context.handle(_routeOrderMeta, routeOrder.isAcceptableOrUnknown(data['route_order']!, _routeOrderMeta));
    }
    if (data.containsKey('category')) {
      context.handle(_categoryMeta, category.isAcceptableOrUnknown(data['category']!, _categoryMeta));
    } else if (isInserting) {
      context.missing(_categoryMeta);
    }
    if (data.containsKey('billing_type')) {
      context.handle(_billingTypeMeta, billingType.isAcceptableOrUnknown(data['billing_type']!, _billingTypeMeta));
    } else if (isInserting) {
      context.missing(_billingTypeMeta);
    }
    if (data.containsKey('amperes')) {
      context.handle(_amperesMeta, amperes.isAcceptableOrUnknown(data['amperes']!, _amperesMeta));
    }
    if (data.containsKey('status')) {
      context.handle(_statusMeta, status.isAcceptableOrUnknown(data['status']!, _statusMeta));
    } else if (isInserting) {
      context.missing(_statusMeta);
    }
    if (data.containsKey('meter_id')) {
      context.handle(_meterIdMeta, meterId.isAcceptableOrUnknown(data['meter_id']!, _meterIdMeta));
    }
    if (data.containsKey('meter_serial')) {
      context.handle(_meterSerialMeta, meterSerial.isAcceptableOrUnknown(data['meter_serial']!, _meterSerialMeta));
    }
    if (data.containsKey('meter_digits')) {
      context.handle(_meterDigitsMeta, meterDigits.isAcceptableOrUnknown(data['meter_digits']!, _meterDigitsMeta));
    }
    if (data.containsKey('last_value')) {
      context.handle(_lastValueMeta, lastValue.isAcceptableOrUnknown(data['last_value']!, _lastValueMeta));
    }
    if (data.containsKey('last_read_at')) {
      context.handle(_lastReadAtMeta, lastReadAt.isAcceptableOrUnknown(data['last_read_at']!, _lastReadAtMeta));
    }
    if (data.containsKey('last_flag')) {
      context.handle(_lastFlagMeta, lastFlag.isAcceptableOrUnknown(data['last_flag']!, _lastFlagMeta));
    }
    if (data.containsKey('balance_minor')) {
      context.handle(_balanceMinorMeta, balanceMinor.isAcceptableOrUnknown(data['balance_minor']!, _balanceMinorMeta));
    }
    if (data.containsKey('open_bills')) {
      context.handle(_openBillsMeta, openBills.isAcceptableOrUnknown(data['open_bills']!, _openBillsMeta));
    }
    if (data.containsKey('pending_order')) {
      context.handle(_pendingOrderMeta, pendingOrder.isAcceptableOrUnknown(data['pending_order']!, _pendingOrderMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  RouteSubscriber map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return RouteSubscriber(
      id: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      accountNo: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}account_no'])!,
      name: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}name'])!,
      phone: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}phone']),
      address: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}address']),
      lineId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}line_id'])!,
      lineName: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}line_name'])!,
      lineOrder: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}line_order'])!,
      routeOrder: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}route_order'])!,
      category: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}category'])!,
      billingType: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}billing_type'])!,
      amperes: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}amperes']),
      status: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}status'])!,
      meterId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}meter_id']),
      meterSerial: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}meter_serial']),
      meterDigits: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}meter_digits'])!,
      lastValue: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}last_value']),
      lastReadAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}last_read_at']),
      lastFlag: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}last_flag']),
      balanceMinor: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}balance_minor'])!,
      openBills: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}open_bills'])!,
      pendingOrder: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}pending_order']),
    );
  }

  @override
  $RouteSubscribersTable createAlias(String alias) {
    return $RouteSubscribersTable(attachedDatabase, alias);
  }
}

class RouteSubscriber extends DataClass implements Insertable<RouteSubscriber> {
  final int id;
  final String accountNo;
  final String name;
  final String? phone;
  final String? address;
  final int lineId;
  final String lineName;
  final int lineOrder;
  final int routeOrder;
  final String category;
  final String billingType;
  final int? amperes;
  final String status;
  final int? meterId;
  final String? meterSerial;
  final int meterDigits;
  final int? lastValue;
  final DateTime? lastReadAt;
  final String? lastFlag;
  final int balanceMinor;
  final int openBills;
  final String? pendingOrder;
  const RouteSubscriber({
    required this.id,
    required this.accountNo,
    required this.name,
    this.phone,
    this.address,
    required this.lineId,
    required this.lineName,
    required this.lineOrder,
    required this.routeOrder,
    required this.category,
    required this.billingType,
    this.amperes,
    required this.status,
    this.meterId,
    this.meterSerial,
    required this.meterDigits,
    this.lastValue,
    this.lastReadAt,
    this.lastFlag,
    required this.balanceMinor,
    required this.openBills,
    this.pendingOrder,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['account_no'] = Variable<String>(accountNo);
    map['name'] = Variable<String>(name);
    if (!nullToAbsent || phone != null) {
      map['phone'] = Variable<String>(phone);
    }
    if (!nullToAbsent || address != null) {
      map['address'] = Variable<String>(address);
    }
    map['line_id'] = Variable<int>(lineId);
    map['line_name'] = Variable<String>(lineName);
    map['line_order'] = Variable<int>(lineOrder);
    map['route_order'] = Variable<int>(routeOrder);
    map['category'] = Variable<String>(category);
    map['billing_type'] = Variable<String>(billingType);
    if (!nullToAbsent || amperes != null) {
      map['amperes'] = Variable<int>(amperes);
    }
    map['status'] = Variable<String>(status);
    if (!nullToAbsent || meterId != null) {
      map['meter_id'] = Variable<int>(meterId);
    }
    if (!nullToAbsent || meterSerial != null) {
      map['meter_serial'] = Variable<String>(meterSerial);
    }
    map['meter_digits'] = Variable<int>(meterDigits);
    if (!nullToAbsent || lastValue != null) {
      map['last_value'] = Variable<int>(lastValue);
    }
    if (!nullToAbsent || lastReadAt != null) {
      map['last_read_at'] = Variable<DateTime>(lastReadAt);
    }
    if (!nullToAbsent || lastFlag != null) {
      map['last_flag'] = Variable<String>(lastFlag);
    }
    map['balance_minor'] = Variable<int>(balanceMinor);
    map['open_bills'] = Variable<int>(openBills);
    if (!nullToAbsent || pendingOrder != null) {
      map['pending_order'] = Variable<String>(pendingOrder);
    }
    return map;
  }

  RouteSubscribersCompanion toCompanion(bool nullToAbsent) {
    return RouteSubscribersCompanion(
      id: Value(id),
      accountNo: Value(accountNo),
      name: Value(name),
      phone: phone == null && nullToAbsent ? const Value.absent() : Value(phone),
      address: address == null && nullToAbsent ? const Value.absent() : Value(address),
      lineId: Value(lineId),
      lineName: Value(lineName),
      lineOrder: Value(lineOrder),
      routeOrder: Value(routeOrder),
      category: Value(category),
      billingType: Value(billingType),
      amperes: amperes == null && nullToAbsent ? const Value.absent() : Value(amperes),
      status: Value(status),
      meterId: meterId == null && nullToAbsent ? const Value.absent() : Value(meterId),
      meterSerial: meterSerial == null && nullToAbsent ? const Value.absent() : Value(meterSerial),
      meterDigits: Value(meterDigits),
      lastValue: lastValue == null && nullToAbsent ? const Value.absent() : Value(lastValue),
      lastReadAt: lastReadAt == null && nullToAbsent ? const Value.absent() : Value(lastReadAt),
      lastFlag: lastFlag == null && nullToAbsent ? const Value.absent() : Value(lastFlag),
      balanceMinor: Value(balanceMinor),
      openBills: Value(openBills),
      pendingOrder: pendingOrder == null && nullToAbsent ? const Value.absent() : Value(pendingOrder),
    );
  }

  factory RouteSubscriber.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return RouteSubscriber(
      id: serializer.fromJson<int>(json['id']),
      accountNo: serializer.fromJson<String>(json['accountNo']),
      name: serializer.fromJson<String>(json['name']),
      phone: serializer.fromJson<String?>(json['phone']),
      address: serializer.fromJson<String?>(json['address']),
      lineId: serializer.fromJson<int>(json['lineId']),
      lineName: serializer.fromJson<String>(json['lineName']),
      lineOrder: serializer.fromJson<int>(json['lineOrder']),
      routeOrder: serializer.fromJson<int>(json['routeOrder']),
      category: serializer.fromJson<String>(json['category']),
      billingType: serializer.fromJson<String>(json['billingType']),
      amperes: serializer.fromJson<int?>(json['amperes']),
      status: serializer.fromJson<String>(json['status']),
      meterId: serializer.fromJson<int?>(json['meterId']),
      meterSerial: serializer.fromJson<String?>(json['meterSerial']),
      meterDigits: serializer.fromJson<int>(json['meterDigits']),
      lastValue: serializer.fromJson<int?>(json['lastValue']),
      lastReadAt: serializer.fromJson<DateTime?>(json['lastReadAt']),
      lastFlag: serializer.fromJson<String?>(json['lastFlag']),
      balanceMinor: serializer.fromJson<int>(json['balanceMinor']),
      openBills: serializer.fromJson<int>(json['openBills']),
      pendingOrder: serializer.fromJson<String?>(json['pendingOrder']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'accountNo': serializer.toJson<String>(accountNo),
      'name': serializer.toJson<String>(name),
      'phone': serializer.toJson<String?>(phone),
      'address': serializer.toJson<String?>(address),
      'lineId': serializer.toJson<int>(lineId),
      'lineName': serializer.toJson<String>(lineName),
      'lineOrder': serializer.toJson<int>(lineOrder),
      'routeOrder': serializer.toJson<int>(routeOrder),
      'category': serializer.toJson<String>(category),
      'billingType': serializer.toJson<String>(billingType),
      'amperes': serializer.toJson<int?>(amperes),
      'status': serializer.toJson<String>(status),
      'meterId': serializer.toJson<int?>(meterId),
      'meterSerial': serializer.toJson<String?>(meterSerial),
      'meterDigits': serializer.toJson<int>(meterDigits),
      'lastValue': serializer.toJson<int?>(lastValue),
      'lastReadAt': serializer.toJson<DateTime?>(lastReadAt),
      'lastFlag': serializer.toJson<String?>(lastFlag),
      'balanceMinor': serializer.toJson<int>(balanceMinor),
      'openBills': serializer.toJson<int>(openBills),
      'pendingOrder': serializer.toJson<String?>(pendingOrder),
    };
  }

  RouteSubscriber copyWith({
    int? id,
    String? accountNo,
    String? name,
    Value<String?> phone = const Value.absent(),
    Value<String?> address = const Value.absent(),
    int? lineId,
    String? lineName,
    int? lineOrder,
    int? routeOrder,
    String? category,
    String? billingType,
    Value<int?> amperes = const Value.absent(),
    String? status,
    Value<int?> meterId = const Value.absent(),
    Value<String?> meterSerial = const Value.absent(),
    int? meterDigits,
    Value<int?> lastValue = const Value.absent(),
    Value<DateTime?> lastReadAt = const Value.absent(),
    Value<String?> lastFlag = const Value.absent(),
    int? balanceMinor,
    int? openBills,
    Value<String?> pendingOrder = const Value.absent(),
  }) => RouteSubscriber(
    id: id ?? this.id,
    accountNo: accountNo ?? this.accountNo,
    name: name ?? this.name,
    phone: phone.present ? phone.value : this.phone,
    address: address.present ? address.value : this.address,
    lineId: lineId ?? this.lineId,
    lineName: lineName ?? this.lineName,
    lineOrder: lineOrder ?? this.lineOrder,
    routeOrder: routeOrder ?? this.routeOrder,
    category: category ?? this.category,
    billingType: billingType ?? this.billingType,
    amperes: amperes.present ? amperes.value : this.amperes,
    status: status ?? this.status,
    meterId: meterId.present ? meterId.value : this.meterId,
    meterSerial: meterSerial.present ? meterSerial.value : this.meterSerial,
    meterDigits: meterDigits ?? this.meterDigits,
    lastValue: lastValue.present ? lastValue.value : this.lastValue,
    lastReadAt: lastReadAt.present ? lastReadAt.value : this.lastReadAt,
    lastFlag: lastFlag.present ? lastFlag.value : this.lastFlag,
    balanceMinor: balanceMinor ?? this.balanceMinor,
    openBills: openBills ?? this.openBills,
    pendingOrder: pendingOrder.present ? pendingOrder.value : this.pendingOrder,
  );
  RouteSubscriber copyWithCompanion(RouteSubscribersCompanion data) {
    return RouteSubscriber(
      id: data.id.present ? data.id.value : this.id,
      accountNo: data.accountNo.present ? data.accountNo.value : this.accountNo,
      name: data.name.present ? data.name.value : this.name,
      phone: data.phone.present ? data.phone.value : this.phone,
      address: data.address.present ? data.address.value : this.address,
      lineId: data.lineId.present ? data.lineId.value : this.lineId,
      lineName: data.lineName.present ? data.lineName.value : this.lineName,
      lineOrder: data.lineOrder.present ? data.lineOrder.value : this.lineOrder,
      routeOrder: data.routeOrder.present ? data.routeOrder.value : this.routeOrder,
      category: data.category.present ? data.category.value : this.category,
      billingType: data.billingType.present ? data.billingType.value : this.billingType,
      amperes: data.amperes.present ? data.amperes.value : this.amperes,
      status: data.status.present ? data.status.value : this.status,
      meterId: data.meterId.present ? data.meterId.value : this.meterId,
      meterSerial: data.meterSerial.present ? data.meterSerial.value : this.meterSerial,
      meterDigits: data.meterDigits.present ? data.meterDigits.value : this.meterDigits,
      lastValue: data.lastValue.present ? data.lastValue.value : this.lastValue,
      lastReadAt: data.lastReadAt.present ? data.lastReadAt.value : this.lastReadAt,
      lastFlag: data.lastFlag.present ? data.lastFlag.value : this.lastFlag,
      balanceMinor: data.balanceMinor.present ? data.balanceMinor.value : this.balanceMinor,
      openBills: data.openBills.present ? data.openBills.value : this.openBills,
      pendingOrder: data.pendingOrder.present ? data.pendingOrder.value : this.pendingOrder,
    );
  }

  @override
  String toString() {
    return (StringBuffer('RouteSubscriber(')
          ..write('id: $id, ')
          ..write('accountNo: $accountNo, ')
          ..write('name: $name, ')
          ..write('phone: $phone, ')
          ..write('address: $address, ')
          ..write('lineId: $lineId, ')
          ..write('lineName: $lineName, ')
          ..write('lineOrder: $lineOrder, ')
          ..write('routeOrder: $routeOrder, ')
          ..write('category: $category, ')
          ..write('billingType: $billingType, ')
          ..write('amperes: $amperes, ')
          ..write('status: $status, ')
          ..write('meterId: $meterId, ')
          ..write('meterSerial: $meterSerial, ')
          ..write('meterDigits: $meterDigits, ')
          ..write('lastValue: $lastValue, ')
          ..write('lastReadAt: $lastReadAt, ')
          ..write('lastFlag: $lastFlag, ')
          ..write('balanceMinor: $balanceMinor, ')
          ..write('openBills: $openBills, ')
          ..write('pendingOrder: $pendingOrder')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hashAll([
    id,
    accountNo,
    name,
    phone,
    address,
    lineId,
    lineName,
    lineOrder,
    routeOrder,
    category,
    billingType,
    amperes,
    status,
    meterId,
    meterSerial,
    meterDigits,
    lastValue,
    lastReadAt,
    lastFlag,
    balanceMinor,
    openBills,
    pendingOrder,
  ]);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is RouteSubscriber &&
          other.id == this.id &&
          other.accountNo == this.accountNo &&
          other.name == this.name &&
          other.phone == this.phone &&
          other.address == this.address &&
          other.lineId == this.lineId &&
          other.lineName == this.lineName &&
          other.lineOrder == this.lineOrder &&
          other.routeOrder == this.routeOrder &&
          other.category == this.category &&
          other.billingType == this.billingType &&
          other.amperes == this.amperes &&
          other.status == this.status &&
          other.meterId == this.meterId &&
          other.meterSerial == this.meterSerial &&
          other.meterDigits == this.meterDigits &&
          other.lastValue == this.lastValue &&
          other.lastReadAt == this.lastReadAt &&
          other.lastFlag == this.lastFlag &&
          other.balanceMinor == this.balanceMinor &&
          other.openBills == this.openBills &&
          other.pendingOrder == this.pendingOrder);
}

class RouteSubscribersCompanion extends UpdateCompanion<RouteSubscriber> {
  final Value<int> id;
  final Value<String> accountNo;
  final Value<String> name;
  final Value<String?> phone;
  final Value<String?> address;
  final Value<int> lineId;
  final Value<String> lineName;
  final Value<int> lineOrder;
  final Value<int> routeOrder;
  final Value<String> category;
  final Value<String> billingType;
  final Value<int?> amperes;
  final Value<String> status;
  final Value<int?> meterId;
  final Value<String?> meterSerial;
  final Value<int> meterDigits;
  final Value<int?> lastValue;
  final Value<DateTime?> lastReadAt;
  final Value<String?> lastFlag;
  final Value<int> balanceMinor;
  final Value<int> openBills;
  final Value<String?> pendingOrder;
  const RouteSubscribersCompanion({
    this.id = const Value.absent(),
    this.accountNo = const Value.absent(),
    this.name = const Value.absent(),
    this.phone = const Value.absent(),
    this.address = const Value.absent(),
    this.lineId = const Value.absent(),
    this.lineName = const Value.absent(),
    this.lineOrder = const Value.absent(),
    this.routeOrder = const Value.absent(),
    this.category = const Value.absent(),
    this.billingType = const Value.absent(),
    this.amperes = const Value.absent(),
    this.status = const Value.absent(),
    this.meterId = const Value.absent(),
    this.meterSerial = const Value.absent(),
    this.meterDigits = const Value.absent(),
    this.lastValue = const Value.absent(),
    this.lastReadAt = const Value.absent(),
    this.lastFlag = const Value.absent(),
    this.balanceMinor = const Value.absent(),
    this.openBills = const Value.absent(),
    this.pendingOrder = const Value.absent(),
  });
  RouteSubscribersCompanion.insert({
    this.id = const Value.absent(),
    required String accountNo,
    required String name,
    this.phone = const Value.absent(),
    this.address = const Value.absent(),
    required int lineId,
    this.lineName = const Value.absent(),
    this.lineOrder = const Value.absent(),
    this.routeOrder = const Value.absent(),
    required String category,
    required String billingType,
    this.amperes = const Value.absent(),
    required String status,
    this.meterId = const Value.absent(),
    this.meterSerial = const Value.absent(),
    this.meterDigits = const Value.absent(),
    this.lastValue = const Value.absent(),
    this.lastReadAt = const Value.absent(),
    this.lastFlag = const Value.absent(),
    this.balanceMinor = const Value.absent(),
    this.openBills = const Value.absent(),
    this.pendingOrder = const Value.absent(),
  }) : accountNo = Value(accountNo),
       name = Value(name),
       lineId = Value(lineId),
       category = Value(category),
       billingType = Value(billingType),
       status = Value(status);
  static Insertable<RouteSubscriber> custom({
    Expression<int>? id,
    Expression<String>? accountNo,
    Expression<String>? name,
    Expression<String>? phone,
    Expression<String>? address,
    Expression<int>? lineId,
    Expression<String>? lineName,
    Expression<int>? lineOrder,
    Expression<int>? routeOrder,
    Expression<String>? category,
    Expression<String>? billingType,
    Expression<int>? amperes,
    Expression<String>? status,
    Expression<int>? meterId,
    Expression<String>? meterSerial,
    Expression<int>? meterDigits,
    Expression<int>? lastValue,
    Expression<DateTime>? lastReadAt,
    Expression<String>? lastFlag,
    Expression<int>? balanceMinor,
    Expression<int>? openBills,
    Expression<String>? pendingOrder,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (accountNo != null) 'account_no': accountNo,
      if (name != null) 'name': name,
      if (phone != null) 'phone': phone,
      if (address != null) 'address': address,
      if (lineId != null) 'line_id': lineId,
      if (lineName != null) 'line_name': lineName,
      if (lineOrder != null) 'line_order': lineOrder,
      if (routeOrder != null) 'route_order': routeOrder,
      if (category != null) 'category': category,
      if (billingType != null) 'billing_type': billingType,
      if (amperes != null) 'amperes': amperes,
      if (status != null) 'status': status,
      if (meterId != null) 'meter_id': meterId,
      if (meterSerial != null) 'meter_serial': meterSerial,
      if (meterDigits != null) 'meter_digits': meterDigits,
      if (lastValue != null) 'last_value': lastValue,
      if (lastReadAt != null) 'last_read_at': lastReadAt,
      if (lastFlag != null) 'last_flag': lastFlag,
      if (balanceMinor != null) 'balance_minor': balanceMinor,
      if (openBills != null) 'open_bills': openBills,
      if (pendingOrder != null) 'pending_order': pendingOrder,
    });
  }

  RouteSubscribersCompanion copyWith({
    Value<int>? id,
    Value<String>? accountNo,
    Value<String>? name,
    Value<String?>? phone,
    Value<String?>? address,
    Value<int>? lineId,
    Value<String>? lineName,
    Value<int>? lineOrder,
    Value<int>? routeOrder,
    Value<String>? category,
    Value<String>? billingType,
    Value<int?>? amperes,
    Value<String>? status,
    Value<int?>? meterId,
    Value<String?>? meterSerial,
    Value<int>? meterDigits,
    Value<int?>? lastValue,
    Value<DateTime?>? lastReadAt,
    Value<String?>? lastFlag,
    Value<int>? balanceMinor,
    Value<int>? openBills,
    Value<String?>? pendingOrder,
  }) {
    return RouteSubscribersCompanion(
      id: id ?? this.id,
      accountNo: accountNo ?? this.accountNo,
      name: name ?? this.name,
      phone: phone ?? this.phone,
      address: address ?? this.address,
      lineId: lineId ?? this.lineId,
      lineName: lineName ?? this.lineName,
      lineOrder: lineOrder ?? this.lineOrder,
      routeOrder: routeOrder ?? this.routeOrder,
      category: category ?? this.category,
      billingType: billingType ?? this.billingType,
      amperes: amperes ?? this.amperes,
      status: status ?? this.status,
      meterId: meterId ?? this.meterId,
      meterSerial: meterSerial ?? this.meterSerial,
      meterDigits: meterDigits ?? this.meterDigits,
      lastValue: lastValue ?? this.lastValue,
      lastReadAt: lastReadAt ?? this.lastReadAt,
      lastFlag: lastFlag ?? this.lastFlag,
      balanceMinor: balanceMinor ?? this.balanceMinor,
      openBills: openBills ?? this.openBills,
      pendingOrder: pendingOrder ?? this.pendingOrder,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (accountNo.present) {
      map['account_no'] = Variable<String>(accountNo.value);
    }
    if (name.present) {
      map['name'] = Variable<String>(name.value);
    }
    if (phone.present) {
      map['phone'] = Variable<String>(phone.value);
    }
    if (address.present) {
      map['address'] = Variable<String>(address.value);
    }
    if (lineId.present) {
      map['line_id'] = Variable<int>(lineId.value);
    }
    if (lineName.present) {
      map['line_name'] = Variable<String>(lineName.value);
    }
    if (lineOrder.present) {
      map['line_order'] = Variable<int>(lineOrder.value);
    }
    if (routeOrder.present) {
      map['route_order'] = Variable<int>(routeOrder.value);
    }
    if (category.present) {
      map['category'] = Variable<String>(category.value);
    }
    if (billingType.present) {
      map['billing_type'] = Variable<String>(billingType.value);
    }
    if (amperes.present) {
      map['amperes'] = Variable<int>(amperes.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (meterId.present) {
      map['meter_id'] = Variable<int>(meterId.value);
    }
    if (meterSerial.present) {
      map['meter_serial'] = Variable<String>(meterSerial.value);
    }
    if (meterDigits.present) {
      map['meter_digits'] = Variable<int>(meterDigits.value);
    }
    if (lastValue.present) {
      map['last_value'] = Variable<int>(lastValue.value);
    }
    if (lastReadAt.present) {
      map['last_read_at'] = Variable<DateTime>(lastReadAt.value);
    }
    if (lastFlag.present) {
      map['last_flag'] = Variable<String>(lastFlag.value);
    }
    if (balanceMinor.present) {
      map['balance_minor'] = Variable<int>(balanceMinor.value);
    }
    if (openBills.present) {
      map['open_bills'] = Variable<int>(openBills.value);
    }
    if (pendingOrder.present) {
      map['pending_order'] = Variable<String>(pendingOrder.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('RouteSubscribersCompanion(')
          ..write('id: $id, ')
          ..write('accountNo: $accountNo, ')
          ..write('name: $name, ')
          ..write('phone: $phone, ')
          ..write('address: $address, ')
          ..write('lineId: $lineId, ')
          ..write('lineName: $lineName, ')
          ..write('lineOrder: $lineOrder, ')
          ..write('routeOrder: $routeOrder, ')
          ..write('category: $category, ')
          ..write('billingType: $billingType, ')
          ..write('amperes: $amperes, ')
          ..write('status: $status, ')
          ..write('meterId: $meterId, ')
          ..write('meterSerial: $meterSerial, ')
          ..write('meterDigits: $meterDigits, ')
          ..write('lastValue: $lastValue, ')
          ..write('lastReadAt: $lastReadAt, ')
          ..write('lastFlag: $lastFlag, ')
          ..write('balanceMinor: $balanceMinor, ')
          ..write('openBills: $openBills, ')
          ..write('pendingOrder: $pendingOrder')
          ..write(')'))
        .toString();
  }
}

class $OrdersTable extends Orders with TableInfo<$OrdersTable, Order> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $OrdersTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>('id', aliasedName, false, type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _typeMeta = const VerificationMeta('type');
  @override
  late final GeneratedColumn<String> type = GeneratedColumn<String>(
    'type',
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
  static const VerificationMeta _reasonMeta = const VerificationMeta('reason');
  @override
  late final GeneratedColumn<String> reason = GeneratedColumn<String>(
    'reason',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _subscriberIdMeta = const VerificationMeta('subscriberId');
  @override
  late final GeneratedColumn<int> subscriberId = GeneratedColumn<int>(
    'subscriber_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _subscriberNameMeta = const VerificationMeta('subscriberName');
  @override
  late final GeneratedColumn<String> subscriberName = GeneratedColumn<String>(
    'subscriber_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _accountNoMeta = const VerificationMeta('accountNo');
  @override
  late final GeneratedColumn<String> accountNo = GeneratedColumn<String>(
    'account_no',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _addressMeta = const VerificationMeta('address');
  @override
  late final GeneratedColumn<String> address = GeneratedColumn<String>(
    'address',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _lineNameMeta = const VerificationMeta('lineName');
  @override
  late final GeneratedColumn<String> lineName = GeneratedColumn<String>(
    'line_name',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _doneLocallyMeta = const VerificationMeta('doneLocally');
  @override
  late final GeneratedColumn<bool> doneLocally = GeneratedColumn<bool>(
    'done_locally',
    aliasedName,
    false,
    type: DriftSqlType.bool,
    requiredDuringInsert: false,
    defaultConstraints: GeneratedColumn.constraintIsAlways('CHECK ("done_locally" IN (0, 1))'),
    defaultValue: const Constant(false),
  );
  @override
  List<GeneratedColumn> get $columns => [id, type, status, reason, subscriberId, subscriberName, accountNo, address, lineName, doneLocally];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'orders';
  @override
  VerificationContext validateIntegrity(Insertable<Order> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('type')) {
      context.handle(_typeMeta, type.isAcceptableOrUnknown(data['type']!, _typeMeta));
    } else if (isInserting) {
      context.missing(_typeMeta);
    }
    if (data.containsKey('status')) {
      context.handle(_statusMeta, status.isAcceptableOrUnknown(data['status']!, _statusMeta));
    } else if (isInserting) {
      context.missing(_statusMeta);
    }
    if (data.containsKey('reason')) {
      context.handle(_reasonMeta, reason.isAcceptableOrUnknown(data['reason']!, _reasonMeta));
    }
    if (data.containsKey('subscriber_id')) {
      context.handle(_subscriberIdMeta, subscriberId.isAcceptableOrUnknown(data['subscriber_id']!, _subscriberIdMeta));
    } else if (isInserting) {
      context.missing(_subscriberIdMeta);
    }
    if (data.containsKey('subscriber_name')) {
      context.handle(_subscriberNameMeta, subscriberName.isAcceptableOrUnknown(data['subscriber_name']!, _subscriberNameMeta));
    } else if (isInserting) {
      context.missing(_subscriberNameMeta);
    }
    if (data.containsKey('account_no')) {
      context.handle(_accountNoMeta, accountNo.isAcceptableOrUnknown(data['account_no']!, _accountNoMeta));
    } else if (isInserting) {
      context.missing(_accountNoMeta);
    }
    if (data.containsKey('address')) {
      context.handle(_addressMeta, address.isAcceptableOrUnknown(data['address']!, _addressMeta));
    }
    if (data.containsKey('line_name')) {
      context.handle(_lineNameMeta, lineName.isAcceptableOrUnknown(data['line_name']!, _lineNameMeta));
    }
    if (data.containsKey('done_locally')) {
      context.handle(_doneLocallyMeta, doneLocally.isAcceptableOrUnknown(data['done_locally']!, _doneLocallyMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  Order map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return Order(
      id: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      type: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}type'])!,
      status: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}status'])!,
      reason: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}reason']),
      subscriberId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}subscriber_id'])!,
      subscriberName: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}subscriber_name'])!,
      accountNo: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}account_no'])!,
      address: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}address']),
      lineName: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}line_name']),
      doneLocally: attachedDatabase.typeMapping.read(DriftSqlType.bool, data['${effectivePrefix}done_locally'])!,
    );
  }

  @override
  $OrdersTable createAlias(String alias) {
    return $OrdersTable(attachedDatabase, alias);
  }
}

class Order extends DataClass implements Insertable<Order> {
  final int id;
  final String type;
  final String status;
  final String? reason;
  final int subscriberId;
  final String subscriberName;
  final String accountNo;
  final String? address;
  final String? lineName;

  /// Marked done on this device, waiting for sync.
  final bool doneLocally;
  const Order({
    required this.id,
    required this.type,
    required this.status,
    this.reason,
    required this.subscriberId,
    required this.subscriberName,
    required this.accountNo,
    this.address,
    this.lineName,
    required this.doneLocally,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['type'] = Variable<String>(type);
    map['status'] = Variable<String>(status);
    if (!nullToAbsent || reason != null) {
      map['reason'] = Variable<String>(reason);
    }
    map['subscriber_id'] = Variable<int>(subscriberId);
    map['subscriber_name'] = Variable<String>(subscriberName);
    map['account_no'] = Variable<String>(accountNo);
    if (!nullToAbsent || address != null) {
      map['address'] = Variable<String>(address);
    }
    if (!nullToAbsent || lineName != null) {
      map['line_name'] = Variable<String>(lineName);
    }
    map['done_locally'] = Variable<bool>(doneLocally);
    return map;
  }

  OrdersCompanion toCompanion(bool nullToAbsent) {
    return OrdersCompanion(
      id: Value(id),
      type: Value(type),
      status: Value(status),
      reason: reason == null && nullToAbsent ? const Value.absent() : Value(reason),
      subscriberId: Value(subscriberId),
      subscriberName: Value(subscriberName),
      accountNo: Value(accountNo),
      address: address == null && nullToAbsent ? const Value.absent() : Value(address),
      lineName: lineName == null && nullToAbsent ? const Value.absent() : Value(lineName),
      doneLocally: Value(doneLocally),
    );
  }

  factory Order.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return Order(
      id: serializer.fromJson<int>(json['id']),
      type: serializer.fromJson<String>(json['type']),
      status: serializer.fromJson<String>(json['status']),
      reason: serializer.fromJson<String?>(json['reason']),
      subscriberId: serializer.fromJson<int>(json['subscriberId']),
      subscriberName: serializer.fromJson<String>(json['subscriberName']),
      accountNo: serializer.fromJson<String>(json['accountNo']),
      address: serializer.fromJson<String?>(json['address']),
      lineName: serializer.fromJson<String?>(json['lineName']),
      doneLocally: serializer.fromJson<bool>(json['doneLocally']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'type': serializer.toJson<String>(type),
      'status': serializer.toJson<String>(status),
      'reason': serializer.toJson<String?>(reason),
      'subscriberId': serializer.toJson<int>(subscriberId),
      'subscriberName': serializer.toJson<String>(subscriberName),
      'accountNo': serializer.toJson<String>(accountNo),
      'address': serializer.toJson<String?>(address),
      'lineName': serializer.toJson<String?>(lineName),
      'doneLocally': serializer.toJson<bool>(doneLocally),
    };
  }

  Order copyWith({
    int? id,
    String? type,
    String? status,
    Value<String?> reason = const Value.absent(),
    int? subscriberId,
    String? subscriberName,
    String? accountNo,
    Value<String?> address = const Value.absent(),
    Value<String?> lineName = const Value.absent(),
    bool? doneLocally,
  }) => Order(
    id: id ?? this.id,
    type: type ?? this.type,
    status: status ?? this.status,
    reason: reason.present ? reason.value : this.reason,
    subscriberId: subscriberId ?? this.subscriberId,
    subscriberName: subscriberName ?? this.subscriberName,
    accountNo: accountNo ?? this.accountNo,
    address: address.present ? address.value : this.address,
    lineName: lineName.present ? lineName.value : this.lineName,
    doneLocally: doneLocally ?? this.doneLocally,
  );
  Order copyWithCompanion(OrdersCompanion data) {
    return Order(
      id: data.id.present ? data.id.value : this.id,
      type: data.type.present ? data.type.value : this.type,
      status: data.status.present ? data.status.value : this.status,
      reason: data.reason.present ? data.reason.value : this.reason,
      subscriberId: data.subscriberId.present ? data.subscriberId.value : this.subscriberId,
      subscriberName: data.subscriberName.present ? data.subscriberName.value : this.subscriberName,
      accountNo: data.accountNo.present ? data.accountNo.value : this.accountNo,
      address: data.address.present ? data.address.value : this.address,
      lineName: data.lineName.present ? data.lineName.value : this.lineName,
      doneLocally: data.doneLocally.present ? data.doneLocally.value : this.doneLocally,
    );
  }

  @override
  String toString() {
    return (StringBuffer('Order(')
          ..write('id: $id, ')
          ..write('type: $type, ')
          ..write('status: $status, ')
          ..write('reason: $reason, ')
          ..write('subscriberId: $subscriberId, ')
          ..write('subscriberName: $subscriberName, ')
          ..write('accountNo: $accountNo, ')
          ..write('address: $address, ')
          ..write('lineName: $lineName, ')
          ..write('doneLocally: $doneLocally')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, type, status, reason, subscriberId, subscriberName, accountNo, address, lineName, doneLocally);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is Order &&
          other.id == this.id &&
          other.type == this.type &&
          other.status == this.status &&
          other.reason == this.reason &&
          other.subscriberId == this.subscriberId &&
          other.subscriberName == this.subscriberName &&
          other.accountNo == this.accountNo &&
          other.address == this.address &&
          other.lineName == this.lineName &&
          other.doneLocally == this.doneLocally);
}

class OrdersCompanion extends UpdateCompanion<Order> {
  final Value<int> id;
  final Value<String> type;
  final Value<String> status;
  final Value<String?> reason;
  final Value<int> subscriberId;
  final Value<String> subscriberName;
  final Value<String> accountNo;
  final Value<String?> address;
  final Value<String?> lineName;
  final Value<bool> doneLocally;
  const OrdersCompanion({
    this.id = const Value.absent(),
    this.type = const Value.absent(),
    this.status = const Value.absent(),
    this.reason = const Value.absent(),
    this.subscriberId = const Value.absent(),
    this.subscriberName = const Value.absent(),
    this.accountNo = const Value.absent(),
    this.address = const Value.absent(),
    this.lineName = const Value.absent(),
    this.doneLocally = const Value.absent(),
  });
  OrdersCompanion.insert({
    this.id = const Value.absent(),
    required String type,
    required String status,
    this.reason = const Value.absent(),
    required int subscriberId,
    required String subscriberName,
    required String accountNo,
    this.address = const Value.absent(),
    this.lineName = const Value.absent(),
    this.doneLocally = const Value.absent(),
  }) : type = Value(type),
       status = Value(status),
       subscriberId = Value(subscriberId),
       subscriberName = Value(subscriberName),
       accountNo = Value(accountNo);
  static Insertable<Order> custom({
    Expression<int>? id,
    Expression<String>? type,
    Expression<String>? status,
    Expression<String>? reason,
    Expression<int>? subscriberId,
    Expression<String>? subscriberName,
    Expression<String>? accountNo,
    Expression<String>? address,
    Expression<String>? lineName,
    Expression<bool>? doneLocally,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (type != null) 'type': type,
      if (status != null) 'status': status,
      if (reason != null) 'reason': reason,
      if (subscriberId != null) 'subscriber_id': subscriberId,
      if (subscriberName != null) 'subscriber_name': subscriberName,
      if (accountNo != null) 'account_no': accountNo,
      if (address != null) 'address': address,
      if (lineName != null) 'line_name': lineName,
      if (doneLocally != null) 'done_locally': doneLocally,
    });
  }

  OrdersCompanion copyWith({
    Value<int>? id,
    Value<String>? type,
    Value<String>? status,
    Value<String?>? reason,
    Value<int>? subscriberId,
    Value<String>? subscriberName,
    Value<String>? accountNo,
    Value<String?>? address,
    Value<String?>? lineName,
    Value<bool>? doneLocally,
  }) {
    return OrdersCompanion(
      id: id ?? this.id,
      type: type ?? this.type,
      status: status ?? this.status,
      reason: reason ?? this.reason,
      subscriberId: subscriberId ?? this.subscriberId,
      subscriberName: subscriberName ?? this.subscriberName,
      accountNo: accountNo ?? this.accountNo,
      address: address ?? this.address,
      lineName: lineName ?? this.lineName,
      doneLocally: doneLocally ?? this.doneLocally,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (type.present) {
      map['type'] = Variable<String>(type.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (reason.present) {
      map['reason'] = Variable<String>(reason.value);
    }
    if (subscriberId.present) {
      map['subscriber_id'] = Variable<int>(subscriberId.value);
    }
    if (subscriberName.present) {
      map['subscriber_name'] = Variable<String>(subscriberName.value);
    }
    if (accountNo.present) {
      map['account_no'] = Variable<String>(accountNo.value);
    }
    if (address.present) {
      map['address'] = Variable<String>(address.value);
    }
    if (lineName.present) {
      map['line_name'] = Variable<String>(lineName.value);
    }
    if (doneLocally.present) {
      map['done_locally'] = Variable<bool>(doneLocally.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('OrdersCompanion(')
          ..write('id: $id, ')
          ..write('type: $type, ')
          ..write('status: $status, ')
          ..write('reason: $reason, ')
          ..write('subscriberId: $subscriberId, ')
          ..write('subscriberName: $subscriberName, ')
          ..write('accountNo: $accountNo, ')
          ..write('address: $address, ')
          ..write('lineName: $lineName, ')
          ..write('doneLocally: $doneLocally')
          ..write(')'))
        .toString();
  }
}

class $LocalReadingsTable extends LocalReadings with TableInfo<$LocalReadingsTable, LocalReading> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $LocalReadingsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _clientUuidMeta = const VerificationMeta('clientUuid');
  @override
  late final GeneratedColumn<String> clientUuid = GeneratedColumn<String>(
    'client_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _subscriberIdMeta = const VerificationMeta('subscriberId');
  @override
  late final GeneratedColumn<int> subscriberId = GeneratedColumn<int>(
    'subscriber_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _valueMeta = const VerificationMeta('value');
  @override
  late final GeneratedColumn<int> value = GeneratedColumn<int>(
    'value',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _consumptionMeta = const VerificationMeta('consumption');
  @override
  late final GeneratedColumn<int> consumption = GeneratedColumn<int>(
    'consumption',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _photoPathMeta = const VerificationMeta('photoPath');
  @override
  late final GeneratedColumn<String> photoPath = GeneratedColumn<String>(
    'photo_path',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _readAtMeta = const VerificationMeta('readAt');
  @override
  late final GeneratedColumn<DateTime> readAt = GeneratedColumn<DateTime>(
    'read_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _flagMeta = const VerificationMeta('flag');
  @override
  late final GeneratedColumn<String> flag = GeneratedColumn<String>(
    'flag',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [clientUuid, subscriberId, value, consumption, photoPath, readAt, flag];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'local_readings';
  @override
  VerificationContext validateIntegrity(Insertable<LocalReading> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('client_uuid')) {
      context.handle(_clientUuidMeta, clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta));
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('subscriber_id')) {
      context.handle(_subscriberIdMeta, subscriberId.isAcceptableOrUnknown(data['subscriber_id']!, _subscriberIdMeta));
    } else if (isInserting) {
      context.missing(_subscriberIdMeta);
    }
    if (data.containsKey('value')) {
      context.handle(_valueMeta, value.isAcceptableOrUnknown(data['value']!, _valueMeta));
    } else if (isInserting) {
      context.missing(_valueMeta);
    }
    if (data.containsKey('consumption')) {
      context.handle(_consumptionMeta, consumption.isAcceptableOrUnknown(data['consumption']!, _consumptionMeta));
    }
    if (data.containsKey('photo_path')) {
      context.handle(_photoPathMeta, photoPath.isAcceptableOrUnknown(data['photo_path']!, _photoPathMeta));
    } else if (isInserting) {
      context.missing(_photoPathMeta);
    }
    if (data.containsKey('read_at')) {
      context.handle(_readAtMeta, readAt.isAcceptableOrUnknown(data['read_at']!, _readAtMeta));
    } else if (isInserting) {
      context.missing(_readAtMeta);
    }
    if (data.containsKey('flag')) {
      context.handle(_flagMeta, flag.isAcceptableOrUnknown(data['flag']!, _flagMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  LocalReading map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return LocalReading(
      clientUuid: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}client_uuid'])!,
      subscriberId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}subscriber_id'])!,
      value: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}value'])!,
      consumption: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}consumption']),
      photoPath: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}photo_path'])!,
      readAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}read_at'])!,
      flag: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}flag']),
    );
  }

  @override
  $LocalReadingsTable createAlias(String alias) {
    return $LocalReadingsTable(attachedDatabase, alias);
  }
}

class LocalReading extends DataClass implements Insertable<LocalReading> {
  final String clientUuid;
  final int subscriberId;
  final int value;
  final int? consumption;
  final String photoPath;
  final DateTime readAt;

  /// Server flag after sync: none | anomaly_high | anomaly_zero | rollover (null = not synced yet).
  final String? flag;
  const LocalReading({
    required this.clientUuid,
    required this.subscriberId,
    required this.value,
    this.consumption,
    required this.photoPath,
    required this.readAt,
    this.flag,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    map['subscriber_id'] = Variable<int>(subscriberId);
    map['value'] = Variable<int>(value);
    if (!nullToAbsent || consumption != null) {
      map['consumption'] = Variable<int>(consumption);
    }
    map['photo_path'] = Variable<String>(photoPath);
    map['read_at'] = Variable<DateTime>(readAt);
    if (!nullToAbsent || flag != null) {
      map['flag'] = Variable<String>(flag);
    }
    return map;
  }

  LocalReadingsCompanion toCompanion(bool nullToAbsent) {
    return LocalReadingsCompanion(
      clientUuid: Value(clientUuid),
      subscriberId: Value(subscriberId),
      value: Value(value),
      consumption: consumption == null && nullToAbsent ? const Value.absent() : Value(consumption),
      photoPath: Value(photoPath),
      readAt: Value(readAt),
      flag: flag == null && nullToAbsent ? const Value.absent() : Value(flag),
    );
  }

  factory LocalReading.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return LocalReading(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      subscriberId: serializer.fromJson<int>(json['subscriberId']),
      value: serializer.fromJson<int>(json['value']),
      consumption: serializer.fromJson<int?>(json['consumption']),
      photoPath: serializer.fromJson<String>(json['photoPath']),
      readAt: serializer.fromJson<DateTime>(json['readAt']),
      flag: serializer.fromJson<String?>(json['flag']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'subscriberId': serializer.toJson<int>(subscriberId),
      'value': serializer.toJson<int>(value),
      'consumption': serializer.toJson<int?>(consumption),
      'photoPath': serializer.toJson<String>(photoPath),
      'readAt': serializer.toJson<DateTime>(readAt),
      'flag': serializer.toJson<String?>(flag),
    };
  }

  LocalReading copyWith({
    String? clientUuid,
    int? subscriberId,
    int? value,
    Value<int?> consumption = const Value.absent(),
    String? photoPath,
    DateTime? readAt,
    Value<String?> flag = const Value.absent(),
  }) => LocalReading(
    clientUuid: clientUuid ?? this.clientUuid,
    subscriberId: subscriberId ?? this.subscriberId,
    value: value ?? this.value,
    consumption: consumption.present ? consumption.value : this.consumption,
    photoPath: photoPath ?? this.photoPath,
    readAt: readAt ?? this.readAt,
    flag: flag.present ? flag.value : this.flag,
  );
  LocalReading copyWithCompanion(LocalReadingsCompanion data) {
    return LocalReading(
      clientUuid: data.clientUuid.present ? data.clientUuid.value : this.clientUuid,
      subscriberId: data.subscriberId.present ? data.subscriberId.value : this.subscriberId,
      value: data.value.present ? data.value.value : this.value,
      consumption: data.consumption.present ? data.consumption.value : this.consumption,
      photoPath: data.photoPath.present ? data.photoPath.value : this.photoPath,
      readAt: data.readAt.present ? data.readAt.value : this.readAt,
      flag: data.flag.present ? data.flag.value : this.flag,
    );
  }

  @override
  String toString() {
    return (StringBuffer('LocalReading(')
          ..write('clientUuid: $clientUuid, ')
          ..write('subscriberId: $subscriberId, ')
          ..write('value: $value, ')
          ..write('consumption: $consumption, ')
          ..write('photoPath: $photoPath, ')
          ..write('readAt: $readAt, ')
          ..write('flag: $flag')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(clientUuid, subscriberId, value, consumption, photoPath, readAt, flag);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is LocalReading &&
          other.clientUuid == this.clientUuid &&
          other.subscriberId == this.subscriberId &&
          other.value == this.value &&
          other.consumption == this.consumption &&
          other.photoPath == this.photoPath &&
          other.readAt == this.readAt &&
          other.flag == this.flag);
}

class LocalReadingsCompanion extends UpdateCompanion<LocalReading> {
  final Value<String> clientUuid;
  final Value<int> subscriberId;
  final Value<int> value;
  final Value<int?> consumption;
  final Value<String> photoPath;
  final Value<DateTime> readAt;
  final Value<String?> flag;
  final Value<int> rowid;
  const LocalReadingsCompanion({
    this.clientUuid = const Value.absent(),
    this.subscriberId = const Value.absent(),
    this.value = const Value.absent(),
    this.consumption = const Value.absent(),
    this.photoPath = const Value.absent(),
    this.readAt = const Value.absent(),
    this.flag = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  LocalReadingsCompanion.insert({
    required String clientUuid,
    required int subscriberId,
    required int value,
    this.consumption = const Value.absent(),
    required String photoPath,
    required DateTime readAt,
    this.flag = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       subscriberId = Value(subscriberId),
       value = Value(value),
       photoPath = Value(photoPath),
       readAt = Value(readAt);
  static Insertable<LocalReading> custom({
    Expression<String>? clientUuid,
    Expression<int>? subscriberId,
    Expression<int>? value,
    Expression<int>? consumption,
    Expression<String>? photoPath,
    Expression<DateTime>? readAt,
    Expression<String>? flag,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (subscriberId != null) 'subscriber_id': subscriberId,
      if (value != null) 'value': value,
      if (consumption != null) 'consumption': consumption,
      if (photoPath != null) 'photo_path': photoPath,
      if (readAt != null) 'read_at': readAt,
      if (flag != null) 'flag': flag,
      if (rowid != null) 'rowid': rowid,
    });
  }

  LocalReadingsCompanion copyWith({
    Value<String>? clientUuid,
    Value<int>? subscriberId,
    Value<int>? value,
    Value<int?>? consumption,
    Value<String>? photoPath,
    Value<DateTime>? readAt,
    Value<String?>? flag,
    Value<int>? rowid,
  }) {
    return LocalReadingsCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      subscriberId: subscriberId ?? this.subscriberId,
      value: value ?? this.value,
      consumption: consumption ?? this.consumption,
      photoPath: photoPath ?? this.photoPath,
      readAt: readAt ?? this.readAt,
      flag: flag ?? this.flag,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (subscriberId.present) {
      map['subscriber_id'] = Variable<int>(subscriberId.value);
    }
    if (value.present) {
      map['value'] = Variable<int>(value.value);
    }
    if (consumption.present) {
      map['consumption'] = Variable<int>(consumption.value);
    }
    if (photoPath.present) {
      map['photo_path'] = Variable<String>(photoPath.value);
    }
    if (readAt.present) {
      map['read_at'] = Variable<DateTime>(readAt.value);
    }
    if (flag.present) {
      map['flag'] = Variable<String>(flag.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('LocalReadingsCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('subscriberId: $subscriberId, ')
          ..write('value: $value, ')
          ..write('consumption: $consumption, ')
          ..write('photoPath: $photoPath, ')
          ..write('readAt: $readAt, ')
          ..write('flag: $flag, ')
          ..write('rowid: $rowid')
          ..write(')'))
        .toString();
  }
}

class $LocalPaymentsTable extends LocalPayments with TableInfo<$LocalPaymentsTable, LocalPayment> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $LocalPaymentsTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _clientUuidMeta = const VerificationMeta('clientUuid');
  @override
  late final GeneratedColumn<String> clientUuid = GeneratedColumn<String>(
    'client_uuid',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _subscriberIdMeta = const VerificationMeta('subscriberId');
  @override
  late final GeneratedColumn<int> subscriberId = GeneratedColumn<int>(
    'subscriber_id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _subscriberNameMeta = const VerificationMeta('subscriberName');
  @override
  late final GeneratedColumn<String> subscriberName = GeneratedColumn<String>(
    'subscriber_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _accountNoMeta = const VerificationMeta('accountNo');
  @override
  late final GeneratedColumn<String> accountNo = GeneratedColumn<String>(
    'account_no',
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
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _amountMinorMeta = const VerificationMeta('amountMinor');
  @override
  late final GeneratedColumn<int> amountMinor = GeneratedColumn<int>(
    'amount_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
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
  static const VerificationMeta _referenceMeta = const VerificationMeta('reference');
  @override
  late final GeneratedColumn<String> reference = GeneratedColumn<String>(
    'reference',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _paidAtMeta = const VerificationMeta('paidAt');
  @override
  late final GeneratedColumn<DateTime> paidAt = GeneratedColumn<DateTime>(
    'paid_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _receiptNoMeta = const VerificationMeta('receiptNo');
  @override
  late final GeneratedColumn<String> receiptNo = GeneratedColumn<String>(
    'receipt_no',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _receiptUrlMeta = const VerificationMeta('receiptUrl');
  @override
  late final GeneratedColumn<String> receiptUrl = GeneratedColumn<String>(
    'receipt_url',
    aliasedName,
    true,
    type: DriftSqlType.string,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _balanceAfterMinorMeta = const VerificationMeta('balanceAfterMinor');
  @override
  late final GeneratedColumn<int> balanceAfterMinor = GeneratedColumn<int>(
    'balance_after_minor',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  @override
  List<GeneratedColumn> get $columns => [
    clientUuid,
    subscriberId,
    subscriberName,
    accountNo,
    phone,
    amountMinor,
    method,
    reference,
    paidAt,
    receiptNo,
    receiptUrl,
    balanceAfterMinor,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'local_payments';
  @override
  VerificationContext validateIntegrity(Insertable<LocalPayment> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('client_uuid')) {
      context.handle(_clientUuidMeta, clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta));
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('subscriber_id')) {
      context.handle(_subscriberIdMeta, subscriberId.isAcceptableOrUnknown(data['subscriber_id']!, _subscriberIdMeta));
    } else if (isInserting) {
      context.missing(_subscriberIdMeta);
    }
    if (data.containsKey('subscriber_name')) {
      context.handle(_subscriberNameMeta, subscriberName.isAcceptableOrUnknown(data['subscriber_name']!, _subscriberNameMeta));
    } else if (isInserting) {
      context.missing(_subscriberNameMeta);
    }
    if (data.containsKey('account_no')) {
      context.handle(_accountNoMeta, accountNo.isAcceptableOrUnknown(data['account_no']!, _accountNoMeta));
    } else if (isInserting) {
      context.missing(_accountNoMeta);
    }
    if (data.containsKey('phone')) {
      context.handle(_phoneMeta, phone.isAcceptableOrUnknown(data['phone']!, _phoneMeta));
    }
    if (data.containsKey('amount_minor')) {
      context.handle(_amountMinorMeta, amountMinor.isAcceptableOrUnknown(data['amount_minor']!, _amountMinorMeta));
    } else if (isInserting) {
      context.missing(_amountMinorMeta);
    }
    if (data.containsKey('method')) {
      context.handle(_methodMeta, method.isAcceptableOrUnknown(data['method']!, _methodMeta));
    } else if (isInserting) {
      context.missing(_methodMeta);
    }
    if (data.containsKey('reference')) {
      context.handle(_referenceMeta, reference.isAcceptableOrUnknown(data['reference']!, _referenceMeta));
    }
    if (data.containsKey('paid_at')) {
      context.handle(_paidAtMeta, paidAt.isAcceptableOrUnknown(data['paid_at']!, _paidAtMeta));
    } else if (isInserting) {
      context.missing(_paidAtMeta);
    }
    if (data.containsKey('receipt_no')) {
      context.handle(_receiptNoMeta, receiptNo.isAcceptableOrUnknown(data['receipt_no']!, _receiptNoMeta));
    }
    if (data.containsKey('receipt_url')) {
      context.handle(_receiptUrlMeta, receiptUrl.isAcceptableOrUnknown(data['receipt_url']!, _receiptUrlMeta));
    }
    if (data.containsKey('balance_after_minor')) {
      context.handle(_balanceAfterMinorMeta, balanceAfterMinor.isAcceptableOrUnknown(data['balance_after_minor']!, _balanceAfterMinorMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {clientUuid};
  @override
  LocalPayment map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return LocalPayment(
      clientUuid: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}client_uuid'])!,
      subscriberId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}subscriber_id'])!,
      subscriberName: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}subscriber_name'])!,
      accountNo: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}account_no'])!,
      phone: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}phone']),
      amountMinor: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}amount_minor'])!,
      method: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}method'])!,
      reference: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}reference']),
      paidAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}paid_at'])!,
      receiptNo: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}receipt_no']),
      receiptUrl: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}receipt_url']),
      balanceAfterMinor: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}balance_after_minor']),
    );
  }

  @override
  $LocalPaymentsTable createAlias(String alias) {
    return $LocalPaymentsTable(attachedDatabase, alias);
  }
}

class LocalPayment extends DataClass implements Insertable<LocalPayment> {
  final String clientUuid;
  final int subscriberId;
  final String subscriberName;
  final String accountNo;
  final String? phone;
  final int amountMinor;
  final String method;
  final String? reference;
  final DateTime paidAt;
  final String? receiptNo;
  final String? receiptUrl;
  final int? balanceAfterMinor;
  const LocalPayment({
    required this.clientUuid,
    required this.subscriberId,
    required this.subscriberName,
    required this.accountNo,
    this.phone,
    required this.amountMinor,
    required this.method,
    this.reference,
    required this.paidAt,
    this.receiptNo,
    this.receiptUrl,
    this.balanceAfterMinor,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['client_uuid'] = Variable<String>(clientUuid);
    map['subscriber_id'] = Variable<int>(subscriberId);
    map['subscriber_name'] = Variable<String>(subscriberName);
    map['account_no'] = Variable<String>(accountNo);
    if (!nullToAbsent || phone != null) {
      map['phone'] = Variable<String>(phone);
    }
    map['amount_minor'] = Variable<int>(amountMinor);
    map['method'] = Variable<String>(method);
    if (!nullToAbsent || reference != null) {
      map['reference'] = Variable<String>(reference);
    }
    map['paid_at'] = Variable<DateTime>(paidAt);
    if (!nullToAbsent || receiptNo != null) {
      map['receipt_no'] = Variable<String>(receiptNo);
    }
    if (!nullToAbsent || receiptUrl != null) {
      map['receipt_url'] = Variable<String>(receiptUrl);
    }
    if (!nullToAbsent || balanceAfterMinor != null) {
      map['balance_after_minor'] = Variable<int>(balanceAfterMinor);
    }
    return map;
  }

  LocalPaymentsCompanion toCompanion(bool nullToAbsent) {
    return LocalPaymentsCompanion(
      clientUuid: Value(clientUuid),
      subscriberId: Value(subscriberId),
      subscriberName: Value(subscriberName),
      accountNo: Value(accountNo),
      phone: phone == null && nullToAbsent ? const Value.absent() : Value(phone),
      amountMinor: Value(amountMinor),
      method: Value(method),
      reference: reference == null && nullToAbsent ? const Value.absent() : Value(reference),
      paidAt: Value(paidAt),
      receiptNo: receiptNo == null && nullToAbsent ? const Value.absent() : Value(receiptNo),
      receiptUrl: receiptUrl == null && nullToAbsent ? const Value.absent() : Value(receiptUrl),
      balanceAfterMinor: balanceAfterMinor == null && nullToAbsent ? const Value.absent() : Value(balanceAfterMinor),
    );
  }

  factory LocalPayment.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return LocalPayment(
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      subscriberId: serializer.fromJson<int>(json['subscriberId']),
      subscriberName: serializer.fromJson<String>(json['subscriberName']),
      accountNo: serializer.fromJson<String>(json['accountNo']),
      phone: serializer.fromJson<String?>(json['phone']),
      amountMinor: serializer.fromJson<int>(json['amountMinor']),
      method: serializer.fromJson<String>(json['method']),
      reference: serializer.fromJson<String?>(json['reference']),
      paidAt: serializer.fromJson<DateTime>(json['paidAt']),
      receiptNo: serializer.fromJson<String?>(json['receiptNo']),
      receiptUrl: serializer.fromJson<String?>(json['receiptUrl']),
      balanceAfterMinor: serializer.fromJson<int?>(json['balanceAfterMinor']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'clientUuid': serializer.toJson<String>(clientUuid),
      'subscriberId': serializer.toJson<int>(subscriberId),
      'subscriberName': serializer.toJson<String>(subscriberName),
      'accountNo': serializer.toJson<String>(accountNo),
      'phone': serializer.toJson<String?>(phone),
      'amountMinor': serializer.toJson<int>(amountMinor),
      'method': serializer.toJson<String>(method),
      'reference': serializer.toJson<String?>(reference),
      'paidAt': serializer.toJson<DateTime>(paidAt),
      'receiptNo': serializer.toJson<String?>(receiptNo),
      'receiptUrl': serializer.toJson<String?>(receiptUrl),
      'balanceAfterMinor': serializer.toJson<int?>(balanceAfterMinor),
    };
  }

  LocalPayment copyWith({
    String? clientUuid,
    int? subscriberId,
    String? subscriberName,
    String? accountNo,
    Value<String?> phone = const Value.absent(),
    int? amountMinor,
    String? method,
    Value<String?> reference = const Value.absent(),
    DateTime? paidAt,
    Value<String?> receiptNo = const Value.absent(),
    Value<String?> receiptUrl = const Value.absent(),
    Value<int?> balanceAfterMinor = const Value.absent(),
  }) => LocalPayment(
    clientUuid: clientUuid ?? this.clientUuid,
    subscriberId: subscriberId ?? this.subscriberId,
    subscriberName: subscriberName ?? this.subscriberName,
    accountNo: accountNo ?? this.accountNo,
    phone: phone.present ? phone.value : this.phone,
    amountMinor: amountMinor ?? this.amountMinor,
    method: method ?? this.method,
    reference: reference.present ? reference.value : this.reference,
    paidAt: paidAt ?? this.paidAt,
    receiptNo: receiptNo.present ? receiptNo.value : this.receiptNo,
    receiptUrl: receiptUrl.present ? receiptUrl.value : this.receiptUrl,
    balanceAfterMinor: balanceAfterMinor.present ? balanceAfterMinor.value : this.balanceAfterMinor,
  );
  LocalPayment copyWithCompanion(LocalPaymentsCompanion data) {
    return LocalPayment(
      clientUuid: data.clientUuid.present ? data.clientUuid.value : this.clientUuid,
      subscriberId: data.subscriberId.present ? data.subscriberId.value : this.subscriberId,
      subscriberName: data.subscriberName.present ? data.subscriberName.value : this.subscriberName,
      accountNo: data.accountNo.present ? data.accountNo.value : this.accountNo,
      phone: data.phone.present ? data.phone.value : this.phone,
      amountMinor: data.amountMinor.present ? data.amountMinor.value : this.amountMinor,
      method: data.method.present ? data.method.value : this.method,
      reference: data.reference.present ? data.reference.value : this.reference,
      paidAt: data.paidAt.present ? data.paidAt.value : this.paidAt,
      receiptNo: data.receiptNo.present ? data.receiptNo.value : this.receiptNo,
      receiptUrl: data.receiptUrl.present ? data.receiptUrl.value : this.receiptUrl,
      balanceAfterMinor: data.balanceAfterMinor.present ? data.balanceAfterMinor.value : this.balanceAfterMinor,
    );
  }

  @override
  String toString() {
    return (StringBuffer('LocalPayment(')
          ..write('clientUuid: $clientUuid, ')
          ..write('subscriberId: $subscriberId, ')
          ..write('subscriberName: $subscriberName, ')
          ..write('accountNo: $accountNo, ')
          ..write('phone: $phone, ')
          ..write('amountMinor: $amountMinor, ')
          ..write('method: $method, ')
          ..write('reference: $reference, ')
          ..write('paidAt: $paidAt, ')
          ..write('receiptNo: $receiptNo, ')
          ..write('receiptUrl: $receiptUrl, ')
          ..write('balanceAfterMinor: $balanceAfterMinor')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    clientUuid,
    subscriberId,
    subscriberName,
    accountNo,
    phone,
    amountMinor,
    method,
    reference,
    paidAt,
    receiptNo,
    receiptUrl,
    balanceAfterMinor,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is LocalPayment &&
          other.clientUuid == this.clientUuid &&
          other.subscriberId == this.subscriberId &&
          other.subscriberName == this.subscriberName &&
          other.accountNo == this.accountNo &&
          other.phone == this.phone &&
          other.amountMinor == this.amountMinor &&
          other.method == this.method &&
          other.reference == this.reference &&
          other.paidAt == this.paidAt &&
          other.receiptNo == this.receiptNo &&
          other.receiptUrl == this.receiptUrl &&
          other.balanceAfterMinor == this.balanceAfterMinor);
}

class LocalPaymentsCompanion extends UpdateCompanion<LocalPayment> {
  final Value<String> clientUuid;
  final Value<int> subscriberId;
  final Value<String> subscriberName;
  final Value<String> accountNo;
  final Value<String?> phone;
  final Value<int> amountMinor;
  final Value<String> method;
  final Value<String?> reference;
  final Value<DateTime> paidAt;
  final Value<String?> receiptNo;
  final Value<String?> receiptUrl;
  final Value<int?> balanceAfterMinor;
  final Value<int> rowid;
  const LocalPaymentsCompanion({
    this.clientUuid = const Value.absent(),
    this.subscriberId = const Value.absent(),
    this.subscriberName = const Value.absent(),
    this.accountNo = const Value.absent(),
    this.phone = const Value.absent(),
    this.amountMinor = const Value.absent(),
    this.method = const Value.absent(),
    this.reference = const Value.absent(),
    this.paidAt = const Value.absent(),
    this.receiptNo = const Value.absent(),
    this.receiptUrl = const Value.absent(),
    this.balanceAfterMinor = const Value.absent(),
    this.rowid = const Value.absent(),
  });
  LocalPaymentsCompanion.insert({
    required String clientUuid,
    required int subscriberId,
    required String subscriberName,
    required String accountNo,
    this.phone = const Value.absent(),
    required int amountMinor,
    required String method,
    this.reference = const Value.absent(),
    required DateTime paidAt,
    this.receiptNo = const Value.absent(),
    this.receiptUrl = const Value.absent(),
    this.balanceAfterMinor = const Value.absent(),
    this.rowid = const Value.absent(),
  }) : clientUuid = Value(clientUuid),
       subscriberId = Value(subscriberId),
       subscriberName = Value(subscriberName),
       accountNo = Value(accountNo),
       amountMinor = Value(amountMinor),
       method = Value(method),
       paidAt = Value(paidAt);
  static Insertable<LocalPayment> custom({
    Expression<String>? clientUuid,
    Expression<int>? subscriberId,
    Expression<String>? subscriberName,
    Expression<String>? accountNo,
    Expression<String>? phone,
    Expression<int>? amountMinor,
    Expression<String>? method,
    Expression<String>? reference,
    Expression<DateTime>? paidAt,
    Expression<String>? receiptNo,
    Expression<String>? receiptUrl,
    Expression<int>? balanceAfterMinor,
    Expression<int>? rowid,
  }) {
    return RawValuesInsertable({
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (subscriberId != null) 'subscriber_id': subscriberId,
      if (subscriberName != null) 'subscriber_name': subscriberName,
      if (accountNo != null) 'account_no': accountNo,
      if (phone != null) 'phone': phone,
      if (amountMinor != null) 'amount_minor': amountMinor,
      if (method != null) 'method': method,
      if (reference != null) 'reference': reference,
      if (paidAt != null) 'paid_at': paidAt,
      if (receiptNo != null) 'receipt_no': receiptNo,
      if (receiptUrl != null) 'receipt_url': receiptUrl,
      if (balanceAfterMinor != null) 'balance_after_minor': balanceAfterMinor,
      if (rowid != null) 'rowid': rowid,
    });
  }

  LocalPaymentsCompanion copyWith({
    Value<String>? clientUuid,
    Value<int>? subscriberId,
    Value<String>? subscriberName,
    Value<String>? accountNo,
    Value<String?>? phone,
    Value<int>? amountMinor,
    Value<String>? method,
    Value<String?>? reference,
    Value<DateTime>? paidAt,
    Value<String?>? receiptNo,
    Value<String?>? receiptUrl,
    Value<int?>? balanceAfterMinor,
    Value<int>? rowid,
  }) {
    return LocalPaymentsCompanion(
      clientUuid: clientUuid ?? this.clientUuid,
      subscriberId: subscriberId ?? this.subscriberId,
      subscriberName: subscriberName ?? this.subscriberName,
      accountNo: accountNo ?? this.accountNo,
      phone: phone ?? this.phone,
      amountMinor: amountMinor ?? this.amountMinor,
      method: method ?? this.method,
      reference: reference ?? this.reference,
      paidAt: paidAt ?? this.paidAt,
      receiptNo: receiptNo ?? this.receiptNo,
      receiptUrl: receiptUrl ?? this.receiptUrl,
      balanceAfterMinor: balanceAfterMinor ?? this.balanceAfterMinor,
      rowid: rowid ?? this.rowid,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (clientUuid.present) {
      map['client_uuid'] = Variable<String>(clientUuid.value);
    }
    if (subscriberId.present) {
      map['subscriber_id'] = Variable<int>(subscriberId.value);
    }
    if (subscriberName.present) {
      map['subscriber_name'] = Variable<String>(subscriberName.value);
    }
    if (accountNo.present) {
      map['account_no'] = Variable<String>(accountNo.value);
    }
    if (phone.present) {
      map['phone'] = Variable<String>(phone.value);
    }
    if (amountMinor.present) {
      map['amount_minor'] = Variable<int>(amountMinor.value);
    }
    if (method.present) {
      map['method'] = Variable<String>(method.value);
    }
    if (reference.present) {
      map['reference'] = Variable<String>(reference.value);
    }
    if (paidAt.present) {
      map['paid_at'] = Variable<DateTime>(paidAt.value);
    }
    if (receiptNo.present) {
      map['receipt_no'] = Variable<String>(receiptNo.value);
    }
    if (receiptUrl.present) {
      map['receipt_url'] = Variable<String>(receiptUrl.value);
    }
    if (balanceAfterMinor.present) {
      map['balance_after_minor'] = Variable<int>(balanceAfterMinor.value);
    }
    if (rowid.present) {
      map['rowid'] = Variable<int>(rowid.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('LocalPaymentsCompanion(')
          ..write('clientUuid: $clientUuid, ')
          ..write('subscriberId: $subscriberId, ')
          ..write('subscriberName: $subscriberName, ')
          ..write('accountNo: $accountNo, ')
          ..write('phone: $phone, ')
          ..write('amountMinor: $amountMinor, ')
          ..write('method: $method, ')
          ..write('reference: $reference, ')
          ..write('paidAt: $paidAt, ')
          ..write('receiptNo: $receiptNo, ')
          ..write('receiptUrl: $receiptUrl, ')
          ..write('balanceAfterMinor: $balanceAfterMinor, ')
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
    defaultConstraints: GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'),
  );
  static const VerificationMeta _clientUuidMeta = const VerificationMeta('clientUuid');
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
  static const VerificationMeta _payloadJsonMeta = const VerificationMeta('payloadJson');
  @override
  late final GeneratedColumn<String> payloadJson = GeneratedColumn<String>(
    'payload_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _subscriberIdMeta = const VerificationMeta('subscriberId');
  @override
  late final GeneratedColumn<int> subscriberId = GeneratedColumn<int>(
    'subscriber_id',
    aliasedName,
    true,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _amountMinorMeta = const VerificationMeta('amountMinor');
  @override
  late final GeneratedColumn<int> amountMinor = GeneratedColumn<int>(
    'amount_minor',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
    defaultValue: const Constant(0),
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
  static const VerificationMeta _createdAtMeta = const VerificationMeta('createdAt');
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
    subscriberId,
    amountMinor,
    status,
    attempts,
    lastError,
    createdAt,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'outbox';
  @override
  VerificationContext validateIntegrity(Insertable<OutboxData> instance, {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('client_uuid')) {
      context.handle(_clientUuidMeta, clientUuid.isAcceptableOrUnknown(data['client_uuid']!, _clientUuidMeta));
    } else if (isInserting) {
      context.missing(_clientUuidMeta);
    }
    if (data.containsKey('kind')) {
      context.handle(_kindMeta, kind.isAcceptableOrUnknown(data['kind']!, _kindMeta));
    } else if (isInserting) {
      context.missing(_kindMeta);
    }
    if (data.containsKey('payload_json')) {
      context.handle(_payloadJsonMeta, payloadJson.isAcceptableOrUnknown(data['payload_json']!, _payloadJsonMeta));
    } else if (isInserting) {
      context.missing(_payloadJsonMeta);
    }
    if (data.containsKey('subscriber_id')) {
      context.handle(_subscriberIdMeta, subscriberId.isAcceptableOrUnknown(data['subscriber_id']!, _subscriberIdMeta));
    }
    if (data.containsKey('amount_minor')) {
      context.handle(_amountMinorMeta, amountMinor.isAcceptableOrUnknown(data['amount_minor']!, _amountMinorMeta));
    }
    if (data.containsKey('status')) {
      context.handle(_statusMeta, status.isAcceptableOrUnknown(data['status']!, _statusMeta));
    }
    if (data.containsKey('attempts')) {
      context.handle(_attemptsMeta, attempts.isAcceptableOrUnknown(data['attempts']!, _attemptsMeta));
    }
    if (data.containsKey('last_error')) {
      context.handle(_lastErrorMeta, lastError.isAcceptableOrUnknown(data['last_error']!, _lastErrorMeta));
    }
    if (data.containsKey('created_at')) {
      context.handle(_createdAtMeta, createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta));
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
      id: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      clientUuid: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}client_uuid'])!,
      kind: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}kind'])!,
      payloadJson: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}payload_json'])!,
      subscriberId: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}subscriber_id']),
      amountMinor: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}amount_minor'])!,
      status: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}status'])!,
      attempts: attachedDatabase.typeMapping.read(DriftSqlType.int, data['${effectivePrefix}attempts'])!,
      lastError: attachedDatabase.typeMapping.read(DriftSqlType.string, data['${effectivePrefix}last_error']),
      createdAt: attachedDatabase.typeMapping.read(DriftSqlType.dateTime, data['${effectivePrefix}created_at'])!,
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

  /// reading | photo | payment | order_done | session_close
  final String kind;
  final String payloadJson;
  final int? subscriberId;

  /// Payments: amount (subtracted from the shown balance while pending).
  final int amountMinor;
  final String status;
  final int attempts;
  final String? lastError;
  final DateTime createdAt;
  const OutboxData({
    required this.id,
    required this.clientUuid,
    required this.kind,
    required this.payloadJson,
    this.subscriberId,
    required this.amountMinor,
    required this.status,
    required this.attempts,
    this.lastError,
    required this.createdAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['client_uuid'] = Variable<String>(clientUuid);
    map['kind'] = Variable<String>(kind);
    map['payload_json'] = Variable<String>(payloadJson);
    if (!nullToAbsent || subscriberId != null) {
      map['subscriber_id'] = Variable<int>(subscriberId);
    }
    map['amount_minor'] = Variable<int>(amountMinor);
    map['status'] = Variable<String>(status);
    map['attempts'] = Variable<int>(attempts);
    if (!nullToAbsent || lastError != null) {
      map['last_error'] = Variable<String>(lastError);
    }
    map['created_at'] = Variable<DateTime>(createdAt);
    return map;
  }

  OutboxCompanion toCompanion(bool nullToAbsent) {
    return OutboxCompanion(
      id: Value(id),
      clientUuid: Value(clientUuid),
      kind: Value(kind),
      payloadJson: Value(payloadJson),
      subscriberId: subscriberId == null && nullToAbsent ? const Value.absent() : Value(subscriberId),
      amountMinor: Value(amountMinor),
      status: Value(status),
      attempts: Value(attempts),
      lastError: lastError == null && nullToAbsent ? const Value.absent() : Value(lastError),
      createdAt: Value(createdAt),
    );
  }

  factory OutboxData.fromJson(Map<String, dynamic> json, {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return OutboxData(
      id: serializer.fromJson<int>(json['id']),
      clientUuid: serializer.fromJson<String>(json['clientUuid']),
      kind: serializer.fromJson<String>(json['kind']),
      payloadJson: serializer.fromJson<String>(json['payloadJson']),
      subscriberId: serializer.fromJson<int?>(json['subscriberId']),
      amountMinor: serializer.fromJson<int>(json['amountMinor']),
      status: serializer.fromJson<String>(json['status']),
      attempts: serializer.fromJson<int>(json['attempts']),
      lastError: serializer.fromJson<String?>(json['lastError']),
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
      'subscriberId': serializer.toJson<int?>(subscriberId),
      'amountMinor': serializer.toJson<int>(amountMinor),
      'status': serializer.toJson<String>(status),
      'attempts': serializer.toJson<int>(attempts),
      'lastError': serializer.toJson<String?>(lastError),
      'createdAt': serializer.toJson<DateTime>(createdAt),
    };
  }

  OutboxData copyWith({
    int? id,
    String? clientUuid,
    String? kind,
    String? payloadJson,
    Value<int?> subscriberId = const Value.absent(),
    int? amountMinor,
    String? status,
    int? attempts,
    Value<String?> lastError = const Value.absent(),
    DateTime? createdAt,
  }) => OutboxData(
    id: id ?? this.id,
    clientUuid: clientUuid ?? this.clientUuid,
    kind: kind ?? this.kind,
    payloadJson: payloadJson ?? this.payloadJson,
    subscriberId: subscriberId.present ? subscriberId.value : this.subscriberId,
    amountMinor: amountMinor ?? this.amountMinor,
    status: status ?? this.status,
    attempts: attempts ?? this.attempts,
    lastError: lastError.present ? lastError.value : this.lastError,
    createdAt: createdAt ?? this.createdAt,
  );
  OutboxData copyWithCompanion(OutboxCompanion data) {
    return OutboxData(
      id: data.id.present ? data.id.value : this.id,
      clientUuid: data.clientUuid.present ? data.clientUuid.value : this.clientUuid,
      kind: data.kind.present ? data.kind.value : this.kind,
      payloadJson: data.payloadJson.present ? data.payloadJson.value : this.payloadJson,
      subscriberId: data.subscriberId.present ? data.subscriberId.value : this.subscriberId,
      amountMinor: data.amountMinor.present ? data.amountMinor.value : this.amountMinor,
      status: data.status.present ? data.status.value : this.status,
      attempts: data.attempts.present ? data.attempts.value : this.attempts,
      lastError: data.lastError.present ? data.lastError.value : this.lastError,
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
          ..write('subscriberId: $subscriberId, ')
          ..write('amountMinor: $amountMinor, ')
          ..write('status: $status, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('createdAt: $createdAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, clientUuid, kind, payloadJson, subscriberId, amountMinor, status, attempts, lastError, createdAt);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is OutboxData &&
          other.id == this.id &&
          other.clientUuid == this.clientUuid &&
          other.kind == this.kind &&
          other.payloadJson == this.payloadJson &&
          other.subscriberId == this.subscriberId &&
          other.amountMinor == this.amountMinor &&
          other.status == this.status &&
          other.attempts == this.attempts &&
          other.lastError == this.lastError &&
          other.createdAt == this.createdAt);
}

class OutboxCompanion extends UpdateCompanion<OutboxData> {
  final Value<int> id;
  final Value<String> clientUuid;
  final Value<String> kind;
  final Value<String> payloadJson;
  final Value<int?> subscriberId;
  final Value<int> amountMinor;
  final Value<String> status;
  final Value<int> attempts;
  final Value<String?> lastError;
  final Value<DateTime> createdAt;
  const OutboxCompanion({
    this.id = const Value.absent(),
    this.clientUuid = const Value.absent(),
    this.kind = const Value.absent(),
    this.payloadJson = const Value.absent(),
    this.subscriberId = const Value.absent(),
    this.amountMinor = const Value.absent(),
    this.status = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
    this.createdAt = const Value.absent(),
  });
  OutboxCompanion.insert({
    this.id = const Value.absent(),
    required String clientUuid,
    required String kind,
    required String payloadJson,
    this.subscriberId = const Value.absent(),
    this.amountMinor = const Value.absent(),
    this.status = const Value.absent(),
    this.attempts = const Value.absent(),
    this.lastError = const Value.absent(),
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
    Expression<int>? subscriberId,
    Expression<int>? amountMinor,
    Expression<String>? status,
    Expression<int>? attempts,
    Expression<String>? lastError,
    Expression<DateTime>? createdAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (clientUuid != null) 'client_uuid': clientUuid,
      if (kind != null) 'kind': kind,
      if (payloadJson != null) 'payload_json': payloadJson,
      if (subscriberId != null) 'subscriber_id': subscriberId,
      if (amountMinor != null) 'amount_minor': amountMinor,
      if (status != null) 'status': status,
      if (attempts != null) 'attempts': attempts,
      if (lastError != null) 'last_error': lastError,
      if (createdAt != null) 'created_at': createdAt,
    });
  }

  OutboxCompanion copyWith({
    Value<int>? id,
    Value<String>? clientUuid,
    Value<String>? kind,
    Value<String>? payloadJson,
    Value<int?>? subscriberId,
    Value<int>? amountMinor,
    Value<String>? status,
    Value<int>? attempts,
    Value<String?>? lastError,
    Value<DateTime>? createdAt,
  }) {
    return OutboxCompanion(
      id: id ?? this.id,
      clientUuid: clientUuid ?? this.clientUuid,
      kind: kind ?? this.kind,
      payloadJson: payloadJson ?? this.payloadJson,
      subscriberId: subscriberId ?? this.subscriberId,
      amountMinor: amountMinor ?? this.amountMinor,
      status: status ?? this.status,
      attempts: attempts ?? this.attempts,
      lastError: lastError ?? this.lastError,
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
    if (subscriberId.present) {
      map['subscriber_id'] = Variable<int>(subscriberId.value);
    }
    if (amountMinor.present) {
      map['amount_minor'] = Variable<int>(amountMinor.value);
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
          ..write('subscriberId: $subscriberId, ')
          ..write('amountMinor: $amountMinor, ')
          ..write('status: $status, ')
          ..write('attempts: $attempts, ')
          ..write('lastError: $lastError, ')
          ..write('createdAt: $createdAt')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $RouteSubscribersTable routeSubscribers = $RouteSubscribersTable(this);
  late final $OrdersTable orders = $OrdersTable(this);
  late final $LocalReadingsTable localReadings = $LocalReadingsTable(this);
  late final $LocalPaymentsTable localPayments = $LocalPaymentsTable(this);
  late final $OutboxTable outbox = $OutboxTable(this);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables => allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [routeSubscribers, orders, localReadings, localPayments, outbox];
}

typedef $$RouteSubscribersTableCreateCompanionBuilder = RouteSubscribersCompanion Function({
  Value<int> id,
  required String accountNo,
  required String name,
  Value<String?> phone,
  Value<String?> address,
  required int lineId,
  Value<String> lineName,
  Value<int> lineOrder,
  Value<int> routeOrder,
  required String category,
  required String billingType,
  Value<int?> amperes,
  required String status,
  Value<int?> meterId,
  Value<String?> meterSerial,
  Value<int> meterDigits,
  Value<int?> lastValue,
  Value<DateTime?> lastReadAt,
  Value<String?> lastFlag,
  Value<int> balanceMinor,
  Value<int> openBills,
  Value<String?> pendingOrder,
});
typedef $$RouteSubscribersTableUpdateCompanionBuilder = RouteSubscribersCompanion Function({
  Value<int> id,
  Value<String> accountNo,
  Value<String> name,
  Value<String?> phone,
  Value<String?> address,
  Value<int> lineId,
  Value<String> lineName,
  Value<int> lineOrder,
  Value<int> routeOrder,
  Value<String> category,
  Value<String> billingType,
  Value<int?> amperes,
  Value<String> status,
  Value<int?> meterId,
  Value<String?> meterSerial,
  Value<int> meterDigits,
  Value<int?> lastValue,
  Value<DateTime?> lastReadAt,
  Value<String?> lastFlag,
  Value<int> balanceMinor,
  Value<int> openBills,
  Value<String?> pendingOrder,
});

class $$RouteSubscribersTableFilterComposer extends Composer<_$AppDatabase, $RouteSubscribersTable> {
  $$RouteSubscribersTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get name => $composableBuilder(column: $table.name, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get address => $composableBuilder(column: $table.address, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get lineId => $composableBuilder(column: $table.lineId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get lineName => $composableBuilder(column: $table.lineName, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get lineOrder => $composableBuilder(column: $table.lineOrder, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get routeOrder => $composableBuilder(column: $table.routeOrder, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get category => $composableBuilder(column: $table.category, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get billingType => $composableBuilder(column: $table.billingType, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get amperes => $composableBuilder(column: $table.amperes, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get meterId => $composableBuilder(column: $table.meterId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get meterSerial => $composableBuilder(column: $table.meterSerial, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get meterDigits => $composableBuilder(column: $table.meterDigits, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get lastValue => $composableBuilder(column: $table.lastValue, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get lastReadAt => $composableBuilder(column: $table.lastReadAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get lastFlag => $composableBuilder(column: $table.lastFlag, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get balanceMinor => $composableBuilder(column: $table.balanceMinor, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get openBills => $composableBuilder(column: $table.openBills, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get pendingOrder => $composableBuilder(column: $table.pendingOrder, builder: (column) => ColumnFilters(column));
}

class $$RouteSubscribersTableOrderingComposer extends Composer<_$AppDatabase, $RouteSubscribersTable> {
  $$RouteSubscribersTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get name => $composableBuilder(column: $table.name, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get address => $composableBuilder(column: $table.address, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get lineId => $composableBuilder(column: $table.lineId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get lineName => $composableBuilder(column: $table.lineName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get lineOrder => $composableBuilder(column: $table.lineOrder, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get routeOrder => $composableBuilder(column: $table.routeOrder, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get category => $composableBuilder(column: $table.category, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get billingType => $composableBuilder(column: $table.billingType, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get amperes => $composableBuilder(column: $table.amperes, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get meterId => $composableBuilder(column: $table.meterId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get meterSerial => $composableBuilder(column: $table.meterSerial, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get meterDigits => $composableBuilder(column: $table.meterDigits, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get lastValue => $composableBuilder(column: $table.lastValue, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get lastReadAt => $composableBuilder(column: $table.lastReadAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get lastFlag => $composableBuilder(column: $table.lastFlag, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get balanceMinor => $composableBuilder(column: $table.balanceMinor, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get openBills => $composableBuilder(column: $table.openBills, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get pendingOrder => $composableBuilder(column: $table.pendingOrder, builder: (column) => ColumnOrderings(column));
}

class $$RouteSubscribersTableAnnotationComposer extends Composer<_$AppDatabase, $RouteSubscribersTable> {
  $$RouteSubscribersTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id => $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => column);

  GeneratedColumn<String> get name => $composableBuilder(column: $table.name, builder: (column) => column);

  GeneratedColumn<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => column);

  GeneratedColumn<String> get address => $composableBuilder(column: $table.address, builder: (column) => column);

  GeneratedColumn<int> get lineId => $composableBuilder(column: $table.lineId, builder: (column) => column);

  GeneratedColumn<String> get lineName => $composableBuilder(column: $table.lineName, builder: (column) => column);

  GeneratedColumn<int> get lineOrder => $composableBuilder(column: $table.lineOrder, builder: (column) => column);

  GeneratedColumn<int> get routeOrder => $composableBuilder(column: $table.routeOrder, builder: (column) => column);

  GeneratedColumn<String> get category => $composableBuilder(column: $table.category, builder: (column) => column);

  GeneratedColumn<String> get billingType => $composableBuilder(column: $table.billingType, builder: (column) => column);

  GeneratedColumn<int> get amperes => $composableBuilder(column: $table.amperes, builder: (column) => column);

  GeneratedColumn<String> get status => $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<int> get meterId => $composableBuilder(column: $table.meterId, builder: (column) => column);

  GeneratedColumn<String> get meterSerial => $composableBuilder(column: $table.meterSerial, builder: (column) => column);

  GeneratedColumn<int> get meterDigits => $composableBuilder(column: $table.meterDigits, builder: (column) => column);

  GeneratedColumn<int> get lastValue => $composableBuilder(column: $table.lastValue, builder: (column) => column);

  GeneratedColumn<DateTime> get lastReadAt => $composableBuilder(column: $table.lastReadAt, builder: (column) => column);

  GeneratedColumn<String> get lastFlag => $composableBuilder(column: $table.lastFlag, builder: (column) => column);

  GeneratedColumn<int> get balanceMinor => $composableBuilder(column: $table.balanceMinor, builder: (column) => column);

  GeneratedColumn<int> get openBills => $composableBuilder(column: $table.openBills, builder: (column) => column);

  GeneratedColumn<String> get pendingOrder => $composableBuilder(column: $table.pendingOrder, builder: (column) => column);
}

class $$RouteSubscribersTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $RouteSubscribersTable,
          RouteSubscriber,
          $$RouteSubscribersTableFilterComposer,
          $$RouteSubscribersTableOrderingComposer,
          $$RouteSubscribersTableAnnotationComposer,
          $$RouteSubscribersTableCreateCompanionBuilder,
          $$RouteSubscribersTableUpdateCompanionBuilder,
          (RouteSubscriber, BaseReferences<_$AppDatabase, $RouteSubscribersTable, RouteSubscriber>),
          RouteSubscriber,
          PrefetchHooks Function()
        > {
  $$RouteSubscribersTableTableManager(_$AppDatabase db, $RouteSubscribersTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$RouteSubscribersTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$RouteSubscribersTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$RouteSubscribersTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> accountNo = const Value.absent(),
                Value<String> name = const Value.absent(),
                Value<String?> phone = const Value.absent(),
                Value<String?> address = const Value.absent(),
                Value<int> lineId = const Value.absent(),
                Value<String> lineName = const Value.absent(),
                Value<int> lineOrder = const Value.absent(),
                Value<int> routeOrder = const Value.absent(),
                Value<String> category = const Value.absent(),
                Value<String> billingType = const Value.absent(),
                Value<int?> amperes = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int?> meterId = const Value.absent(),
                Value<String?> meterSerial = const Value.absent(),
                Value<int> meterDigits = const Value.absent(),
                Value<int?> lastValue = const Value.absent(),
                Value<DateTime?> lastReadAt = const Value.absent(),
                Value<String?> lastFlag = const Value.absent(),
                Value<int> balanceMinor = const Value.absent(),
                Value<int> openBills = const Value.absent(),
                Value<String?> pendingOrder = const Value.absent(),
              }) => RouteSubscribersCompanion(
                id: id,
                accountNo: accountNo,
                name: name,
                phone: phone,
                address: address,
                lineId: lineId,
                lineName: lineName,
                lineOrder: lineOrder,
                routeOrder: routeOrder,
                category: category,
                billingType: billingType,
                amperes: amperes,
                status: status,
                meterId: meterId,
                meterSerial: meterSerial,
                meterDigits: meterDigits,
                lastValue: lastValue,
                lastReadAt: lastReadAt,
                lastFlag: lastFlag,
                balanceMinor: balanceMinor,
                openBills: openBills,
                pendingOrder: pendingOrder,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String accountNo,
                required String name,
                Value<String?> phone = const Value.absent(),
                Value<String?> address = const Value.absent(),
                required int lineId,
                Value<String> lineName = const Value.absent(),
                Value<int> lineOrder = const Value.absent(),
                Value<int> routeOrder = const Value.absent(),
                required String category,
                required String billingType,
                Value<int?> amperes = const Value.absent(),
                required String status,
                Value<int?> meterId = const Value.absent(),
                Value<String?> meterSerial = const Value.absent(),
                Value<int> meterDigits = const Value.absent(),
                Value<int?> lastValue = const Value.absent(),
                Value<DateTime?> lastReadAt = const Value.absent(),
                Value<String?> lastFlag = const Value.absent(),
                Value<int> balanceMinor = const Value.absent(),
                Value<int> openBills = const Value.absent(),
                Value<String?> pendingOrder = const Value.absent(),
              }) => RouteSubscribersCompanion.insert(
                id: id,
                accountNo: accountNo,
                name: name,
                phone: phone,
                address: address,
                lineId: lineId,
                lineName: lineName,
                lineOrder: lineOrder,
                routeOrder: routeOrder,
                category: category,
                billingType: billingType,
                amperes: amperes,
                status: status,
                meterId: meterId,
                meterSerial: meterSerial,
                meterDigits: meterDigits,
                lastValue: lastValue,
                lastReadAt: lastReadAt,
                lastFlag: lastFlag,
                balanceMinor: balanceMinor,
                openBills: openBills,
                pendingOrder: pendingOrder,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$RouteSubscribersTable, RouteSubscriber>(table),
                  BaseReferences<_$AppDatabase, $RouteSubscribersTable, RouteSubscriber>(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$RouteSubscribersTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $RouteSubscribersTable,
      RouteSubscriber,
      $$RouteSubscribersTableFilterComposer,
      $$RouteSubscribersTableOrderingComposer,
      $$RouteSubscribersTableAnnotationComposer,
      $$RouteSubscribersTableCreateCompanionBuilder,
      $$RouteSubscribersTableUpdateCompanionBuilder,
      (RouteSubscriber, BaseReferences<_$AppDatabase, $RouteSubscribersTable, RouteSubscriber>),
      RouteSubscriber,
      PrefetchHooks Function()
    >;
typedef $$OrdersTableCreateCompanionBuilder = OrdersCompanion Function({
  Value<int> id,
  required String type,
  required String status,
  Value<String?> reason,
  required int subscriberId,
  required String subscriberName,
  required String accountNo,
  Value<String?> address,
  Value<String?> lineName,
  Value<bool> doneLocally,
});
typedef $$OrdersTableUpdateCompanionBuilder = OrdersCompanion Function({
  Value<int> id,
  Value<String> type,
  Value<String> status,
  Value<String?> reason,
  Value<int> subscriberId,
  Value<String> subscriberName,
  Value<String> accountNo,
  Value<String?> address,
  Value<String?> lineName,
  Value<bool> doneLocally,
});

class $$OrdersTableFilterComposer extends Composer<_$AppDatabase, $OrdersTable> {
  $$OrdersTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get type => $composableBuilder(column: $table.type, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get reason => $composableBuilder(column: $table.reason, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get subscriberName => $composableBuilder(column: $table.subscriberName, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get address => $composableBuilder(column: $table.address, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get lineName => $composableBuilder(column: $table.lineName, builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get doneLocally => $composableBuilder(column: $table.doneLocally, builder: (column) => ColumnFilters(column));
}

class $$OrdersTableOrderingComposer extends Composer<_$AppDatabase, $OrdersTable> {
  $$OrdersTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get type => $composableBuilder(column: $table.type, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get reason => $composableBuilder(column: $table.reason, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get subscriberName =>
      $composableBuilder(column: $table.subscriberName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get address => $composableBuilder(column: $table.address, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get lineName => $composableBuilder(column: $table.lineName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get doneLocally => $composableBuilder(column: $table.doneLocally, builder: (column) => ColumnOrderings(column));
}

class $$OrdersTableAnnotationComposer extends Composer<_$AppDatabase, $OrdersTable> {
  $$OrdersTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id => $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get type => $composableBuilder(column: $table.type, builder: (column) => column);

  GeneratedColumn<String> get status => $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<String> get reason => $composableBuilder(column: $table.reason, builder: (column) => column);

  GeneratedColumn<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => column);

  GeneratedColumn<String> get subscriberName => $composableBuilder(column: $table.subscriberName, builder: (column) => column);

  GeneratedColumn<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => column);

  GeneratedColumn<String> get address => $composableBuilder(column: $table.address, builder: (column) => column);

  GeneratedColumn<String> get lineName => $composableBuilder(column: $table.lineName, builder: (column) => column);

  GeneratedColumn<bool> get doneLocally => $composableBuilder(column: $table.doneLocally, builder: (column) => column);
}

class $$OrdersTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $OrdersTable,
          Order,
          $$OrdersTableFilterComposer,
          $$OrdersTableOrderingComposer,
          $$OrdersTableAnnotationComposer,
          $$OrdersTableCreateCompanionBuilder,
          $$OrdersTableUpdateCompanionBuilder,
          (Order, BaseReferences<_$AppDatabase, $OrdersTable, Order>),
          Order,
          PrefetchHooks Function()
        > {
  $$OrdersTableTableManager(_$AppDatabase db, $OrdersTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$OrdersTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$OrdersTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$OrdersTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> type = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<String?> reason = const Value.absent(),
                Value<int> subscriberId = const Value.absent(),
                Value<String> subscriberName = const Value.absent(),
                Value<String> accountNo = const Value.absent(),
                Value<String?> address = const Value.absent(),
                Value<String?> lineName = const Value.absent(),
                Value<bool> doneLocally = const Value.absent(),
              }) => OrdersCompanion(
                id: id,
                type: type,
                status: status,
                reason: reason,
                subscriberId: subscriberId,
                subscriberName: subscriberName,
                accountNo: accountNo,
                address: address,
                lineName: lineName,
                doneLocally: doneLocally,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String type,
                required String status,
                Value<String?> reason = const Value.absent(),
                required int subscriberId,
                required String subscriberName,
                required String accountNo,
                Value<String?> address = const Value.absent(),
                Value<String?> lineName = const Value.absent(),
                Value<bool> doneLocally = const Value.absent(),
              }) => OrdersCompanion.insert(
                id: id,
                type: type,
                status: status,
                reason: reason,
                subscriberId: subscriberId,
                subscriberName: subscriberName,
                accountNo: accountNo,
                address: address,
                lineName: lineName,
                doneLocally: doneLocally,
              ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable<$OrdersTable, Order>(table), BaseReferences<_$AppDatabase, $OrdersTable, Order>(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$OrdersTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $OrdersTable,
      Order,
      $$OrdersTableFilterComposer,
      $$OrdersTableOrderingComposer,
      $$OrdersTableAnnotationComposer,
      $$OrdersTableCreateCompanionBuilder,
      $$OrdersTableUpdateCompanionBuilder,
      (Order, BaseReferences<_$AppDatabase, $OrdersTable, Order>),
      Order,
      PrefetchHooks Function()
    >;
typedef $$LocalReadingsTableCreateCompanionBuilder = LocalReadingsCompanion Function({
  required String clientUuid,
  required int subscriberId,
  required int value,
  Value<int?> consumption,
  required String photoPath,
  required DateTime readAt,
  Value<String?> flag,
  Value<int> rowid,
});
typedef $$LocalReadingsTableUpdateCompanionBuilder = LocalReadingsCompanion Function({
  Value<String> clientUuid,
  Value<int> subscriberId,
  Value<int> value,
  Value<int?> consumption,
  Value<String> photoPath,
  Value<DateTime> readAt,
  Value<String?> flag,
  Value<int> rowid,
});

class $$LocalReadingsTableFilterComposer extends Composer<_$AppDatabase, $LocalReadingsTable> {
  $$LocalReadingsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get value => $composableBuilder(column: $table.value, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get consumption => $composableBuilder(column: $table.consumption, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get photoPath => $composableBuilder(column: $table.photoPath, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get readAt => $composableBuilder(column: $table.readAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get flag => $composableBuilder(column: $table.flag, builder: (column) => ColumnFilters(column));
}

class $$LocalReadingsTableOrderingComposer extends Composer<_$AppDatabase, $LocalReadingsTable> {
  $$LocalReadingsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get value => $composableBuilder(column: $table.value, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get consumption => $composableBuilder(column: $table.consumption, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get photoPath => $composableBuilder(column: $table.photoPath, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get readAt => $composableBuilder(column: $table.readAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get flag => $composableBuilder(column: $table.flag, builder: (column) => ColumnOrderings(column));
}

class $$LocalReadingsTableAnnotationComposer extends Composer<_$AppDatabase, $LocalReadingsTable> {
  $$LocalReadingsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => column);

  GeneratedColumn<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => column);

  GeneratedColumn<int> get value => $composableBuilder(column: $table.value, builder: (column) => column);

  GeneratedColumn<int> get consumption => $composableBuilder(column: $table.consumption, builder: (column) => column);

  GeneratedColumn<String> get photoPath => $composableBuilder(column: $table.photoPath, builder: (column) => column);

  GeneratedColumn<DateTime> get readAt => $composableBuilder(column: $table.readAt, builder: (column) => column);

  GeneratedColumn<String> get flag => $composableBuilder(column: $table.flag, builder: (column) => column);
}

class $$LocalReadingsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $LocalReadingsTable,
          LocalReading,
          $$LocalReadingsTableFilterComposer,
          $$LocalReadingsTableOrderingComposer,
          $$LocalReadingsTableAnnotationComposer,
          $$LocalReadingsTableCreateCompanionBuilder,
          $$LocalReadingsTableUpdateCompanionBuilder,
          (LocalReading, BaseReferences<_$AppDatabase, $LocalReadingsTable, LocalReading>),
          LocalReading,
          PrefetchHooks Function()
        > {
  $$LocalReadingsTableTableManager(_$AppDatabase db, $LocalReadingsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$LocalReadingsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$LocalReadingsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$LocalReadingsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<int> subscriberId = const Value.absent(),
                Value<int> value = const Value.absent(),
                Value<int?> consumption = const Value.absent(),
                Value<String> photoPath = const Value.absent(),
                Value<DateTime> readAt = const Value.absent(),
                Value<String?> flag = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => LocalReadingsCompanion(
                clientUuid: clientUuid,
                subscriberId: subscriberId,
                value: value,
                consumption: consumption,
                photoPath: photoPath,
                readAt: readAt,
                flag: flag,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                required int subscriberId,
                required int value,
                Value<int?> consumption = const Value.absent(),
                required String photoPath,
                required DateTime readAt,
                Value<String?> flag = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => LocalReadingsCompanion.insert(
                clientUuid: clientUuid,
                subscriberId: subscriberId,
                value: value,
                consumption: consumption,
                photoPath: photoPath,
                readAt: readAt,
                flag: flag,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$LocalReadingsTable, LocalReading>(table),
                  BaseReferences<_$AppDatabase, $LocalReadingsTable, LocalReading>(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$LocalReadingsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $LocalReadingsTable,
      LocalReading,
      $$LocalReadingsTableFilterComposer,
      $$LocalReadingsTableOrderingComposer,
      $$LocalReadingsTableAnnotationComposer,
      $$LocalReadingsTableCreateCompanionBuilder,
      $$LocalReadingsTableUpdateCompanionBuilder,
      (LocalReading, BaseReferences<_$AppDatabase, $LocalReadingsTable, LocalReading>),
      LocalReading,
      PrefetchHooks Function()
    >;
typedef $$LocalPaymentsTableCreateCompanionBuilder = LocalPaymentsCompanion Function({
  required String clientUuid,
  required int subscriberId,
  required String subscriberName,
  required String accountNo,
  Value<String?> phone,
  required int amountMinor,
  required String method,
  Value<String?> reference,
  required DateTime paidAt,
  Value<String?> receiptNo,
  Value<String?> receiptUrl,
  Value<int?> balanceAfterMinor,
  Value<int> rowid,
});
typedef $$LocalPaymentsTableUpdateCompanionBuilder = LocalPaymentsCompanion Function({
  Value<String> clientUuid,
  Value<int> subscriberId,
  Value<String> subscriberName,
  Value<String> accountNo,
  Value<String?> phone,
  Value<int> amountMinor,
  Value<String> method,
  Value<String?> reference,
  Value<DateTime> paidAt,
  Value<String?> receiptNo,
  Value<String?> receiptUrl,
  Value<int?> balanceAfterMinor,
  Value<int> rowid,
});

class $$LocalPaymentsTableFilterComposer extends Composer<_$AppDatabase, $LocalPaymentsTable> {
  $$LocalPaymentsTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get subscriberName => $composableBuilder(column: $table.subscriberName, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get amountMinor => $composableBuilder(column: $table.amountMinor, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get method => $composableBuilder(column: $table.method, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get reference => $composableBuilder(column: $table.reference, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get paidAt => $composableBuilder(column: $table.paidAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get receiptNo => $composableBuilder(column: $table.receiptNo, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get receiptUrl => $composableBuilder(column: $table.receiptUrl, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get balanceAfterMinor =>
      $composableBuilder(column: $table.balanceAfterMinor, builder: (column) => ColumnFilters(column));
}

class $$LocalPaymentsTableOrderingComposer extends Composer<_$AppDatabase, $LocalPaymentsTable> {
  $$LocalPaymentsTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get subscriberName =>
      $composableBuilder(column: $table.subscriberName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get amountMinor => $composableBuilder(column: $table.amountMinor, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get method => $composableBuilder(column: $table.method, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get reference => $composableBuilder(column: $table.reference, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get paidAt => $composableBuilder(column: $table.paidAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get receiptNo => $composableBuilder(column: $table.receiptNo, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get receiptUrl => $composableBuilder(column: $table.receiptUrl, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get balanceAfterMinor =>
      $composableBuilder(column: $table.balanceAfterMinor, builder: (column) => ColumnOrderings(column));
}

class $$LocalPaymentsTableAnnotationComposer extends Composer<_$AppDatabase, $LocalPaymentsTable> {
  $$LocalPaymentsTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => column);

  GeneratedColumn<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => column);

  GeneratedColumn<String> get subscriberName => $composableBuilder(column: $table.subscriberName, builder: (column) => column);

  GeneratedColumn<String> get accountNo => $composableBuilder(column: $table.accountNo, builder: (column) => column);

  GeneratedColumn<String> get phone => $composableBuilder(column: $table.phone, builder: (column) => column);

  GeneratedColumn<int> get amountMinor => $composableBuilder(column: $table.amountMinor, builder: (column) => column);

  GeneratedColumn<String> get method => $composableBuilder(column: $table.method, builder: (column) => column);

  GeneratedColumn<String> get reference => $composableBuilder(column: $table.reference, builder: (column) => column);

  GeneratedColumn<DateTime> get paidAt => $composableBuilder(column: $table.paidAt, builder: (column) => column);

  GeneratedColumn<String> get receiptNo => $composableBuilder(column: $table.receiptNo, builder: (column) => column);

  GeneratedColumn<String> get receiptUrl => $composableBuilder(column: $table.receiptUrl, builder: (column) => column);

  GeneratedColumn<int> get balanceAfterMinor => $composableBuilder(column: $table.balanceAfterMinor, builder: (column) => column);
}

class $$LocalPaymentsTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $LocalPaymentsTable,
          LocalPayment,
          $$LocalPaymentsTableFilterComposer,
          $$LocalPaymentsTableOrderingComposer,
          $$LocalPaymentsTableAnnotationComposer,
          $$LocalPaymentsTableCreateCompanionBuilder,
          $$LocalPaymentsTableUpdateCompanionBuilder,
          (LocalPayment, BaseReferences<_$AppDatabase, $LocalPaymentsTable, LocalPayment>),
          LocalPayment,
          PrefetchHooks Function()
        > {
  $$LocalPaymentsTableTableManager(_$AppDatabase db, $LocalPaymentsTable table)
    : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () => $$LocalPaymentsTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$LocalPaymentsTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$LocalPaymentsTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<String> clientUuid = const Value.absent(),
                Value<int> subscriberId = const Value.absent(),
                Value<String> subscriberName = const Value.absent(),
                Value<String> accountNo = const Value.absent(),
                Value<String?> phone = const Value.absent(),
                Value<int> amountMinor = const Value.absent(),
                Value<String> method = const Value.absent(),
                Value<String?> reference = const Value.absent(),
                Value<DateTime> paidAt = const Value.absent(),
                Value<String?> receiptNo = const Value.absent(),
                Value<String?> receiptUrl = const Value.absent(),
                Value<int?> balanceAfterMinor = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => LocalPaymentsCompanion(
                clientUuid: clientUuid,
                subscriberId: subscriberId,
                subscriberName: subscriberName,
                accountNo: accountNo,
                phone: phone,
                amountMinor: amountMinor,
                method: method,
                reference: reference,
                paidAt: paidAt,
                receiptNo: receiptNo,
                receiptUrl: receiptUrl,
                balanceAfterMinor: balanceAfterMinor,
                rowid: rowid,
              ),
          createCompanionCallback:
              ({
                required String clientUuid,
                required int subscriberId,
                required String subscriberName,
                required String accountNo,
                Value<String?> phone = const Value.absent(),
                required int amountMinor,
                required String method,
                Value<String?> reference = const Value.absent(),
                required DateTime paidAt,
                Value<String?> receiptNo = const Value.absent(),
                Value<String?> receiptUrl = const Value.absent(),
                Value<int?> balanceAfterMinor = const Value.absent(),
                Value<int> rowid = const Value.absent(),
              }) => LocalPaymentsCompanion.insert(
                clientUuid: clientUuid,
                subscriberId: subscriberId,
                subscriberName: subscriberName,
                accountNo: accountNo,
                phone: phone,
                amountMinor: amountMinor,
                method: method,
                reference: reference,
                paidAt: paidAt,
                receiptNo: receiptNo,
                receiptUrl: receiptUrl,
                balanceAfterMinor: balanceAfterMinor,
                rowid: rowid,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$LocalPaymentsTable, LocalPayment>(table),
                  BaseReferences<_$AppDatabase, $LocalPaymentsTable, LocalPayment>(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$LocalPaymentsTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $LocalPaymentsTable,
      LocalPayment,
      $$LocalPaymentsTableFilterComposer,
      $$LocalPaymentsTableOrderingComposer,
      $$LocalPaymentsTableAnnotationComposer,
      $$LocalPaymentsTableCreateCompanionBuilder,
      $$LocalPaymentsTableUpdateCompanionBuilder,
      (LocalPayment, BaseReferences<_$AppDatabase, $LocalPaymentsTable, LocalPayment>),
      LocalPayment,
      PrefetchHooks Function()
    >;
typedef $$OutboxTableCreateCompanionBuilder = OutboxCompanion Function({
  Value<int> id,
  required String clientUuid,
  required String kind,
  required String payloadJson,
  Value<int?> subscriberId,
  Value<int> amountMinor,
  Value<String> status,
  Value<int> attempts,
  Value<String?> lastError,
  required DateTime createdAt,
});
typedef $$OutboxTableUpdateCompanionBuilder = OutboxCompanion Function({
  Value<int> id,
  Value<String> clientUuid,
  Value<String> kind,
  Value<String> payloadJson,
  Value<int?> subscriberId,
  Value<int> amountMinor,
  Value<String> status,
  Value<int> attempts,
  Value<String?> lastError,
  Value<DateTime> createdAt,
});

class $$OutboxTableFilterComposer extends Composer<_$AppDatabase, $OutboxTable> {
  $$OutboxTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get kind => $composableBuilder(column: $table.kind, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get payloadJson => $composableBuilder(column: $table.payloadJson, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get amountMinor => $composableBuilder(column: $table.amountMinor, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get createdAt => $composableBuilder(column: $table.createdAt, builder: (column) => ColumnFilters(column));
}

class $$OutboxTableOrderingComposer extends Composer<_$AppDatabase, $OutboxTable> {
  $$OutboxTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get kind => $composableBuilder(column: $table.kind, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get payloadJson => $composableBuilder(column: $table.payloadJson, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get amountMinor => $composableBuilder(column: $table.amountMinor, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get status => $composableBuilder(column: $table.status, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get createdAt => $composableBuilder(column: $table.createdAt, builder: (column) => ColumnOrderings(column));
}

class $$OutboxTableAnnotationComposer extends Composer<_$AppDatabase, $OutboxTable> {
  $$OutboxTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id => $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get clientUuid => $composableBuilder(column: $table.clientUuid, builder: (column) => column);

  GeneratedColumn<String> get kind => $composableBuilder(column: $table.kind, builder: (column) => column);

  GeneratedColumn<String> get payloadJson => $composableBuilder(column: $table.payloadJson, builder: (column) => column);

  GeneratedColumn<int> get subscriberId => $composableBuilder(column: $table.subscriberId, builder: (column) => column);

  GeneratedColumn<int> get amountMinor => $composableBuilder(column: $table.amountMinor, builder: (column) => column);

  GeneratedColumn<String> get status => $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<int> get attempts => $composableBuilder(column: $table.attempts, builder: (column) => column);

  GeneratedColumn<String> get lastError => $composableBuilder(column: $table.lastError, builder: (column) => column);

  GeneratedColumn<DateTime> get createdAt => $composableBuilder(column: $table.createdAt, builder: (column) => column);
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
          createFilteringComposer: () => $$OutboxTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () => $$OutboxTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () => $$OutboxTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> clientUuid = const Value.absent(),
                Value<String> kind = const Value.absent(),
                Value<String> payloadJson = const Value.absent(),
                Value<int?> subscriberId = const Value.absent(),
                Value<int> amountMinor = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                Value<DateTime> createdAt = const Value.absent(),
              }) => OutboxCompanion(
                id: id,
                clientUuid: clientUuid,
                kind: kind,
                payloadJson: payloadJson,
                subscriberId: subscriberId,
                amountMinor: amountMinor,
                status: status,
                attempts: attempts,
                lastError: lastError,
                createdAt: createdAt,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String clientUuid,
                required String kind,
                required String payloadJson,
                Value<int?> subscriberId = const Value.absent(),
                Value<int> amountMinor = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<int> attempts = const Value.absent(),
                Value<String?> lastError = const Value.absent(),
                required DateTime createdAt,
              }) => OutboxCompanion.insert(
                id: id,
                clientUuid: clientUuid,
                kind: kind,
                payloadJson: payloadJson,
                subscriberId: subscriberId,
                amountMinor: amountMinor,
                status: status,
                attempts: attempts,
                lastError: lastError,
                createdAt: createdAt,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) =>
                    (e.readTable<$OutboxTable, OutboxData>(table), BaseReferences<_$AppDatabase, $OutboxTable, OutboxData>(db, table, e)),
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
  $$RouteSubscribersTableTableManager get routeSubscribers => $$RouteSubscribersTableTableManager(_db, _db.routeSubscribers);
  $$OrdersTableTableManager get orders => $$OrdersTableTableManager(_db, _db.orders);
  $$LocalReadingsTableTableManager get localReadings => $$LocalReadingsTableTableManager(_db, _db.localReadings);
  $$LocalPaymentsTableTableManager get localPayments => $$LocalPaymentsTableTableManager(_db, _db.localPayments);
  $$OutboxTableTableManager get outbox => $$OutboxTableTableManager(_db, _db.outbox);
}
