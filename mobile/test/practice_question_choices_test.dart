import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/screens/public_practice_screen.dart';
void main(){
 test('question count choices never exceed available published questions',(){
  expect(practiceQuestionChoices(0),isEmpty);
  expect(practiceQuestionChoices(3),[1,2,3]);
  expect(practiceQuestionChoices(5),[1,2,3,4,5]);
  expect(practiceQuestionChoices(7),[5,7]);
  expect(practiceQuestionChoices(23),[5,10,20,23]);
  expect(practiceQuestionChoices(150),[5,10,20,30,50,100]);
 });
}
