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
    widget.store.settings.serviceUpdatesConsent=updatesOptIn;
    widget.store.settings.introDone=true;
    await widget.store.saveSettings();
    await TelemetryService.sync(widget.store,widget.notifications);
    if(mounted)setState(()=>busy=false);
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

  @override Widget build(BuildContext context){
    final s=S(widget.store.settings.english);
    final headline=step==0?s.t('بياناتك مرة واحدة فقط','Your details, just once'):
      step==1?s.t('الفئة العمرية لحماية الخصوصية','Age group for privacy'):
      s.t('خليك على اطلاع 🔔','Stay in the loop 🔔');
    return Scaffold(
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
              return SingleChildScrollView(
                key:const Key('onboarding-accessibility-fallback'),
                physics:const ClampingScrollPhysics(),
                keyboardDismissBehavior:ScrollViewKeyboardDismissBehavior.onDrag,
                child:ConstrainedBox(constraints:BoxConstraints(minHeight:bounds.maxHeight),
                  child:Column(mainAxisAlignment:MainAxisAlignment.center,
                    crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                    Container(key:const Key('onboarding-premium-hero'),
                      padding:EdgeInsets.all(compact?10:16),
                      decoration:BoxDecoration(borderRadius:BorderRadius.circular(20),
                        gradient:const LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,
                          colors:[Color(0xFF102D61),Color(0xFF1759B8),Color(0xFF2176E7)])),
                      child:Row(children:[
                        if(step==0)Logo(size:compact?42:54) else Container(
                          width:compact?42:54,height:compact?42:54,
                          decoration:BoxDecoration(color:Colors.white24,borderRadius:BorderRadius.circular(14)),
                          child:Icon(step==1?Icons.shield_outlined:Icons.notifications_active_outlined,
                            color:Colors.white,size:26)),
                        const SizedBox(width:12),
                        Expanded(child:Text(headline,style:TextStyle(color:Colors.white,
                          fontSize:compact?17:21,height:1.2,fontWeight:FontWeight.w800))),
                      ])),
                    SizedBox(height:compact?10:16),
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
              if(busy)const LinearProgressIndicator(),
            ],
          ]),
        ),
      ))),
    );
  }
}
