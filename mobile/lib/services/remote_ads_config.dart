/// Validate the backend's Families-approved ad response before using any ID.
class RemoteAdsConfig {
  static bool _isRealUnit(Object? id) =>
      id is String &&
      RegExp(r'^ca-app-pub-[0-9]{16}/[0-9]+$').hasMatch(id) &&
      !id.startsWith('ca-app-pub-3940256099942544/');

  static bool _approvedPolicy(Object? payload) {
    if (payload is! Map || payload['ads'] is! Map) return false;
    final ads = payload['ads'] as Map;
    // Mediation is allowed only for the exact approved partner list.
    // Legacy payloads (third_party_mediation=false, no partner list) stay
    // valid so AdMob-only serving keeps working before console setup ends.
    final mediation = ads['third_party_mediation'];
    final partners = ads['mediation_partners'];
    final mediationApproved = mediation == false ||
        (mediation == true &&
            partners is List &&
            partners.length == 1 &&
            partners.single == 'meta_audience_network');
    return ads['enabled'] == true &&
        ads['families_safe'] == true &&
        ['G','PG','T'].contains(ads['max_content_rating']) &&
        mediationApproved &&
        ads['providers'] is List;
  }

  static String? approvedBannerId(Object? payload, String platform) {
    if (!_approvedPolicy(payload)) return null;
    final ads = (payload as Map)['ads'] as Map;
    for (final item in ads['providers'] as List) {
      if (item is! Map ||
          item['provider'] != 'admob' ||
          item['platform'] != platform) continue;
      final id = item['banner_unit_id'];
      if (_isRealUnit(id)) {
        return id;
      }
    }
    return null;
  }

  /// Rewarded ads require explicit server approval and a dedicated unit.
  static String? approvedRewardedId(Object? payload, String platform) {
    if (!_approvedPolicy(payload)) return null;
    final ads = (payload as Map)['ads'] as Map;
    for (final item in ads['providers'] as List) {
      if (item is! Map || item['provider'] != 'admob' ||
          item['platform'] != platform || item['rewarded_enabled'] != true) {
        continue;
      }
      final rewarded = item['rewarded_unit_id'];
      final banner = item['banner_unit_id'];
      final interstitial = item['interstitial_unit_id'];
      if (_isRealUnit(rewarded) && _isRealUnit(banner) &&
          rewarded != banner &&
          rewarded.split('/').first == banner.split('/').first &&
          (interstitial == null || interstitial != rewarded)) {
        return rewarded;
      }
    }
    return null;
  }

  /// Interstitials are independently enabled and must use a different unit.
  static String? approvedInterstitialId(Object? payload, String platform) {
    if (!_approvedPolicy(payload)) return null;
    final ads = (payload as Map)['ads'] as Map;
    for (final item in ads['providers'] as List) {
      if (item is! Map ||
          item['provider'] != 'admob' ||
          item['platform'] != platform ||
          item['interstitial_enabled'] != true) continue;
      final unit = item['interstitial_unit_id'];
      final banner = item['banner_unit_id'];
      if (_isRealUnit(unit) && _isRealUnit(banner) &&
          unit != banner &&
          unit.split('/').first == banner.split('/').first) {
        return unit;
      }
    }
    return null;
  }
}

/// An in-memory, short-lived approval lease. Transient HTTP failures do not
/// mean the admin revoked advertising; an explicit backend response always
/// overrides the lease immediately. Never persist the approval across starts.
class BannerApprovalLease {
  BannerApprovalLease({
    this.maxStaleness = const Duration(minutes: 15),
  });

  final Duration maxStaleness;
  String? _bannerId;
  DateTime? _confirmedAt;

  bool get enabled => _bannerId != null;
  String? get bannerId => _bannerId;

  void acceptBackendDecision(String? approvedBannerId, DateTime now) {
    _bannerId = approvedBannerId;
    _confirmedAt = approvedBannerId == null ? null : now;
  }

  void onTransportFailure(DateTime now) {
    if (_confirmedAt == null ||
        now.difference(_confirmedAt!) >= maxStaleness) {
      acceptBackendDecision(null, now);
    }
  }
}
