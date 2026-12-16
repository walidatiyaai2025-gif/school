import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import '../core/practice_copy.dart';

class AppNewsItem {
  const AppNewsItem(this.text, this.destination);
  final String text, destination;
}

class AppNewsFeed {
  const AppNewsFeed(this.items, this.speed);
  final List<AppNewsItem> items;
  final double speed;
  static AppNewsFeed parse(Object? data) {
    if (data is! Map || data['enabled'] != true || data['items'] is! List) {
      return const AppNewsFeed([], 45);
    }
    final items = <AppNewsItem>[];
    for (final item in (data['items'] as List).take(100)) {
      if (item is! Map || item['text'] is! String) continue;
      final text = (item['text'] as String).trim();
      if (text.isEmpty || text.length > 1000) continue;
      final destination = item['destination'];
      items.add(AppNewsItem(text,
        const ['device_pdf', 'teacher_signup', 'games'].contains(destination)
          ? destination as String : 'text'));
    }
    final speed = data['speed'];
    return AppNewsFeed(items, speed is num ? speed.toDouble().clamp(15.0, 100.0).toDouble() : 45);
  }

  static Future<AppNewsFeed> load(String locale) async {
    const base = String.fromEnvironment('SCHOOLPDF_API_BASE',
      defaultValue: 'https://sclpdf.50sols.com/api');
    final uri = Uri.parse('$base/v1/app-news').replace(queryParameters: {'locale':locale});
    if (uri.scheme != 'https') return const AppNewsFeed([],45);
    final client = HttpClient()..connectionTimeout = const Duration(seconds: 5);
    try {
      final request = await client.getUrl(uri).timeout(const Duration(seconds: 6));
      request.followRedirects = false;
      request.headers.set('Accept', 'application/json');
      final response = await request.close().timeout(const Duration(seconds: 6));
      if (response.statusCode != 200) return const AppNewsFeed([],45);
      final body = await utf8.decoder.bind(response).join().timeout(const Duration(seconds: 6));
      return parse(jsonDecode(body));
    } catch (_) {
      return const AppNewsFeed([],45);
    } finally {
      client.close(force:true);
    }
  }
}

class AppNewsTicker extends StatefulWidget {
  const AppNewsTicker({super.key, required this.locale, required this.onDestination,
    this.load = AppNewsFeed.load});
  final String locale;
  final ValueChanged<String> onDestination;
  final Future<AppNewsFeed> Function(String) load;
  static String title(String locale) => const {
    'ar':'أخبار التطبيق', 'en':'App News', 'id':'Berita aplikasi',
    'hi':'ऐप समाचार', 'pt-BR':'Notícias do app', 'es-419':'Noticias de la app',
    'vi':'Tin ứng dụng', 'bn':'অ্যাপ সংবাদ', 'tr':'Uygulama haberleri',
    'ur':'ایپ کی خبریں', 'th':'ข่าวแอป', 'fr':'Actus de l’appli',
    'de':'App-News', 'fil':'Balita ng app',
  }[locale] ?? 'App News';

  @override
  State<AppNewsTicker> createState() => _AppNewsTickerState();
}

class _AppNewsTickerState extends State<AppNewsTicker> with SingleTickerProviderStateMixin {
  late final AnimationController _motion;
  AppNewsFeed _feed = const AppNewsFeed([],45);
  int _index = 0, _request = 0;
  double _distance = 0;
  bool _reduced = false;
  static const _wine = Color(0xFF800020);

  @override
  void initState() {
    super.initState();
    _motion = AnimationController(vsync:this);
    _motion.addStatusListener((status) {
      if (status == AnimationStatus.completed && mounted && _feed.items.isNotEmpty) {
        setState(() { _index = (_index + 1) % _feed.items.length; _distance = 0; });
      }
    });
    _reload();
  }

  @override
  void didUpdateWidget(covariant AppNewsTicker oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.locale != widget.locale) _reload();
  }

  Future<void> _reload() async {
    final revision = ++_request;
    _motion.stop();
    _feed = const AppNewsFeed([],45);
    _distance = 0;
    _index = 0;
    try {
      final result = await widget.load(widget.locale);
      if (!mounted || revision != _request) return;
      setState(() { _feed = result; });
    } catch (_) {
      // News must not block offline PDF usage.
    }
  }

  @override
  void dispose() {
    _motion.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (_feed.items.isEmpty) return const SizedBox.shrink();
    final item = _feed.items[_index];
    final reduced = MediaQuery.disableAnimationsOf(context);
    final rtl = widget.locale == 'ar' || widget.locale == 'ur';
    final direction = rtl ? TextDirection.rtl : TextDirection.ltr;
    const style = TextStyle(color:_wine,fontSize:12,fontWeight:FontWeight.w700);
    if (reduced != _reduced) {
      _reduced = reduced;
      _distance = 0;
      _motion.stop();
    }
    return Directionality(textDirection:direction,child:Container(
      key:const Key('app-news-strip'),
      padding:const EdgeInsets.symmetric(horizontal:6,vertical:3),
      decoration:BoxDecoration(color:const Color(0xFFF9EDF0),borderRadius:BorderRadius.circular(8)),
      child:Row(children:[
        Flexible(flex:2,child:FittedBox(fit:BoxFit.scaleDown,child:Text(
          AppNewsTicker.title(widget.locale),style:style))),
        const SizedBox(width:6),
        Container(width:1,height:20,color:_wine.withValues(alpha:.35)),
        const SizedBox(width:6),
        Expanded(flex:5,child:Semantics(
          label:item.text,button:item.destination!='text',
          onTap:item.destination=='text'?null:()=>widget.onDestination(item.destination),
          child:ExcludeSemantics(child:GestureDetector(
            behavior:HitTestBehavior.opaque,
            onTap:item.destination=='text'?null:()=>widget.onDestination(item.destination),
            child:LayoutBuilder(builder:(context,bounds) {
              if (reduced) {
                return Text(item.text,style:style,maxLines:3,overflow:TextOverflow.ellipsis);
              }
              final painter=TextPainter(text:TextSpan(text:item.text,style:style),
                textDirection:direction,textScaler:MediaQuery.textScalerOf(context),maxLines:1)..layout();
              final width=painter.width;
              painter.dispose();
              final distance=bounds.maxWidth+width;
              if (_distance!=distance || !_motion.isAnimating) {
                _distance=distance;
                final revision=_request, index=_index;
                WidgetsBinding.instance.addPostFrameCallback((_) {
                  if (!mounted || revision!=_request || index!=_index || _reduced) return;
                  _motion.duration=Duration(milliseconds:(distance/_feed.speed*1000).round().clamp(1000,120000).toInt());
                  _motion.forward(from:0);
                });
              }
              return SizedBox(height:24,child:ClipRect(child:AnimatedBuilder(
                animation:_motion,builder:(context,child) {
                  final x=rtl ? -width+distance*_motion.value : bounds.maxWidth-distance*_motion.value;
                  return Stack(clipBehavior:Clip.hardEdge,children:[
                    Positioned(left:x,top:3,width:width+2,child:child!),
                  ]);
                },
                child:Text(item.text,style:style,textDirection:direction,maxLines:1,softWrap:false),
              )));
            }),
          )),
        )),
        if (reduced && _feed.items.length>1)
          IconButton(tooltip:PracticeCopy.t(widget.locale,'Next','التالي'),visualDensity:VisualDensity.compact,
            constraints:const BoxConstraints(minWidth:32,minHeight:32),
            padding:EdgeInsets.zero,icon:const Icon(Icons.skip_next,size:16,color:_wine),
            onPressed:()=>setState(()=>_index=(_index+1)%_feed.items.length)),
      ]),
    ));
  }
}
