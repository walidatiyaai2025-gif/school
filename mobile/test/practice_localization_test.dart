import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/core/language_catalog.dart';
import 'package:school_pdf/core/practice_copy.dart';
void main(){
 test('all 14 locales cover every public practice UI and PDF label',(){
  final missing=<String>{};
  for(final path in ['lib/screens/public_practice_screen.dart','lib/services/homework_worksheet_pdf.dart']){
   final source=File(path).readAsStringSync();
   final calls=RegExp(r"\bpracticeText\('([^']*)','([^']*)'\)").allMatches(source);
   expect(calls,isNotEmpty);
   for(final m in calls){
    final en=m.group(1)!,ar=m.group(2)!;
    for(final locale in LanguageCatalog.codes){
     if(!PracticeCopy.covers(locale,en)||PracticeCopy.t(locale,en,ar).trim().isEmpty){
      missing.add('$locale: $en');
     }
    }
   }
  }
  expect(missing,isEmpty,reason:missing.join('\n'));
 });
}
