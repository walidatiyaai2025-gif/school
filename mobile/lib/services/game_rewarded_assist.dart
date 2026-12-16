import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';

import '../core/strings.dart';
import 'ads_service.dart';
import 'families_ad_policy.dart';
import 'remote_ads_config.dart';

/// Tracks only the SDK reward event. Dismissal alone is not a reward.
/// Terminal callbacks are idempotent; a late event cannot change the outcome.
class RewardedCompletion {
  bool _earned=false,_finished=false;
  void earn(){if(!_finished)_earned=true;}
  bool? finish({required bool dismissed}){
    if(_finished)return null;
    _finished=true;
    return dismissed&&_earned;
  }
}

/// Injectable UI boundary for deterministic game-flow tests.
typedef GameRewardRequest = Future<bool> Function({
  required BuildContext context,
  required String ageGroup,
  required bool english,
  required String rewardDescription,
  required String game,
  required bool Function() canApply,
  ValueChanged<bool>? onFullscreenVisibilityChanged,
});

/// One opt-in action per game, no automatic or blocking ad. Users with
/// CHILD/unknown treatment get the same assistance free: rewarded formats may
/// not satisfy Play Families' close-within-five-seconds requirement.
class GameRewardedAssist {
  static const _apiBase = String.fromEnvironment('SCHOOLPDF_API_BASE',
      defaultValue: 'https://sclpdf.50sols.com/api');
  static const _production = bool.fromEnvironment(
      'SCHOOLPDF_PRODUCTION_ADS', defaultValue: true);
  static const _debugAds = bool.fromEnvironment(
      'SCHOOLPDF_TEST_GAME_REWARDED', defaultValue: false);
  static bool _active = false;

  static String get _platform => Platform.isAndroid ? 'android' : 'ios';

  static bool isFreeHelp(String ageGroup) =>
      FamiliesAdPolicy.forAgeGroup(ageGroup) != FamiliesAgeTreatment.adult;

  static Future<String?> _approvedUnit() async {
    if (!_production || (!Platform.isAndroid && !Platform.isIOS)) return null;
    final uri = Uri.tryParse('$_apiBase/v1/config');
    if (uri == null || uri.scheme != 'https') return null;
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 4);
    try {
      final request = await client.getUrl(uri).timeout(const Duration(seconds: 5));
      final response = await request.close().timeout(const Duration(seconds: 5));
      if (response.statusCode != HttpStatus.ok) return null;
      final body = await utf8.decoder.bind(response).join()
          .timeout(const Duration(seconds: 6));
      return RemoteAdsConfig.approvedRewardedId(
          jsonDecode(body), Platform.isAndroid ? 'android' : 'ios');
    } catch (_) {
      return null;
    } finally {
      client.close(force: true);
    }
  }

  /// Create a short-lived opaque SSV attempt; no user identity is shared.
  static Future<String?> _createSsvAttempt(String game) async {
    final uri = Uri.tryParse('$_apiBase/v1/ads/rewarded/attempt');
    if (uri == null || uri.scheme != 'https') return null;
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 4);
    try {
      final request = await client.postUrl(uri).timeout(const Duration(seconds: 5));
      request.headers.contentType = ContentType.json;
      request.write(jsonEncode({'platform': _platform, 'game': game}));
      final response = await request.close().timeout(const Duration(seconds: 5));
      if (response.statusCode != HttpStatus.ok) return null;
      final body = await utf8.decoder.bind(response).join()
          .timeout(const Duration(seconds: 5));
      final data = jsonDecode(body);
      final token = data is Map ? data['custom_data'] : null;
      if (token is String && RegExp(r'^[a-f0-9]{64}$').hasMatch(token)) {
        return token;
      }
    } catch (_) {
      return null;
    } finally {
      client.close(force: true);
    }
    return null;
  }

  /// Returns true ONLY after opt-in and SDK onUserEarnedReward, or for the
  /// safe free-help path. No-fill/cancellation/errors never fabricate rewards.
  static Future<bool> request({
    required BuildContext context,
    required String ageGroup,
    required bool english,
    required String rewardDescription,
    required String game,
    required bool Function() canApply,
    ValueChanged<bool>? onFullscreenVisibilityChanged,
  }) async {
    if (_active || !canApply()) return false;
    _active = true;
    final s = S(english);
    try {
      final free = isFreeHelp(ageGroup);
      final approved = await showDialog<bool>(
        context: context,
        builder: (dialog) => AlertDialog(
          title: Text(free
              ? s.t('مساعدة مجانية', 'Free help')
              : s.t('مساعدة مقابل إعلان اختياري', 'Optional rewarded ad')),
          content: Text(free
              ? s.t('يمكنك الحصول على المساعدة بدون مشاهدة إعلان.',
                  'You can get this help without watching an ad.')
              : s.t('شاهد إعلانًا باختيارك للحصول على: ', 'Opt in to watch an ad for: ') +
                    rewardDescription +
                    s.t('. يمكن الإلغاء دون فقد تقدمك.',
                        '. You can cancel without losing progress.')),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialog).pop(false),
              child: Text(s.cancel)),
            FilledButton(
              onPressed: () => Navigator.of(dialog).pop(true),
              child: Text(free ? s.t('مساعدة', 'Get help')
                  : s.t('مشاهدة الإعلان', 'Watch ad'))),
          ],
        ),
      );
      if (approved != true || !context.mounted || !canApply()) return false;
      if (free) return true;

      final success = await _showRewardedAd(
        ageGroup: ageGroup, game: game,
        canApply: () => context.mounted && canApply(),
        onFullscreenVisibilityChanged: onFullscreenVisibilityChanged);
      if (!context.mounted) return false;
      if (!success) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(s.t(
            'الإعلان غير متاح أو لم تكتمل مشاهدته. يمكنك متابعة اللعب مجانًا.',
            'Ad unavailable or not completed. Keep playing for free.')),
        ));
      }
      return success && canApply();
    } finally {
      _active = false;
    }
  }

  static Future<bool> _showRewardedAd({
    required String ageGroup,
    required String game,
    required bool Function() canApply,
    ValueChanged<bool>? onFullscreenVisibilityChanged,
  }) async {
    // Deliberately not offered to children / teens / unknown age.
    if (isFreeHelp(ageGroup) || !canApply() || (!Platform.isAndroid && !Platform.isIOS)) return false;
    final debugOverride = kDebugMode && _debugAds;
    final unit = debugOverride ? null : await _approvedUnit();
    if (unit == null && !debugOverride) return false;
    // Debug builds must never request live rewarded ads.
    final testMode = kDebugMode;
    try {
      await MobileAds.instance.updateRequestConfiguration(RequestConfiguration(
        maxAdContentRating: MaxAdContentRating.g,
        ageRestrictedTreatment: AgeRestrictedTreatment.unspecified,
      ));
      if (!await SchoolAdPrivacy.privacyEligible(ageGroup) || !canApply()) {
        return false;
      }
      await MobileAds.instance.initialize().timeout(const Duration(seconds:15));
      if (!canApply()) return false;
      final ready = Completer<RewardedAd?>();
      var abandoned = false;
      await RewardedAd.load(
        adUnitId: testMode
            ? (Platform.isAndroid
                ? 'ca-app-pub-3940256099942544/5224354917'
                : 'ca-app-pub-3940256099942544/1712485313')
            : unit!,
        request: const AdRequest(nonPersonalizedAds: true),
        rewardedAdLoadCallback: RewardedAdLoadCallback(
          onAdLoaded: (ad) {
            if (abandoned || ready.isCompleted) {
              ad.dispose();
            } else {
              ready.complete(ad);
            }
          },
          onAdFailedToLoad: (error) {
            debugPrint('[SchoolPDF/Rewarded] load ${error.code} ${error.domain}');
            if (!ready.isCompleted) ready.complete(null);
          },
        ),
      );
      final ad = await ready.future.timeout(const Duration(seconds: 20),
          onTimeout: () { abandoned = true; return null; });
      if (ad == null) return false;
      // Require a server-issued nonce before any production rewarded view.
      // Google test ads do not create SSV claims.
      if (!testMode) {
        final token = await _createSsvAttempt(game);
        if (token == null) {
          ad.dispose();
          return false;
        }
        try {
          await ad.setServerSideOptions(
            ServerSideVerificationOptions(customData: token));
        } catch (_) {
          ad.dispose();
          return false;
        }
      }
      // Do not show an ad if the Super Admin disabled this unit while loading.
      final stillApproved = debugOverride ? null : await _approvedUnit();
      if (!canApply() || (!debugOverride && unit != stillApproved)) {
        ad.dispose();
        return false;
      }
      final finished = Completer<bool>();
      final completion=RewardedCompletion();
      void complete(bool dismissed) {
        final value=completion.finish(dismissed:dismissed);
        if(value==null)return;
        finished.complete(value);
        ad.dispose();
      }
      ad.fullScreenContentCallback = FullScreenContentCallback(
        onAdDismissedFullScreenContent: (_) => complete(true),
        onAdFailedToShowFullScreenContent: (_, error) {
          debugPrint('[SchoolPDF/Rewarded] show ${error.code}');
          complete(false);
        },
      );
      onFullscreenVisibilityChanged?.call(true);
      try {
        // Allow the parent banner to go offstage before opening fullscreen.
        await WidgetsBinding.instance.endOfFrame;
        if (!canApply()) {
          complete(false);
          return false;
        }
        await ad.show(onUserEarnedReward: (_, reward) {
          completion.earn();
          debugPrint('[SchoolPDF/Rewarded] reward confirmed');
        }).timeout(const Duration(seconds:15));
        return await finished.future.timeout(const Duration(minutes: 3),
            onTimeout: () { complete(false); return false; });
      } catch (_) {
        complete(false);
        return false;
      } finally {
        onFullscreenVisibilityChanged?.call(false);
      }
    } catch (_) {
      return false;
    }
  }
}
