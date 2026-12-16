import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:school_pdf/core/brand.dart';
import 'package:school_pdf/data/app_store.dart';
import 'package:school_pdf/games/tic_tac_toe.dart';
import 'package:school_pdf/screens/tic_tac_toe_screen.dart';
import 'package:school_pdf/screens/math_match_screen.dart';
import 'package:school_pdf/screens/word_hunt_screen.dart';
import 'package:school_pdf/screens/sudoku_screen.dart';
import 'package:school_pdf/services/game_rewarded_assist.dart';
import 'package:school_pdf/widgets/game_result_dialog.dart';

void main(){
  TestWidgetsFlutterBinding.ensureInitialized();
  test('only an earned reward followed by dismissal grants help once',(){
    final cancelled=RewardedCompletion();
    expect(cancelled.finish(dismissed:true),false);
    cancelled.earn();
    expect(cancelled.finish(dismissed:true),isNull);
    final completed=RewardedCompletion();
    completed.earn();completed.earn();
    expect(completed.finish(dismissed:true),true);
    expect(completed.finish(dismissed:true),isNull);
    final failed=RewardedCompletion();
    failed.earn();
    expect(failed.finish(dismissed:false),false);
  });
  const keys={'xo':'xo-reward-skip','math':'math-reward-help','words':'word-reward-help','sudoku':'sudoku-reward-help'};
  for(final game in keys.keys){
    testWidgets('$game cancellation grants no progress; earned reward applies once',(tester)async{
      SharedPreferences.setMockInitialValues({});
      final store=await AppStore.load();
      store.settings..english=true..level='primary'..schoolClass='Year 6'..ageGroup='adult';
      final pending=<Completer<bool>>[];
      Future<bool> request({required BuildContext context,required String ageGroup,
        required bool english,required String rewardDescription,required String game,
        required bool Function() canApply,ValueChanged<bool>? onFullscreenVisibilityChanged}){
        expect(canApply(),true);
        final completion=Completer<bool>();
        pending.add(completion);
        return completion.future;
      }
      final page=switch(game){
        'xo'=>TicTacToeScreen(mode:GameMode.friend,english:true,store:store,rewardRequest:request),
        'math'=>MathMatchScreen(store:store,rewardRequest:request),
        'words'=>WordHuntScreen(store:store,rewardRequest:request),
        _=>SudokuScreen(store:store,rewardRequest:request),
      };
      await tester.pumpWidget(MaterialApp(theme:Brand.theme,home:page));
      await tester.pump(const Duration(milliseconds:500));
      final button=find.byKey(Key(keys[game]!));
      expect(button,findsOneWidget);
      await tester.tap(button);
      await tester.pump();
      expect(pending.length,1);
      expect(tester.widget<TextButton>(button).onPressed,isNull);
      pending.first.complete(false);
      await tester.pumpAndSettle();
      expect(store.unlockedGameStage(game),1);
      expect(store.totalGamePoints,0);
      expect(find.byType(GameResultDialog),findsNothing);
      expect(tester.widget<TextButton>(button).onPressed,isNotNull);
      await tester.tap(button);
      await tester.pump();
      expect(pending.length,2);
      pending.last.complete(true);
      await tester.pumpAndSettle();
      if(game=='xo'){
        expect(store.unlockedGameStage(game),2);
        expect(store.totalGamePoints,0);
      }else if(game=='math'){
        expect(find.byKey(const Key('math-feedback')),findsOneWidget);
        expect(store.unlockedGameStage(game),1);
        await tester.tap(find.byKey(const Key('math-next')));
        await tester.pumpAndSettle();
        expect(tester.widget<TextButton>(button).onPressed,isNotNull);
      }else{
        final result=find.byType(GameResultDialog);
        expect(result,findsOneWidget);
        expect(tester.widget<GameResultDialog>(result).stars,1);
        expect(store.unlockedGameStage(game),2);
        await tester.ensureVisible(find.byKey(const Key('game-result-primary')));
        await tester.tap(find.byKey(const Key('game-result-primary')));
        await tester.pumpAndSettle();
        expect(find.byType(GameResultDialog),findsNothing);
        expect(tester.widget<TextButton>(button).onPressed,isNotNull);
      }
      expect(tester.takeException(),isNull);
      await tester.pumpWidget(const SizedBox.shrink());
    });
  }
}
