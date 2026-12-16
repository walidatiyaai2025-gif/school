import 'package:flutter_test/flutter_test.dart';
import 'package:school_pdf/services/telemetry_service.dart';
import 'package:school_pdf/data/models.dart';

void main() {
  test('service push consent is independent from adult analytics', () {
    expect(TelemetryService.allowsAnalytics('teen', true), isFalse);
    expect(TelemetryService.allowsAnalytics('child', true), isFalse);
    expect(TelemetryService.allowsAnalytics('unknown', true), isFalse);
    expect(TelemetryService.allowsAnalytics('adult', true), isTrue);
    expect(TelemetryService.allowsAnalytics('adult', false), isFalse);
    expect(TelemetryService.allowsPush(osPermission: true, connected: true, serviceUpdates: true), isTrue);
    expect(TelemetryService.allowsPush(osPermission: false, connected: true, serviceUpdates: true), isFalse);
    expect(TelemetryService.allowsPush(osPermission: true, connected: false, serviceUpdates: true), isFalse);
    expect(TelemetryService.allowsPush(osPermission: true, connected: true, serviceUpdates: false), isFalse);
  });
  test('legacy notification preference does not imply explicit service consent', () {
    final settings = StudentSettings.fromJson({'notifyUpdates': true});
    expect(settings.serviceUpdatesConsent, isFalse);
    settings.serviceUpdatesConsent = true;
    expect(StudentSettings.fromJson(settings.toJson()).serviceUpdatesConsent, isTrue);
  });
}
