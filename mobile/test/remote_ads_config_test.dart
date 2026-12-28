import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/remote_ads_config.dart';

void main() {
  const id = 'ca-app-pub-3218037275900725/8379591348';
  Map<String, dynamic> payload() => {
    'ads': {
      'enabled': true,
      'families_safe': true,
      'max_content_rating': 'G',
      'third_party_mediation': false,
      'providers': <Map<String, dynamic>>[
        <String, dynamic>{
          'provider': 'admob', 'platform': 'android',
          'banner_unit_id': id,
        },
      ],
    },
  };

  test('accepts only an approved AdMob unit for the current platform', () {
    expect(RemoteAdsConfig.approvedBannerId(payload(), 'android'), id);
    expect(RemoteAdsConfig.approvedBannerId(payload(), 'ios'), isNull);
  });

  test('rejects Google test publisher units', () {
    final data = payload();
    ((data['ads'] as Map)['providers'] as List).first['banner_unit_id'] =
        'ca-app-pub-3940256099942544/2934735716';
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
  });

  test('game interstitial requires explicit approval and a distinct AdMob unit', () {
    const interstitial = 'ca-app-pub-3218037275900725/1234567890';
    final data = payload();
    final provider = ((data['ads'] as Map)['providers'] as List).first as Map;
    expect(RemoteAdsConfig.approvedInterstitialId(data, 'android'), isNull);
    provider['interstitial_enabled'] = true;
    provider['interstitial_unit_id'] = interstitial;
    expect(RemoteAdsConfig.approvedInterstitialId(data, 'android'), interstitial);
    expect(RemoteAdsConfig.approvedInterstitialId(data, 'ios'), isNull);
    provider['interstitial_unit_id'] = id;
    expect(RemoteAdsConfig.approvedInterstitialId(data, 'android'), isNull);
    provider['interstitial_unit_id'] = 'ca-app-pub-9999999999999999/1234567890';
    expect(RemoteAdsConfig.approvedInterstitialId(data, 'android'), isNull);
    provider['interstitial_unit_id'] = interstitial;
    (data['ads'] as Map)['enabled'] = false;
    expect(RemoteAdsConfig.approvedInterstitialId(data, 'android'), isNull);
  });

  test('accepts Meta-only mediation, rejects other partners', () {
    final data = payload();
    (data['ads'] as Map)['third_party_mediation'] = true;
    (data['ads'] as Map)['mediation_partners'] = ['meta_audience_network'];
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), id);
    (data['ads'] as Map)['mediation_partners'] = ['unknown_network'];
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
    (data['ads'] as Map)['mediation_partners'] = [
      'meta_audience_network', 'unknown_network'];
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
    (data['ads'] as Map).remove('mediation_partners');
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
  });

  test('transient config failure preserves recent approved banner', () {
    final now = DateTime.utc(2026, 12, 2);
    final lease = BannerApprovalLease();
    lease.acceptBackendDecision(id, now);
    lease.onTransportFailure(now.add(const Duration(minutes: 10)));
    expect(lease.enabled, isTrue);
    expect(lease.bannerId, id);
  });

  test('explicit remote revocation invalidates banner immediately', () {
    final now = DateTime.utc(2026, 12, 2);
    final lease = BannerApprovalLease();
    lease.acceptBackendDecision(id, now);
    lease.acceptBackendDecision(null, now.add(const Duration(seconds: 1)));
    expect(lease.enabled, isFalse);
    lease.onTransportFailure(now.add(const Duration(minutes: 1)));
    expect(lease.bannerId, isNull);
  });

  test('approval expires fail-closed during prolonged network loss', () {
    final now = DateTime.utc(2026, 12, 2);
    final lease = BannerApprovalLease();
    lease.onTransportFailure(now);
    expect(lease.enabled, isFalse);
    lease.acceptBackendDecision(id, now);
    lease.onTransportFailure(now.add(const Duration(minutes: 15)));
    expect(lease.enabled, isFalse);
    lease.acceptBackendDecision(id, now.add(const Duration(minutes: 16)));
    expect(lease.enabled, isTrue);
  });

  test('fails closed on missing, revoked or unsafe policy', () {
    expect(RemoteAdsConfig.approvedBannerId(null, 'android'), isNull);
    for (final field in ['enabled', 'families_safe', 'third_party_mediation']) {
      final data = payload();
      (data['ads'] as Map)[field] = field == 'third_party_mediation';
      expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
    }
    final data = payload();
    (data['ads'] as Map)['max_content_rating'] = 'MA';
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
    (data['ads'] as Map)['max_content_rating'] = 'G';
    ((data['ads'] as Map)['providers'] as List).first['banner_unit_id'] = 'fake';
    expect(RemoteAdsConfig.approvedBannerId(data, 'android'), isNull);
  });
}
