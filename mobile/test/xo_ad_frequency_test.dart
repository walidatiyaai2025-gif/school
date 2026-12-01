import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/games/xo_ad_frequency.dart';
import 'package:school_pdf/data/app_store.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('only the sixth completed match qualifies for an ad break', () {
    var count = 0;
    for (var i = 0; i < 5; i++) {
      count = XoAdFrequency.recordCompleted(count);
      expect(XoAdFrequency.isBreakDue(count), false);
    }
    count = XoAdFrequency.recordCompleted(count);
    expect(XoAdFrequency.isBreakDue(count), true);
    expect(XoAdFrequency.recordCompleted(count), 6);
  });

  test('no ad fill or internet cannot gate an earned XO stage', () async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    for (var i = 0; i < 6; i++) {
      await store.noteXoGameCompleted();
    }
    expect(store.xoAdBreakDue, isTrue);
    expect(store.unlockedGameStage('xo'), 1);
    // Awarding progress is a local store operation, not an AdMob callback.
    final award = await store.earnGameStars('xo', 1, 3);
    expect(award.stageUnlocked, isTrue);
    expect(store.unlockedGameStage('xo'), 2);
    final restored = await AppStore.load();
    expect(restored.xoAdBreakDue, isTrue);
    expect(restored.unlockedGameStage('xo'), 2);
  });

  test('completed matches persist and ad reset is explicit', () async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    for (var i = 0; i < 6; i++) {
      await store.noteXoGameCompleted();
    }
    final reopened = await AppStore.load();
    expect(reopened.xoAdBreakDue, true);
    expect(reopened.xoAdRounds, 6);
    await reopened.noteXoInterstitialShown();
    final resetStore = await AppStore.load();
    expect(resetStore.xoAdRounds, 0);
    expect(resetStore.xoAdBreakDue, false);
  });
}
