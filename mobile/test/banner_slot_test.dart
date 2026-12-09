import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';
import 'package:school_pdf/services/ads_service.dart';

void main() {
  testWidgets('empty persistent banner slot paints the full footer white',
      (tester) async {
    final semantics = tester.ensureSemantics();
    addTearDown(semantics.dispose);
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });

    await tester.pumpWidget(const MaterialApp(
      home: Scaffold(
        body: MediaQuery(
          data: MediaQueryData(
            size: Size(360, 640),
            padding: EdgeInsets.only(bottom: 24),
          ),
          child: Column(children: [
            Expanded(child: SizedBox.shrink()),
            SchoolBannerSlot(
              height: 50,
              loaded: false,
              child: SizedBox.shrink(),
            ),
          ]),
        ),
      ),
    ));

    final slot = find.byType(SchoolBannerSlot);
    expect(tester.getSize(slot), const Size(360, 74),
        reason: '50dp banner plus the device bottom inset remain reserved');

    final background = find.descendant(
      of: slot,
      matching: find.byType(ColoredBox),
    );
    expect(background, findsOneWidget);
    expect(tester.widget<ColoredBox>(background).color, Colors.white,
        reason: 'a no-fill/loading slot must never show the black root');
    expect(find.byType(AdWidget), findsNothing);
    expect(find.bySemanticsLabel('Advertisement'), findsNothing);
    expect(tester.takeException(), isNull);
  });

  testWidgets('loaded slot exposes attribution without changing its height',
      (tester) async {
    final semantics = tester.ensureSemantics();
    addTearDown(semantics.dispose);
    await tester.pumpWidget(const MaterialApp(
      home: Scaffold(
        body: Column(children: [
          Expanded(child: SizedBox.shrink()),
          SchoolBannerSlot(
            height: 60,
            loaded: true,
            child: Text('Native banner placeholder'),
          ),
        ]),
      ),
    ));

    expect(tester.getSize(find.byType(SchoolBannerSlot)).height, 60);
    expect(find.bySemanticsLabel(RegExp('Advertisement')), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
