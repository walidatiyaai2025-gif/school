import 'dart:async';
import 'package:flutter/material.dart';
import 'services/incoming_documents.dart';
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
import 'services/ads_service.dart';
import 'widgets/footer_3d_icon.dart';
import 'services/telemetry_service.dart';
import 'services/update_gate.dart';
import 'package:url_launcher/url_launcher.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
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
  bool _updateRequired = false;
  bool _checkingUpdate = false;
  Future<void> _checkForRequiredUpdate() async {
    if (_checkingUpdate) return;
    _checkingUpdate = true;
    try {
      final required = await UpdateGate.check();
      if (required != null && mounted) setState(() => _updateRequired = required);
    } finally { _checkingUpdate = false; }
  }
  StreamSubscription<String>? incomingSubscription;
  String? pendingIncoming;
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
    IncomingDocuments.initialize().then((path) {
      if (path != null) openIncoming(path);
    }).catchError((Object _) {});
    widget.notifications.onTokenRefresh=(_) {TelemetryService.sync(widget.store,widget.notifications);};
    WidgetsBinding.instance.addPostFrameCallback((_) {
      TelemetryService.sync(widget.store, widget.notifications);
      _checkForRequiredUpdate();
      if (!widget.store.settings.ready) return;
      final initialId = widget.notifications.initialDocumentId;
      if (initialId != null) {
        widget.notifications.initialDocumentId = null;
        widget.notifications.onTap?.call(initialId);
      }
    });
    widget.notifications.onTap=(id){
      if(!mounted)return;
      setState(()=>tab=1);
      if(id!=null && widget.store.records.any((r)=>r.id==id)) {
        navKey.currentState?.push(MaterialPageRoute<void>(builder:(_)=>
          PdfDetailScreen(store:widget.store,recordId:id)));
      }
    };
  }
  void _updated(){
    if (!mounted) return;
    setState(() {});
    if (widget.store.settings.ready && pendingIncoming != null) {
      final path = pendingIncoming!;
      pendingIncoming = null;
      openIncoming(path);
    }
  }
  @override void didChangeAppLifecycleState(AppLifecycleState state){
    if(state==AppLifecycleState.resumed){
      _checkForRequiredUpdate();
      widget.notifications.refreshPermissionStatus().then((_) {
        TelemetryService.sync(widget.store,widget.notifications);
        if(mounted)setState((){});
      }).catchError((Object _){});
    }
  }
  @override void dispose(){incomingSubscription?.cancel();widget.store.removeListener(_updated);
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
      builder: (context, navigator) => Stack(children: [
        Column(children: [
          Expanded(child: navigator ?? const SizedBox.shrink()),
          if (store.settings.ready && !_updateRequired)
            Offstage(
              offstage: _overlayFlowOpen,
              child: SchoolBanner(
                key: const Key('persistent-school-banner'), store: store),
            ),
        ]),
        if (_updateRequired) Positioned.fill(child: Directionality(
          textDirection: LanguageCatalog.isRtl(code) ? TextDirection.rtl : TextDirection.ltr,
          child: Material(color: Colors.white, child: SafeArea(child: Center(
            child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 380),
              child: Padding(padding: const EdgeInsets.all(24), child: Column(
                mainAxisSize: MainAxisSize.min, children: [
                  const Icon(Icons.system_update_rounded, size: 72, color: Brand.blue),
                  const SizedBox(height: 22),
                  Text(s.t('تحديث ضروري لتطبيق School PDF', 'School PDF update required'),
                    textAlign: TextAlign.center, style: const TextStyle(
                    fontSize: 22, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 12),
                  Text(s.t('لتكمل استخدام التطبيق، حدّثه من Google Play. ملفاتك محفوظة.',
                    'Please update from Google Play to continue. Your local PDFs are preserved.'),
                    textAlign: TextAlign.center),
                  const SizedBox(height: 24),
                  FilledButton.icon(onPressed: () => launchUrl(UpdateGate.playStoreUrl,
                    mode: LaunchMode.externalApplication),
                    icon: const Icon(Icons.open_in_new),
                    label: Text(s.t('تحديث من Google Play', 'Update on Google Play'))),
                  const SizedBox(height: 12),
                  TextButton(onPressed: _checkForRequiredUpdate,
                    child: Text(s.t('تحقق مرة أخرى', 'Check again'))),
                ],
              ))),
          ))))),
      ]),
      home:Directionality(textDirection:LanguageCatalog.isRtl(code)?TextDirection.rtl:TextDirection.ltr,
        child:store.settings.ready?_main(s):OnboardingScreen(
          store:store,notifications:widget.notifications)),
    );
  }
  Widget _main(S s){
    final screens=<Widget>[
      HomeScreen(store:widget.store,scanner:ScanEngine(),notifications:widget.notifications,
        onGoFiles:()=>setState(()=>tab=1),
        onCaptureFlowChanged:(active) {
          if (mounted) setState(() => _overlayFlowOpen = active);
        }),
      HistoryScreen(store:widget.store),
      DevicePdfBrowserScreen(english: widget.store.settings.english),
      PlayScreen(store:widget.store,
        onInterstitialVisibilityChanged:(active) {
          if (mounted) setState(() => _overlayFlowOpen = active);
        }),
      SettingsScreen(store:widget.store,notifications:widget.notifications),
    ];
    return Scaffold(
      appBar: AppBar(
        toolbarHeight: 48,
        title: const Text('School PDF'),
        actions: [LanguageToggle(store: widget.store, notifications: widget.notifications)],
      ),
      body:SafeArea(bottom:false,child:IndexedStack(index:tab,children:screens)),
      bottomNavigationBar:Column(mainAxisSize:MainAxisSize.min,children:[
        NavigationBar(height:76,backgroundColor:Colors.white,
          labelBehavior: NavigationDestinationLabelBehavior.onlyShowSelected,
          indicatorColor:const Color(0xFFE5EFFF),
          selectedIndex:tab,onDestinationSelected:(index)=>setState(()=>tab=index),
          destinations:[
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.home_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.home_rounded,selected:true),label:s.home),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.folder_copy_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.folder_copy,selected:true),label:s.files),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.picture_as_pdf_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.picture_as_pdf_rounded,selected:true),
              label:s.devicePdfs),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.sports_esports_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.sports_esports_rounded,selected:true),label:s.play),
            NavigationDestination(icon:const Footer3DIcon(icon:Icons.settings_outlined),
              selectedIcon:const Footer3DIcon(icon:Icons.settings,selected:true),label:s.settings),
          ]),
      ]),
    );
  }
}
