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
      appBar: AppBar(title: Text(s.t('معلومة اليوم', 'Fact of the day'))),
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
            final past = fact.id != service.today?.id;
            return ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _Reading(
                  key: ValueKey((fact.id, past)),
                  page: this,
                  fact: fact,
                  past: past,
                ),
                if (!past && service.archive.isNotEmpty) ...[
                  const SizedBox(height: 22),
                  Text(
                    s.t('أرشيف المعلومات', 'Fact archive'),
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  const SizedBox(height: 8),
                  for (final row in service.archive)
                    Card(
                      child: ListTile(
                        title: Text(row.question),
                        subtitle: Text(row.date),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute<void>(
                            builder: (_) => DailyFactScreen(
                              service: service,
                              settings: settings,
                              date: row.date,
                              loadReward: loadReward,
                              onFullscreenVisibilityChanged:
                                  onFullscreenVisibilityChanged,
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}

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

  String _category(String code) => switch (code) {
    'science' => s.t('علوم', 'Science'),
    'history' => s.t('تاريخ', 'History'),
    'language' => s.t('لغة', 'Language'),
    'geography' => s.t('جغرافيا', 'Geography'),
    'math' => s.t('رياضيات', 'Mathematics'),
    'nature' => s.t('طبيعة', 'Nature'),
    _ => code,
  };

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
                      Chip(label: Text(_category(f.category))),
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
