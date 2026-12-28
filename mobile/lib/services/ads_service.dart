import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';

import '../data/app_store.dart';
import 'families_ad_policy.dart';
import 'remote_ads_config.dart';

/// Paint the entire footer, including Android's bottom safe-area inset.
///
/// Flutter's root behind MaterialApp.builder is not necessarily white. When a
/// device has no fill, is awaiting consent, or is still loading, a transparent
/// reserved footer can otherwise look like a black ad.
class SchoolBannerSlot extends StatelessWidget {
  const SchoolBannerSlot({
    super.key,
    required this.height,
    required this.loaded,
    required this.child,
  });

  final double height;
  final bool loaded;
  final Widget child;

  @override
  Widget build(BuildContext context) => ColoredBox(
    color: Colors.white,
    child: SafeArea(
      top: false,
      child: Semantics(
        label: loaded ? 'Advertisement' : null,
        child: SizedBox(
          width: double.infinity,
          height: height,
          child: child,
        ),
      ),
    ),
  );
}

/// School PDF's persistent banner placement, separate from game interstitials.
///
/// Unknown/child/teen users do not request ads; retain restrictive treatment as defense in depth.
/// Confirmed 16+ only: UMP consent governs personalization, T-rated max, and standard AD_ID permission,
/// Meta Audience Network bidding through AdMob mediation is the only
/// approved mediation partner. Interstitials are
/// separately approved and shown only between completed game rounds.
/// Ads need a positive Admin-approved remote config and UMP eligibility. When
/// the server, UMP, or SDK is unavailable, scanning works without ads.
class SchoolBanner extends StatefulWidget {
  const SchoolBanner({super.key, required this.store});
  final AppStore store;
  @override State<SchoolBanner> createState() => _SchoolBannerState();
}

class _SchoolBannerState extends State<SchoolBanner> with WidgetsBindingObserver {
  Timer? _refreshTimer;
  Timer? _retryTimer;
  bool _refreshing = false;
  final BannerApprovalLease _approval = BannerApprovalLease();
  BannerAd? _ad;
  String _activeUnitId = '';
  int _failedLoads = 0;
  bool _loaded = false;
  bool _requesting = false;
  int _generation = 0;
  int _bannerWidth = 0;
  // Discard an adult-configured ad when the age group changes.
  String? _adAge;
  DateTime? _backgroundedAt;

  static const remoteApi = String.fromEnvironment('SCHOOLPDF_API_BASE',
      defaultValue: 'https://sclpdf.50sols.com/api');
  static const _testAdsFlag =
      bool.fromEnvironment('SCHOOLPDF_TEST_ADS', defaultValue: false);
  // Test units can never be selected by a release/profile build.
  static bool get testAds => kDebugMode && _testAdsFlag;
  static const productionAds =
      bool.fromEnvironment('SCHOOLPDF_PRODUCTION_ADS', defaultValue: true);
  static const androidId = String.fromEnvironment('ADMOB_ANDROID_BANNER_ID',
      defaultValue: 'ca-app-pub-3218037275900725/8379591348');
  static const iosId = String.fromEnvironment('ADMOB_IOS_BANNER_ID',
      defaultValue: 'ca-app-pub-3218037275900725/6144983664');

  String get _configuredId => _approval.bannerId ??
      (Platform.isAndroid ? androidId : iosId);
  bool get _eligible => widget.store.settings.age16Confirmed &&
      FamiliesAdPolicy.canRequestAds(_age) &&
      !_configuredId.startsWith('ca-app-pub-3940256099942544/') && (testAds ||
      (productionAds && _approval.enabled && _configuredId.isNotEmpty));
  String get _age => widget.store.settings.ageGroup;

  @override
  void initState() {
    super.initState();
    widget.store.addListener(_sync);
    WidgetsBinding.instance.addObserver(this);
    _refreshTimer = Timer.periodic(const Duration(minutes: 1), (_) => _loadRemote());
    _loadRemote();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final media = MediaQuery.of(context);
    final width = media.size.width.floor(); // Always full screen width, even inside padded layouts.
    if (width <= 0 || width == _bannerWidth) return;
    _bannerWidth = width;
    // Orientation/safe-area changes require a new adaptive size. Do not
    // trigger state changes during the ancestor's layout/build phase.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || _bannerWidth != width) return;
      if (_ad != null || _requesting) _disposeCurrentAd();
      _sync();
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.hidden || state == AppLifecycleState.paused) {
      _backgroundedAt ??= DateTime.now();
    } else if (state == AppLifecycleState.resumed) {
      final backgroundedAt = _backgroundedAt;
      _backgroundedAt = null;
      // Some Android WebViews lose their native banner surface after a long
      // background period while still reporting a successfully loaded ad.
      // Recreate only on a long resume; never churn on tab navigation.
      if (backgroundedAt != null &&
          DateTime.now().difference(backgroundedAt) >=
              const Duration(minutes: 2) &&
          _ad != null) {
        debugPrint('[SchoolPDF/Banner] Recreating stale banner on resume');
        _disposeCurrentAd();
      }
      _loadRemote();
    }
  }

  Future<void> _loadRemote() async {
    if (_refreshing) return;
    if (!productionAds || testAds) {
      _sync();
      return;
    }
    _refreshing = true;
    String? approvedId;
    var authoritativeResponse = false;
    final uri = Uri.tryParse('$remoteApi/v1/config');
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 5);
    try {
      if (uri == null || uri.scheme != 'https') return;
      final req = await client.getUrl(uri).timeout(const Duration(seconds: 6));
      final response = await req.close().timeout(const Duration(seconds: 8));
      if (response.statusCode != HttpStatus.ok) return;
      // A complete successful backend response is authoritative, including a
      // missing, invalid or revoked approval. An interrupted body download is
      // a transport failure rather than an administrative revocation.
      final body = await utf8.decoder.bind(response).join()
          .timeout(const Duration(seconds: 8));
      final data = jsonDecode(body);
      // Malformed JSON is not equivalent to an admin revocation.
      authoritativeResponse = true;
      approvedId = RemoteAdsConfig.approvedBannerId(
          data, Platform.isAndroid ? 'android' : 'ios');
    } catch (error) {
      debugPrint('[SchoolPDF/Banner] Config probe failed: ${error.runtimeType}');
    } finally {
      client.close(force: true);
      _refreshing = false;
      if (mounted) {
        final now = DateTime.now();
        if (authoritativeResponse) {
          _approval.acceptBackendDecision(approvedId, now);
        } else {
          // Allow brief transport outages to recover without discarding a
          // previously approved banner. The lease expires fail-closed.
          _approval.onTransportFailure(now);
        }
        _sync();
      }
    }
  }

  void _disposeCurrentAd() {
    ++_generation;
    _retryTimer?.cancel();
    _retryTimer = null;
    _failedLoads = 0;
    final old = _ad;
    _ad = null;
    _activeUnitId = '';
    _loaded = false;
    _requesting = false;
    old?.dispose();
    if (mounted) setState(() {});
  }

  void _sync() {
    final ageChanged = _adAge != _age;
    if (ageChanged) {
      _adAge = _age;
      _disposeCurrentAd();
    }
    if (!_eligible) {
      if (_ad != null || _requesting || _retryTimer != null) {
        _disposeCurrentAd();
      }
      return;
    }
    // Replace the existing ad if an approved unit changes on the backend.
    if (_ad != null && _activeUnitId != _configuredId) {
      _disposeCurrentAd();
    }
    if (_bannerWidth > 0 && _ad == null && !_requesting && _retryTimer == null) {
      _load();
    }
  }

  void _retryAfterLoadFailure() {
    if (!mounted || !_eligible || _ad != null || _retryTimer != null) return;
    // No tight loop on a no-fill or network failure. Google owns creative
    // auto-refresh while a banner is loaded; this retries only failed loads.
    const seconds = [15, 30, 60, 120];
    final index = _failedLoads < seconds.length ? _failedLoads : seconds.length - 1;
    _failedLoads++;
    _retryTimer = Timer(Duration(seconds: seconds[index]), () {
      _retryTimer = null;
      if (mounted && _eligible && _ad == null && !_requesting) _load();
    });
  }

  Future<bool> _privacyEligible() => SchoolAdPrivacy.privacyEligible(_age);

  Future<void> _load() async {
    final generation = ++_generation;
    _requesting = true;
    final id = _configuredId;
    final age = _age;
    final requestedWidth = _bannerWidth;
    try {
      final children = FamiliesAdPolicy.forAgeGroup(age) ==
          FamiliesAgeTreatment.child;
      // Before ANY Mobile Ads SDK initialization or ad request, constrain
      // global treatment. Confirmed 16+ banners: UMP-governed, T-rated max.
      await MobileAds.instance.updateRequestConfiguration(RequestConfiguration(
        ageRestrictedTreatment: children
            ? AgeRestrictedTreatment.child
            : AgeRestrictedTreatment.unspecified,
        maxAdContentRating: MaxAdContentRating.t,
      ));
      final privacyReady = await _privacyEligible();
      if (!mounted || generation != _generation ||
          age != _age || !_eligible) return;
      if (!privacyReady) {
        debugPrint('[SchoolPDF/Banner] UMP not ready; retry deferred');
        _retryAfterLoadFailure();
        return;
      }
      await MobileAds.instance.initialize();
      if (!mounted || generation != _generation || !_eligible ||
          requestedWidth != _bannerWidth) return;
      final adaptiveSize =
          await AdSize.getCurrentOrientationAnchoredAdaptiveBannerAdSize(
              requestedWidth);
      if (!mounted || generation != _generation || !_eligible ||
          requestedWidth != _bannerWidth) return;
      if (adaptiveSize == null) {
        debugPrint('[SchoolPDF/Banner] No adaptive size for width '
            '$requestedWidth; retry deferred');
        _retryAfterLoadFailure();
        return;
      }
      final ad = BannerAd(
        size: adaptiveSize,
        adUnitId: (testAds || kDebugMode)
            ? (Platform.isAndroid
                ? 'ca-app-pub-3940256099942544/6300978111'
                : 'ca-app-pub-3940256099942544/2934735716')
            : id,
        request: const AdRequest(),
        listener: BannerAdListener(
          onAdImpression: (ad) {
            debugPrint('[SchoolPDF/Banner] Native impression recorded');
          },
          onAdLoaded: (ad) {
            if (!mounted || generation != _generation || !_eligible ||
                !identical(_ad, ad)) {
              ad.dispose();
              return;
            }
            _failedLoads = 0;
            debugPrint('[SchoolPDF/Banner] Loaded successfully');
            setState(() => _loaded = true);
          },
          onAdFailedToLoad: (ad, error) {
            if (!mounted || generation != _generation ||
                !identical(_ad, ad)) {
              ad.dispose();
              return;
            }
            debugPrint('[SchoolPDF/Banner] Load/refresh failed '
                '(previously loaded: $_loaded): '
                '${error.domain}/${error.code} ${error.message}');
            if (_loaded) {
              // AdMob handles automatic refresh; preserve the loaded view
              // when a subsequent refresh reports no-fill or network error.
              return;
            }
            ad.dispose();
            _activeUnitId = '';
            setState(() { _loaded = false; _ad = null; });
            _retryAfterLoadFailure();
          },
        ),
      );
      _ad = ad;
      _activeUnitId = id;
      await ad.load();
    } catch (error) {
      // No ad network error may prevent document scanning.
      debugPrint('[SchoolPDF/Banner] Request exception: ${error.runtimeType}');
      if (mounted && generation == _generation) {
        _ad?.dispose();
        _ad = null;
        _activeUnitId = '';
        setState(() => _loaded = false);
        _retryAfterLoadFailure();
      }
    } finally {
      if (mounted && generation == _generation) {
        _requesting = false;
      }
    }
  }

  @override
  void dispose() {
    ++_generation;
    widget.store.removeListener(_sync);
    WidgetsBinding.instance.removeObserver(this);
    _refreshTimer?.cancel();
    _retryTimer?.cancel();
    _ad?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (!_eligible) return const SizedBox.shrink();
    // The adaptive unit is requested at the entire available screen width.
    // Keep a stable footer slot so navigation controls cannot jump under a
    // child's finger; AdMob's own creative provides its ad attribution.
    final ad = _loaded ? _ad : null;
    final screenWidth = MediaQuery.sizeOf(context).width;
    // Bleed to the full screen width regardless of parent padding.
    return OverflowBox(
      maxWidth: screenWidth,
      alignment: Alignment.center,
      child: SizedBox(
        width: screenWidth,
        child: SchoolBannerSlot(
          height: ad?.size.height.toDouble() ?? 50,
          loaded: ad != null,
          child: ad == null
              ? const SizedBox.shrink()
              : Center(
                  child: SizedBox(
                    width: screenWidth,
                    height: ad.size.height.toDouble(),
                    child: AdWidget(ad: ad),
                  ),
                ),
        ),
      ),
    );
  }
}

/// Shared UMP eligibility guard so banner and full-screen ads do not launch
/// concurrent consent forms. Only one pending request is reused per age group.
class SchoolAdPrivacy {
  static String? _pendingAge;
  static Future<bool>? _pending;

  static Future<bool> privacyEligible(String age) {
    if (_pending != null && _pendingAge == age) return _pending!;
    final task = _requestConsent(age);
    _pending = task;
    _pendingAge = age;
    task.then((_) {
      if (identical(_pending, task)) {
        _pending = null;
        _pendingAge = null;
      }
    }, onError: (Object _) {
      if (identical(_pending, task)) {
        _pending = null;
        _pendingAge = null;
      }
    });
    return task;
  }

  static Future<bool> _requestConsent(String age) async {
    final completer = Completer<bool>();
    try {
      ConsentInformation.instance.requestConsentInfoUpdate(
        ConsentRequestParameters(
          tagForUnderAgeOfConsent:
              FamiliesAdPolicy.requiresUnderAgeConsentTreatment(age)),
        () async {
          if (FamiliesAdPolicy.requiresUnderAgeConsentTreatment(age)) {
            // Underage is not an exemption from UMP readiness checks. No
            // ad requests unless UMP explicitly allows serving ads.
            try {
              final allowed = await ConsentInformation.instance.canRequestAds();
              if (!completer.isCompleted) completer.complete(allowed);
            } catch (_) {
              if (!completer.isCompleted) completer.complete(false);
            }
            return;
          }
          ConsentForm.loadAndShowConsentFormIfRequired((error) async {
            if (error != null) {
              if (!completer.isCompleted) completer.complete(false);
              return;
            }
            try {
              final allowed = await ConsentInformation.instance.canRequestAds();
              if (!completer.isCompleted) completer.complete(allowed);
            } catch (_) {
              if (!completer.isCompleted) completer.complete(false);
            }
          });
        },
        (_) {
          if (!completer.isCompleted) completer.complete(false);
        },
      );
      return await completer.future.timeout(const Duration(seconds: 20),
          onTimeout: () => false);
    } catch (_) {
      return false;
    }
  }

}
