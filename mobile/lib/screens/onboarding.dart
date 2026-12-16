import '../widgets/loading_popup.dart';
import 'package:flutter/material.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../services/notifications_service.dart';
import '../widgets/brand_widgets.dart';
import '../widgets/language_toggle.dart';
import '../services/telemetry_service.dart';
import '../services/meta_attribution_service.dart';
import 'package:url_launcher/url_launcher.dart';

class OnboardingScreen extends StatefulWidget {
  const OnboardingScreen({super.key,required this.store,required this.notifications});
  final AppStore store;final NotificationService notifications;
  @override State<OnboardingScreen> createState()=>_OnboardingScreenState();
}
class _OnboardingScreenState extends State<OnboardingScreen> {
  late final TextEditingController name=TextEditingController(text:widget.store.settings.name);
  late final TextEditingController group=TextEditingController(text:widget.store.settings.schoolClass);
  late String level=widget.store.settings.level;
  late String age=widget.store.settings.ageGroup;
  int step=0;bool busy=false;
  bool analyticsAllowed=false;
  bool updatesOptIn=false;
  bool metaAllowed=false;
  @override void dispose(){name.dispose();group.dispose();super.dispose();}
  Future<void> _continue()async{
    if(name.text.trim().isEmpty || group.text.trim().isEmpty){
      feedback(context,S(widget.store.settings.english).t('أدخل الاسم والفصل','Complete your name and class'));return;
    }
    widget.store.settings
      ..name=name.text.trim()..schoolClass=group.text.trim()
      ..level=level..ageGroup=age..ageScreenCompleted=true..analyticsConsent=(age=='adult' && analyticsAllowed)
      ..metaAdsConsent=(age=='adult' && MetaAttributionService.available && metaAllowed);
    await widget.store.saveSettings();
    if(mounted)setState(()=>step=2);
  }
  Future<void> _finish({required bool request})async{
    if(busy)return;setState(()=>busy=true);
    if(request){
      try {await widget.notifications.requestPermission();}catch(_){
        if(mounted)feedback(context,S(widget.store.settings.english).t('يمكنك تفعيل الإشعارات لاحقًا من إعدادات الهاتف','You can enable notifications later in your device settings'));
      }
    }
    try{
      widget.store.settings.serviceUpdatesConsent=updatesOptIn;
      widget.store.settings.introDone=true;
      await widget.store.saveSettings();
      await TelemetryService.sync(widget.store,widget.notifications);
    }finally{if(mounted)setState(()=>busy=false);}
  }
  void _nextProfile() {
    if (name.text.trim().isEmpty || group.text.trim().isEmpty) {
      feedback(context,S(widget.store.settings.english).t('أدخل الاسم والفصل','Complete your name and class'));
      return;
    }
    FocusScope.of(context).unfocus();
    setState(()=>step=1);
  }

  InputDecoration _fieldDecoration(IconData icon, String label, {String? hint}) =>
    InputDecoration(labelText:label,hintText:hint,isDense:true,
      contentPadding:const EdgeInsets.symmetric(horizontal:12,vertical:13),
      prefixIcon:Icon(icon,color:Brand.muted,size:20),
      prefixIconConstraints:const BoxConstraints(minWidth:42,minHeight:44),
      filled:true,fillColor:const Color(0xFFF6F8FC),
      border:OutlineInputBorder(borderRadius:BorderRadius.circular(14),
        borderSide:const BorderSide(color:Color(0xFFE2E9F4))),
      enabledBorder:OutlineInputBorder(borderRadius:BorderRadius.circular(14),
        borderSide:const BorderSide(color:Color(0xFFE2E9F4))));

  Widget _panel(List<Widget> children) => Container(
    padding:const EdgeInsets.all(12),
    decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(20),
      border:Border.all(color:const Color(0xFFE3EAF4))),
    child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.stretch,children:children));

  Widget _consent({required bool value,required ValueChanged<bool?> onChanged,
    required String title,required String subtitle}) => CheckboxListTile(
      contentPadding:EdgeInsets.zero,controlAffinity:ListTileControlAffinity.leading,
      dense:true,visualDensity:VisualDensity.compact,value:value,onChanged:onChanged,
      title:Text(title,style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w700)),
      subtitle:Text(subtitle,style:const TextStyle(fontSize:11,height:1.3,color:Brand.muted)));

  Widget _feature(IconData icon,String label) => Expanded(
    child:Column(mainAxisAlignment:MainAxisAlignment.center,children:[
      Icon(icon,color:const Color(0xFFBDEEFF),size:19),
      const SizedBox(height:5),
      Flexible(child:Text(label,maxLines:2,overflow:TextOverflow.ellipsis,textAlign:TextAlign.center,
        style:const TextStyle(color:Colors.white,fontSize:11,height:1.15,fontWeight:FontWeight.w600))),
    ]));

  Widget _heroArtwork({required bool detailed}) {
    final symbol=step==1?Icons.shield_outlined:Icons.notifications_active_outlined;
    return ExcludeSemantics(child:Container(
      decoration:BoxDecoration(
        color:const Color(0x12FFFFFF),borderRadius:BorderRadius.circular(18),
        border:Border.all(color:const Color(0x20FFFFFF))),
      padding:const EdgeInsets.symmetric(horizontal:10,vertical:6),
      child:Row(children:[
        Expanded(flex:5,child:step==0?
          Image.asset('assets/branding/home_promo.webp',
            key:const Key('onboarding-feature-illustration'),fit:BoxFit.contain):
          Center(child:Icon(symbol,color:const Color(0xFFD9F2FF),size:detailed?58:36))),
        if(detailed)...[
          Container(width:1,height:52,color:const Color(0x24FFFFFF)),
          const SizedBox(width:6),
          Expanded(flex:4,child:CustomPaint(
            key:const Key('onboarding-feature-diagram'),
            painter:_OnboardingDiagram(step:step),child:const SizedBox.expand())),
        ],
      ]),
    ));
  }

  Widget _hero(S s,String headline,double height) {
    final scale=MediaQuery.textScalerOf(context).scale(14)/14;
    final detailed=height>=250&&scale<=1.25;
    final medium=height>=148&&scale<=1.25;
    final symbol=step==1?Icons.shield_outlined:Icons.notifications_active_outlined;
    final header=Row(crossAxisAlignment:CrossAxisAlignment.center,children:[
      const Logo(size:36),
      const SizedBox(width:10),
      Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
        if(medium)const Text('School PDF',style:TextStyle(color:Color(0xFFBDEEFF),
          fontSize:10,letterSpacing:.8,fontWeight:FontWeight.w700)),
        Text(headline,maxLines:2,overflow:TextOverflow.ellipsis,
          style:TextStyle(color:Colors.white,fontSize:detailed?21:18,height:1.18,fontWeight:FontWeight.w800)),
      ])),
    ]);
    return Container(
      key:const Key('onboarding-premium-hero'),
      height:height,clipBehavior:Clip.antiAlias,
      decoration:BoxDecoration(borderRadius:BorderRadius.circular(24),
        gradient:const LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,
          colors:[Color(0xFF10264D),Color(0xFF17458E),Color(0xFF2168D6)]),
        boxShadow:const [BoxShadow(color:Color(0x252168E9),blurRadius:16,offset:Offset(0,6))]),
      child:Stack(fit:StackFit.expand,children:[
        const PositionedDirectional(end:-86,top:-100,child:_HeroOrbit(size:245)),
        Padding(padding:EdgeInsets.all(detailed?16:12),
          child:detailed?Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
            header,
            const SizedBox(height:12),
            Expanded(child:_heroArtwork(detailed:true)),
            const SizedBox(height:10),
            if(step==0)Container(
              key:const Key('onboarding-feature-strip'),
              height:62,
              decoration:BoxDecoration(color:const Color(0x1FFFFFFF),
                borderRadius:BorderRadius.circular(14),border:Border.all(color:const Color(0x25FFFFFF))),
              padding:const EdgeInsets.symmetric(horizontal:6,vertical:5),
              child:Row(children:[
                _feature(Icons.document_scanner_outlined,s.camera),
                Container(width:1,height:32,color:const Color(0x26FFFFFF)),
                _feature(Icons.photo_library_outlined,s.gallery),
                Container(width:1,height:32,color:const Color(0x26FFFFFF)),
                _feature(Icons.picture_as_pdf_outlined,s.share),
              ]))
            else if(step==1)
              Row(children:[
                const Icon(Icons.lock_outline_rounded,color:Color(0xFFBDEEFF),size:17),
                const SizedBox(width:7),
                Expanded(child:Text(s.t('سياسة الخصوصية','Privacy policy'),maxLines:2,
                  overflow:TextOverflow.ellipsis,style:const TextStyle(color:Colors.white,fontSize:12))),
              ])
            else
              SizedBox(height:60,child:Row(children:[
                _feature(Icons.picture_as_pdf_outlined,s.pdfReadyBody),
                Container(width:1,height:32,color:const Color(0x26FFFFFF)),
                _feature(Icons.notifications_outlined,s.reminderBody),
              ])),
          ]):medium?Row(children:[
            Expanded(flex:5,child:header),
            const SizedBox(width:12),
            Expanded(flex:4,child:_heroArtwork(detailed:false)),
          ]):Row(children:[
            if(step==0)const Logo(size:38) else Icon(symbol,color:Colors.white,size:30),
            const SizedBox(width:10),
            Expanded(child:Text(headline,maxLines:3,overflow:TextOverflow.ellipsis,
              style:const TextStyle(color:Colors.white,fontSize:17,height:1.2,fontWeight:FontWeight.w800))),
          ])),
      ]),
    );
  }

  @override Widget build(BuildContext context){
    final s=S(widget.store.settings.english);
    final headline=step==0?s.t('بياناتك مرة واحدة فقط','Your details, just once'):
      step==1?s.t('الفئة العمرية لحماية الخصوصية','Age group for privacy'):
      s.t('خليك على اطلاع 🔔','Stay in the loop 🔔');
    return LoadingPopup(active:busy,child:Scaffold(
      backgroundColor:Brand.bg,
      appBar:AppBar(backgroundColor:Brand.bg,automaticallyImplyLeading:false,toolbarHeight:48,
        leading:step>0&&!busy?IconButton(icon:const Icon(Icons.arrow_back_rounded),
          tooltip:MaterialLocalizations.of(context).backButtonTooltip,
          onPressed:()=>setState(()=>step--)):null,
        title:const Text('School PDF',style:TextStyle(fontWeight:FontWeight.w800,fontSize:18)),
        actions:[LanguageToggle(store:widget.store,notifications:widget.notifications,onChanged:()=>setState((){}))]),
      body:SafeArea(child:Center(child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:480),
        child:Padding(padding:const EdgeInsets.fromLTRB(16,6,16,10),
          child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
            Row(children:[
              for(var i=0;i<3;i++)...[
                if(i>0)const SizedBox(width:6),
                Expanded(child:AnimatedContainer(duration:const Duration(milliseconds:200),height:4,
                  decoration:BoxDecoration(color:i<=step?Brand.blue:const Color(0xFFDCE5F3),
                    borderRadius:BorderRadius.circular(4)))),
              ],
              const SizedBox(width:8),
              Text('${step+1}/3',style:const TextStyle(color:Brand.muted,fontSize:12,fontWeight:FontWeight.w700)),
            ]),
            const SizedBox(height:8),
            // Natural height on standard screens: no scroll extent. Keep a
            // safety escape for the keyboard, tiny screens and large text.
            Expanded(child:LayoutBuilder(builder:(context,bounds){
              final compact=bounds.maxHeight<500;
              final textScale=MediaQuery.textScalerOf(context).scale(14)/14;
              // Reserve space for actual form content. The illustration uses
              // remaining height; the age screen is neutral, with no rewards.
              final reserve=step==0?290.0:step==1?
                (age=='adult'?(MetaAttributionService.available?340.0:245.0):148.0):220.0;
              final heroHeight=(bounds.maxHeight-reserve*textScale)
                .clamp(86.0,380.0).toDouble();
              return SingleChildScrollView(
                key:const Key('onboarding-accessibility-fallback'),
                physics:const ClampingScrollPhysics(),
                keyboardDismissBehavior:ScrollViewKeyboardDismissBehavior.onDrag,
                child:ConstrainedBox(constraints:BoxConstraints(minHeight:bounds.maxHeight),
                  child:Column(mainAxisAlignment:MainAxisAlignment.spaceBetween,
                    crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                    _hero(s,headline,heroHeight),
                    SizedBox(height:compact?8:12),
                    if(step==0)...[
                      _panel([
                        TextField(controller:name,textInputAction:TextInputAction.next,
                          textCapitalization:TextCapitalization.words,
                          decoration:_fieldDecoration(Icons.person_outline_rounded,s.name,
                            hint:s.t('الاسم الكامل','Full name'))),
                        const SizedBox(height:12),
                        DropdownButtonFormField<String>(initialValue:level,isExpanded:true,
                          decoration:_fieldDecoration(Icons.school_outlined,s.level),
                          items:['primary','middle','secondary','university','other'].map((x)=>
                            DropdownMenuItem(value:x,child:Text(s.grade(x),overflow:TextOverflow.ellipsis))).toList(),
                          onChanged:(x){if(x!=null)setState(()=>level=x);}),
                        const SizedBox(height:12),
                        TextField(controller:group,textInputAction:TextInputAction.done,
                          decoration:_fieldDecoration(Icons.groups_outlined,s.className,
                            hint:level=='university'?s.t('الفرقة الثالثة - محاسبة - B','Year 3 - Accounting - B'):
                              s.t('الصف السادس - A','Grade 6 - A'))),
                      ]),
                      const SizedBox(height:10),
                      InfoBanner(text:s.t('صورك وملفات PDF تظل على جهازك. لا يلزم إنشاء حساب.',
                        'Photos and PDFs stay on your device. No account is required.'),icon:Icons.verified_user_outlined),
                    ]else if(step==1)...[
                      _panel([
                        DropdownButtonFormField<String>(
                          key:const Key('onboarding-age-group'),
                          initialValue:const ['child','teen','adult'].contains(age)?age:null,
                          isExpanded:true,
                          decoration:_fieldDecoration(Icons.shield_outlined,s.t('الفئة العمرية لحماية الخصوصية','Age group for privacy')),
                          items:[
                            DropdownMenuItem(value:'child',child:Text(s.t('أقل من 13 سنة','Under 13'))),
                            DropdownMenuItem(value:'teen',child:Text(s.t('من 13 إلى 17 سنة','13 to 17'))),
                            DropdownMenuItem(value:'adult',child:Text(s.t('18 سنة فأكثر','18 or older'))),
                          ],
                          onChanged:(x){if(x!=null)setState((){age=x;if(x!='adult'){metaAllowed=false;analyticsAllowed=false;}});}),
                        if(age=='adult')...[
                          const SizedBox(height:8),
                          _consent(value:analyticsAllowed,onChanged:(v)=>setState(()=>analyticsAllowed=v??false),
                            title:s.t('أوافق على إحصاءات أجهزة مجهولة','Allow anonymous device analytics'),
                            subtitle:s.t('اختياري: نوع الجهاز وإصدار التطبيق والدولة التقريبية، بدون اسمك أو صورك.',
                              'Optional: device platform, version and approximate country; never your name or files.')),
                          if(MetaAttributionService.available)...[
                            const Divider(height:8),
                            _consent(value:metaAllowed,onChanged:(v)=>setState(()=>metaAllowed=v??false),
                              title:s.t('أوافق على قياس تثبيت التطبيق عبر Meta','Allow Meta app install measurement'),
                              subtitle:s.t('اختياري: قد ترسل Meta بيانات تقنية للتثبيت والإسناد الإعلاني. لا نرسل اسمك أو واجباتك أو ملفاتك.',
                                'Optional: Meta may receive technical installation and ad attribution data. No names, homework or PDFs are sent by School PDF.')),
                          ],
                        ],
                      ]),
                      const SizedBox(height:8),
                      TextButton.icon(onPressed:()=>launchUrl(Uri.https('sclpdf.50sols.com','/privacy',
                        {'lang':widget.store.settings.english?'en':'ar'}),mode:LaunchMode.externalApplication),
                        icon:const Icon(Icons.privacy_tip_outlined,size:18),label:Text(s.t('سياسة الخصوصية','Privacy policy'))),
                    ]else...[
                      _panel([
                        InfoBanner(text:s.t('فعّل إشعارات الجهاز لتصلك تنبيهات اكتمال PDF وتذكيرات الدراسة. يمكنك استخدام أدوات PDF حتى إذا رفضت الإذن.',
                          'Enable device notifications for completed PDFs and study reminders. PDF tools work even if you decline.'),
                          icon:Icons.notifications_none),
                        const SizedBox(height:8),
                        CheckboxListTile.adaptive(contentPadding:EdgeInsets.zero,value:updatesOptIn,
                          onChanged:busy?null:(v)=>setState(()=>updatesOptIn=v??false),
                          title:Text(s.t('أخبار الخدمة المهمة','Important service updates'))),
                      ]),
                    ],
                  ])),
              );
            })),
            const SizedBox(height:8),
            if(step<2)FilledButton(
              key:const Key('onboarding-next'),
              onPressed:step==0?_nextProfile:_continue,
              style:FilledButton.styleFrom(minimumSize:const Size.fromHeight(50),
                shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(16))),
              child:Row(mainAxisAlignment:MainAxisAlignment.center,children:[
                Flexible(child:Text(s.t('التالي','Continue'))),const SizedBox(width:8),
                const Icon(Icons.arrow_forward_rounded,size:20),
              ]))
            else...[
              FilledButton.icon(onPressed:busy?null:()=>_finish(request:true),
                style:FilledButton.styleFrom(minimumSize:const Size.fromHeight(50),
                  shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(16))),
                icon:const Icon(Icons.notifications_active),label:Text(s.t('تفعيل الإشعارات','Enable notifications'))),
              TextButton(onPressed:busy?null:()=>_finish(request:false),
                child:Text(s.t('ليس الآن — متابعة للتطبيق','Not now — continue to app'))),
            ],
          ]),
        ),
      ))),
    ));
  }
}

class _HeroOrbit extends StatelessWidget {
  const _HeroOrbit({required this.size});
  final double size;
  @override Widget build(BuildContext context)=>Container(width:size,height:size,
    decoration:BoxDecoration(shape:BoxShape.circle,
      color:const Color(0x0FFFFFFF),border:Border.all(color:const Color(0x22FFFFFF),width:2)));
}

/// Decorative feature illustration, not a chart of user statistics.
/// The three variants show document workflow, privacy and notifications.
class _OnboardingDiagram extends CustomPainter {
  const _OnboardingDiagram({required this.step});
  final int step;
  @override void paint(Canvas canvas,Size size){
    if(size.width<=0||size.height<=0)return;
    final scale=(size.width/120 < size.height/110?size.width/120:size.height/110);
    canvas.save();
    canvas.translate((size.width-120*scale)/2,(size.height-110*scale)/2);
    canvas.scale(scale);
    final card=Paint()..color=const Color(0x26FFFFFF);
    final line=Paint()..color=const Color(0x60FFFFFF)..style=PaintingStyle.stroke..strokeWidth=1.2;
    final aqua=Paint()..color=const Color(0xFF82E8FF)..strokeWidth=2.5..strokeCap=StrokeCap.round;
    final white=Paint()..color=Colors.white;
    void panel(Rect r){
      final rr=RRect.fromRectAndRadius(r,const Radius.circular(11));
      canvas.drawRRect(rr,card);canvas.drawRRect(rr,line);
    }
    void stroke(double x,double y,double w){
      canvas.drawLine(Offset(x,y),Offset(x+w,y),aqua);
    }
    if(step==0){
      panel(const Rect.fromLTWH(8,6,104,98));
      // An illustrative document, scan lines and conversion progress.
      canvas.drawRRect(RRect.fromRectAndRadius(const Rect.fromLTWH(23,17,34,46),const Radius.circular(5)),white);
      for(final y in [29.0,38.0,47.0]){
        canvas.drawLine(Offset(29,y),Offset(50,y),Paint()..color=const Color(0xFF5C9DF0)..strokeWidth=2..strokeCap=StrokeCap.round);
      }
      canvas.drawLine(const Offset(63,39),const Offset(91,39),aqua);
      canvas.drawLine(const Offset(91,39),const Offset(85,33),aqua);
      canvas.drawLine(const Offset(91,39),const Offset(85,45),aqua);
      for(var i=0;i<3;i++){
        canvas.drawRRect(RRect.fromRectAndRadius(Rect.fromLTWH(23.0+i*23,83.0-i*5,15,10.0+i*5),const Radius.circular(3)),
          Paint()..color=[const Color(0xFF75BBFF),const Color(0xFF7CE5F6),Colors.white][i]);
      }
      stroke(23,73,66);
    }else{
      for(var i=0;i<3;i++){
        final top=8.0+i*33;
        panel(Rect.fromLTWH(8,top,104,27));
        canvas.drawCircle(Offset(22,top+13),6,white);
        stroke(36,top+10,47.0-i*5);
        canvas.drawLine(Offset(36,top+17),Offset(66,top+17),line);
        if(step==1){
          canvas.drawLine(Offset(94,top+13),Offset(98,top+17),aqua);
          canvas.drawLine(Offset(98,top+17),Offset(104,top+9),aqua);
        }else{
          canvas.drawCircle(Offset(100,top+13),3,aqua);
        }
      }
    }
    canvas.restore();
  }
  @override bool shouldRepaint(covariant _OnboardingDiagram oldDelegate)=>oldDelegate.step!=step;
}
