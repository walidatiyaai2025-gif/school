import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../core/brand.dart';
import '../services/notifications_service.dart';
import '../services/student_access_links.dart';

/// Isolated homework experience. Does not change existing PDF tools or games.
class HomeworkScreen extends StatefulWidget {
  const HomeworkScreen({super.key,required this.english,required this.notifications,
    required this.active,this.accessToken,this.onAccessTokenHandled});
  final bool english,active;
  final String? accessToken;
  final VoidCallback? onAccessTokenHandled;
  final NotificationService notifications;
  @override State<HomeworkScreen> createState()=>_HomeworkScreenState();
}
class _HomeworkScreenState extends State<HomeworkScreen> with WidgetsBindingObserver {
  static const secure=FlutterSecureStorage();
  static const key='schoolpdf_homework_session_v1';
  static const api=String.fromEnvironment('SCHOOLPDF_API_BASE',
    defaultValue:'https://sclpdf.50sols.com/api');
  final code=TextEditingController(),password=TextEditingController();
  Timer? timer;
  String? token,error;
  bool busy=false,loading=true;
  int _loginGeneration=0;
  Map<String,dynamic>? me,detail;
  List<dynamic> assignments=[],notices=[];
  final Map<String,int> answers={};
  String labelText(String ar,String en)=>widget.english?en:ar;

  @override void initState(){
    super.initState();WidgetsBinding.instance.addObserver(this);
    if(widget.accessToken!=null) {
      redeemStudentLink(widget.accessToken!);
    } else {
      restore();
    }
    timer=Timer.periodic(const Duration(seconds:20),(_){
      if(widget.active&&token!=null&&!busy)checkSession();
    });
  }
  @override void didUpdateWidget(covariant HomeworkScreen old){
    super.didUpdateWidget(old);
    if(widget.accessToken!=null && widget.accessToken!=old.accessToken){
      redeemStudentLink(widget.accessToken!);
    } else if(widget.active&&!old.active&&token!=null){
      checkSession();
    }
  }
  @override void didChangeAppLifecycleState(AppLifecycleState state){
    if(state==AppLifecycleState.resumed&&widget.active&&token!=null)checkSession();
  }
  @override void dispose(){
    WidgetsBinding.instance.removeObserver(this);timer?.cancel();
    code.dispose();password.dispose();super.dispose();
  }
  Future<Map<String,dynamic>> request(String path,{String method='GET',
    Map<String,dynamic>? payload,bool authenticated=true}) async {
    final uri=Uri.parse(api+'/v1/homework'+path);
    if(uri.scheme!='https')throw const FormatException('HTTPS required');
    final client=HttpClient()..connectionTimeout=const Duration(seconds:8);
    try{
      final req=await client.openUrl(method,uri).timeout(const Duration(seconds:9));
      req.headers.set(HttpHeaders.acceptHeader,'application/json');
      req.headers.set(HttpHeaders.contentTypeHeader,'application/json');
      if(authenticated&&token!=null)req.headers.set(
        HttpHeaders.authorizationHeader,'Bearer '+token!);
      if(payload!=null)req.write(jsonEncode(payload));
      final response=await req.close().timeout(const Duration(seconds:12));
      final body=await utf8.decoder.bind(response).join()
        .timeout(const Duration(seconds:12));
      final data=(jsonDecode(body) as Map).cast<String,dynamic>();
      if(response.statusCode==401&&authenticated){
        await endSession(replaced:true);
        throw const SessionReplaced();
      }
      if(response.statusCode>=400)throw FormatException(
        data['message']?.toString()??'Request rejected');
      return data;
    } finally{client.close(force:true);}
  }
  Future<void> endSession({bool replaced=false}) async {
    try{await secure.delete(key:key);}catch(_){}
    token=null;
    if(mounted)setState((){
      me=null;detail=null;assignments=[];notices=[];answers.clear();
      error=replaced?labelText('تم تسجيل الدخول من جهاز أو متصفح آخر؛ انتهت جلستك هنا.',
       'A new login on another device ended this session.'):null;
    });
  }
  Future<void> restore() async {
    final generation=_loginGeneration;
    try{
      final saved=await secure.read(key:key);
      if(generation!=_loginGeneration)return;
      token=saved;
      if(token!=null)await refresh();
    }catch(_){
      if(mounted)setState(()=>error=labelText('تعذر الاتصال بالخادم.','Cannot reach server.'));
    }finally{if(mounted)setState(()=>loading=false);}
  }
  Future<void> redeemStudentLink(String secret) async {
    if(!StudentAccessLinks.isValidToken(secret))return;
    widget.onAccessTokenHandled?.call();
    final generation=++_loginGeneration;
    if(mounted)setState((){busy=true;loading=true;error=null;});
    try {
      final data=await request('/access',authenticated:false,method:'POST',
        payload:{'token':secret,'platform':Platform.isAndroid?'android':'ios'});
      final newToken=data['token']?.toString();
      if(newToken==null || newToken.isEmpty)throw const FormatException('Missing student session');
      if(generation!=_loginGeneration)return;
      await secure.write(key:key,value:newToken);
      token=newToken;
      answers.clear();
      detail=null;
      await refresh();
    }on SessionReplaced {
      // An independent login invalidated the short-lived session.
    }catch(_){
      if(generation!=_loginGeneration)return;
      if(mounted)setState(()=>error=labelText(
        'الرابط غير صالح أو انتهت صلاحيته أو اتستخدم قبل كده. اطلب رابطًا جديدًا من المدرس.',
        'This link expired, was revoked or has already been used. Ask your teacher for a new one.'));
      // Keep any previous valid session; a broken invitation must not erase it.
      await restore();
    }finally {
      if(mounted&&generation==_loginGeneration)setState((){busy=false;loading=false;});
    }
  }
  Future<void> checkSession() async {
    try{await request('/me');}
    on SessionReplaced { /* The old session is already cleared. */ }
    catch(_) { /* Offline errors must not log out a valid user. */ }
  }
  Future<void> registerNotifications() async {
    try{
      final fcm=await widget.notifications.getPushToken();
      if(fcm!=null&&token!=null)await request('/notifications/token',
        method:'POST',payload:{'opt_in':true,'fcm_token':fcm});
    }catch(_) { /* Notification delivery is optional. */ }
  }
  Future<void> refresh() async {
    if(token==null)return;
    final m=await request('/me');
    final a=await request('/assignments');
    final n=await request('/notifications');
    if(mounted)setState((){
      me=m;assignments=(a['assignments'] as List?)??[];
      notices=(n['notices'] as List?)??[];
    });
    await registerNotifications();
  }
  Future<void> signIn() async {
    if(busy)return;setState((){busy=true;error=null;});
    try{
      final result=await request('/login',authenticated:false,method:'POST',
        payload:{'code':code.text.trim(),'password':password.text,
          'platform':Platform.isAndroid?'android':'ios'});
      final value=result['token']?.toString();
      if(value==null||value.isEmpty)throw const FormatException('Missing token');
      await secure.write(key:key,value:value);token=value;password.clear();
      await refresh();
    }on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText(
      'تحقق من الكود والباسورد والاتصال.', 'Check your code, password and connection.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> signOut() async {
    try{if(token!=null)await request('/logout',method:'POST');}catch(_){}
    await endSession();
  }
  Future<void> openAssignment(int id) async {
    setState((){busy=true;error=null;});
    try{final d=await request('/assignments/'+id.toString());
      if(mounted)setState((){detail=d;answers.clear();});}
    on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText('تعذر فتح الواجب.','Failed to open homework.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> submit() async {
    if(detail==null||busy)return;
    final questions=(detail!['questions'] as List?)??[];
    if(answers.length!=questions.length){setState(()=>error=labelText(
      'جاوب على جميع الأسئلة.', 'Answer all the questions.'));return;}
    setState((){busy=true;error=null;});
    try{
      final id=detail!['id'] as int;
      await request('/assignments/'+id.toString()+'/submit',method:'POST',
        payload:{'answers':answers});
      final latest=await request('/assignments/'+id.toString());
      if(mounted)setState((){detail=latest;answers.clear();});
      await refresh();
    }on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText(
      'فشل التسليم أو تم تسليم الواجب بالفعل.',
      'Submission failed or was already submitted.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> enableNotifications() async {
    final granted=await widget.notifications.requestPermission();
    if(granted)await registerNotifications();
    if(mounted)setState(()=>error=granted?labelText('الإشعارات مفعلة.','Notifications enabled.'):
      labelText('الإشعارات غير مفعلة.','Notifications disabled.'));
  }
  Widget loginView()=>Center(child:SingleChildScrollView(
    padding:const EdgeInsets.all(16),child:ConstrainedBox(
      constraints:const BoxConstraints(maxWidth:440),
      child:Card(child:Padding(padding:const EdgeInsets.all(19),
        child:Column(mainAxisSize:MainAxisSize.min,children:[
          const Logo(size:58),const SizedBox(height:12),
          Text(labelText('الواجبات','Homework'),style:const TextStyle(
            color:Brand.navy,fontSize:23,fontWeight:FontWeight.w900)),
          const SizedBox(height:10),
          Text(labelText('ادخل بكود الطالب والباسورد من المدرس.',
            'Sign in using your teacher-issued code and password.'),
            textAlign:TextAlign.center),
          const SizedBox(height:14),
          TextField(controller:code,decoration:InputDecoration(
            labelText:labelText('كود الطالب','Student code'))),
          const SizedBox(height:12),
          TextField(controller:password,obscureText:true,decoration:InputDecoration(
            labelText:labelText('كلمة المرور','Password'))),
          const SizedBox(height:16),
          SizedBox(width:double.infinity,child:FilledButton(
            onPressed:busy?null:signIn,child:Text(labelText('دخول','Sign in')))),
          const SizedBox(height:8),
          Text(labelText('الدخول الجديد ينهي الجلسة القديمة تلقائيًا.',
            'A new login automatically signs out the previous device.'),
            textAlign:TextAlign.center,style:const TextStyle(
              fontSize:12,color:Brand.muted))
        ]))))));
  Widget listView()=>RefreshIndicator(onRefresh:refresh,
    child:ListView(padding:const EdgeInsets.all(14),children:[
      Row(children:[
        Expanded(child:Text(labelText('واجباتي','My homework'),
          style:const TextStyle(fontSize:23,fontWeight:FontWeight.w900,
            color:Brand.navy))),
        TextButton(onPressed:signOut,child:Text(labelText('خروج','Sign out'))),
      ]),
      Text((me?['name']??'').toString()+' • '+(me?['group']??'').toString(),
        style:const TextStyle(color:Brand.muted)),
      const SizedBox(height:12),
      if(!widget.notifications.permissionGranted)
        Card(child:ListTile(leading:const Icon(Icons.notifications_active_outlined,
          color:Brand.blue),title:Text(labelText('إشعارات الواجبات','Homework notifications')),
          trailing:TextButton(onPressed:enableNotifications,
            child:Text(labelText('تفعيل','Enable'))))),
      for(final item in assignments)
        Card(child:ListTile(leading:const Icon(Icons.assignment_outlined,
          color:Brand.blue),title:Text(item['title'].toString()),
          subtitle:Text(item['submitted']==true
            ? labelText('آخر درجة: ','Latest score: ')+item['score'].toString()+' / '+item['total'].toString()+
              labelText(' · أفضل: ',' · Best: ')+(item['best_score']??item['score']).toString()+
              labelText(' · محاولات: ',' · Attempts: ')+(item['attempts_count']??1).toString()+
              (item['can_retry']==true ? labelText(' · إعادة متاحة',' · Retry available') : '')
            : labelText('موعد التسليم: ','Due: ')+(item['due_at']??'—').toString()),
          trailing:const Icon(Icons.chevron_right),
          onTap:()=>openAssignment(item['id'] as int))),
      if(assignments.isEmpty)Padding(padding:const EdgeInsets.all(20),
        child:Text(labelText('لا توجد واجبات منشورة.','No published homework yet.'))),
      const SizedBox(height:15),
      Text(labelText('الإشعارات','Notifications'),
        style:const TextStyle(fontSize:19,fontWeight:FontWeight.bold,
          color:Brand.navy)),
      for(final notice in notices.take(10))
        ListTile(leading:const Icon(Icons.notifications_none,color:Brand.aqua),
          title:Text((notice[widget.english?'title_en':'title_ar']??'').toString()),
          subtitle:Text((notice[widget.english?'body_en':'body_ar']??'').toString())),
    ]));
  Widget quizView(){
    final current=detail!,questions=(current['questions'] as List?)??[];
    final submitted=current['submitted'];
    final previous=submitted is Map ? submitted['answers'] as Map? : null;
    final canSubmit=current['can_submit'] == true || (submitted==null && current['can_submit']!=false);
    final attempts=(current['attempts'] as List?)??[];
    return ListView(padding:const EdgeInsets.all(14),children:[
      Row(children:[
        IconButton(onPressed:(){setState(()=>detail=null);refresh();},
          icon:const Icon(Icons.arrow_back,color:Brand.blue)),
        Expanded(child:Text(current['title'].toString(),
          style:const TextStyle(fontSize:19,fontWeight:FontWeight.w900,
            color:Brand.navy)))]),
      if(current['allow_retakes']==true)
        Padding(padding:const EdgeInsets.symmetric(vertical:5),child:Text(
          labelText('المدرس يسمح بأكثر من محاولة','Teacher allows multiple attempts'),
          style:const TextStyle(color:Brand.green,fontWeight:FontWeight.bold))),
      if(submitted is Map)Card(child:Padding(padding:const EdgeInsets.all(12),
        child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Text(labelText('آخر درجة: ','Latest score: ')+
            submitted['score'].toString()+' / '+submitted['total'].toString(),
            style:const TextStyle(fontSize:16,fontWeight:FontWeight.bold)),
          const SizedBox(height:5),
          Text(labelText('أفضل درجة: ','Best score: ')+
            (current['best_score']??submitted['score']).toString()+
            ' / '+submitted['total'].toString()),
          Text(labelText('عدد المحاولات: ','Attempts: ')+
            (current['attempts_count']??1).toString()),
          if(attempts.isNotEmpty)ExpansionTile(
            title:Text(labelText('سجل نتائج المحاولات','Attempt results history')),
            children:[
              for(final attempt in attempts)ListTile(
                dense:true,
                title:Text(labelText('المحاولة ','Attempt ')+
                  attempt['attempt_number'].toString()+' · '+
                  attempt['score'].toString()+' / '+attempt['total'].toString()),
                subtitle:Text((attempt['submitted_at']??'').toString()),
              ),
            ]),
          ExpansionTile(
            title:Text(labelText('مراجعة إجابات المحاولة الأخيرة','Review latest answers')),
            children:[
              for(int i=0;i<questions.length;i++)ListTile(
                title:Text(questions[i]['body'].toString()),
                subtitle:Text(
                  labelText('إجابتك: ','Your answer: ')+
                  ((previous == null ? null : previous[questions[i]['id'].toString()]) is int
                    ? questions[i]['options'][previous![questions[i]['id'].toString()] as int].toString()
                    : '—')+
                  labelText(' · الصحيحة: ',' · Correct: ')+
                  questions[i]['options'][questions[i]['correct_index']].toString()),
              ),
            ]),
        ]))),
      if(canSubmit)Card(child:Padding(padding:const EdgeInsets.all(12),child:Text(
        submitted is Map ? labelText('جاوب من جديد؛ المحاولة القديمة ودرجتها محفوظة.',
          'Answer again; previous attempts and grades are retained.') :
          labelText('جاوب على جميع الأسئلة للتسليم.',
            'Answer all questions before submitting.'),
        style:const TextStyle(color:Brand.muted)))),
      for(int i=0;i<questions.length;i++)
        Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(
          crossAxisAlignment:CrossAxisAlignment.start,children:[
            Text((i+1).toString()+'. '+questions[i]['body'].toString(),
              style:const TextStyle(fontWeight:FontWeight.bold)),
            for(int j=0;j<(questions[i]['options'] as List).length;j++)
              RadioListTile<int>(dense:true,
                title:Text(questions[i]['options'][j].toString()),
                value:j,
                groupValue:canSubmit ? answers[questions[i]['id'].toString()]
                    : (previous == null ? null :
                      previous[questions[i]['id'].toString()] as int?),
                onChanged:canSubmit ? (int? value) {
                  if(value!=null)setState(()=>
                    answers[questions[i]['id'].toString()]=value);
                } : null,
              ),
          ]))),
      if(canSubmit)FilledButton(onPressed:busy?null:submit,
        child:Text(submitted is Map ?
          labelText('تسليم محاولة جديدة','Submit another attempt') :
          labelText('تسليم الواجب','Submit homework'))),
      if(!canSubmit)Padding(padding:const EdgeInsets.all(10),child:Text(
        labelText('لا يمكن تسليم محاولة أخرى لهذا الواجب.',
          'No further submissions are allowed for this assignment.'),
        style:const TextStyle(color:Brand.muted))),
    ]);
  }
  @override Widget build(BuildContext context)=>Directionality(
    textDirection:widget.english?TextDirection.ltr:TextDirection.rtl,
    child:Column(children:[
      if(error!=null)MaterialBanner(content:Text(error!),actions:[
        TextButton(onPressed:()=>setState(()=>error=null),
          child:Text(labelText('إغلاق','Dismiss')))]),
      Expanded(child:loading?const Center(child:CircularProgressIndicator())
        :token==null?loginView():detail==null?listView():quizView()),
    ]));
}
class SessionReplaced implements Exception {const SessionReplaced();}
