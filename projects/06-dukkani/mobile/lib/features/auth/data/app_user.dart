enum UserRole { owner, cashier, unknown }

class ShopInfo {
  const ShopInfo({required this.id, required this.name, this.phone, this.address, this.hasOwnerPin = false});

  factory ShopInfo.fromJson(Map<String, dynamic> j) => ShopInfo(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String?,
    address: j['address'] as String?,
    hasOwnerPin: j['has_owner_pin'] as bool? ?? false,
  );

  final int id;
  final String name;
  final String? phone;
  final String? address;
  final bool hasOwnerPin;

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'address': address, 'has_owner_pin': hasOwnerPin};
}

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.phone,
    required this.roleName,
    this.shop,
    this.permissions = const {},
  });

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roleName: j['role'] as String? ?? '',
    shop: j['shop'] == null ? null : ShopInfo.fromJson((j['shop'] as Map).cast<String, dynamic>()),
    permissions: ((j['permissions'] as Map?) ?? const {}).map((k, v) => MapEntry(k.toString(), v == true)),
  );

  final int id;
  final String name;
  final String phone;
  final String roleName;
  final ShopInfo? shop;
  final Map<String, bool> permissions;

  UserRole get role => switch (roleName) {
    'owner' => UserRole.owner,
    'cashier' => UserRole.cashier,
    _ => UserRole.unknown,
  };

  bool get isOwner => role == UserRole.owner;

  /// Profit and purchase cost are owner-only (server enforced; the UI just hides them).
  bool get canViewReports => permissions['view_reports'] ?? isOwner;

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'role': roleName,
    'shop': shop?.toJson(),
    'permissions': permissions,
  };
}
