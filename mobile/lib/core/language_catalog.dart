import 'dart:convert';
import 'package:flutter/services.dart';

/// Bundled, offline UI translations. No runtime translation/network requests.
class LanguageCatalog {
  static const codes = <String>[
    'en','ar','id','hi','pt-BR','es-419','vi','bn','tr','ur','th','fr','de','fil',
  ];
  static const names = <String, String>{
    'auto':'🌐 Device language', 'en':'English', 'ar':'العربية',
    'id':'Bahasa Indonesia', 'hi':'हिन्दी', 'pt-BR':'Português (Brasil)',
    'es-419':'Español (Latinoamérica)', 'vi':'Tiếng Việt',
    'bn':'বাংলা', 'tr':'Türkçe', 'ur':'اردو', 'th':'ไทย',
    'fr':'Français', 'de':'Deutsch', 'fil':'Filipino',
  };
  static const _bundled = <String>[
    'id','hi','pt-BR','es-419','vi','bn','tr','ur','th','fr','de','fil',
  ];
  static final Map<String, Map<String, String>> _data = {};

  static Future<void> load() async {
    for (final code in _bundled) {
      final raw = await rootBundle.loadString('assets/translations/$code.json');
      final decoded = jsonDecode(raw) as Map<String, dynamic>;
      final text = decoded.map((key, value) =>
          MapEntry(key, value is String ? value : ''));
      if (text.isEmpty || text.values.any((v) => v.trim().isEmpty)) {
        throw StateError('Invalid bundled localization: $code');
      }
      _data[code] = text;
    }
  }

  static String resolved(String preference, String deviceTag) {
    if (codes.contains(preference)) return preference;
    final base = deviceTag.toLowerCase().split(RegExp(r'[-_]')).first;
    if (base == 'pt') return 'pt-BR';
    if (base == 'es') return 'es-419';
    return codes.contains(base) ? base : 'en';
  }

  static bool isRtl(String code) => code == 'ar' || code == 'ur';

  static String translate(String code, String english) {
    if (code == 'en') return english;
    return _data[code]?[english] ?? english;
  }

  static bool contains(String code, String key) =>
      code == 'en' || code == 'ar' || _data[code]?.containsKey(key) == true;
}
