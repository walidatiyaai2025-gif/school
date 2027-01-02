import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/widgets/game_viewport.dart';

void main() {
  for (final size in const [Size(320, 510), Size(430, 820), Size(1024, 1200), Size(1180, 740)]) {
    test('game canvas fills $size without distortion', () {
      final canvas = gameViewport(BoxConstraints.tight(size), 390, 650);
      expect(canvas.aspectRatio, closeTo(size.aspectRatio, 0.00001));
      expect(canvas.width, greaterThanOrEqualTo(390));
      expect(canvas.height, greaterThanOrEqualTo(650));
    });
  }
}
