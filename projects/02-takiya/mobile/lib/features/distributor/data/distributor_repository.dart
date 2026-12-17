import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import '../../../core/network/api_client.dart';
import '../../../core/storage/prefs.dart';
import 'today.dart';

/// Result of scanning a card (or picking a household manually). Decided entirely on the device.
sealed class ScanOutcome {
  const ScanOutcome();
}

/// Green: claim recorded locally and queued for sync.
class ScanAccepted extends ScanOutcome {
  const ScanAccepted(this.household, this.portions);

  final Household household;
  final int portions;
}

/// Red: this household already received from this batch (here or on a synced device).
class ScanAlreadyClaimed extends ScanOutcome {
  const ScanAlreadyClaimed(this.household, this.at);

  final Household household;
  final DateTime at;
}

/// Red: the household is suspended.
class ScanSuspended extends ScanOutcome {
  const ScanSuspended(this.household);

  final Household household;
}

/// Red: the QR is not one of this point's cards (or not a Takiya card at all).
class ScanUnknown extends ScanOutcome {
  const ScanUnknown();
}

/// No batch is open for distribution at this point.
class ScanNoBatch extends ScanOutcome {
  const ScanNoBatch();
}

typedef Clock = DateTime Function();

class DistributorRepository {
  DistributorRepository(this.db, this.prefs, {Clock? clock, Uuid? uuid}) : _clock = clock ?? DateTime.now, _uuid = uuid ?? const Uuid();

  final AppDatabase db;
  final Prefs prefs;
  final Clock _clock;
  final Uuid _uuid;

  Today? get today {
    final raw = prefs.todayJson;
    return raw == null ? null : Today.fromJson(jsonDecode(raw) as Map<String, dynamic>);
  }

  Future<void> saveToday(Today t) => prefs.setTodayJson(jsonEncode(t.toJson()));

  Future<String> deviceId() async {
    if (prefs.deviceId.isEmpty) await prefs.setDeviceId('android-${_uuid.v4().substring(0, 8)}');
    return prefs.deviceId;
  }

  /// Scan flow: QR token → local household → local duplicate check → record claim.
  Future<ScanOutcome> scan(String rawToken) async {
    final token = rawToken.trim();
    final h = await db.householdByToken(token);
    // The phone keeps the households of every point it has synced; a card from another point is
    // "unknown for this point" (the server refuses it too) instead of being recorded here.
    final t = today;
    if (h == null || (t != null && h.pointId != t.pointId)) return const ScanUnknown();
    return claimHousehold(h);
  }

  /// Shared by the scanner and the manual search.
  Future<ScanOutcome> claimHousehold(Household h) async {
    final t = today;
    final batch = t?.batch;
    if (t == null || batch == null) return const ScanNoBatch();
    if (h.status != 'active') return ScanSuspended(h);

    return db.transaction(() async {
      final existing = await db.blockingClaim(batch.id, h.id);
      if (existing != null) return ScanAlreadyClaimed(h, existing.claimedAt);

      final portions = t.rules.portionsFor(h.membersCount);
      await db
          .into(db.claims)
          .insert(
            ClaimsCompanion.insert(
              clientUuid: _uuid.v4(),
              householdId: h.id,
              batchId: batch.id,
              pointId: t.pointId,
              portions: portions,
              claimedAt: _clock().toUtc(),
            ),
          );
      return ScanAccepted(h, portions);
    });
  }

  Future<List<Household>> search(String q) async {
    final t = today;
    if (t == null || q.trim().isEmpty) return const [];
    return db.searchHouseholds(t.pointId, q);
  }

  static HouseholdsCompanion householdFromJson(Map<String, dynamic> j) => HouseholdsCompanion.insert(
    id: Value(j['id'] as int),
    cardNumber: j['card_number'] as String,
    headName: j['head_name'] as String,
    membersCount: j['members_count'] as int,
    pointId: j['default_point_id'] as int,
    qrToken: j['qr_token'] as String,
    status: j['status'] as String,
    specialNeeds: Value(j['special_needs'] as String?),
  );
}

/// Points assigned to the distributor (needs the network; the chosen one is remembered).
class PointsApi {
  PointsApi(this.api);

  final ApiClient api;

  Future<List<Map<String, dynamic>>> points() async =>
      ((await api.get('/distributor/points'))['data'] as List).cast<Map<String, dynamic>>();
}
