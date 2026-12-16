import 'dart:async';
import 'package:flutter/material.dart';
import '../core/brand.dart';

/// Shared modal presentation for finite foreground work. No estimated or
/// timer-generated completion percentages: null means progress is unknown.
/// The portal belongs to the current route; later dialogs and system pickers
/// keep their normal ordering. Hidden tabs must pass active=false.
class LoadingPopup extends StatefulWidget {
  const LoadingPopup({super.key,required this.active,required this.child,
    this.progress,this.title,this.detail});
  final bool active;
  final Widget child;
  final double? progress;
  final String? title,detail;
  @override State<LoadingPopup> createState()=>_LoadingPopupState();
}
class _LoadingPopupState extends State<LoadingPopup> {
  final _portal=OverlayPortalController();
  Timer? _delay;
  bool _visible=false;
  @override void initState(){super.initState();_sync();}
  @override void didUpdateWidget(covariant LoadingPopup old){
    super.didUpdateWidget(old);
    if(old.active!=widget.active)_sync();
  }
  void _sync(){
    _delay?.cancel();
    if(widget.active){
      // Prevent a distracting modal flash for quick local edits.
      _delay=Timer(const Duration(milliseconds:180),(){
        if(!mounted||!widget.active)return;
        setState(()=>_visible=true);
        WidgetsBinding.instance.addPostFrameCallback((_){
          if(mounted&&widget.active&&_visible&&Overlay.maybeOf(context)!=null&&!_portal.isShowing)_portal.show();
        });
      });
    }else{
      _visible=false;
      WidgetsBinding.instance.addPostFrameCallback((_){
        if(mounted&&!widget.active&&_portal.isShowing)_portal.hide();
      });
    }
  }
  @override void dispose(){_delay?.cancel();super.dispose();}
  Widget _modal(BuildContext context)=>Stack(fit:StackFit.expand,children:[
    const ModalBarrier(dismissible:false,color:Color(0x80102443)),
    SafeArea(child:Center(child:Padding(padding:const EdgeInsets.all(20),
      child:LoadingPopupCard(progress:widget.progress,title:widget.title,detail:widget.detail)))),
  ]);
  @override Widget build(BuildContext context){
    if(Overlay.maybeOf(context)==null){
      return Stack(fit:StackFit.passthrough,children:[
        widget.child,
        if(widget.active&&_visible)Positioned.fill(child:_modal(context)),
      ]);
    }
    return OverlayPortal(controller:_portal,child:widget.child,
      overlayChildBuilder:(context)=>widget.active&&_visible?_modal(context):const SizedBox.shrink());
  }
}

/// Also usable inside an existing dialog without creating a second overlay.
class LoadingPopupCard extends StatelessWidget {
  const LoadingPopupCard({super.key,this.progress,this.title,this.detail});
  final double? progress;
  final String? title,detail;
  static const _copy=<String,(String,String)>{
    'en':('Loading…','Please wait…'),
    'ar':('جاري التحميل…','يرجى الانتظار…'),
    'id':('Memuat…','Mohon tunggu…'),
    'hi':('लोड हो रहा है…','कृपया प्रतीक्षा करें…'),
    'pt':('Carregando…','Aguarde…'),
    'es':('Cargando…','Espera un momento…'),
    'vi':('Đang tải…','Vui lòng chờ…'),
    'bn':('লোড হচ্ছে…','অনুগ্রহ করে অপেক্ষা করুন…'),
    'tr':('Yükleniyor…','Lütfen bekleyin…'),
    'ur':('لوڈ ہو رہا ہے…','براہ کرم انتظار کریں…'),
    'th':('กำลังโหลด…','โปรดรอสักครู่…'),
    'fr':('Chargement…','Veuillez patienter…'),
    'de':('Wird geladen…','Bitte warten…'),
    'fil':('Naglo-load…','Mangyaring maghintay…'),
  };
  @override Widget build(BuildContext context){
    final language=Localizations.maybeLocaleOf(context)?.languageCode??'en';
    final copy=_copy[language]??_copy['en']!;
    final value=progress!=null&&progress!.isFinite?progress!.clamp(0.0,1.0).toDouble():null;
    final reduced=MediaQuery.disableAnimationsOf(context);
    return Semantics(container:true,liveRegion:true,label:title??copy.$1,
      child:Material(key:const Key('app-loading-popup'),color:Colors.white,
        elevation:12,borderRadius:BorderRadius.circular(24),clipBehavior:Clip.antiAlias,
        child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:320),
          child:SingleChildScrollView(child:Padding(padding:const EdgeInsets.fromLTRB(22,24,22,20),
            child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.stretch,children:[
              Center(child:SizedBox(width:106,height:106,child:Stack(alignment:Alignment.center,children:[
                Container(width:104,height:104,decoration:const BoxDecoration(shape:BoxShape.circle,
                  gradient:LinearGradient(colors:[Color(0xFFF1F6FF),Color(0xFFE0EEFF)]))),
                if(value!=null||!reduced)SizedBox(width:94,height:94,child:CircularProgressIndicator(
                  value:value,strokeWidth:6,color:Brand.blue,
                  backgroundColor:const Color(0xFFD6E4F6))),
                if(value!=null)Text('${(value*100).floor()}%',key:const Key('app-loading-percent'),
                  style:const TextStyle(color:Brand.navy,fontSize:26,fontWeight:FontWeight.w900))
                else const Icon(Icons.hourglass_top_rounded,color:Brand.blue,size:32),
              ]))),
              const SizedBox(height:16),
              Text(title??copy.$1,textAlign:TextAlign.center,
                style:const TextStyle(color:Brand.navy,fontSize:18,fontWeight:FontWeight.w800)),
              const SizedBox(height:7),
              Text(detail??copy.$2,textAlign:TextAlign.center,
                style:const TextStyle(color:Brand.muted,fontSize:13,height:1.4)),
              if(value!=null)...[
                const SizedBox(height:12),
                ClipRRect(borderRadius:BorderRadius.circular(6),child:LinearProgressIndicator(
                  value:value,minHeight:6,color:Brand.blue,backgroundColor:const Color(0xFFE5EDF7))),
              ],
            ]))))));
  }
}
