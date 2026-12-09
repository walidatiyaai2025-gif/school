import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/services/device_pdf_browser.dart';
import 'package:school_pdf/services/game_rewarded_assist.dart';
import 'package:school_pdf/services/remote_ads_config.dart';
import 'package:school_pdf/games/sudoku_game.dart';
import 'package:school_pdf/games/word_hunt.dart';

void main() {
  final valid = {
    'ads': {
      'enabled': true,
      'families_safe': true,
      'max_content_rating': 'G',
      'third_party_mediation': false,
      'providers': [{
        'provider': 'admob',
        'platform': 'android',
        'banner_unit_id': 'ca-app-pub-3218037275900725/8379591348',
        'interstitial_unit_id': 'ca-app-pub-3218037275900725/1234567890',
        'rewarded_unit_id': 'ca-app-pub-3218037275900725/9876543210',
        'rewarded_enabled': true,
      }],
    },
  };

  test('rewarded requires a dedicated authorized AdMob unit', () {
    expect(RemoteAdsConfig.approvedRewardedId(valid, 'android'),
        'ca-app-pub-3218037275900725/9876543210');
    expect(RemoteAdsConfig.approvedRewardedId(valid, 'ios'), isNull);
    final ads = valid['ads'] as Map<String, dynamic>;
    final provider = (ads['providers'] as List).first as Map<String, dynamic>;
    provider['rewarded_unit_id'] = provider['banner_unit_id'];
    expect(RemoteAdsConfig.approvedRewardedId(valid, 'android'), isNull);
    provider['rewarded_unit_id'] = 'ca-app-pub-3218037275900725/1234567890';
    expect(RemoteAdsConfig.approvedRewardedId(valid, 'android'), isNull);
    provider['rewarded_unit_id'] = 'ca-app-pub-3218037275900725/9876543210';
    provider['rewarded_enabled'] = false;
    expect(RemoteAdsConfig.approvedRewardedId(valid, 'android'), isNull);
  });

  test('child, teen and unknown treatments never use rewarded video', () {
    for (final age in ['child', 'teen', 'unknown', '']) {
      expect(GameRewardedAssist.isFreeHelp(age), isTrue);
    }
    expect(GameRewardedAssist.isFreeHelp('adult'), isFalse);
  });

  test('XO rewarded skip persists without retroactively granting stars', () async {
    SharedPreferences.setMockInitialValues({});
    final store = await AppStore.load();
    store.settings.level = 'primary';
    await store.completeGameStage('xo', 1);
    expect(store.unlockedGameStage('xo'), 2);
    expect(store.bestGameStars, isEmpty);
    final restored = await AppStore.load();
    restored.settings.level = 'primary';
    expect(restored.unlockedGameStage('xo'), 2);
    expect(restored.bestGameStars, isEmpty);
    expect(restored.totalGamePoints, 0);
  });

  test('recent PDF folders are ordered by last modified date', () {
    final old = DevicePdfNode.fromPlatform({
      'rootUri': 'content://old', 'id': 'a', 'name': 'old',
      'directory': true, 'modified': 1000,
    });
    final recent = DevicePdfNode.fromPlatform({
      'rootUri': 'content://new', 'id': 'b', 'name': 'new',
      'directory': true, 'modified': 3000,
    });
    expect(DevicePdfNode.newestFirst([old, recent]).first.name, 'new');
  });

  test('Sudoku assisted completion is valid and capped at one star', () {
    final game = SudokuGame(level: 'primary', stage: 1, seed: 44);
    expect(game.completed, false);
    game.completeWithAssistance();
    expect(game.completed, true);
    expect(game.starsForClear(99), 1);
  });

  test('Word Hunt assisted completion includes all real target cells', () {
    final game = WordHuntGame(level: 'primary', stage: 1);
    expect(game.finished, false);
    game.completeWithAssistance();
    expect(game.finished, true);
    for (final word in game.targets) {
      expect(game.found.contains(word), true);
      for (final cell in game.wordPath(word)) {
        expect(game.foundCells.contains(cell), true);
      }
    }
  });
}
