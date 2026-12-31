import 'dart:async';
import 'dart:math';

import 'package:flutter/material.dart';

import '../core/brand.dart';

enum _QaScenario {
  successRight,
  successLeft,
  watchFailed,
  closeMissing,
}

/// Developer-only QA harness for rewarded/interstitial flows.
///
/// This screen never opens an ad, clicks an ad, or talks to an external app.
/// It simulates the states so the owner can verify timeout, close-position,
/// retry, and post-close behavior without generating live ad activity.
class QaAdScenariosScreen extends StatefulWidget {
  const QaAdScenariosScreen({super.key, required this.english});

  final bool english;

  @override
  State<QaAdScenariosScreen> createState() => _QaAdScenariosScreenState();
}

class _QaAdScenariosScreenState extends State<QaAdScenariosScreen> {
  final _random = Random();
  final _logs = <String>[];

  _QaScenario _selected = _QaScenario.successRight;
  bool _randomize = true;
  bool _running = false;
  int _watchWait = 3;
  int _afterCloseWait = 2;
  int _batchCount = 4;
  int _remaining = 0;
  int _runIndex = 0;
  String _phase = 'Ready';
  String? _visibleX;

  String _t(String ar, String en) => widget.english ? en : ar;

  String _scenarioName(_QaScenario scenario) {
    switch (scenario) {
      case _QaScenario.successRight:
        return _t('نجاح — X يمين', 'Success — X right');
      case _QaScenario.successLeft:
        return _t('نجاح — X شمال', 'Success — X left');
      case _QaScenario.watchFailed:
        return _t('فشل Watch', 'Watch failed');
      case _QaScenario.closeMissing:
        return _t('X لا تظهر', 'Close button missing');
    }
  }

  void _record(String message) {
    if (!mounted) return;
    final stamp = TimeOfDay.now().format(context);
    setState(() => _logs.insert(0, '$stamp  $message'));
  }

  Future<bool> _waitSeconds(int seconds) async {
    for (var remaining = seconds; remaining > 0; remaining--) {
      if (!mounted || !_running) return false;
      setState(() => _remaining = remaining);
      await Future<void>.delayed(const Duration(seconds: 1));
    }
    return mounted && _running;
  }

  Future<void> _runScenario(_QaScenario scenario, int index) async {
    if (!mounted || !_running) return;

    setState(() {
      _runIndex = index;
      _remaining = 0;
      _visibleX = null;
      _phase = _t('ضغط Watch تجريبي', 'Tapping mock Watch');
    });
    _record('\${_scenarioName(scenario)}: Watch');

    await Future<void>.delayed(const Duration(milliseconds: 700));
    if (!mounted || !_running) return;

    if (scenario == _QaScenario.watchFailed) {
      setState(() => _phase = _t('Watch فشل — تم تسجيل الحالة',
          'Watch failed — case recorded'));
      _record(_t('لم يظهر الإعلان التجريبي', 'Mock ad did not load'));
      return;
    }

    setState(() => _phase = _t('انتظار الإعلان التجريبي',
        'Waiting for mock ad'));
    _record(_t('بدء مهلة الانتظار', 'Started wait timeout'));

    if (!await _waitSeconds(_watchWait)) return;
    if (!mounted || !_running) return;

    if (scenario == _QaScenario.closeMissing) {
      setState(() {
        _remaining = 0;
        _phase = _t('الإعلان ظهر لكن X غير موجودة',
            'Ad appeared but X is missing');
      });
      _record(_t('فشل الإغلاق — لا توجد X', 'Close failed — no X found'));
      return;
    }

    final isRight = scenario == _QaScenario.successRight;
    setState(() {
      _remaining = 0;
      _visibleX = isRight ? 'right' : 'left';
      _phase = _t('X ظهرت — إغلاق تجريبي',
          'X appeared — mock close');
    });
    _record(_t(
      isRight ? 'تم العثور على X يمين' : 'تم العثور على X شمال',
      isRight ? 'Found X on the right' : 'Found X on the left',
    ));

    await Future<void>.delayed(const Duration(milliseconds: 700));
    if (!mounted || !_running) return;

    setState(() => _phase = _t('انتظار ما بعد الإغلاق',
        'Waiting after close'));
    _record(_t('تم الضغط على X التجريبية',
        'Tapped mock X'));

    if (!await _waitSeconds(_afterCloseWait)) return;
    if (!mounted || !_running) return;

    setState(() {
      _remaining = 0;
      _visibleX = null;
      _phase = _t('اكتملت الحالة بنجاح', 'Scenario completed');
    });
    _record(_t('اكتملت الجولة', 'Run completed'));
  }

  _QaScenario _nextRandomScenario() {
    return _QaScenario.values[_random.nextInt(_QaScenario.values.length)];
  }

  Future<void> _run({required bool allCases}) async {
    if (_running) return;

    final scenarios = allCases
        ? <_QaScenario>[
            _QaScenario.successRight,
            _QaScenario.successLeft,
            _QaScenario.watchFailed,
            _QaScenario.closeMissing,
          ]
        : List<_QaScenario>.generate(
            _batchCount,
            (_) => _randomize ? _nextRandomScenario() : _selected);

    setState(() {
      _running = true;
      _logs.clear();
      _phase = _t('بدأ اختبار QA', 'QA run started');
      _runIndex = 0;
    });
    _record(_t('محاكاة فقط — لا توجد إعلانات حقيقية',
        'Simulation only — no live ads'));

    for (var i = 0; i < scenarios.length; i++) {
      if (!mounted || !_running) break;
      await _runScenario(scenarios[i], i + 1);
      if (i + 1 < scenarios.length && mounted && _running) {
        await Future<void>.delayed(const Duration(milliseconds: 500));
      }
    }

    if (!mounted) return;
    setState(() {
      _running = false;
      _remaining = 0;
      _visibleX = null;
      _phase = _t('انتهى الاختبار', 'QA run finished');
    });
  }

  void _stop() {
    if (!_running) return;
    setState(() {
      _running = false;
      _remaining = 0;
      _visibleX = null;
      _phase = _t('تم الإيقاف', 'Stopped');
    });
    _record(_t('أوقف المستخدم الاختبار', 'Stopped by user'));
  }

  @override
  Widget build(BuildContext context) {
    final ar = !widget.english;
    return Scaffold(
      appBar: AppBar(
        title: Text(_t('اختبار حالات الإعلانات', 'Ad Flow QA')),
        actions: [
          IconButton(
            tooltip: _t('مسح السجل', 'Clear log'),
            onPressed: _running
                ? null
                : () => setState(() => _logs.clear()),
            icon: const Icon(Icons.delete_sweep_outlined),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          Card(
            color: const Color(0xFFEAF4FF),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.shield_outlined, color: Brand.blue),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      _t(
                        'وضع QA تجريبي فقط. لا يفتح إعلانات ولا يضغط على تطبيق آخر ولا يرسل أي تفاعل حقيقي.',
                        'QA simulation only. It does not open ads, click another app, or send real ad interactions.',
                      ),
                      style: const TextStyle(
                        color: Brand.navy,
                        fontWeight: FontWeight.w700,
                        height: 1.35,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    _t('المحاكاة الحالية', 'Current simulation'),
                    style: const TextStyle(
                      color: Brand.navy,
                      fontSize: 18,
                      fontWeight: FontWeight.w900,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Container(
                    height: 150,
                    decoration: BoxDecoration(
                      color: const Color(0xFFF5F7FC),
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: const Color(0xFFD9E2F1)),
                    ),
                    child: Stack(
                      children: [
                        Center(
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.ondemand_video_rounded,
                                  color: Brand.blue, size: 34),
                              const SizedBox(height: 6),
                              Text(
                                _t('إعلان تجريبي', 'Mock interstitial'),
                                style: const TextStyle(
                                  color: Brand.navy,
                                  fontWeight: FontWeight.w900,
                                ),
                              ),
                              const SizedBox(height: 3),
                              Text(
                                _phase,
                                textAlign: TextAlign.center,
                                style: const TextStyle(color: Brand.muted),
                              ),
                              if (_remaining > 0)
                                Text(
                                  _t('متبقي $_remaining ثانية',
                                      '$_remaining seconds remaining'),
                                  style: const TextStyle(
                                    color: Brand.blue,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                            ],
                          ),
                        ),
                        if (_visibleX == 'left')
                          const Positioned(
                            top: 10,
                            left: 10,
                            child: Icon(Icons.close_rounded,
                                color: Colors.red, size: 30),
                          ),
                        if (_visibleX == 'right')
                          const Positioned(
                            top: 10,
                            right: 10,
                            child: Icon(Icons.close_rounded,
                                color: Colors.red, size: 30),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 10),
                  LinearProgressIndicator(
                    value: _running && _remaining > 0
                        ? 1 - (_remaining / _watchWait.clamp(1, 30))
                        : null,
                    minHeight: 6,
                    borderRadius: BorderRadius.circular(8),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                children: [
                  DropdownButtonFormField<_QaScenario>(
                    value: _selected,
                    decoration: InputDecoration(
                      labelText: _t('الحالة اليدوية', 'Manual scenario'),
                      border: const OutlineInputBorder(),
                    ),
                    items: [
                      for (final scenario in _QaScenario.values)
                        DropdownMenuItem(
                          value: scenario,
                          child: Text(_scenarioName(scenario)),
                        ),
                    ],
                    onChanged: _running
                        ? null
                        : (value) {
                            if (value != null) {
                              setState(() => _selected = value);
                            }
                          },
                  ),
                  const SizedBox(height: 8),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(_t('اختيار الحالات عشوائيًا',
                        'Randomize test cases')),
                    subtitle: Text(_t('العشوائية هنا للاختبار فقط',
                        'Randomness is only for QA coverage')),
                    value: _randomize,
                    onChanged: _running
                        ? null
                        : (value) => setState(() => _randomize = value),
                  ),
                  _SliderRow(
                    label: _t('مهلة Watch', 'Watch wait'),
                    value: _watchWait,
                    suffix: _t('ثانية', 'sec'),
                    onChanged: _running
                        ? null
                        : (value) => setState(() => _watchWait = value),
                  ),
                  _SliderRow(
                    label: _t('بعد الإغلاق', 'After close'),
                    value: _afterCloseWait,
                    suffix: _t('ثانية', 'sec'),
                    max: 15,
                    onChanged: _running
                        ? null
                        : (value) =>
                            setState(() => _afterCloseWait = value),
                  ),
                  _SliderRow(
                    label: _t('عدد الجولات العشوائية', 'Random batch size'),
                    value: _batchCount,
                    suffix: _t('جولات', 'runs'),
                    max: 10,
                    onChanged: _running
                        ? null
                        : (value) => setState(() => _batchCount = value),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: FilledButton.icon(
                  key: const Key('qa-run-all'),
                  onPressed: _running ? null : () => _run(allCases: true),
                  icon: const Icon(Icons.playlist_play_rounded),
                  label: Text(_t('اختبر الكل', 'Run all')),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton.icon(
                  key: const Key('qa-run-random'),
                  onPressed: _running ? null : () => _run(allCases: false),
                  icon: const Icon(Icons.shuffle_rounded),
                  label: Text(_t('ابدأ', 'Start')),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: TextButton.icon(
              key: const Key('qa-stop'),
              onPressed: _running ? _stop : null,
              icon: const Icon(Icons.stop_circle_outlined),
              label: Text(_t('إيقاف الاختبار', 'Stop test')),
            ),
          ),
          const SizedBox(height: 12),
          Text(
            _t('سجل الاختبار', 'Test log'),
            style: const TextStyle(
              color: Brand.navy,
              fontSize: 18,
              fontWeight: FontWeight.w900,
            ),
          ),
          const SizedBox(height: 6),
          if (_logs.isEmpty)
            Text(
              _t('لم يبدأ اختبار بعد', 'No test has run yet'),
              style: const TextStyle(color: Brand.muted),
              textAlign: ar ? TextAlign.right : TextAlign.left,
            )
          else
            Container(
              constraints: const BoxConstraints(minHeight: 120),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFF7F9FD),
                borderRadius: BorderRadius.circular(14),
              ),
              child: SelectableText(
                _logs.join('\n'),
                style: const TextStyle(
                  color: Brand.navy,
                  fontSize: 12,
                  height: 1.45,
                ),
                textAlign: ar ? TextAlign.right : TextAlign.left,
              ),
            ),
        ],
      ),
    );
  }
}

class _SliderRow extends StatelessWidget {
  const _SliderRow({
    required this.label,
    required this.value,
    required this.suffix,
    required this.onChanged,
    this.max = 30,
  });

  final String label;
  final int value;
  final String suffix;
  final ValueChanged<int>? onChanged;
  final int max;

  @override
  Widget build(BuildContext context) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(label,
                  style: const TextStyle(
                    color: Brand.navy,
                    fontWeight: FontWeight.w700,
                  )),
              Text('$value $suffix',
                  style: const TextStyle(
                    color: Brand.blue,
                    fontWeight: FontWeight.w900,
                  )),
            ],
          ),
          Slider(
            value: value.toDouble(),
            min: 1,
            max: max.toDouble(),
            divisions: max - 1,
            label: '$value',
            onChanged: onChanged == null
                ? null
                : (next) => onChanged!(next.round()),
          ),
        ],
      );
}
