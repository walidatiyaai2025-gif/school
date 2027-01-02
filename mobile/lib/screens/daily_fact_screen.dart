import '../services/fact_widget_bridge.dart';
import 'dart:async';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../data/daily_facts.dart';
import '../data/models.dart';
import '../services/daily_fact_service.dart';
import '../services/fact_reward.dart';
import '../services/meta_attribution_service.dart';

class DailyFactScreen extends StatelessWidget {
  const DailyFactScreen({
    super.key,
    required this.service,
    required this.settings,
    this.date,
    this.onFullscreenVisibilityChanged,
    this.loadReward = ApprovedFactReward.load,
  });
  final DailyFactService service;
  final StudentSettings settings;
  final String? date;
  final ValueChanged<bool>? onFullscreenVisibilityChanged;
  final Future<FactReward?> Function(String, bool Function()) loadReward;

  @override
  Widget build(BuildContext context) {
    final s = S(settings.english);
    return Scaffold(
      appBar: AppBar(title: FittedBox(fit: BoxFit.scaleDown,
          child: Text(s.t('معلومة اليوم', 'Fact of the day'))),
        actions: [
          if (FactWidgetBridge.supported)
            IconButton(
              tooltip: s.t('إضافة ويدجت للشاشة الرئيسية', 'Add home screen widget'),
              icon: const Icon(Icons.add_to_home_screen),
              onPressed: () async {
                final requested = await FactWidgetBridge.requestPin();
                if (!context.mounted || requested) return;
                ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:
                  Text(s.t('اضغط مطولاً على الشاشة الرئيسية واختر أدوات ثم School PDF',
                    'Long press Home, then choose Widgets → School PDF'))));
              },
            ),
        ]),
      body: SafeArea(
        child: ListenableBuilder(
          listenable: service,
          builder: (context, _) {
            final fact = service.resolve(date);
            if (fact == null) {
              if (service.loading) {
                return const Center(child: CircularProgressIndicator());
              }
              return Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.auto_stories_outlined,
                        size: 46,
                        color: Brand.blue,
                      ),
                      const SizedBox(height: 14),
                      Text(
                        service.offline
                            ? s.t(
                                'اتصل بالإنترنت لتحديث المعلومة.',
                                'Connect to update this fact.',
                              )
                            : s.t(
                                'لا توجد معلومة متاحة لهذا اليوم.',
                                'No fact is available for this day.',
                              ),
                        textAlign: TextAlign.center,
                      ),
                      TextButton(
                        onPressed: () => service.refresh(
                          settings,
                          S.activeLanguageCode,
                          force: true,
                        ),
                        child: Text(s.retry),
                      ),
                    ],
                  ),
                ),
              );
            }
            return _Browser(page: this, initial: fact);
          },
        ),
      ),
    );
  }
}

class _Browser extends StatefulWidget {
  const _Browser({required this.page, required this.initial});
  final DailyFactScreen page;
  final DailyFact initial;
  @override
  State<_Browser> createState() => _BrowserState();
}

class _BrowserState extends State<_Browser> {
  String category = '';
  late int selected = widget.initial.id;

  @override
  Widget build(BuildContext context) {
    final page = widget.page;
    final service = page.service;
    final s = S(page.settings.english);
    final rows = [if (service.today != null) service.today!, ...service.archive];
    final categories = {'', for (final f in rows) f.category};
    final filter = categories.contains(category) ? category : '';
    final items = rows.where((f) => filter.isEmpty || f.category == filter).toList();
    final index = items.indexWhere((f) => f.id == selected);
    final current = index < 0 ? 0 : index;
    final fact = items[current];
    void move(int delta) {
      final next = current + delta;
      if (next >= 0 && next < items.length) setState(() => selected = items[next].id);
    }
    final rtl = Directionality.of(context) == TextDirection.rtl;
    return GestureDetector(
      onHorizontalDragEnd: (event) {
        final speed = event.primaryVelocity ?? 0;
        if (speed.abs() > 90) move((speed < 0) != rtl ? 1 : -1);
      },
      child: ListView(
        key: ValueKey((filter, fact.id)),
        padding: const EdgeInsets.all(16),
        children: [
          Row(children: [
            Expanded(child: DropdownButton<String>(
              isExpanded: true,
              value: filter,
              items: [for (final code in categories)
                DropdownMenuItem(value: code, child: Text(code.isEmpty
                  ? s.t('كل التصنيفات', 'All categories') : _category(s, code),
                  maxLines: 1, overflow: TextOverflow.ellipsis))],
              onChanged: (value) => setState(() {
                category = value ?? '';
                selected = rows.firstWhere((f) => category.isEmpty || f.category == category).id;
              }),
            )),
            IconButton(onPressed: current > 0 ? () => move(-1) : null,
              icon: const Icon(Icons.chevron_left)),
            Text('${current + 1} / ${items.length}', textDirection: TextDirection.ltr),
            IconButton(onPressed: current + 1 < items.length ? () => move(1) : null,
              icon: const Icon(Icons.chevron_right)),
          ]),
          const SizedBox(height: 12),
          _Reading(key: ValueKey(fact.id), page: page, fact: fact,
            past: fact.id != service.today?.id),
          if (items.length > 1) ...[
            const SizedBox(height: 16),
            Text(s.t('معلومات أخرى', 'More facts'), style: Theme.of(context).textTheme.titleMedium),
            for (final other in items)
              if (other.id != fact.id)
                ListTile(title: Text(other.question), subtitle: Text(other.date),
                  onTap: () => setState(() => selected = other.id)),
          ],
        ],
      ),
    );
  }
}

String _category(S s, String code) => switch (code) {
    'science' => s.t('علوم', 'Science'),
    'history' => s.t('تاريخ', 'History'),
    'language' => s.t('لغة', 'Language'),
    'geography' => s.t('جغرافيا', 'Geography'),
    'math' => s.t('رياضيات', 'Mathematics'),
    'nature' => s.t('طبيعة', 'Nature'),
    _ => code,
  };

class _Reading extends StatefulWidget {
  const _Reading({
    super.key,
    required this.page,
    required this.fact,
    required this.past,
  });
  final DailyFactScreen page;
  final DailyFact fact;
  final bool past;
  @override
  State<_Reading> createState() => _ReadingState();
}

class _ReadingState extends State<_Reading> {
  FactReward? _ad;
  bool _free = false, _declined = false, _busy = false;
  DailyFactService get service => widget.page.service;
  StudentSettings get settings => widget.page.settings;
  S get s => S(settings.english);
  bool get _unlocked =>
      service.unlocked(widget.fact.id, settings.ageGroup) ||
      !settings.age16Confirmed ||
      service.offline ||
      _free;
  bool _eligible() =>
      mounted &&
      !_unlocked &&
      service.enabled &&
      service.resolve(widget.fact.date)?.id == widget.fact.id;

  @override
  void initState() {
    super.initState();
    unawaited(service.markSeen(widget.fact.date));
    if (MetaAttributionService.eligible(settings)) {
      unawaited(MetaAttributionService.logEvent('fact_view'));
    }
    _free = service.offline && widget.fact.body.isNotEmpty;
    if (!_unlocked && widget.fact.body.isNotEmpty) unawaited(_prepare());
  }

  @override
  void didUpdateWidget(covariant _Reading oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (service.offline && widget.fact.body.isNotEmpty) _free = true;
    if (oldWidget.fact.body.isEmpty &&
        widget.fact.body.isNotEmpty &&
        !_unlocked &&
        !_declined) {
      unawaited(_prepare());
    }
  }

  Future<void> _prepare() async {
    FactReward? ad;
    try {
      ad = await widget.page.loadReward(settings.ageGroup, _eligible);
    } catch (_) {}
    if (!_eligible()) {
      ad?.dispose();
      return;
    }
    setState(() {
      _ad = ad;
      _free = ad == null;
    });
  }

  @override
  void dispose() {
    _ad?.dispose();
    super.dispose();
  }

  Future<void> _open(String url) async {
    try {
      if (await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication)) {
        return;
      }
    } catch (_) {}
    if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(s.error)));
    }
  }

  String get _offer => widget.past
      ? s.t(
          'إعلان اختياري يفتح الإجابة والتفاصيل لهذه المعلومة.',
          'One optional ad unlocks the answer and details for this fact.',
        )
      : s.t(
          'إعلان اختياري يفتح تفاصيل إضافية لهذه المعلومة.',
          'One optional ad unlocks more details for this fact.',
        );

  Future<void> _watch() async {
    final ad = _ad;
    if (_busy || _declined || ad == null || !_eligible()) return;
    setState(() => _busy = true);
    final approved = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(s.t('إعلان اختياري', 'Optional rewarded ad')),
        content: Text(_offer),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialog, false),
            child: Text(s.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialog, true),
            child: Text(s.t('شاهد إعلانًا', 'Watch an ad')),
          ),
        ],
      ),
    );
    if (!mounted) return;
    if (approved != true || !_eligible()) {
      ad.dispose();
      setState(() {
        _declined = true;
        _busy = false;
      });
      return;
    }
    final result = await ad.show(
      eligible: _eligible,
      visibility: (visible) =>
          widget.page.onFullscreenVisibilityChanged?.call(visible),
      onEarned: () {
        if (!_eligible()) return;
        unawaited(service.earned(widget.fact.id));
        if (MetaAttributionService.eligible(settings)) {
          unawaited(MetaAttributionService.logEvent('fact_deeper_unlock'));
        }
      },
    );
    if (mounted) {
      setState(() {
        _declined = true;
        _busy = false;
        _free = result == FactAdResult.unavailable;
      });
    }
  }


  @override
  Widget build(BuildContext context) {
    final f = widget.fact;
    final deeper = s.t('اعرف أكتر', 'Go deeper');
    const text = TextStyle(color: Brand.navy, fontSize: 17, height: 1.65);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Card(
          color: Colors.white,
          margin: EdgeInsets.zero,
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Wrap(
                  spacing: 10,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(
                      f.date,
                      textDirection: TextDirection.ltr,
                      style: const TextStyle(color: Brand.muted),
                    ),
                    if (f.category.isNotEmpty)
                      Chip(label: Text(_category(s, f.category))),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  f.question,
                  style: const TextStyle(
                    color: Brand.navy,
                    fontSize: 23,
                    height: 1.35,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 14),
                if (widget.past || f.body.isEmpty) Text(f.teaser, style: text),
                if ((!widget.past || _unlocked) && f.body.isNotEmpty)
                  Text(f.body, style: text),
                if (f.body.isEmpty) ...[
                  Text(
                    s.t(
                      'اتصل بالإنترنت لتحديث المعلومة.',
                      'Connect to update this fact.',
                    ),
                  ),
                  TextButton(
                    onPressed: () => service.refresh(
                      settings,
                      S.activeLanguageCode,
                      force: true,
                    ),
                    child: Text(s.retry),
                  ),
                ],
                const Divider(height: 26),
                TextButton.icon(
                  onPressed: () => _open(f.sourceUrl),
                  icon: const Icon(Icons.open_in_new, size: 18),
                  label: Text(s.t('المصدر', 'Source')),
                ),
                if (f.linkUrl.isNotEmpty && f.linkText.isNotEmpty)
                  OutlinedButton.icon(
                    key: const Key('fact-extra-link'),
                    onPressed: () => _open(f.linkUrl),
                    icon: const Icon(Icons.link),
                    label: Text(f.linkText),
                  ),
              ],
            ),
          ),
        ),
        if (f.deeper.isNotEmpty &&
            (_unlocked || (!_declined && _ad != null))) ...[
          const SizedBox(height: 14),
          Card(
            margin: EdgeInsets.zero,
            color: const Color(0xffe4f6f3),
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    deeper,
                    style: const TextStyle(
                      color: Color(0xff076656),
                      fontWeight: FontWeight.w800,
                      fontSize: 18,
                    ),
                  ),
                  const SizedBox(height: 8),
                  if (_unlocked)
                    Text(f.deeper, style: text)
                  else ...[
                    Text(_offer, style: const TextStyle(height: 1.5)),
                    const SizedBox(height: 12),
                    Wrap(
                      spacing: 8,
                      children: [
                        FilledButton.icon(
                          onPressed: _busy ? null : _watch,
                          icon: const Icon(Icons.play_circle_outline),
                          label: Text(s.t('شاهد إعلانًا', 'Watch an ad')),
                        ),
                        TextButton(
                          onPressed: _busy
                              ? null
                              : () {
                                  _ad?.dispose();
                                  setState(() => _declined = true);
                                },
                          child: Text(s.t('ليس الآن', 'Not now')),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}
