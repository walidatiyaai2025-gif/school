import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/screens/homework_screen.dart';

void main() {
  final matching = {
    'type': 'matching',
    'options': {'left': ['Portrait','Landscape'], 'right': ['Vertical','Horizontal']}
  };
  final ordering = {'type':'ordering','options':['A','B','C']};
  final mcq = {'type':'mcq','options':['A','B']};

  test('homework elapsed time is formatted for seconds, minutes and hours', () {
    expect(homeworkElapsedLabel(-1), '00:00');
    expect(homeworkElapsedLabel(0), '00:00');
    expect(homeworkElapsedLabel(59), '00:59');
    expect(homeworkElapsedLabel(95), '01:35');
    expect(homeworkElapsedLabel(3661), '1:01:01');
  });

  test('matching cannot reuse a position already selected in another row', () {
    expect(matchingChoiceAvailable([0,null],1,0), isFalse);
    expect(matchingChoiceAvailable([0,null],1,1), isTrue);
    expect(matchingChoiceAvailable([0,1],0,0), isTrue);
    expect(matchingChoiceAvailable(null,0,0), isTrue);
  });
  test('incomplete or duplicate matching cannot be counted as answered', () {
    for(final answer in [null, [0,null], [0,0], [0,2], [-1,0], [0]]) {
      expect(isCompleteHomeworkAnswer(matching,answer), isFalse);
    }
    expect(isCompleteHomeworkAnswer(matching,[0,1]), isTrue);
    expect(isCompleteHomeworkAnswer(matching,[1,0]), isTrue);
  });
  test('ordering requires a complete permutation, not a correct answer', () {
    expect(isCompleteHomeworkAnswer(ordering,[2,0,1]), isTrue);
    expect(isCompleteHomeworkAnswer(ordering,[0,0,1]), isFalse);
    expect(isCompleteHomeworkAnswer(ordering,[0,1,3]), isFalse);
    expect(isCompleteHomeworkAnswer(ordering,null), isFalse);
  });
  test('MCQ accepts zero index and rejects missing or invalid indexes', () {
    expect(isCompleteHomeworkAnswer(mcq,0), isTrue);
    expect(isCompleteHomeworkAnswer(mcq,1), isTrue);
    expect(isCompleteHomeworkAnswer(mcq,2), isFalse);
    expect(isCompleteHomeworkAnswer(mcq,null), isFalse);
  });
}
