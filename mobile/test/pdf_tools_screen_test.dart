import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/screens/pdf_tools_screen.dart';
void main(){TestWidgetsFlutterBinding.ensureInitialized();
 testWidgets('merge and ocr tools render',(tester)async{
  SharedPreferences.setMockInitialValues({}); final store=await AppStore.load(); store.settings.languageCode='en';
  await tester.pumpWidget(MaterialApp(home:PdfToolsScreen(store:store,mode:PdfToolMode.merge)));
  expect(find.byKey(const Key('merge-add-pdf')),findsOneWidget);
  await tester.pumpWidget(MaterialApp(home:PdfToolsScreen(store:store,mode:PdfToolMode.ocr)));
  expect(find.byKey(const Key('ocr-camera')),findsOneWidget);
 });}
