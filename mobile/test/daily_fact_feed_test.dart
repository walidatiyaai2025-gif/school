import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/data/daily_facts.dart';

Map<String, Object> row({int day = 1}) => {
  'id': day,
  'date': '2027-01-0$day',
  'question': 'Why?',
  'teaser': 'Hint',
  'category': 'science',
  'body': 'Answer',
  'deeper': 'Details',
  'source_url': 'https://science.nasa.gov/moon/facts/',
  'locale': 'en',
  'link_url': 'https://science.nasa.gov/moon/',
  'link_text': 'Explore',
};

class _Client extends Fake implements HttpClient {
  _Client(this.status, this.data);
  final int status;
  final String data;
  @override
  set connectionTimeout(Duration? value) {}
  @override
  Future<HttpClientRequest> getUrl(Uri url) async {
    expect(url.scheme, 'https');
    expect(url.queryParameters['locale'], 'en');
    return _Request(status, data);
  }

  @override
  void close({bool force = false}) {}
}

class _Headers extends Fake implements HttpHeaders {
  @override
  void set(String name, Object value, {bool preserveHeaderCase = false}) {}
}

class _Request extends Fake implements HttpClientRequest {
  _Request(this.status, this.data);
  final int status;
  final String data;
  @override
  bool followRedirects = true;
  @override
  HttpHeaders get headers => _Headers();
  @override
  Future<HttpClientResponse> close() async {
    expect(followRedirects, isFalse);
    return _Response(status, data);
  }
}

class _Response extends StreamView<List<int>> implements HttpClientResponse {
  _Response(this.statusCode, String data)
    : super(Stream.value(utf8.encode(data)));
  @override
  final int statusCode;
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  test('full row, localized link and minimal widget projection', () {
    final f = DailyFactFeed.parse({
      'enabled': true,
      'today': row(),
      'upcoming': [row(day: 2)],
    });
    expect(f.today!.body, 'Answer');
    expect(f.today!.locale, 'en');
    expect(f.today!.linkText, 'Explore');
    expect(
      f.today!.widgetData().keys,
      unorderedEquals(['id', 'date', 'question', 'teaser']),
    );
    expect(f.upcoming.single.body, isEmpty);
    expect(f.upcoming.single.deeper, isEmpty);
    expect(f.upcoming.single.linkUrl, isEmpty);
    expect(
      DailyFactFeed.parse(jsonDecode(jsonEncode(f.toJson()))).today!.linkUrl,
      f.today!.linkUrl,
    );
  });
  test(
    'malformed days, types, missing questions, limits and insecure URLs',
    () {
      for (final invalid in [
        {'date': '2027-02-30'},
        {'date': '2027-1-01'},
        {'question': ' '},
        {'id': '1'},
        {'question': 'x' * 301},
        {'teaser': 'x' * 301},
        {'body': 'x' * 2001},
        {'deeper': 'x' * 6001},
        {'source_url': 'http://example.org'},
      ]) {
        expect(DailyFact.parse({...row(), ...invalid}), isNull);
      }
      for (final url in [
        'javascript:alert(1)',
        'http://unsafe.test',
        'https://u:p@example.org',
      ]) {
        final fact = DailyFact.parse({...row(), 'link_url': url})!;
        expect(fact.linkText, isEmpty);
        expect(fact.linkUrl, isEmpty);
      }
      expect(DailyFact.parse({...row(), 'locale': 'xx'})!.locale, 'en');
    },
  );
  test(
    'transport errors and bad JSON are distinct from an explicit kill switch',
    () async {
      for (final sample in [
        (404, '{}'),
        (302, '{}'),
        (200, '{'),
        (200, '[]'),
        (200, '{"enabled":true}'),
      ]) {
        final result = await HttpOverrides.runZoned(
          () => DailyFactFeed.load('zz'),
          createHttpClient: (_) => _Client(sample.$1, sample.$2),
        );
        expect(result.valid, isFalse);
        expect(result.today, isNull);
        expect(result.upcoming, isEmpty);
      }
      final ok = await HttpOverrides.runZoned(
        () => DailyFactFeed.load('zz'),
        createHttpClient: (_) => _Client(
          200,
          jsonEncode({'enabled': true, 'today': row(), 'upcoming': []}),
        ),
      );
      expect(ok.today?.locale, 'en');
      expect(DailyFactFeed.parse({'enabled': false}).valid, isTrue);
    },
  );
}
