import '../widgets/game_viewport.dart';
import '../core/language_catalog.dart';
import 'dart:async';
import 'package:flutter/material.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../games/math_match.dart';
import '../games/game_stages.dart';
import '../games/stage_clock.dart';
import '../widgets/game_countdown.dart';
import '../widgets/game_result_dialog.dart';
import '../services/game_audio.dart';
import '../widgets/game_stage_strip.dart';
import '../widgets/game_3d_tile.dart';
import '../widgets/game_3d_art.dart';
import '../services/game_rewarded_assist.dart';

class MathMatchScreen extends StatefulWidget {
  const MathMatchScreen({super.key, required this.store,
    this.onRewardedVisibilityChanged,this.rewardRequest=GameRewardedAssist.request});
  final AppStore store;
  final ValueChanged<bool>? onRewardedVisibilityChanged;
  final GameRewardRequest rewardRequest;
  @override State<MathMatchScreen> createState() => _MathMatchScreenState();
}

class _MathMatchScreenState extends State<MathMatchScreen>
    with WidgetsBindingObserver {
  final StageClock _clock = StageClock();
  bool _resultOpen = false;
  bool _timedOut = false;
  bool _assisting = false;
  bool _assistedStage = false;
  void _startClock() {
    _clock.start(GameStages.secondsFor('math', _stage),
      () => _finishStage(timedOut: true));
  }

  @override void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && !_resultOpen && !_assisting) {
      _clock.resume();
    } else {
      _clock.pause();
    }
  }
  @override void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _clock.dispose();
    super.dispose();
  }

  Future<void> _finishStage({bool timedOut = false}) async {
    if (_resultOpen || !mounted) return;
    _resultOpen = true;
    _timedOut = timedOut;
    _clock.stop();
    final passed = !timedOut && _passed;
    final stars = passed
        ? (_assistedStage ? 1 : game.score * 10 >= game.totalRounds * 9 ? 3 :
            game.score * 10 >= game.totalRounds * 7 ? 2 : 1)
        : 0;
    final award = passed
        ? await widget.store.earnGameStars('math', _stage, stars)
        : null;
    if (!mounted) return;
    final action = await GameResultDialog.show(context,
      game: 'Math Match',
      outcome: timedOut ? GameOutcome.timeout :
        passed ? GameOutcome.win : GameOutcome.loss,
      english: widget.store.settings.english,
      result: game.score.toString() + ' / ' + game.totalRounds.toString(),
      stage: _stage, remaining: _clock.seconds.value,
      stars: stars,
      hasNext: passed && _stage < GameStages.count,
      pointsEarned: award?.earnedPoints ?? 0,
      badgeEarned: award?.newBadges.isNotEmpty == true
          ? award!.newBadges.first : null,
      trophyUnlocked: award?.trophyUnlocked);
    if (!mounted) return;
    if (action == GameResultAction.list) {
      Navigator.of(context).pop();
      return;
    }
    setState(() {
      if (action == GameResultAction.next &&
          passed && _stage < GameStages.count) _stage++;
      game = _createGame(_stage);
      _assistedStage = false;
      _timedOut = false;
      _resultOpen = false;
    });
    _startClock();
  }

  late MathMatchGame game;
  int _stage = 1;
  MathMatchGame _createGame(int stage) => MathMatchGame(
    level: widget.store.settings.level,
    schoolClass: widget.store.settings.schoolClass,
    stage: stage,
    totalRounds: GameStages.mathRounds(stage),
    seed: 2026 + stage,
  );
  @override void initState() {
    super.initState();
    _stage = widget.store.unlockedGameStage('math');
    game = _createGame(_stage);
    WidgetsBinding.instance.addObserver(this);
    _startClock();
  }
  void _selectStage(int stage) {
    if (_resultOpen || _assisting || stage > widget.store.unlockedGameStage('math')) return;
    setState(() {
      _stage = stage;
      game = _createGame(stage);
      _assistedStage = false;
    });
    _startClock();
  }
  bool get _passed => GameStages.mathPassed(
    correct: game.score, total: game.totalRounds);
  void _choose(int value) {
    if (_resultOpen || _assisting || _timedOut || !game.choose(value)) return;
    GameAudio.play(game.correct ? GameSound.correct : GameSound.incorrect);
    setState(() {});
    if (game.finished) unawaited(_finishStage());
  }
  void _advance() {
    if (_resultOpen || _assisting || game.finished || _timedOut || !game.answered) return;
    setState(game.next);
  }

  Future<void> _rewardHelp() async {
    if (_assisting || _resultOpen || _timedOut || game.answered) return;
    final originalStage = _stage;
    setState(() => _assisting = true);
    _clock.pause();
    try {
      final granted = await widget.rewardRequest(
        context: context,
        ageGroup: widget.store.settings.ageGroup,
        english: widget.store.settings.english,
        game: 'math',
        rewardDescription: S(widget.store.settings.english).t(
            'حل السؤال الحالي', 'solve this question'),
        canApply: () => mounted && (ModalRoute.of(context)?.isCurrent ?? false) && _stage == originalStage &&
            !_resultOpen && !_timedOut && !game.answered,
        onFullscreenVisibilityChanged: widget.onRewardedVisibilityChanged,
      );
      if (!mounted || !granted || _stage != originalStage ||
          _timedOut || _resultOpen || game.answered) return;
      game.choose(game.question.answer);
      _assistedStage = true;
      setState(() {});
      if (game.finished) {
        setState(()=>_assisting=false);
        await _finishStage();
      }
    } finally {
      if (mounted) {
        setState(() => _assisting = false);
        if (!_resultOpen && !_timedOut && WidgetsBinding.instance.lifecycleState == AppLifecycleState.resumed) _clock.resume();
      }
    }
  }

  @override Widget build(BuildContext context) {
    final s = S(widget.store.settings.english);
    return Directionality(
      textDirection: LanguageCatalog.isRtl(S.activeLanguageCode)
          ? TextDirection.rtl : TextDirection.ltr,
      child: Scaffold(
        appBar: AppBar(title: Text(s.t('تحدي الرياضيات', 'Math Match'))),
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
            child: LayoutBuilder(
              builder: (context, available) => Center(
                child: FittedBox(
                  key: const Key('math-fit-canvas'),
                  fit: BoxFit.contain,
                  child: SizedBox.fromSize(size: gameViewport(available, 360, 550),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(children: [
                          const Game3DArt(kind: GameArtKind.math, size: 65),
                          const SizedBox(width: 9),
                          Expanded(child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(s.t('تحدي الرياضيات', 'Math Challenge'),
                                maxLines: 1, overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 21, color: Brand.navy,
                                  fontWeight: FontWeight.w900)),
                              Text(s.t('اختار الإجابة الصحيحة.',
                                  'Choose the right answer.'),
                                maxLines: 1, overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  fontSize: 12, color: Brand.muted)),
                            ],
                          )),
                        ]),
                        const SizedBox(height: 8),
                        GameStageStrip(
                          current: _stage,
                          unlocked: widget.store.unlockedGameStage('math'),
                          english: widget.store.settings.english,
                          onSelect: _selectStage,
                        ),
                        const SizedBox(height: 9),
                        Row(children: [
                          GameCountdown(clock: _clock),
                          const SizedBox(width: 7),
                          Expanded(child: FittedBox(
                            fit: BoxFit.scaleDown,
                            alignment: AlignmentDirectional.centerEnd,
                            child: Row(mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(s.t('السؤال ', 'Question ') +
                                    game.round.toString() + ' / ' +
                                    game.totalRounds.toString(),
                                  style: const TextStyle(
                                    color: Brand.navy,
                                    fontWeight: FontWeight.w800)),
                                const SizedBox(width: 12),
                                Text(s.t('النقاط: ', 'Score: ') +
                                    game.score.toString(),
                                  style: const TextStyle(
                                    color: Brand.blue,
                                    fontWeight: FontWeight.w800)),
                              ],
                            ),
                          )),
                        ]),
                        const SizedBox(height: 8),
                        LinearProgressIndicator(
                          value: game.round / game.totalRounds,
                          minHeight: 7,
                          borderRadius: BorderRadius.circular(7),
                          backgroundColor: const Color(0xFFE1E9F4)),
                        const SizedBox(height: 12),
                        Container(
                          height: 95,
                          alignment: Alignment.center,
                          padding: const EdgeInsets.symmetric(horizontal: 10),
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(colors: [
                              Color(0xFFF5EEFF), Color(0xFFDCEBFF)]),
                            borderRadius: BorderRadius.circular(22),
                            boxShadow: const [BoxShadow(
                              color: Color(0x2B5982C5),
                              blurRadius: 8, offset: Offset(0, 4))]),
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            child: Text(game.question.expression,
                              key: const Key('math-question'),
                              textDirection: TextDirection.ltr,
                              style: const TextStyle(
                                color: Brand.navy,
                                fontSize: 34, fontWeight: FontWeight.w900))),
                        ),
                        const SizedBox(height: 9),
                        SizedBox(
                          height: 60,
                          child: AnimatedSwitcher(
                            duration: const Duration(milliseconds: 200),
                            child: game.answered
                              ? Container(
                                  key: const Key('math-feedback'),
                                  width: double.infinity,
                                  alignment: Alignment.center,
                                  padding: const EdgeInsets.all(9),
                                  decoration: BoxDecoration(
                                    color: game.correct
                                        ? const Color(0xFFDDF9E8)
                                        : const Color(0xFFFFF1DC),
                                    borderRadius: BorderRadius.circular(15)),
                                  child: Text(game.finished
                                    ? (_passed
                                        ? s.t('تم اجتياز المرحلة! ⭐ النتيجة: ',
                                            'Stage cleared! ⭐ Score: ')
                                        : s.t('حاول مرة أخرى. النتيجة: ',
                                            'Try again. Score: ')) +
                                          game.score.toString() + '/' +
                                          game.totalRounds.toString()
                                    : game.correct
                                        ? s.t('ممتاز! إجابة صحيحة.',
                                            'Great! Correct answer.')
                                        : s.t('الإجابة الصحيحة: ',
                                            'Correct answer: ') +
                                          game.question.answer.toString(),
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(
                                      color: Brand.navy,
                                      fontWeight: FontWeight.w800)),
                                )
                              : const SizedBox.shrink(),
                          ),
                        ),
                        const SizedBox(height: 10),
                        Expanded(
                          child: LayoutBuilder(
                            builder: (context, space) {
                              final tileWidth = (space.maxWidth - 10) / 2;
                              final tileHeight = (space.maxHeight - 10) / 2;
                              return GridView.builder(
                                key: const Key('math-answers-grid'),
                                padding: EdgeInsets.zero,
                                physics: const NeverScrollableScrollPhysics(),
                                itemCount: game.question.choices.length,
                                gridDelegate:
                                  SliverGridDelegateWithFixedCrossAxisCount(
                                    crossAxisCount: 2,
                                    childAspectRatio: tileWidth / tileHeight,
                                    mainAxisSpacing: 10,
                                    crossAxisSpacing: 10),
                                itemBuilder: (_, index) {
                                  final value = game.question.choices[index];
                                  final correct = game.answered &&
                                      value == game.question.answer;
                                  final wrong = game.selected == value &&
                                      !game.correct;
                                  return Game3DTile(
                                    key: Key('math-choice-' + index.toString()),
                                    radius: 19,
                                    color: correct
                                        ? const Color(0xFF92F2C7)
                                        : wrong ? const Color(0xFFFFA1BC)
                                        : const Color(0xFFC9DFFF),
                                    onTap: game.answered ||
                                            _resultOpen || _timedOut
                                        ? null : () => _choose(value),
                                    child: Text(value.toString(),
                                      style: const TextStyle(
                                        fontSize: 28,
                                        fontWeight: FontWeight.w900,
                                        color: Brand.navy)),
                                  );
                                },
                              );
                            },
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
        bottomNavigationBar: Column(mainAxisSize: MainAxisSize.min, children: [
          TextButton.icon(
            key: const Key('math-reward-help'),
            onPressed: _assisting || _resultOpen || _timedOut || game.answered
                ? null : _rewardHelp,
            icon: const Icon(Icons.ondemand_video_rounded, size: 18),
            label: Text(GameRewardedAssist.isFreeHelp(widget.store.settings.ageGroup)
                ? s.t('مساعدة مجانية للسؤال', 'Free question help')
                : s.t('إعلان اختياري لحل السؤال', 'Watch ad to solve question')),
          ),
          SafeArea(child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 7, 20, 9),
            child: FilledButton.icon(
              key: const Key('math-next'),
              onPressed: !game.answered || game.finished || _resultOpen
                  ? null : _advance,
              icon: Icon(game.finished ? Icons.refresh : Icons.arrow_forward),
              label: Text(game.finished
                  ? (_passed && _stage < GameStages.count
                      ? s.t('المرحلة التالية', 'Next stage')
                      : s.t('العب من جديد', 'Play again'))
                  : s.t('السؤال التالي', 'Next question')),
            ),
          )),
        ]),
      ),
    );
  }
}
