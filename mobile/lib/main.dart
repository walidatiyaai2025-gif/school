import 'dart:math' show Random;
import 'package:shared_preferences/shared_preferences.dart';
import 'dart:async';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:flutter/services.dart';
import 'services/meta_attribution_service.dart';
import 'services/incoming_documents.dart';
import 'services/student_access_links.dart';
import 'screens/incoming_document_screen.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'screens/history_screen.dart';
import 'screens/device_pdf_browser_screen.dart';
import 'widgets/language_toggle.dart';
import 'core/brand.dart';
import 'core/strings.dart';
import 'core/language_catalog.dart';
import 'data/app_store.dart';
import 'services/notifications_service.dart';
import 'data/daily_facts.dart';
import 'screens/daily_fact_screen.dart';
import 'services/daily_fact_service.dart';
import 'services/fact_widget_bridge.dart';
import 'services/pdf_service.dart';
import 'screens/onboarding.dart';
import 'screens/home_screen.dart';
import 'screens/settings_screen.dart';
import 'screens/play_screen.dart';
import 'screens/homework_screen.dart';
import 'screens/public_practice_screen.dart';
import 'core/practice_copy.dart';
import 'services/pdf_reading_session.dart';
import 'services/ads_service.dart';
import 'services/families_ad_policy.dart';
import 'services/telemetry_service.dart';
import 'services/store_update_service.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  final store=await AppStore.load();
  // Optional privacy cleanup must not prevent the offline app from launching.
  // A failed deletion stays queued and is retried on a later launch.
  try {
    await TelemetryService.purgePending();
  } catch (error) {
    debugPrint('Deferred optional privacy cleanup: ${error.runtimeType}');
  }
  final notifications=NotificationService();
  try { await notifications.initialize(); await notifications.refreshPermissionStatus(); }
  catch (_) { /* Offline scanning must work even when notification init fails. */ }
  await LanguageCatalog.load();
  final facts = DailyFactService(notifications);
  runApp(SchoolPdfApp(store:store,notifications:notifications,facts:facts));
}

class SchoolPdfApp extends StatefulWidget {
  const SchoolPdfApp({super.key,required this.store,required this.notifications,this.facts});
  final DailyFactService? facts;
  final AppStore store;
  final NotificationService notifications;
  @override State<SchoolPdfApp> createState()=>_SchoolPdfAppState();
}
class _SchoolPdfAppState extends State<SchoolPdfApp> with WidgetsBindingObserver {
  int tab=0;
  int _factRoutes = 0;
  bool _factFullscreen = false;
  String? _pendingFact;
  late final DailyFactService _facts = widget.facts ?? DailyFactService(widget.notifications);
  String get _factLocale => LanguageCatalog.resolved(widget.store.settings.languageCode,
      WidgetsBinding.instance.platformDispatcher.locale.toLanguageTag());
  (String, bool, String, bool)? _lastFactSettings;

  void _refreshFacts({bool resume = false}) {
    final settings = widget.store.settings;
    if (!settings.ready || !settings.age16Confirmed) {
      _lastFactSettings = null;
      return;
    }
    final signature = (_factLocale, settings.factNotifications, settings.factNotificationTime,
        widget.notifications.permissionGranted);
    if (!resume && signature == _lastFactSettings) return;
    _lastFactSettings = signature;
    unawaited(_facts.refresh(settings, signature.$1));
  }

  void _factLink(String date, String event) {
    if (!mounted || !validFactDate(date)) return;
    if (MetaAttributionService.eligible(widget.store.settings)) {
      unawaited(MetaAttributionService.logEvent(event));
    }
    _pendingFact = date;
    _showPendingFact();
  }

  void _showPendingFact() {
    if (_pendingFact == null || !widget.store.settings.ready ||
        !widget.store.settings.age16Confirmed) {
      return;
    }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || _pendingFact == null || navKey.currentState == null) return;
      final date = _pendingFact;
      _pendingFact = null;
      unawaited(_openFact(date));
    });
    WidgetsBinding.instance.ensureVisualUpdate();
  }

  Future<void> _openFact([String? date]) async {
    final navigator = navKey.currentState;
    if (navigator == null || !mounted) return;
    setState(() => _factRoutes++);
    try {
      await navigator.push(MaterialPageRoute<void>(
        builder: (_) => DailyFactScreen(
          settings: widget.store.settings, service: _facts, date: date,
          onFullscreenVisibilityChanged: (active) {
            if (mounted) setState(() => _factFullscreen = active);
          },
        ),
      ));
    } finally {
      if (mounted) setState(() { _factRoutes--; _factFullscreen = false; });
    }
  }

  @override
  void didChangeLocales(List<Locale>? locales) {
    if (mounted) {
      setState(() {});
      _refreshFacts();
    }
  }

  bool _overlayFlowOpen = false;
  bool _practiceFocus=false,_homeworkFocus=false,_permissionDialogOpen=false;
  bool _openedHomework=false,_openedPractice=false,_openedGames=false;
  bool get _focus => (tab==2&&_homeworkFocus)||(tab==3&&_practiceFocus);
  bool _requiresNotifications(int index)=>index==2||index==3;
  bool _tabLocked(int index)=>_requiresNotifications(index)&&!widget.notifications.permissionGranted;
  void _activateTab(int index){
    setState((){tab=index;if(index==2)_openedHomework=true;if(index==3)_openedPractice=true;if(index==4)_openedGames=true;});
  }
  Future<void> _selectTab(int index) async {
    if(!mounted)return;
    if(!_tabLocked(index)){_activateTab(index);return;}
    if(_permissionDialogOpen)return;
    final context=navKey.currentContext;
    if(context==null)return;
    _permissionDialogOpen=true;
    final ar=S.activeLanguageCode=='ar';
    try {
      final enable=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(
        icon:const Icon(Icons.notifications_active_outlined,color:Brand.blue,size:32),
        title:Text(ar?'فعّل إشعارات الدراسة':'Enable study notifications'),
        content:Text(ar?'تحتاج الواجبات والتدريبات إلى تفعيل الإشعارات لتصلك التذكيرات والنتائج. يمكنك متابعة استخدام أدوات PDF دون الإذن.':'Homework and Practice require notifications for reminders and results. You can continue using the PDF tools without granting permission.'),
        actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(ar?'ليس الآن':'Not now')),
          FilledButton(onPressed:()=>Navigator.pop(c,true),child:Text(ar?'تفعيل الإشعارات':'Enable notifications'))],
      ));
      if(enable!=true||!mounted)return;
      var granted=false;
      try {granted=await widget.notifications.requestPermission();}catch(_){/* Keep PDF tools available. */}
      if(!mounted)return;
      if(granted){_activateTab(index);if(widget.store.settings.age16Confirmed)unawaited(TelemetryService.sync(widget.store,widget.notifications));}
      else {
        final c=navKey.currentContext;
        if(c!=null)await showDialog<void>(context:c,builder:(d)=>AlertDialog(
          title:Text(ar?'الإشعارات غير مفعلة':'Notifications remain disabled'),
          content:Text(ar?'يمكنك تفعيلها من إعدادات الهاتف > التطبيقات > School PDF > الإشعارات، ثم العودة للتطبيق. أدوات PDF متاحة دائمًا.':'Enable notifications in device Settings > Apps > School PDF > Notifications, then return to the app. PDF tools remain available.'),
          actions:[TextButton(onPressed:()=>Navigator.pop(d),child:Text(ar?'حسنًا':'OK'))],
        ));
      }
    } finally { _permissionDialogOpen=false; }
  }
  StreamSubscription<String>? incomingSubscription;
  StreamSubscription<String>? studentAccessSubscription;
  String? pendingIncoming;
  String? pendingStudentAccess;
  bool _readerResumeChecked = false;

  Future<void> _inviteDailyFacts() async {
    final settings = widget.store.settings;
    if (settings.factNotifications || !settings.ready || !settings.age16Confirmed) return;
    try {
      const key = 'daily_fact_launch_countdown';
      final prefs = await SharedPreferences.getInstance();
      final remaining = (prefs.getInt(key) ?? (3 + Random().nextInt(4))) - 1;
      await prefs.setInt(key, remaining);
      if (remaining > 0) return;
      await Future<void>.delayed(const Duration(seconds: 2));
      if (!mounted || settings.factNotifications || !settings.ready ||
          !identical(settings, widget.store.settings) || tab != 0 ||
          _permissionDialogOpen || _overlayFlowOpen || _factRoutes > 0 ||
          !_facts.enabled || _facts.loading || _facts.today == null ||
          WidgetsBinding.instance.lifecycleState != AppLifecycleState.resumed) return;
      final nav = navKey.currentState;
      if (nav == null || nav.canPop()) return;
      final s = S(settings.english);
      _permissionDialogOpen = true;
      try {
        unawaited(prefs.remove(key));
        final yes = await showDialog<bool>(
          context: nav.overlay!.context,
          builder: (c) => AlertDialog(
            icon: const Icon(Icons.notifications_active_outlined, color: Brand.blue),
            title: Text(s.t('معلومة كل يوم', 'A fact a day')),
            content: Text(s.t('تحب ننبّهك كل يوم بمعلومة جديدة؟',
              'Would you like a daily notification with a new fact?')),
            actions: [
              TextButton(onPressed: () => Navigator.pop(c, false),
                child: Text(s.t('لاحقًا', 'Later'))),
              FilledButton(onPressed: () => Navigator.pop(c, true),
                child: Text(s.t('تفعيل', 'Enable'))),
            ],
          ),
        );
        if (!mounted || yes != true) return;
        final granted = widget.notifications.permissionGranted ||
            await widget.notifications.requestPermission();
        if (!mounted || !identical(settings, widget.store.settings)) return;
        if (!granted) {
          final overlay = nav.overlay;
          if (overlay != null) ScaffoldMessenger.of(overlay.context).showSnackBar(
            SnackBar(content: Text(s.t('فعّل الإشعارات من إعدادات الجهاز',
              'Enable notifications in device settings'))));
          return;
        }
        settings.factNotifications = true;
        try {
          await widget.store.saveSettings();
        } catch (_) {
          settings.factNotifications = false;
          rethrow;
        }
        if (mounted) _refreshFacts(resume: true);
      } finally {
        _permissionDialogOpen = false;
      }
    } catch (_) {
      // A failed optional invitation must never block startup.
    }
  }

  void _resumePdfReaderIfNeeded() {
    if (_readerResumeChecked) return;
    _readerResumeChecked = true;
    if (!widget.store.settings.ready || pendingIncoming != null) return;
    PdfReadingSession.active().then((saved) {
      if (!mounted || pendingIncoming != null) return;
      if (saved == null) {
        unawaited(_inviteDailyFacts());
        return;
      }
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted || pendingIncoming != null) return;
        final navigator = navKey.currentState;
        if (navigator == null) return;
        final records = widget.store.records
            .where((record) => record.id == saved.recordId);
        navigator.push(MaterialPageRoute<void>(builder: (_) =>
          records.isNotEmpty
            ? PdfDetailScreen(store: widget.store, recordId: records.first.id)
            : IncomingDocumentScreen(
                path: saved.path, english: widget.store.settings.english, store: widget.store)));
      });
    }).catchError((Object _) {
      // A corrupted or inaccessible prior file must not block the app.
    });
  }

  // Files and settings remain fully accessible from the header. Keep them
  // as push routes so returning preserves the currently selected bottom tab.
  void _openFiles() {
    if (!mounted) return;
    navKey.currentState?.push(MaterialPageRoute<void>(builder: (_) => Scaffold(
      appBar: AppBar(title: Text(S(widget.store.settings.english).files)),
      body: HistoryScreen(store: widget.store),
    )));
  }

  void _openSettings() {
    if (!mounted) return;
    navKey.currentState?.push(MaterialPageRoute<void>(builder: (_) => Scaffold(
      appBar: AppBar(title: Text(S(widget.store.settings.english).settings)),
      body: SettingsScreen(
        store: widget.store, notifications: widget.notifications, facts: _facts,
        onPracticeDeleted:(){if(mounted)setState((){_openedPractice=false;_practiceFocus=false;if(tab==3)tab=0;});}),
    )));
  }

  void openStudentAccess(String secret) {
    if (!mounted || !StudentAccessLinks.isValidToken(secret)) return;
    // Bring the application shell back to the foreground even when a PDF
    // reader/settings page was pushed over the four-tab footer.
    navKey.currentState?.popUntil((route) => route.isFirst);
    // The Homework tab is index 2; do not modify the other three tabs.
    setState(() { pendingStudentAccess=secret; });
    if(widget.store.settings.ready)unawaited(_selectTab(2));
  }

  void openIncoming(String path) {
    if (!mounted) return;
    if (!widget.store.settings.ready) { pendingIncoming = path; return; }
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) navKey.currentState?.push(MaterialPageRoute<void>(
        builder: (_) => IncomingDocumentScreen(
          path: path, english: widget.store.settings.english)));
    });
  }
  final navKey=GlobalKey<NavigatorState>();
  @override void initState(){
    super.initState();WidgetsBinding.instance.addObserver(this);
    widget.store.addListener(_updated);
    incomingSubscription = IncomingDocuments.events.stream.listen(openIncoming);
    studentAccessSubscription = StudentAccessLinks.events.stream.listen(openStudentAccess);
    StudentAccessLinks.initialize().then((secret) {
      if (secret != null) openStudentAccess(secret);
    }).catchError((Object _) { /* Normal launches do not need a link. */ });
    FactWidgetBridge.setOpenHandler((date) => _factLink(date, 'fact_widget_open'));
    final factLaunch = FactWidgetBridge.initialFact().then((date) {
      if (date != null) _factLink(date, 'fact_widget_open');
      return date != null || (widget.notifications.initialDocumentId?.startsWith('fact:') ?? false);
    });
    IncomingDocuments.initialize().then((path) async {
      if (path != null) {
        openIncoming(path);
      } else if (!await factLaunch && _pendingFact == null && _factRoutes == 0) {
        _resumePdfReaderIfNeeded();
      }
    }).catchError((Object _) {
      _resumePdfReaderIfNeeded();
    });
    widget.notifications.onTokenRefresh=(_) {if(widget.store.settings.age16Confirmed)TelemetryService.sync(widget.store,widget.notifications);};
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if(widget.store.settings.age16Confirmed)TelemetryService.sync(widget.store, widget.notifications);
      unawaited(MetaAttributionService.sync(widget.store.settings));
      StoreUpdateService.check(navKey,english:widget.store.settings.english);
      _refreshFacts(resume: true);
      final initialId = widget.notifications.initialDocumentId;
      if (!widget.store.settings.ready && !(initialId?.startsWith('fact:') ?? false)) return;
      if (initialId != null) {
        widget.notifications.initialDocumentId = null;
        widget.notifications.onTap?.call(initialId);
      }
    });
    widget.notifications.onTap=(id) {
      if (!mounted) return;
      if (id != null && id.startsWith('fact:')) {
        _factLink(id.substring(5), 'fact_notification_open');
      } else if (id != null && widget.store.records.any((r) => r.id == id)) {
        navKey.currentState?.push(MaterialPageRoute<void>(builder: (_) =>
          PdfDetailScreen(store: widget.store, recordId: id)));
      } else {
        _openFiles();
      }
    };
  }
  void _updated(){
    if (!mounted) return;
    setState(() {if(_tabLocked(tab))tab=0;});
    _refreshFacts();
    _showPendingFact();
    unawaited(MetaAttributionService.sync(widget.store.settings));
    if (widget.store.settings.ready && pendingIncoming != null) {
      final path = pendingIncoming!;
      pendingIncoming = null;
      openIncoming(path);
    }
  }
  @override void didChangeAppLifecycleState(AppLifecycleState state){
    if(state==AppLifecycleState.resumed){
      unawaited(MetaAttributionService.sync(widget.store.settings));
      StoreUpdateService.check(navKey,english:widget.store.settings.english);
      final hadPermission=widget.notifications.permissionGranted;
      widget.notifications.refreshPermissionStatus().then((_) {
        TelemetryService.sync(widget.store,widget.notifications);
        if(mounted){
          _refreshFacts(resume: true);
          final blocked=_tabLocked(tab);
          final revoked=hadPermission&&!widget.notifications.permissionGranted;
          setState((){if(blocked)tab=0;});
          if(revoked&&!_permissionDialogOpen){
            final context=navKey.currentContext;
            if(context!=null){
              _permissionDialogOpen=true;
              final ar=S.activeLanguageCode=='ar';
              unawaited(showDialog<void>(context:context,builder:(c)=>AlertDialog(
                icon:const Icon(Icons.notifications_off_outlined,color:Brand.blue,size:30),
                title:Text(ar?'تم إيقاف إشعارات الدراسة':'Study notifications disabled'),
                content:Text(ar?'تم إيقاف الوصول إلى الواجبات والتدريبات. أعد تفعيل الإشعارات من إعدادات الهاتف لاستعادة الوصول. أدوات PDF تظل متاحة.':'Homework and Practice are now locked. Re-enable notifications in device settings to restore access. PDF tools remain available.'),
                actions:[TextButton(onPressed:()=>Navigator.pop(c),child:Text(ar?'حسنًا':'OK'))],
              )).whenComplete(()=>_permissionDialogOpen=false));
            }
          }
        }
      }).catchError((Object _){
        if (mounted) _refreshFacts(resume: true);
        if(mounted&&_requiresNotifications(tab))setState(()=>tab=0);
      });
    }
  }
  @override void dispose(){
    FactWidgetBridge.setOpenHandler(null);
    widget.notifications.onTap = null;
    _facts.dispose();
    incomingSubscription?.cancel();studentAccessSubscription?.cancel();widget.store.removeListener(_updated);
    WidgetsBinding.instance.removeObserver(this);super.dispose();}
  @override Widget build(BuildContext context){
    final store=widget.store;
    final deviceTag = WidgetsBinding.instance.platformDispatcher.locale.toLanguageTag();
    final code = LanguageCatalog.resolved(store.settings.languageCode, deviceTag);
    S.activeLanguageCode = code;
    final s=S(store.settings.english);
    return MaterialApp(
      title:'School PDF',debugShowCheckedModeBanner:false,
      navigatorKey:navKey,
      locale: code == 'pt-BR' ? const Locale('pt','BR') :
        code == 'es-419' ? const Locale('es','419') : Locale(code),
      supportedLocales: const [Locale('ar'), Locale('en'), Locale('id'),
        Locale('hi'), Locale('pt','BR'), Locale('es','419'), Locale('vi'),
        Locale('bn'), Locale('tr'), Locale('ur'), Locale('th'), Locale('fr'),
        Locale('de'), Locale('fil')],
      localizationsDelegates:const [GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,GlobalCupertinoLocalizations.delegate],
      theme:Brand.theme,
      // Single native banner outside Navigator survives tabs and game routes.
      builder: (context, navigator) => Column(children: [
        Expanded(child: navigator ?? const SizedBox.shrink()),
        if (store.settings.age16Confirmed && FamiliesAdPolicy.canRequestAds(store.settings.ageGroup))
          Offstage(
            offstage: _overlayFlowOpen || (_focus && _factRoutes == 0) || _factFullscreen,
            child: SchoolBanner(
              key: const Key('persistent-school-banner'), store: store),
          ),
      ]),
      home:Directionality(textDirection:LanguageCatalog.isRtl(code)?TextDirection.rtl:TextDirection.ltr,
        child:!store.settings.age16Confirmed
          ? AgeConfirmationScreen(store:store)
          : store.settings.ready?_main(s):OnboardingScreen(
              store:store,notifications:widget.notifications)),
    );
  }
  Widget _main(S s){
    final screens=<Widget>[
      HomeScreen(store:widget.store,scanner:ScanEngine(),notifications:widget.notifications,
        onGoFiles:_openFiles, facts: _facts, onOpenFact: () => unawaited(_openFact()),
        newsActive:tab==0,
        onNewsDestination:(destination) {
          if (destination=='device_pdf') unawaited(_selectTab(1));
          if (destination=='games') unawaited(_selectTab(4));
          if (destination=='teacher_signup') {
            launchUrl(Uri.parse('https://sclpdf.50sols.com/teacher/signup'),
              mode:LaunchMode.externalApplication).catchError((Object _) => false);
          }
        },
        onOpenLearning:(index)=>unawaited(_selectTab(index)),
        isLearningLocked:_tabLocked,
        onCaptureFlowChanged:(active) {
          if (mounted) setState(() => _overlayFlowOpen = active);
        }),
      DevicePdfBrowserScreen(english: widget.store.settings.english,active:tab==1,store:widget.store),
      if(_openedHomework)HomeworkScreen(english: S.activeLanguageCode != 'ar',
        notifications: widget.notifications, active: tab == 2 && !_tabLocked(2),
        onFocusChanged:(active){if(mounted&&_homeworkFocus!=active)setState(()=>_homeworkFocus=active);},
        accessToken: tab==2&&!_tabLocked(2)?pendingStudentAccess:null,
        onAccessTokenHandled: () {
          if (!mounted) return;
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (mounted) setState(() => pendingStudentAccess=null);
          });
        }) else const SizedBox.shrink(),
      if(_openedPractice)PublicPracticeScreen(locale:S.activeLanguageCode,active:tab==3&&!_tabLocked(3),store:widget.store,
        onFocusChanged:(active){if(mounted&&_practiceFocus!=active)setState(()=>_practiceFocus=active);}) else const SizedBox.shrink(),
      if(_openedGames)PlayScreen(store:widget.store,
        onInterstitialVisibilityChanged:(active) {
          if (mounted) setState(() => _overlayFlowOpen = active);
        }) else const SizedBox.shrink(),
    ];
    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 48,
        title: Row(children:[const Logo(size:28),const SizedBox(width:8),Flexible(child:Text(_focus?(tab==2?(S.activeLanguageCode=='ar'?'الواجب':'Homework'):(S.activeLanguageCode=='ar'?'التدريب':'Practice')):'School PDF',overflow:TextOverflow.ellipsis))]),
        actions: [
          LanguageToggle(store: widget.store, notifications: widget.notifications),
          PopupMenuButton<String>(
            key: const Key('schoolpdf-header-more-menu'),
            position: PopupMenuPosition.under,
            offset: const Offset(0, 4),
            icon: const Icon(Icons.account_circle_outlined),
            onSelected: (value) {
              if (value == 'files') _openFiles();
              if (value == 'settings') _openSettings();
            },
            itemBuilder: (context) => [
              PopupMenuItem<String>(
                key: const Key('schoolpdf-header-files-item'),
                value: 'files',
                child: Row(mainAxisSize: MainAxisSize.min, children: [
                  const Icon(Icons.folder_copy_outlined),
                  const SizedBox(width: 12),
                  Text(s.files),
                ]),
              ),
              PopupMenuItem<String>(
                key: const Key('schoolpdf-header-settings-item'),
                value: 'settings',
                child: Row(mainAxisSize: MainAxisSize.min, children: [
                  const Icon(Icons.settings_outlined),
                  const SizedBox(width: 12),
                  Text(s.settings),
                ]),
              ),
            ],
          ),
        ],
      ),
      body:SafeArea(bottom:_focus,child:IndexedStack(sizing:StackFit.expand,alignment:Alignment.center,index:tab,children:screens)),
      bottomNavigationBar:_focus?null:Column(mainAxisSize:MainAxisSize.min,children:[
        NavigationBar(labelTextStyle:WidgetStatePropertyAll(TextStyle(fontSize:(MediaQuery.sizeOf(context).width / 36).clamp(9.0, 13.0).toDouble(),fontWeight:FontWeight.w600)),height:64,backgroundColor:Colors.white,
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          indicatorColor:const Color(0xFFE3EDFF),
          selectedIndex:tab,onDestinationSelected:(index)=>unawaited(_selectTab(index)),
          destinations:[
            NavigationDestination(icon:Icon(Icons.home_outlined,color:Brand.muted),
              selectedIcon:Icon(Icons.home_rounded,color:Brand.blue),label:s.home),
            NavigationDestination(icon:Icon(Icons.picture_as_pdf_outlined,color:Brand.muted),
              selectedIcon:Icon(Icons.picture_as_pdf_rounded,color:Brand.blue),
              label:'PDF'),
            NavigationDestination(icon:Icon(_tabLocked(2)?Icons.lock_outline:Icons.assignment_outlined,color:_tabLocked(2)?Brand.muted.withValues(alpha:.45):Brand.muted),
              selectedIcon:Icon(Icons.assignment_rounded,color:Brand.blue),
              label:S.activeLanguageCode == 'ar' ? 'الواجبات' : 'Homework'),
            NavigationDestination(icon:Icon(_tabLocked(3)?Icons.lock_outline:Icons.school_outlined,color:_tabLocked(3)?Brand.muted.withValues(alpha:.45):Brand.muted),
              selectedIcon:Icon(Icons.school_rounded,color:Brand.blue),label:PracticeCopy.label(S.activeLanguageCode)),
            NavigationDestination(icon:Icon(Icons.sports_esports_outlined,color:Brand.muted),
              selectedIcon:Icon(Icons.sports_esports_rounded,color:Brand.blue),label:s.play),
          ]),
      ]),
    );
  }
}

/// First-launch gate for the app's intended audience: mothers/parents.
/// There is deliberately no under-16 path; declining closes the app.
class AgeConfirmationScreen extends StatelessWidget {
  const AgeConfirmationScreen({super.key, required this.store});
  final AppStore store;

  Future<void> _confirm() async {
    final settings = store.settings;
    settings.age16Confirmed = true;
    settings.ageScreenCompleted = true;
    // Preserve a legacy adult declaration so its separate analytics opt-in
    // keeps its existing meaning. Everyone else is recorded as confirmed
    // 16+; Meta measurement still requires its own explicit opt-in.
    if (settings.ageGroup != 'adult') settings.ageGroup = 'confirmed16';
    await store.saveSettings();
  }

  @override
  Widget build(BuildContext context) {
    final s = S(store.settings.english);
    return Scaffold(
      backgroundColor: Brand.bg,
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 480),
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Center(child: Logo(size: 64)),
                  const SizedBox(height: 20),
                  Text(
                    s.t('تأكيد العمر', 'Age confirmation'),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                        fontSize: 24, fontWeight: FontWeight.w800, color: Brand.navy),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    s.t('هذا التطبيق موجه للأمهات وأولياء الأمور. أؤكد أن عمري 16 سنة أو أكثر.',
                        'This app is intended for mothers and parents. I confirm that I am 16 or older.'),
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 16, height: 1.5, color: Brand.muted),
                  ),
                  const SizedBox(height: 24),
                  FilledButton(
                    key: const Key('age16-confirm'),
                    onPressed: _confirm,
                    style: FilledButton.styleFrom(
                        minimumSize: const Size.fromHeight(52),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(16))),
                    child: Text(s.t('تأكيد ومتابعة', 'Confirm and continue')),
                  ),
                  const SizedBox(height: 8),
                  TextButton(
                    key: const Key('age16-close'),
                    onPressed: () => SystemNavigator.pop(),
                    child: Text(s.t('إغلاق التطبيق', 'Close app')),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
