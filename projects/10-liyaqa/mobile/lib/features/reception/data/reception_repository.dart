import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import '../../../core/storage/prefs.dart';
import 'access_rules.dart';

/// Result of one scan, decided on the device (works with no internet).
class ScanOutcome {
  const ScanOutcome({required this.decision, this.member, this.repeat = false, this.clientUuid, this.at});

  final AccessDecision decision;
  final Member? member;

  /// Allowed, but the member already entered today (logged, not counted again).
  final bool repeat;
  final String? clientUuid;

  /// When the scan was decided (local time); the end date is worded relative to this day.
  final DateTime? at;
}

class NoSectionChosen implements Exception {}

/// Reception door logic: decide locally with [evaluateAccess] using the mirrored members + sections, record the scan
/// in the outbox, and let SyncService push it later. Every attempt is recorded (spec §3), allowed or denied.
class ReceptionRepository {
  ReceptionRepository(this.db, this.prefs, {DateTime Function()? clock}) : _now = clock ?? DateTime.now;

  final AppDatabase db;
  final Prefs prefs;
  final DateTime Function() _now;
  static const _uuid = Uuid();

  Future<String> deviceId() async {
    var id = prefs.deviceId;
    if (id.isEmpty) {
      id = 'android-${_uuid.v4().substring(0, 8)}';
      await prefs.setDeviceId(id);
    }
    return id;
  }

  Future<SectionRule?> currentSection() async {
    final id = prefs.sectionId;
    if (id == null) return null;
    final s = await db.sectionById(id);
    return s == null ? null : sectionRule(s);
  }

  static SectionRule sectionRule(Section s) => SectionRule.fromJson({'id': s.id, 'kind': s.kind, 'opening_hours': jsonDecode(s.hoursJson)});

  static List<SubSnapshot> subscriptionsOf(Member m) => [
    for (final s in (jsonDecode(m.subscriptionsJson) as List)) SubSnapshot.fromJson((s as Map).cast<String, dynamic>()),
  ];

  Future<ScanOutcome> scan(String qrToken) async {
    var code = qrToken.trim();
    if (code.length > 64) code = code.substring(0, 64); // a menu or payment QR; our tokens are shorter
    return _record(await db.memberByToken(code), qrToken: code);
  }

  /// Manual check-in from the search screen (member forgot the phone/card).
  Future<ScanOutcome> checkInMember(int memberId) async => _record(await db.memberById(memberId), memberId: memberId);

  Future<ScanOutcome> _record(Member? m, {String? qrToken, int? memberId}) async {
    final section = await currentSection();
    if (section == null) throw NoSectionChosen();
    final now = _now();
    final decision = evaluateAccess(
      member: m == null ? null : (isActive: m.isActive, sectionId: m.sectionId),
      subscriptions: m == null ? const [] : subscriptionsOf(m),
      section: section,
      at: now,
    );
    final dayStart = DateTime(now.year, now.month, now.day);
    final repeat = decision.allowed && m != null && await db.enteredSince(m.id, dayStart);
    final uuid = _uuid.v4();
    await db
        .into(db.checkIns)
        .insert(
          CheckInsCompanion.insert(
            clientUuid: uuid,
            qrToken: Value(m == null ? qrToken : m.qrToken),
            memberId: Value(m?.id),
            memberName: Value(m?.name),
            sectionId: section.id,
            checkedAt: now,
            localResult: decision.allowed ? 'allowed' : 'denied',
            localReason: Value(decision.reason?.api),
          ),
        );
    return ScanOutcome(decision: decision, member: m, repeat: repeat, clientUuid: uuid, at: now);
  }

  static MembersCompanion memberFromJson(Map<String, dynamic> j) => MembersCompanion.insert(
    id: Value(j['id'] as int),
    membershipNo: j['membership_no'] as String,
    name: j['name'] as String,
    phone: j['phone'] as String,
    gender: j['gender'] as String,
    sectionId: j['section_id'] as int,
    qrToken: j['qr_token'] as String,
    photoUrl: Value(j['photo_url'] as String?),
    isActive: Value(j['is_active'] as bool? ?? true),
    subscriptionsJson: Value(jsonEncode(j['subscriptions'] ?? const [])),
  );

  static SectionsCompanion sectionFromJson(Map<String, dynamic> j) => SectionsCompanion.insert(
    id: Value(j['id'] as int),
    name: j['name'] as String,
    kind: j['kind'] as String,
    hoursJson: jsonEncode(j['opening_hours'] ?? const {}),
  );
}
