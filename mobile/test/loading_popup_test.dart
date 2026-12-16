import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/widgets/loading_popup.dart';

void main(){
  testWidgets('shows measured percentage and dismisses without navigation', (tester) async {
    final active=ValueNotifier(true);
    final progress=ValueNotifier<double?>(0.25);
    addTearDown(active.dispose);
    addTearDown(progress.dispose);
    await tester.pumpWidget(MaterialApp(home:Scaffold(body:ValueListenableBuilder<bool>(
      valueListenable:active,builder:(context,busy,_)=>ValueListenableBuilder<double?>(
        valueListenable:progress,builder:(context,value,_)=>LoadingPopup(active:busy,progress:value,
          child:const Center(child:Text('Content'))))))));
    await tester.pump(const Duration(milliseconds:200));
    await tester.pump();
    expect(find.text('25%'),findsOneWidget);
    progress.value=0.75;
    await tester.pump();
    expect(find.text('75%'),findsOneWidget);
    active.value=false;
    await tester.pump();
    await tester.pump();
    expect(find.byKey(const Key('app-loading-popup')),findsNothing);
    expect(find.text('Content'),findsOneWidget);
  });
  testWidgets('unknown progress never invents a numeric percentage', (tester) async {
    await tester.pumpWidget(const MaterialApp(home:Scaffold(body:Center(child:LoadingPopupCard()))));
    expect(find.byKey(const Key('app-loading-percent')),findsNothing);
    expect(find.text('Loading…'),findsOneWidget);
  });
  testWidgets('fast work does not flash a modal', (tester) async {
    final active=ValueNotifier(true);
    addTearDown(active.dispose);
    await tester.pumpWidget(MaterialApp(home:ValueListenableBuilder<bool>(
      valueListenable:active,builder:(context,busy,_)=>LoadingPopup(active:busy,child:const SizedBox.expand()))));
    active.value=false;
    await tester.pump();
    await tester.pump(const Duration(milliseconds:200));
    expect(find.byKey(const Key('app-loading-popup')),findsNothing);
  });
}
