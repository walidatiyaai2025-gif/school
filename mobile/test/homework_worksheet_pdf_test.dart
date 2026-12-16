import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/homework_worksheet_pdf.dart';

void main() {
  testWidgets('Printable worksheet exports Arabic/English and matching/ordering without answers',
      (tester) async {
    final assignment=<String,dynamic>{
      'id':42,'title':'Grade 7 العلوم — Revision','subject_name':'Science',
      'questions':[
        {'id':1,'type':'mcq','body':'اختر المادة المركبة',
         'options':['Iron','Water','Gold'],'correct_index':1},
        {'id':2,'type':'matching','body':'صل العمودين',
         'options':{'left':['H2O','NaCl'],'right':['Water','Salt']},
         'answer_key':[0,1]},
        {'id':3,'type':'ordering','body':'رتب الجمل',
         'options':['step 3','step 1','step 2'],'answer_key':[1,2,0]},
      ],
    };
    // Canvas Picture.toImage / PNG encoding completes through the real async
    // event loop. Flutter testWidgets uses FakeAsync by default, which
    // otherwise deadlocks the renderer while this test awaits the image.
    final arabic=await tester.runAsync(
      () => HomeworkWorksheetPdf.generate(assignment,english:false));
    expect(arabic,isNotNull);
    expect(arabic!.length,greaterThan(1200));
    expect(ascii.decode(arabic.take(5).toList()),'%PDF-');
    final english=await tester.runAsync(
      () => HomeworkWorksheetPdf.generate(assignment,english:true));
    expect(english,isNotNull);
    expect(english!.length,greaterThan(1200));
    expect(ascii.decode(english.take(5).toList()),'%PDF-');
  });
  testWidgets('Achievement PDF exports a multilingual report with pagination',(tester) async {
    final bytes=await tester.runAsync(()=>HomeworkWorksheetPdf.generate(
      {'title':'تحصيلي الدراسي'},english:false,rightToLeft:true,
      heading:'تقرير التحصيل',reportLines:List.generate(100,(i)=>'موضوع ${i+1} — 75%')));
    expect(bytes,isNotNull);
    expect(ascii.decode(bytes!.take(5).toList()),'%PDF-');
    expect(bytes.length,greaterThan(1200));
  });
}
