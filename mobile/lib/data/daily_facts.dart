import 'dart:convert';
import 'dart:io';

import '../core/language_catalog.dart';

String factDate(DateTime date) =>
    '${date.year.toString().padLeft(4, '0')}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

bool validFactDate(String value) {
  if (!RegExp(r'^\d{4}-\d{2}-\d{2}$').hasMatch(value)) return false;
  final date = DateTime.tryParse(value);
  return date != null && date.year > 0 && factDate(date) == value;
}

bool _https(String value) {
  final url = Uri.tryParse(value);
  return value.length <= 2048 &&
      url != null &&
      url.isScheme('https') &&
      url.host.isNotEmpty &&
      url.userInfo.isEmpty &&
      !value.contains(RegExp(r'\s'));
}

class DailyFact {
  const DailyFact({
    required this.id,
    required this.date,
    required this.question,
    required this.teaser,
    required this.sourceUrl,
    this.category = '',
    this.locale = 'en',
    this.body = '',
    this.deeper = '',
    this.linkUrl = '',
    this.linkText = '',
  });

  final int id;
  final String date,
      question,
      teaser,
      body,
      deeper,
      sourceUrl,
      category,
      locale;
  final String linkUrl, linkText;

  static DailyFact? parse(Object? row, {bool preview = false}) {
    if (row is! Map || row['id'] is! int || (row['id'] as int) <= 0) {
      return null;
    }
    String field(String name) =>
        row[name] is String ? (row[name] as String).trim() : '';
    final date = field('date'),
        question = field('question'),
        teaser = field('teaser');
    final body = field('body'),
        deeper = field('deeper'),
        source = field('source_url');
    if (!validFactDate(date) ||
        question.isEmpty ||
        question.runes.length > 300 ||
        teaser.isEmpty ||
        teaser.runes.length > 300 ||
        field('category').length > 32 ||
        body.runes.length > 2000 ||
        deeper.runes.length > 6000 ||
        (!preview && (body.isEmpty || deeper.isEmpty)) ||
        !_https(source)) {
      return null;
    }
    final url = field('link_url'), label = field('link_text');
    final link =
        !preview &&
        _https(url) &&
        label.isNotEmpty &&
        label.runes.length <= 100;
    return DailyFact(
      id: row['id'] as int,
      date: date,
      question: question,
      teaser: teaser,
      sourceUrl: source,
      category: field('category'),
      locale: LanguageCatalog.codes.contains(field('locale'))
          ? field('locale')
          : 'en',
      body: preview ? '' : body,
      deeper: preview ? '' : deeper,
      linkUrl: link ? url : '',
      linkText: link ? label : '',
    );
  }

  Map<String, Object> widgetData() => {
    'id': id,
    'date': date,
    'question': question,
    'teaser': teaser,
  };

  Map<String, Object> toJson() => {
    ...widgetData(),
    'category': category,
    'source_url': sourceUrl,
    'locale': locale,
    if (body.isNotEmpty) 'body': body,
    if (deeper.isNotEmpty) 'deeper': deeper,
    if (linkUrl.isNotEmpty) ...{'link_url': linkUrl, 'link_text': linkText},
  };
}

class DailyFactFeed {
  const DailyFactFeed({
    this.enabled = false,
    this.today,
    this.upcoming = const [],
    this.archive = const [],
    this.archiveDays = 30,
    this.valid = true,
  });
  static const empty = DailyFactFeed(valid: false);
  final bool enabled, valid;
  final DailyFact? today;
  final List<DailyFact> upcoming, archive;
  final int archiveDays;
  List<DailyFact> get schedule => [?today, ...upcoming];

  static DailyFactFeed parse(Object? data) {
    if (data is! Map || data['enabled'] is! bool) return empty;
    if (data['enabled'] == false) return const DailyFactFeed();
    if (data['upcoming'] is! List || !data.containsKey('today')) return empty;
    final today = DailyFact.parse(data['today']);
    final days = data['archive_days'];
    final window = days is int ? days.clamp(7, 90) : 30;
    List<DailyFact> rows(String key, int max, bool preview) {
      final list = data[key];
      if (list is! List) return const [];
      return list
          .take(max)
          .map((e) => DailyFact.parse(e, preview: preview))
          .whereType<DailyFact>()
          .where(
            (f) =>
                today == null ||
                (preview
                    ? f.date.compareTo(today.date) > 0
                    : f.date.compareTo(today.date) < 0),
          )
          .toList();
    }

    return DailyFactFeed(
      enabled: true,
      today: today,
      valid: today != null || data['today'] == null,
      upcoming: rows('upcoming', 30, true),
      archiveDays: window,
      archive: rows('archive', window, false),
    );
  }

  Map<String, Object?> toJson() => {
    'enabled': enabled,
    'today': today?.toJson(),
    'upcoming': upcoming.map((e) => e.toJson()).toList(),
    'archive': archive.map((e) => e.toJson()).toList(),
    'archive_days': archiveDays,
  };

  static Future<DailyFactFeed> load(
    String locale, {
    int days = 14,
    Future<Object?> Function(Uri)? request,
  }) async {
    try {
      final uri = Uri.parse('$factApiBase/v1/facts').replace(
        queryParameters: {
          'locale': LanguageCatalog.codes.contains(locale) ? locale : 'en',
          'days': days.clamp(1, 30).toString(),
          'archive': '1',
        },
      );
      if (!_https(uri.toString())) return empty;
      return parse(await (request ?? readFactJson)(uri));
    } catch (_) {
      return empty;
    }
  }
}

const factApiBase = String.fromEnvironment(
  'SCHOOLPDF_API_BASE',
  defaultValue: 'https://sclpdf.50sols.com/api',
);

Future<Object?> readFactJson(Uri uri) async {
  if (!_https(uri.toString())) return null;
  const timeout = Duration(seconds: 6);
  final client = HttpClient()..connectionTimeout = const Duration(seconds: 5);
  try {
    final request = await client.getUrl(uri).timeout(timeout);
    request.followRedirects = false;
    request.headers.set(HttpHeaders.acceptHeader, 'application/json');
    final response = await request.close().timeout(timeout);
    if (response.statusCode != HttpStatus.ok) return null;
    var bytes = 0;
    final body = await response
        .map((chunk) {
          bytes += chunk.length;
          if (bytes > 2 * 1024 * 1024) throw const FormatException();
          return chunk;
        })
        .transform(utf8.decoder)
        .join()
        .timeout(timeout);
    return jsonDecode(body);
  } catch (_) {
    return null;
  } finally {
    client.close(force: true);
  }
}
