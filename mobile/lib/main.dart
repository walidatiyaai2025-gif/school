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
import 'widgets/footer_3d_icon.dart';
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
  runApp(SchoolPdfApp(store:store,notifications:notifications));
}

class SchoolPdfApp extends StatefulWidget {
  const SchoolPdfApp({super.key,required this.store,required this.notifications});
  final AppStore store;
  final NotificationService notifications;
  @override State<SchoolPdfApp> createState()=>_SchoolPdfAppState();
}
class _SchoolPdfAppState extends State<SchoolPdfApp> with WidgetsBindingObserver {
  int tab=0;
  bool _overlayFlowOpen = false;
  StreamSubscription<String>? incomingSubscription;
  StreamSubscription<String>? studentAccessSubscription;
  String? pendingIncoming;
  String? pendingStudentAccess;
  bool _readerResumeChecked = false;

  void _resumePdfReaderIfNeeded() {
    if (_readerResumeChecked) return;
    _readerResumeChecked = true;
    if (!widget.store.settings.ready || pendingIncoming != null) return;
    PdfReadingSession.active().then((saved) {
      if (!mounted || saved == null || pendingIncoming != null) return;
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
                path: saved.path, english: widget.store.settings.english)));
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
        store: widget.store, notifications: widget.notifications),
    )));
  }

  void openStudentAccess(String secret) {
    if (!mounted || !StudentAccessLinks.isValidToken(secret)) return;
    // Bring the application shell back to the foreground even when a PDF
    // reader/settings page was pushed over the four-tab footer.
    navKey.currentState?.popUntil((route) => route.isFirst);
    // The Homework tab is index 2; do not modify the other three tabs.
    setState(() { pendingStudentAccess=secret; tab=2; });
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
    IncomingDocuments.initialize().then((path) {
      if (path != null) {
        openIncoming(path);
      } else {
        _resumePdfReaderIfNeeded();
      }
    }).catchError((Object _) {
      _resumePdfReaderIfNeeded();
    });
    widget.notifications.onTokenRefresh=(_) {TelemetryService.sync(widget.store,widget.notifications);};
    WidgetsBinding.instance.addPostFrameCallback((_) {
      TelemetryService.sync(widget.store, widget.notifications);
      unawaited(MetaAttributionService.sync(widget.store.settings));
      StoreUpdateService.check(navKey,english:widget.store.settings.english);
      if (!widget.store.settings.ready) return;
      final initialId = widget.notifications.initialDocumentId;
      if (initialId != null) {
        widget.notifications.initialDocumentId = null;
        widget.notifications.onTap?.call(initialId);
      }
    });
    widget.notifications.onTap=(id) {
      if (!mounted) return;
      if (id != null && widget.store.records.any((r) => r.id == id)) {
        navKey.currentState?.push(MaterialPageRoute<void>(builder: (_) =>
          PdfDetailScreen(store: widget.store, recordId: id)));
      } else {
        _openFiles();
      }
    };
  }
  void _updated(){
    if (!mounted) return;
    setState(() {});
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
      widget.notifications.refreshPermissionStatus().then((_) {
        TelemetryService.sync(widget.store,widget.notifications);
        if(mounted)setState((){});
      }).catchError((Object _){});
    }
  }
  @override void dispose(){incomingSubscription?.cancel();studentAccessSubscription?.cancel();widget.store.removeListener(_updated);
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
        if (store.settings.ready)
          Offstage(
            offstage: _overlayFlowOpen,
            child: SchoolBanner(
              key: const Key('persistent-school-banner'), store: store),
          ),
      ]),
      home:Directionality(textDirection:LanguageCatalog.isRtl(code)?TextDirection.rtl:TextDirection.ltr,
        child:store.settings.ready?_main(s):OnboardingScreen(
          store:store,notifications:widget.notifications)),
    );
  }
  Widget _main(S s){
    final screens=<Widget>[
      HomeScreen(store:widget.store,scanner:ScanEngine(),notifications:widget.notifications,
        onGoFiles:_openFiles,
        newsActive:tab==0,
        onNewsDestination:(destination) {
          if (destination=='device_pdf') setState(()=>tab=1);
          if (destination=='games') setState(()=>tab=4);
          if (destination=='teacher_signup') {
            launchUrl(Uri.parse('https://sclpdf.50sols.com/teacher/signup'),
              mode:LaunchMode.externalApplication).catchError((Object _) => false);
          }
        },
        onCaptureFlowChanged:(active) {
          if (mounted) setState(() => _overlayFlowOpen = active);
        }),
      DevicePdfBrowserScreen(english: widget.store.settings.english),
      HomeworkScreen(english: S.activeLanguageCode != 'ar',
        notifications: widget.notifications, active: tab == 2,
        accessToken: pendingStudentAccess,
        onAccessTokenHandled: () {
          if (!mounted) return;
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (mounted) setState(() => pendingStudentAccess=null);
          });
        }),
      PublicPracticeScreen(locale:S.activeLanguageCode,active:tab==3),
      PlayScreen(store:widget.store,
        onInterstitialVisibilityChanged:(active) {
          if (mounted) setState(() => _overlayFlowOpen = active);
        }),
    ];
    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 48,
        title: const Text('School PDF'),
        actions: [
          LanguageToggle(store: widget.store, notifications: widget.notifications),
          PopupMenuButton<String>(
            key: const Key('schoolpdf-header-more-menu'),
            position: PopupMenuPosition.under,
            offset: const Offset(0, 4),
            icon: const Icon(Icons.more_vert_rounded),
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
      body:SafeArea(bottom:false,child:IndexedStack(index:tab,children:screens)),
      bottomNavigationBar:Column(mainAxisSize:MainAxisSize.min,children:[
        NavigationBar(height:76,backgroundColor:Colors.white,
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          indicatorColor:const Color(0xFF14264D),
          selectedIndex:tab,onDestinationSelected:(index)=>setState(()=>tab=index),
          destinations:[
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.home_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.home_rounded,selected:true),label:s.home),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.picture_as_pdf_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.picture_as_pdf_rounded,selected:true),
              label:s.devicePdfs),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.assignment_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.assignment_rounded,selected:true),
              label:S.activeLanguageCode == 'ar' ? 'الواجبات' : 'Homework'),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.school_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.school_rounded,selected:true),label:PracticeCopy.label(S.activeLanguageCode)),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.sports_esports_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.sports_esports_rounded,selected:true),label:s.play),
          ]),
      ]),
    );
  }
}
