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
    if(mounted)setState(()=>step=1);
  }
  Future<void> _finish({required bool request})async{
    if(busy)return;setState(()=>busy=true);
    if(request){
      try {await widget.notifications.requestPermission();}catch(_){
        if(mounted)feedback(context,S(widget.store.settings.english).t('يمكنك تفعيل الإشعارات لاحقًا من إعدادات الهاتف','You can enable notifications later in your device settings'));
      }
    }
    widget.store.settings.serviceUpdatesConsent=updatesOptIn;
    widget.store.settings.introDone=true;
    await widget.store.saveSettings();
    await TelemetryService.sync(widget.store,widget.notifications);
    if(mounted)setState(()=>busy=false);
  }
  Widget _fieldLabel(String label) => Padding(
    padding: const EdgeInsets.only(bottom: 6),
    child: Text(label, style: const TextStyle(color: Brand.navy,
      fontSize: 13, fontWeight: FontWeight.w700)),
  );

  InputDecoration _fieldDecoration(IconData icon, {String? hint}) =>
    InputDecoration(hintText: hint, prefixIcon: Icon(icon, color: Brand.muted, size: 20),
      filled: true, fillColor: const Color(0xFFF6F8FC),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: Color(0xFFE2E9F4))),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14),
        borderSide: const BorderSide(color: Color(0xFFE2E9F4))));

  @override Widget build(BuildContext context){
    final s=S(widget.store.settings.english);
    return Scaffold(
      backgroundColor: Brand.bg,
      appBar: AppBar(backgroundColor: Brand.bg, automaticallyImplyLeading: false,
        leading: step==1&&!busy ? IconButton(icon: const Icon(Icons.arrow_back_rounded),
          tooltip: MaterialLocalizations.of(context).backButtonTooltip,
          onPressed:()=>setState(()=>step=0)) : null,
        title: const Text('School PDF', style: TextStyle(fontWeight: FontWeight.w800,fontSize:18)),
        actions:[LanguageToggle(store:widget.store,notifications:widget.notifications,
          onChanged:()=>setState((){}))]),
      body:SafeArea(child:LayoutBuilder(builder:(context,bounds){
        final compact=bounds.maxHeight<620;
        return ListView(padding:EdgeInsets.fromLTRB(16,8,16,compact?16:24),children:[
          Center(child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:480),child:Column(
            crossAxisAlignment:CrossAxisAlignment.stretch,children:[
              Row(children:[
                for(var i=0;i<2;i++)...[
                  if(i>0)const SizedBox(width:6),
                  Expanded(child:AnimatedContainer(duration:const Duration(milliseconds:200),
                    height:4,decoration:BoxDecoration(
                      color:i<=step?Brand.blue:const Color(0xFFDCE5F3),
                      borderRadius:BorderRadius.circular(4)))),
                ],
                const SizedBox(width:10),
                Text('${step+1}/2',style:const TextStyle(color:Brand.muted,fontWeight:FontWeight.w700,fontSize:12)),
              ]),
              const SizedBox(height:12),
              Container(key:const Key('onboarding-premium-hero'),
                padding:EdgeInsets.all(compact?16:22),
                decoration:BoxDecoration(borderRadius:BorderRadius.circular(24),
                  gradient:const LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,
                    colors:[Color(0xFF102D61),Color(0xFF1759B8),Color(0xFF2176E7)])),
                child:Row(children:[
                  if(step==0)const Logo(size:58) else Container(width:58,height:58,
                    decoration:BoxDecoration(color:Colors.white24,borderRadius:BorderRadius.circular(18)),
                    child:const Icon(Icons.notifications_active_outlined,color:Colors.white,size:30)),
                  const SizedBox(width:14),
                  Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                    Text(step==0?s.t('بياناتك مرة واحدة فقط','Your details, just once'):
                      s.t('خليك على اطلاع 🔔','Stay in the loop 🔔'),
                      style:const TextStyle(color:Colors.white,fontSize:21,height:1.2,fontWeight:FontWeight.w800)),
                    const SizedBox(height:5),
                    Text('School PDF',style:const TextStyle(color:Color(0xFFD7E8FF),fontSize:12,fontWeight:FontWeight.w600)),
                  ])),
                ])),
              const SizedBox(height:14),
              if(step==0)...[
                Container(padding:const EdgeInsets.all(16),
                  decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(20),
                    border:Border.all(color:const Color(0xFFE3EAF4))),
                  child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                    _fieldLabel(s.name),
                    TextField(controller:name,textInputAction:TextInputAction.next,
                      textCapitalization:TextCapitalization.words,
                      decoration:_fieldDecoration(Icons.person_outline_rounded,hint:s.t('الاسم الكامل','Full name'))),
                    const SizedBox(height:12),
                    _fieldLabel(s.level),
                    DropdownButtonFormField<String>(initialValue:level,isExpanded:true,
                      decoration:_fieldDecoration(Icons.school_outlined),
                      items:['primary','middle','secondary','university','other']
                        .map((x)=>DropdownMenuItem(value:x,child:Text(s.grade(x),overflow:TextOverflow.ellipsis))).toList(),
                      onChanged:(x){if(x!=null)setState(()=>level=x);}),
                    const SizedBox(height:12),
                    _fieldLabel(s.className),
                    TextField(controller:group,textInputAction:TextInputAction.done,
                      decoration:_fieldDecoration(Icons.groups_outlined,hint:level=='university'
                        ?s.t('الفرقة الثالثة - محاسبة - B','Year 3 - Accounting - B')
                        :s.t('الصف السادس - A','Grade 6 - A'))),
                    const SizedBox(height:16),
                    _fieldLabel(s.t('الفئة العمرية لحماية الخصوصية','Age group for privacy')),
                    // Neutral age screen: equal choices, no adult default or
                    // reward. Unselected remains unknown and consent stays off.
                    DropdownButtonFormField<String>(
                      key:const Key('onboarding-age-group'),
                      initialValue:const ['child','teen','adult'].contains(age)?age:null,
                      isExpanded:true,
                      decoration:_fieldDecoration(Icons.shield_outlined),
                      hint:Text(s.t('الفئة العمرية لحماية الخصوصية','Age group for privacy'),overflow:TextOverflow.ellipsis),
                      items:[
                        DropdownMenuItem(value:'child',child:Text(s.t('أقل من 13 سنة','Under 13'))),
                        DropdownMenuItem(value:'teen',child:Text(s.t('من 13 إلى 17 سنة','13 to 17'))),
                        DropdownMenuItem(value:'adult',child:Text(s.t('18 سنة فأكثر','18 or older'))),
                      ],onChanged:(x){if(x!=null)setState((){age=x;if(x!='adult'){metaAllowed=false;analyticsAllowed=false;}});}),
                  ])),
                if(age=='adult') CheckboxListTile(
                  value:analyticsAllowed,
                  onChanged:(v)=>setState(()=>analyticsAllowed=v??false),
                  title:Text(s.t('أوافق على إحصاءات أجهزة مجهولة','Allow anonymous device analytics')),
                  subtitle:Text(s.t('اختياري: نوع الجهاز وإصدار التطبيق والدولة التقريبية، بدون اسمك أو صورك.',
                    'Optional: device platform, version and approximate country; never your name or files.')),
                ),
                if(age=='adult' && MetaAttributionService.available) CheckboxListTile(
                  value:metaAllowed,
                  onChanged:(v)=>setState(()=>metaAllowed=v??false),
                  title:Text(s.t('أوافق على قياس تثبيت التطبيق عبر Meta','Allow Meta app install measurement')),
                  subtitle:Text(s.t('اختياري: قد ترسل Meta بيانات تقنية للتثبيت والإسناد الإعلاني. لا نرسل اسمك أو واجباتك أو ملفاتك.','Optional: Meta may receive technical installation and ad attribution data. No names, homework or PDFs are sent by School PDF.')),
                ),
                const SizedBox(height:12),
                InfoBanner(text:s.t('صورك وملفات PDF تظل على جهازك. لا يلزم إنشاء حساب.',
                  'Photos and PDFs stay on your device. No account is required.'),
                  icon:Icons.verified_user_outlined),
                const SizedBox(height:14),
                FilledButton(onPressed:_continue,style:FilledButton.styleFrom(
                  minimumSize:const Size.fromHeight(52),shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(16))),
                  child:Row(mainAxisAlignment:MainAxisAlignment.center,children:[
                    Flexible(child:Text(s.t('التالي','Continue'))),const SizedBox(width:8),
                    const Icon(Icons.arrow_forward_rounded,size:20),
                  ])),
                TextButton.icon(onPressed:()=>launchUrl(Uri.https('sclpdf.50sols.com','/privacy',{'lang':widget.store.settings.english?'en':'ar'}),mode:LaunchMode.externalApplication),
                  icon:const Icon(Icons.privacy_tip_outlined,size:18),label:Text(s.t('سياسة الخصوصية','Privacy policy'))),
              ]else...[
                Container(padding:const EdgeInsets.all(16),
                  decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(20),
                    border:Border.all(color:const Color(0xFFE3EAF4))),
                  child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                    InfoBanner(text:s.t('فعّل إشعارات الجهاز لتصلك تنبيهات اكتمال PDF وتذكيرات الدراسة. يمكنك استخدام أدوات PDF حتى إذا رفضت الإذن.',
                      'Enable device notifications for completed PDFs and study reminders. PDF tools work even if you decline.'),
                      icon:Icons.notifications_none),
                    const SizedBox(height:12),
                    CheckboxListTile.adaptive(contentPadding:EdgeInsets.zero,value:updatesOptIn,
                      onChanged:busy?null:(v)=>setState(()=>updatesOptIn=v??false),
                      title:Text(s.t('أخبار الخدمة المهمة','Important service updates'))),
                  ])),
                const SizedBox(height:16),
                FilledButton.icon(onPressed:busy?null:()=>_finish(request:true),
                  style:FilledButton.styleFrom(minimumSize:const Size.fromHeight(52),
                    shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(16))),
                  icon:const Icon(Icons.notifications_active),label:Text(s.t('تفعيل الإشعارات','Enable notifications'))),
                const SizedBox(height:8),
                TextButton(onPressed:busy?null:()=>_finish(request:false),
                  child:Text(s.t('ليس الآن — متابعة للتطبيق','Not now — continue to app'))),
                if(busy)const LinearProgressIndicator(),
              ],
            ],
          ))),
        ]);
      })),
    );
  }
}
