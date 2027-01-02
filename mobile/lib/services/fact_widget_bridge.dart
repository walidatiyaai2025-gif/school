import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

import '../data/daily_facts.dart';

class FactWidgetBridge {
  static const _channel = MethodChannel('com.fiftysols.schoolpdf/fact_widget');
  static bool get supported => !kIsWeb && Platform.isAndroid;

  static Future<T?> _call<T>(String method, [Map<String, String>? args]) async {
    if (!supported) return null;
    try {
      return await _channel.invokeMethod<T>(method, args);
    } catch (_) {
      // An older activity or missing plugin must not block the app.
      return null;
    }
  }

  static Future<void> update(List<DailyFact> facts, String locale) async {
    if (!supported) return;
    await _call<bool>('updateFacts', {
      'json': jsonEncode(facts.map((fact) => fact.widgetData()).toList()),
      'locale': locale,
    });
  }

  static Future<void> clear() async {
    await _call<bool>('clearFacts');
  }

  static Future<bool> requestPin() async => await _call<bool>('pinFact') ?? false;

  static Future<String?> initialFact() => _call<String>('initialFact');

  static void setOpenHandler(void Function(String date)? onOpen) {
    if (!supported) return;
    try {
      _channel.setMethodCallHandler(
        onOpen == null
            ? null
            : (call) async {
                final date = call.arguments;
                if (call.method == 'openFact' &&
                    date is String &&
                    validFactDate(date)) {
                  onOpen(date);
                }
              },
      );
    } catch (_) {
      /* Optional on older builds. */
    }
  }
}
