import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:school_pdf/screens/qa_ad_scenarios_screen.dart';

void main() {
  testWidgets('QA screen exposes safe ad-flow controls', (tester) async {
    await tester.pumpWidget(const MaterialApp(
      home: QaAdScenariosScreen(english: true),
    ));

    expect(find.text('Ad Flow QA'), findsOneWidget);
    expect(find.textContaining('QA simulation only'), findsOneWidget);

    await tester.scrollUntilVisible(
      find.byKey(const Key('qa-run-all')),
      300,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.byKey(const Key('qa-run-all')), findsOneWidget);
    expect(find.byKey(const Key('qa-run-random')), findsOneWidget);
    expect(find.byKey(const Key('qa-stop')), findsOneWidget);
  });
}
