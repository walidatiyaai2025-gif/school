import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../data/daily_facts.dart';
import '../data/models.dart';
import 'fact_widget_bridge.dart';
import 'families_ad_policy.dart';
import 'notifications_service.dart';

class DailyFactService extends ChangeNotifier {
  DailyFactService(
    this.notifications, {
    this.fetch = DailyFactFeed.load,
    this.clock = DateTime.now,
  });

  final NotificationService notifications;
  final Future<DailyFactFeed> Function(String) fetch;
  final DateTime Function() clock;
  static const _cache = 'daily_facts_cache_v1';
  static const _seen = 'daily_fact_seen_v1';
  static const _unlocks = 'daily_fact_unlocked_v1';
  DailyFactFeed _feed = DailyFactFeed.empty;
  DateTime? _fetched;
  String? _locale;
  int _revision = 0;
  bool _disposed = false;
  bool loading = false;
  bool offline = false;
  bool get enabled => _feed.enabled;
  final Set<int> _earned = {};
  final Set<String> _read = {};

  bool hasSeen(String date) => _read.contains(date);
  bool unlocked(int id, String ageGroup) =>
      !FamiliesAdPolicy.canRequestAds(ageGroup) || _earned.contains(id);

  DailyFact? get today {
    if (!enabled) return null;
    final now = factDate(clock());
    if (!offline && _fetched != null && factDate(_fetched!.toLocal()) == now) {
      return _feed.today;
    }
    DailyFact? latest;
    for (final row in [..._feed.schedule, ..._feed.archive]) {
      if (row.date.compareTo(now) <= 0 &&
          (latest == null || row.date.compareTo(latest.date) > 0)) {
        latest = row;
      }
    }
    return latest;
  }

  List<DailyFact> get archive {
    final current = today;
    if (current == null) return [];
    final now = clock();
    final cutoff = factDate(
      DateTime(now.year, now.month, now.day - _feed.archiveDays),
    );
    return [..._feed.archive, if (_feed.today != null) _feed.today!]
        .where(
          (f) =>
              f.date.compareTo(current.date) < 0 &&
              f.date.compareTo(cutoff) >= 0,
        )
        .toList()
      ..sort((a, b) => b.date.compareTo(a.date));
  }

  DailyFact? resolve(String? date) {
    if (date == null || today?.date == date) return today;
    for (final item in archive) {
      if (item.date == date) return item;
    }
    return null;
  }

  Future<void> markSeen(String date) async {
    if (!_read.add(date)) return;
    try {
      final prefs = await SharedPreferences.getInstance();
      if (_read.contains(date)) {
        await prefs.setString(
          _seen,
          jsonEncode({for (final d in _read) d: true}),
        );
      }
    } catch (_) {}
  }

  // This is called exclusively by the rewarded SDK's earned callback.
  Future<void> earned(int id) async {
    if (_disposed || !_earned.add(id)) return;
    notifyListeners();
    try {
      final prefs = await SharedPreferences.getInstance();
      if (_earned.contains(id)) {
        await prefs.setStringList(
          _unlocks,
          _earned.map((v) => v.toString()).toList(),
        );
      }
    } catch (_) {}
  }

  void _restore(SharedPreferences prefs) {
    try {
      _earned.addAll(
        (prefs.getStringList(_unlocks) ?? [])
            .map(int.tryParse)
            .whereType<int>(),
      );
      final seen = jsonDecode(prefs.getString(_seen) ?? '{}');
      if (seen is Map) {
        _read.addAll(seen.keys.whereType<String>().where(validFactDate));
      }
    } catch (_) {}
    try {
      final data = jsonDecode(prefs.getString(_cache) ?? 'null');
      if (data is! Map) return;
      final feed = DailyFactFeed.parse(data);
      if (!feed.valid) return;
      _fetched = DateTime.tryParse(data['fetchedAt'] as String)?.toLocal();
      _locale = data['locale'] as String;
      _feed = feed;
    } catch (_) {}
  }

  Future<void> refresh(
    StudentSettings settings,
    String locale, {
    bool force = false,
  }) async {
    if (_disposed) return;
    final rev = ++_revision;
    SharedPreferences? prefs;
    try {
      prefs = await SharedPreferences.getInstance();
      if (rev != _revision) return;
      if (_fetched == null) _restore(prefs);
    } catch (_) {}
    if (rev != _revision) return;
    final now = clock();
    final changed = _locale != locale;
    final stale =
        _fetched == null ||
        _fetched!.isAfter(now) ||
        now.difference(_fetched!) >= const Duration(hours: 6) ||
        factDate(_fetched!) != factDate(now);
    loading = force || stale || changed || offline;
    notifyListeners();
    if (changed ||
        !settings.factNotifications ||
        !notifications.permissionGranted) {
      unawaited(notifications.cancelDailyFacts());
      if (changed) unawaited(FactWidgetBridge.clear());
    }
    if (loading) {
      DailyFactFeed fresh;
      try {
        fresh = await fetch(locale);
      } catch (_) {
        fresh = DailyFactFeed.empty;
      }
      if (rev != _revision) return;
      offline = !fresh.valid;
      if (fresh.valid) {
        _feed = fresh;
        _locale = locale;
        _fetched = now;
        try {
          await prefs?.setString(
            _cache,
            jsonEncode({
              'fetchedAt': now.toIso8601String(),
              'locale': locale,
              ...fresh.toJson(),
            }),
          );
        } catch (_) {}
      }
    }
    if (rev != _revision) return;
    loading = false;
    notifyListeners();
    if (!enabled || _locale != locale) {
      await Future.wait([
        notifications.cancelDailyFacts(),
        FactWidgetBridge.clear(),
      ]);
      return;
    }
    final rows = _feed.schedule;
    await Future.wait([
      FactWidgetBridge.update(rows, locale),
      if (settings.factNotifications && notifications.permissionGranted)
        notifications.scheduleDailyFacts(
          facts: rows,
          time: settings.factNotificationTime,
          english: locale != 'ar',
        ),
    ]);
  }

  Future<void> reset() async {
    ++_revision;
    _feed = DailyFactFeed.empty;
    _fetched = null;
    _locale = null;
    _earned.clear();
    _read.clear();
    loading = offline = false;
    if (!_disposed) notifyListeners();
    await Future.wait([
      notifications.cancelDailyFacts(),
      FactWidgetBridge.clear(),
    ]);
    try {
      final prefs = await SharedPreferences.getInstance();
      for (final key in [_cache, _seen, _unlocks]) {
        await prefs.remove(key);
      }
    } catch (_) {}
  }

  @override
  void dispose() {
    ++_revision;
    _disposed = true;
    super.dispose();
  }
}
