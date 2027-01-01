import 'dart:async';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';
import '../data/daily_facts.dart';
import 'ads_service.dart';
import 'families_ad_policy.dart';
import 'remote_ads_config.dart';

enum FactAdResult { earned, dismissed, unavailable }

abstract interface class FactReward {
  Future<FactAdResult> show({
    required VoidCallback onEarned,
    required bool Function() eligible,
    required ValueChanged<bool> visibility,
  });
  void dispose();
}

/// Single-use, content-only reward. No game session, SSV or fallback ad unit.
class ApprovedFactReward implements FactReward {
  ApprovedFactReward._(this._ad, this._unit);
  final RewardedAd _ad;
  final String _unit;
  bool _disposed = false;
  bool _showing = false;

  static Future<String?> _approved() async =>
      RemoteAdsConfig.approvedRewardedId(
        await readFactJson(Uri.parse('$factApiBase/v1/config')),
        Platform.isAndroid ? 'android' : 'ios',
      );

  static Future<FactReward?> load(String age, bool Function() eligible) async {
    const production = bool.fromEnvironment(
      'SCHOOLPDF_PRODUCTION_ADS',
      defaultValue: true,
    );
    if (!FamiliesAdPolicy.canRequestAds(age) ||
        !eligible() ||
        !production ||
        !kReleaseMode ||
        (!Platform.isIOS && !Platform.isAndroid)) {
      return null;
    }
    final ready = Completer<RewardedAd?>();
    var abandoned = false;
    try {
      final unit = await _approved();
      if (unit == null || !eligible()) return null;
      await MobileAds.instance.updateRequestConfiguration(
        RequestConfiguration(
          maxAdContentRating: MaxAdContentRating.t,
          ageRestrictedTreatment: AgeRestrictedTreatment.unspecified,
        ),
      );
      if (!await SchoolAdPrivacy.privacyEligible(
            age,
          ).timeout(const Duration(seconds: 12)) ||
          !eligible()) {
        return null;
      }
      await MobileAds.instance.initialize().timeout(
        const Duration(seconds: 12),
      );
      if (!eligible()) return null;
      await RewardedAd.load(
        adUnitId: unit,
        request: const AdRequest(),
        rewardedAdLoadCallback: RewardedAdLoadCallback(
          onAdLoaded: (ad) {
            if (abandoned || ready.isCompleted || !eligible()) {
              ad.dispose();
              if (!ready.isCompleted) ready.complete(null);
            } else {
              ready.complete(ad);
            }
          },
          onAdFailedToLoad: (_) {
            if (!ready.isCompleted) ready.complete(null);
          },
        ),
      ).timeout(const Duration(seconds: 8));
      final ad = await ready.future.timeout(const Duration(seconds: 12));
      if (ad == null) return null;
      return ApprovedFactReward._(ad, unit);
    } catch (_) {
      abandoned = true;
      if (ready.isCompleted) (await ready.future)?.dispose();
      return null;
    }
  }

  @override
  Future<FactAdResult> show({
    required VoidCallback onEarned,
    required bool Function() eligible,
    required ValueChanged<bool> visibility,
  }) async {
    if (_showing || _disposed || !eligible()) return FactAdResult.unavailable;
    _showing = true;
    final done = Completer<FactAdResult>();
    var earned = false;
    void finish(FactAdResult result) {
      if (!done.isCompleted) {
        done.complete(earned ? FactAdResult.earned : result);
      }
    }

    try {
      if (await _approved() != _unit || !eligible() || _disposed) {
        return FactAdResult.unavailable;
      }
      _ad.fullScreenContentCallback = FullScreenContentCallback(
        onAdDismissedFullScreenContent: (_) => finish(FactAdResult.dismissed),
        onAdFailedToShowFullScreenContent: (_, _) =>
            finish(FactAdResult.unavailable),
      );
      visibility(true);
      await _ad.show(
        onUserEarnedReward: (_, _) {
          if (earned || done.isCompleted || _disposed || !eligible()) return;
          earned = true;
          onEarned();
        },
      );
      return await done.future;
    } catch (_) {
      return earned ? FactAdResult.earned : FactAdResult.unavailable;
    } finally {
      visibility(false);
      dispose();
    }
  }

  @override
  void dispose() {
    if (!_disposed) {
      _disposed = true;
      _ad.dispose();
    }
  }
}
