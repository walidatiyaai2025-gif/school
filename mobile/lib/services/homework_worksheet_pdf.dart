import 'dart:typed_data';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';

/// Generates a clean, shareable A4 worksheet without exposing answer keys,
/// student sessions, grades, or teacher-only metadata. Renders Flutter text to
/// a raster PDF page so Arabic remains legible with the device's system fonts.
class HomeworkWorksheetPdf {
  HomeworkWorksheetPdf._();

  static List<String> _chunks(String text,{int max=160}) {
    final words=text.trim().split(RegExp(r'\s+'));
    final result=<String>[];
    var line='';
    for(final word in words) {
      if(word.isEmpty)continue;
      if(word.length>max) {
        if(line.isNotEmpty){result.add(line);line='';}
        for(var pos=0;pos<word.length;pos+=max) {
          final last=pos+max>word.length?word.length:pos+max;
          result.add(word.substring(pos,last));
        }
      }else if(line.isEmpty)line=word;
      else if(line.length+word.length+1<=max)line=line+' '+word;
      else {result.add(line);line=word;}
    }
    if(line.isNotEmpty)result.add(line);
    return result.isEmpty?['—']:result;
  }

  static String _str(dynamic value)=>value?.toString()??'';

  static Future<Uint8List> generate(Map<String,dynamic> assignment,
      {required bool english, bool? rightToLeft, String? heading, List<String>? reportLines, String Function(String,String)? translate}) async {
    String practiceText(String en,String ar)=>translate?.call(en,ar)??(english?en:ar);
    final pdf=pw.Document(compress:true);
    final width=PdfPageFormat.a4.width;
    final height=PdfPageFormat.a4.height;
    const scale=1.65;
    const margin=42.0;
    final rtl=rightToLeft??!english;
    final title=_str(assignment['title']);
    final subject=_str(assignment['subject_name']);
    final questions=(assignment['questions'] as List?)??[];
    late ui.PictureRecorder recorder;
    late Canvas canvas;
    var y=0.0;
    var page=0;

    void startPage() {
      page++;
      recorder=ui.PictureRecorder();
      canvas=Canvas(recorder)..scale(scale);
      canvas.drawRect(Rect.fromLTWH(0,0,width,height),Paint()..color=Colors.white);
      y=margin;
    }

    void paintFooter() {
      final tp=TextPainter(
        text:TextSpan(text:'School PDF  •  '+page.toString(),
          style:const TextStyle(fontSize:9,color:Colors.black54)),
        textDirection:TextDirection.ltr,
      )..layout(maxWidth:width-2*margin);
      tp.paint(canvas,Offset(width-margin-tp.width,height-30));
      tp.dispose();
    }

    Future<void> savePage() async {
      paintFooter();
      final picture=recorder.endRecording();
      final bitmap=await picture.toImage((width*scale).ceil(),(height*scale).ceil());
      final bytes=await bitmap.toByteData(format:ui.ImageByteFormat.png);
      bitmap.dispose();
      picture.dispose();
      if(bytes==null)throw StateError('PDF image rendering failed');
      final image=pw.MemoryImage(bytes.buffer.asUint8List());
      pdf.addPage(pw.Page(pageFormat:PdfPageFormat.a4,
        margin:pw.EdgeInsets.zero,
        build:(context)=>pw.Image(image,width:width,height:height,fit:pw.BoxFit.fill)));
    }

    Future<void> draw(String text,{double size=12,bool bold=false,double gap=6}) async {
      for(final chunk in _chunks(text)) {
        final painter=TextPainter(
          text:TextSpan(text:chunk,style:TextStyle(
            fontSize:size,color:Colors.black,
            fontWeight:bold?FontWeight.w700:FontWeight.normal)),
          textAlign:rtl?TextAlign.right:TextAlign.left,
          textDirection:rtl?TextDirection.rtl:TextDirection.ltr,
        )..layout(maxWidth:width-2*margin);
        if(y+painter.height+gap>height-55) {
          await savePage();startPage();
        }
        painter.paint(canvas,Offset(margin,y));
        y+=painter.height+gap;
        painter.dispose();
      }
    }

    Future<void> blank() async {
      if(y+28>height-55){await savePage();startPage();}
      final line=Paint()..color=Colors.black26..strokeWidth=0.7;
      canvas.drawLine(Offset(margin,y+13),Offset(width-margin,y+13),line);
      y+=27;
    }

    startPage();
    await draw(heading??practiceText('School PDF — Printable assignment','School PDF — واجب قابل للطباعة'),
      size:18,bold:true,gap:12);
    await draw(title,size:17,bold:true);
    if(subject.isNotEmpty)await draw(practiceText('Subject: ','المادة: ')+subject);
    if(reportLines!=null){
      for(final line in reportLines){await draw(line,gap:9);}
      await savePage();return pdf.save();
    }
    await draw(practiceText('Student: _________________________','اسم الطالب: _________________________'));
    await draw(practiceText('Answer on paper. Answers are not included.','حل على الورق. هذه النسخة لا تحتوي على نموذج الإجابة.'),size:11,gap:12);
    await blank();

    for(var i=0;i<questions.length;i++) {
      final row=questions[i];
      if(row is! Map)continue;
      final type=_str(row['type']);
      await draw((i+1).toString()+'. '+_str(row['body']),
        size:13,bold:true,gap:10);
      final options=row['options'];
      if(type=='matching'&&options is Map) {
        final left=(options['left'] as List?)??[];
        final right=(options['right'] as List?)??[];
        await draw(practiceText('Column A — match with column B','العمود الأول — وصل بالعمود الثاني'),bold:true);
        for(var j=0;j<left.length;j++){
          await draw((j+1).toString()+') '+_str(left[j])+'   __________');
        }
        await draw(practiceText('Column B','العمود الثاني'),bold:true);
        for(var j=0;j<right.length;j++){
          await draw(String.fromCharCode(65+j)+') '+_str(right[j]));
        }
      }else if(type=='ordering'&&options is List){
        await draw(practiceText('Write the correct order','اكتب الترتيب الصحيح'),bold:true);
        for(final value in options){
          await draw('____   '+_str(value));
        }
      }else if(options is List){
        for(var j=0;j<options.length;j++){
          await draw('□  '+String.fromCharCode(65+j)+'.  '+_str(options[j]));
        }
      }
      await blank();
      if(i+1<questions.length)await blank();
    }
    if(questions.isEmpty)await draw(practiceText('No questions in this assignment.','لا توجد أسئلة في الواجب.'));
    await savePage();
    return pdf.save();
  }

  static Future<void> share(Map<String,dynamic> assignment,{required bool english}) async {
    final bytes=await generate(assignment,english:english);
    final id=assignment['id']??'worksheet';
    await Printing.sharePdf(bytes:bytes,filename:'SchoolPDF-Homework-$id.pdf');
  }
}
