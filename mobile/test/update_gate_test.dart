import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/update_gate.dart';
import 'package:school_pdf/services/telemetry_service.dart';

void main() {
  test('only published minimum build blocks old app versions', () {
    const config = {'updates': {'min_android_build': 12}};
    expect(UpdateGate.requiresUpdate(config, 10), isTrue);
    expect(UpdateGate.requiresUpdate(config, 11), isTrue);
    expect(UpdateGate.requiresUpdate(config, 12), isFalse);
    expect(UpdateGate.requiresUpdate(config, 13), isFalse);
    expect(UpdateGate.requiresUpdate({'updates': {'min_android_build': 0}}, 10), isFalse);
    expect(UpdateGate.requiresUpdate({}, 10), isFalse);
    expect(UpdateGate.requiresUpdate({'updates': {'min_android_build': '12'}}, 10), isFalse);
  });

  test('push permission never implies adult analytics consent', () {
    expect(TelemetryService.allowsAnalytics('teen', true), isFalse);
    expect(TelemetryService.allowsAnalytics('adult', true), isTrue);
    expect(TelemetryService.allowsAnalytics('adult', false), isFalse);
    expect(TelemetryService.allowsPush(osPermission: true, connected: true,
      serviceUpdates: true), isTrue);
    expect(TelemetryService.allowsPush(osPermission: false, connected: true,
      serviceUpdates: true), isFalse);
    expect(TelemetryService.allowsPush(osPermission: true, connected: true,
      serviceUpdates: false), isFalse);
  });
}
