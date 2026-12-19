import 'dart:convert';
import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/public_practice_api.dart';

class _RecordingRequest implements HttpClientRequest {
  List<int>? bytes;
  @override
  void add(List<int> data) { bytes = List<int>.of(data); }
  // If the implementation regresses to write(), the test must fail.
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  test('practice attempts and answers transmit Arabic as UTF-8 JSON bytes', () {
    final request = _RecordingRequest();
    final attempt = <String,dynamic>{
      'filters': {'subject': 'التربية الإسلامية', 'grade': 'Grade 6'},
      'search': 'القرآن الكريم',
      'answers': {'12': 'الإجابة الصحيحة', '13': 'English', '14': '日本語'},
      'count': 10,
    };
    writePracticeJson(request, attempt);
    expect(request.bytes, isNotNull);
    expect(jsonDecode(utf8.decode(request.bytes!)), attempt);
    expect(request.bytes, containsAllInOrder(utf8.encode('التربية الإسلامية')));
  });
}
