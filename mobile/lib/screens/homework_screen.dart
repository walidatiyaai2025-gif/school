import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../core/brand.dart';
import '../services/notifications_service.dart';
import '../services/student_access_links.dart';
import '../services/homework_worksheet_pdf.dart';

/// Isolated homework experience. Does not change existing PDF tools or games.
class HomeworkScreen extends StatefulWidget {
  const HomeworkScreen({super.key,required this.english,required this.notifications,
    required this.active,this.accessToken,this.onAccessTokenHandled,this.onFocusChanged});
  final ValueChanged<bool>? onFocusChanged;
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
  int? selectedSubject;
  int _homeSection=0;
  bool? _reportedFocus;
  int _questionIndex=0;
  final Map<String,dynamic> answers={};
  final _quizScroll=ScrollController();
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
    code.dispose();password.dispose();_quizScroll.dispose();super.dispose();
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
      req.headers.set('X-SchoolPDF-Question-Types','2');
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
      selectedSubject=null;_questionIndex=0;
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
      if(mounted)setState((){detail=d;answers.clear();_questionIndex=0;});}
    on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText('تعذر فتح الواجب.','Failed to open homework.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> showAssignmentHistory(int id) async {
    if(busy)return;
    setState((){busy=true;error=null;});
    try {
      final current=await request('/assignments/'+id.toString());
      if(!mounted)return;
      final sub=current['submitted'] as Map?;
      if(sub==null){
        await showDialog<void>(context:context,builder:(dialogContext)=>AlertDialog(
          title:Text(labelText('كل المحاولات','All attempts')),
          content:Text(labelText('لم يتم تسليم أي محاولة لهذا الواجب حتى الآن.',
            'No attempts have been submitted for this assignment yet.')),
          actions:[TextButton(onPressed:()=>Navigator.of(dialogContext).pop(),
            child:Text(labelText('إغلاق','Close')))],
        ));
        return;
      }
      await showResultPopup({
        'score':sub['score']??'—','total':sub['total']??'—',
      },current);
    }on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText(
      'تعذر تحميل نتائج المحاولات.','Unable to load attempt results.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }

  Future<void> shareAssignmentPdf(int id) async {
    if(busy)return;
    setState((){busy=true;error=null;});
    try {
      final current=detail!=null && detail!['id']==id
        ? detail! : await request('/assignments/'+id.toString());
      await HomeworkWorksheetPdf.share(current,english:widget.english);
    }on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText(
      'تعذر إنشاء أو مشاركة ملف PDF للواجب.',
      'Could not create or share this assignment PDF.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }

  bool _completeAnswer(dynamic question) => isCompleteHomeworkAnswer(
    question, answers[question['id'].toString()]);

  void _goToQuestion(int index) {
    setState((){_questionIndex=index;error=null;});
    if(_quizScroll.hasClients)_quizScroll.jumpTo(0);
  }

  String _reviewAnswer(dynamic question,dynamic answer,{required bool correct}) {
    final type=(question['type']??'mcq').toString();
    final options=question['options'];
    if(type=='matching'){
      if(options is! Map)return '—';
      final left=(options['left'] as List?)??[];
      final right=(options['right'] as List?)??[];
      final order=correct?question['answer_key']:answer;
      if(order is! List)return '—';
      return List.generate(left.length,(i){
        final index=i<order.length ? order[i] : null;
        return left[i].toString()+' → '+
          (index is int && index>=0 && index<right.length ? right[index].toString() : '—');
      }).join('  |  ');
    }
    if(type=='ordering'){
      if(options is! List)return '—';
      final order=correct?question['answer_key']:answer;
      if(order is! List)return '—';
      return order.map((index)=>index is int && index>=0 && index<options.length
        ? options[index].toString() : '—').join(' → ');
    }
    if(options is! List)return '—';
    final choice=correct?question['correct_index']:answer;
    return choice is int && choice>=0 && choice<options.length
      ? options[choice].toString() : '—';
  }

  Future<void> submit() async {
    if(detail==null||busy)return;
    final questions=(detail!['questions'] as List?)??[];
    final missing=questions.indexWhere((q)=>!_completeAnswer(q));
    if(missing>=0){
      _goToQuestion(missing);
      setState(()=>error=labelText('السؤال رقم ${missing+1}: أكمل الإجابة دون تكرار الاختيارات.',
        'Question ${missing+1}: complete the answer without duplicate choices.'));
      return;
    }
    setState((){busy=true;error=null;});
    try{
      final id=detail!['id'] as int;
      final result=await request('/assignments/'+id.toString()+'/submit',method:'POST',
        payload:{'answers':answers});
      // A successful POST is already a committed attempt. A later GET failure
      // must never report that the submission failed or encourage a duplicate.
      if(!mounted)return;
      setState((){
        answers.clear();_questionIndex=0;
        detail=null;
        assignments=assignments.map((item)=>item['id']==id
          ? <String,dynamic>{...Map<String,dynamic>.from(item as Map),
              'submitted':true,'score':result['score'],'total':result['total'],
              'attempts_count':result['attempts_count'],
              'best_score':(num.tryParse('${item['best_score']}')??0)>(num.tryParse('${result['score']}')??0)
                ? item['best_score']:result['score']}
          : item).toList();
      });
      Map<String,dynamic> latest;
      try {
        latest=await request('/assignments/'+id.toString());
      }on SessionReplaced {return;}
      catch(_){
        if(mounted)await showResultPopup(result,{'attempts_count':result['attempts_count']});
        return;
      }
      if(mounted)setState(()=>detail=latest);
      try{await refresh();}on SessionReplaced{return;}catch(_){}
      if(mounted)await showResultPopup(result,latest);
    }on SessionReplaced{}
    catch(_){if(mounted)setState(()=>error=labelText(
      'فشل التسليم أو تم تسليم الواجب بالفعل.',
      'Submission failed or was already submitted.'));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> showResultPopup(Map<String,dynamic> result,Map<String,dynamic> current) async {
    if(!mounted)return;
    final attempts=(current['attempts'] as List?)??[];
    final submitted=current['submitted'] is Map ? (current['submitted'] as Map) : null;
    final questions=(current['questions'] as List?)??[];
    final previous=submitted?['answers'] as Map?;
    await showDialog<void>(context:context,builder:(dialogContext)=>AlertDialog(
      title:Text(labelText('نتيجة الواجب / الاختبار','Homework / quiz results')),
      content:SizedBox(width:440,child:SingleChildScrollView(child:Column(
        mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
          Text(labelText('درجتك: ','Your score: ')+
            result['score'].toString()+' / '+result['total'].toString(),
            style:const TextStyle(fontSize:22,fontWeight:FontWeight.bold,color:Brand.navy)),
          const SizedBox(height:8),
          Text(labelText('أفضل درجة: ','Best: ')+
            (current['best_score']??result['score']).toString()+' / '+result['total'].toString()),
          Text(labelText('إجمالي المحاولات: ','Attempts: ')+
            (current['attempts_count']??attempts.length).toString()),
          const Divider(),
          Text(labelText('كل المحاولات','All attempt results'),
            style:const TextStyle(fontWeight:FontWeight.bold)),
          for(final attempt in attempts)ListTile(dense:true,
            title:Text(labelText('محاولة ','Attempt ')+attempt['attempt_number'].toString()+
              ': '+attempt['score'].toString()+' / '+attempt['total'].toString()),
            subtitle:Text((attempt['submitted_at']??'').toString())),
          if(submitted!=null)ExpansionTile(
            title:Text(labelText('مراجعة إجابات آخر محاولة','Review latest answers')),
            children:[
              for(final q in questions)ListTile(
                dense:true,title:Text(q['body'].toString()),
                subtitle:Text(
                  (q['type']=='matching' && current['matching_breakdown'] is Map &&
                      (current['matching_breakdown'] as Map)[q['id'].toString()] is Map
                    ? (() {
                        final part=(current['matching_breakdown'] as Map)[q['id'].toString()] as Map;
                        return labelText('أزواج صحيحة: ','Correct pairs: ')+
                          part['correct_pairs'].toString()+' / '+part['total_pairs'].toString()+
                          labelText(' · درجة: ',' · Points: ')+
                          part['awarded'].toString()+' / '+part['possible'].toString()+'\n';
                      })()
                    : '')+
                  labelText('إجابتك: ','Your answer: ')+
                  _reviewAnswer(q,previous?[q['id'].toString()],correct:false)+
                  labelText('\nالصحيح: ','\nCorrect: ')+
                  _reviewAnswer(q,null,correct:true))),
            ]),
        ]))),
      actions:[TextButton(onPressed:()=>Navigator.of(dialogContext).pop(),
        child:Text(labelText('إغلاق','Close')))],
    ));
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
            color:Brand.navy,fontSize:19,fontWeight:FontWeight.w700)),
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
  Widget listView(){
    final subjects=<int,String>{};
    for(final item in assignments){
      if(item is Map){
        final id=item['subject_id'] is int ? item['subject_id'] as int : 0;
        subjects[id]=(item['subject_name']??'General').toString();
      }
    }
    return RefreshIndicator(onRefresh:refresh,
    child:ListView(padding:const EdgeInsets.all(8),children:[
      Row(children:[
        Expanded(child:Text(labelText('المواد الدراسية','Subjects'),
          style:const TextStyle(fontSize:23,fontWeight:FontWeight.w900,
            color:Brand.navy))),
        PopupMenuButton<String>(icon:const Icon(Icons.account_circle_outlined,color:Brand.blue),onSelected:(_)=>signOut(),itemBuilder:(_)=>[PopupMenuItem(value:'signout',child:Text(labelText('خروج','Sign out')))]),
      ]),
      Text((me?['name']??'').toString()+' • '+(me?['group']??'').toString(),
        style:const TextStyle(color:Brand.muted)),
      const SizedBox(height:8),
      if(selectedSubject==null)...[
        Row(children:[
          for(final item in [(subjects.length,labelText('المواد','Subjects')),(assignments.length,labelText('الواجبات','Assignments')),(notices.length,labelText('الإشعارات','Notifications'))])
            Expanded(child:Card(child:Padding(padding:const EdgeInsets.symmetric(vertical:8,horizontal:3),child:Column(children:[
              Text('${item.$1}',style:const TextStyle(fontSize:21,fontWeight:FontWeight.w700,color:Brand.blue)),
              Text(item.$2,style:const TextStyle(fontSize:11,color:Brand.muted),maxLines:1,overflow:TextOverflow.ellipsis),
            ])))),
        ]),
        const SizedBox(height:6),
        Row(children:[
          for(final item in [(0,labelText('المواد','Subjects')),(1,labelText('النتائج','Results')),(2,labelText('الإشعارات','Notifications'))])
            Expanded(child:TextButton(onPressed:()=>setState(()=>_homeSection=item.$1),style:TextButton.styleFrom(backgroundColor:_homeSection==item.$1?const Color(0xFFE8F0FF):Colors.transparent),child:Text(item.$2,maxLines:1,overflow:TextOverflow.ellipsis))),
        ]),
      ],
      if(!widget.notifications.permissionGranted)
        Card(child:ListTile(leading:const Icon(Icons.notifications_active_outlined,
          color:Brand.blue),title:Text(labelText('إشعارات الواجبات','Homework notifications')),
          trailing:TextButton(onPressed:enableNotifications,
            child:Text(labelText('تفعيل','Enable'))))),
      if(selectedSubject==null&&_homeSection==0)...[
        Text(labelText('موادي','My subjects'),style:const TextStyle(fontWeight:FontWeight.w700,color:Brand.navy)),
        for(final entry in subjects.entries)
          Card(child:ListTile(
            leading:const Icon(Icons.menu_book_outlined,color:Brand.blue),
            title:Text(entry.value),
            subtitle:Text(
              assignments.where((a)=>(a['subject_id'] is int ? a['subject_id'] : 0)==entry.key)
                .length.toString()+' '+labelText('واجب / اختبار','assignments / quizzes')),
            trailing:const Icon(Icons.chevron_right),
            onTap:()=>setState(()=>selectedSubject=entry.key))),
      ]else if(selectedSubject!=null)...[
        Row(children:[
          IconButton(onPressed:()=>setState(()=>selectedSubject=null),
            icon:const Icon(Icons.arrow_back,color:Brand.blue)),
          Expanded(child:Text(subjects[selectedSubject]??'General',
            style:const TextStyle(fontSize:19,fontWeight:FontWeight.bold,color:Brand.navy))),
        ]),
        for(final item in assignments)
          if((item['subject_id'] is int ? item['subject_id'] : 0)==selectedSubject)
            Card(child:Column(children:[
              ListTile(leading:const Icon(Icons.assignment_outlined,color:Brand.blue),
                title:Text((item['kind']=='quiz'?labelText('اختبار: ','Quiz: '):
                  labelText('واجب: ','Homework: '))+item['title'].toString()),
                subtitle:Text(
                  labelText('مرات الحل: ','Attempts: ')+(item['attempts_count']??0).toString()+
                  labelText(' · آخر درجة: ',' · Latest: ')+
                    (item['submitted']==true
                      ? item['score'].toString()+' / '+item['total'].toString() : '—')+
                  (item['submitted']==true
                    ? labelText(' · أفضل: ',' · Best: ')+(item['best_score']??item['score']).toString()
                    : labelText(' · لم يتم التسليم',' · Not submitted'))+
                  (item['can_retry']==true ? labelText(' · إعادة متاحة',' · Retry allowed') : '')),
                trailing:const Icon(Icons.chevron_right),
                onTap:()=>openAssignment(item['id'] as int)),
              Padding(padding:const EdgeInsetsDirectional.only(start:10,end:10,bottom:7),
                child:Wrap(alignment:WrapAlignment.end,spacing:8,runSpacing:4,children:[
                  TextButton.icon(
                    onPressed:busy ? null :
                      ()=>showAssignmentHistory(item['id'] as int),
                    icon:const Icon(Icons.bar_chart_outlined,size:19,color:Brand.green),
                    label:Text(labelText('كل النتائج','All attempts'))),
                  TextButton.icon(
                    onPressed:busy?null:()=>shareAssignmentPdf(item['id'] as int),
                    icon:const Icon(Icons.picture_as_pdf_outlined,color:Colors.red,size:22),
                    label:Text(labelText('PDF ومشاركة','PDF / Share'))),
                ])),
            ])),
      ],
      if(selectedSubject==null&&_homeSection==1)
        for(final item in assignments.where((a)=>a['submitted']==true))
          Card(child:ListTile(leading:const Icon(Icons.assessment_outlined,color:Brand.green),title:Text('${item['title']}'),
            subtitle:Text('${item['score']} / ${item['total']}'),trailing:const Icon(Icons.chevron_right),
            onTap:busy?null:()=>showAssignmentHistory(item['id'] as int))),
      if(assignments.isEmpty)Padding(padding:const EdgeInsets.all(20),
        child:Text(labelText('لا توجد واجبات منشورة.','No published homework yet.'))),
      const SizedBox(height:15),
      if(selectedSubject==null&&_homeSection!=1)Text(labelText('الإشعارات','Recent activity'),
        style:const TextStyle(fontSize:19,fontWeight:FontWeight.bold,
          color:Brand.navy)),
      if(selectedSubject==null&&_homeSection!=1)for(final notice in notices.take(_homeSection==2?notices.length:3))
        Card(child:ListTile(leading:const Icon(Icons.notifications_none,color:Brand.aqua),
          title:Text((notice[widget.english?'title_en':'title_ar']??'').toString()),
          subtitle:Text((notice[widget.english?'body_en':'body_ar']??'').toString()))),
    ]));
  }
  Widget quizView(){
    final current=detail!,questions=(current['questions'] as List?)??[];
    final submitted=current['submitted'];
    final previous=submitted is Map ? submitted['answers'] as Map? : null;
    final canSubmit=current['can_submit'] == true || (submitted==null && current['can_submit']!=false);
    final answered=questions.where((q)=>_completeAnswer(q)).length;
    final position=questions.isEmpty?0:_questionIndex.clamp(0,questions.length-1);
    return Column(children:[
      Expanded(child:ListView(controller:_quizScroll,padding:const EdgeInsets.all(14),children:[
      Row(children:[
        IconButton(onPressed:busy?null:(){setState(()=>detail=null);refresh();},
          icon:const Icon(Icons.arrow_back,color:Brand.blue)),
        Expanded(child:Text(current['title'].toString(),
          style:const TextStyle(fontSize:19,fontWeight:FontWeight.w900,
            color:Brand.navy)))]),
      if(current['allow_retakes']==true)
        Padding(padding:const EdgeInsets.symmetric(vertical:5),child:Text(
          labelText('المدرس يسمح بأكثر من محاولة','Teacher allows multiple attempts'),
          style:const TextStyle(color:Brand.green,fontWeight:FontWeight.bold))),
      if(canSubmit && questions.isNotEmpty)...[
        Wrap(spacing:12,runSpacing:6,children:[
          Text(labelText('السؤال ','Question ')+
            (position+1).toString()+' / '+questions.length.toString(),
            style:const TextStyle(fontWeight:FontWeight.bold)),
          Text(labelText('تم: ','Answered: ')+answered.toString(),
            style:const TextStyle(color:Brand.green,fontWeight:FontWeight.bold)),
          Text(labelText('باقي: ','Remaining: ')+(questions.length-answered).toString(),
            style:TextStyle(color:answered==questions.length?Brand.green:Colors.red.shade800,
              fontWeight:FontWeight.bold)),
        ]),
        const SizedBox(height:6),
        LinearProgressIndicator(value:answered/questions.length,color:Brand.green),
        const SizedBox(height:8),
      ],
      Align(alignment:AlignmentDirectional.centerEnd,child:IconButton(onPressed:busy?null:()=>shareAssignmentPdf(current['id'] as int),
        icon:const Icon(Icons.picture_as_pdf_outlined,color:Brand.blue),tooltip:labelText('واجب PDF للمشاركة أو الطباعة','Printable PDF / Share'))),
      if(submitted is Map)TextButton.icon(
        onPressed:()=>showResultPopup({
          'score':submitted['score'],'total':submitted['total']
        },current),
        icon:const Icon(Icons.assessment_outlined),
        label:Text(labelText('عرض كل النتائج','View all results'))),
      if(canSubmit)Card(child:Padding(padding:const EdgeInsets.all(12),child:Text(
        submitted is Map ? labelText('جاوب من جديد؛ المحاولة القديمة ودرجتها محفوظة.',
          'Answer again; previous attempts and grades are retained.') :
          labelText('جاوب على جميع الأسئلة للتسليم.',
            'Answer all questions before submitting.'),
        style:const TextStyle(color:Brand.muted)))),
      if(canSubmit && questions.isNotEmpty)
        Builder(builder:(context){
          final i=position;
          return GestureDetector(
            onHorizontalDragEnd:(details){
              final velocity=details.primaryVelocity??0;
              if(velocity.abs()<180)return;
              final forward=widget.english?velocity<0:velocity>0;
              if(!busy)_goToQuestion((position+(forward?1:-1)).clamp(0,questions.length-1));
            },
            child:Card(key:ValueKey(questions[i]['id']),child:Padding(padding:const EdgeInsets.all(12),child:Column(
          crossAxisAlignment:CrossAxisAlignment.start,children:[
            Text((i+1).toString()+'. '+questions[i]['body'].toString(),
              style:const TextStyle(fontWeight:FontWeight.bold)),
            if(questions[i]['type']=='matching') ...[
              Text(labelText('اختار الإجابة المقابلة لكل عنصر؛ كل إجابة مرة واحدة.',
                'Match every left item; use each answer only once.'),
                style:const TextStyle(color:Brand.muted)),
              for(int j=0;j<(questions[i]['options']['left'] as List).length;j++)
                Padding(padding:const EdgeInsets.symmetric(vertical:5),child:
                  Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                    Text(questions[i]['options']['left'][j].toString(),
                      style:const TextStyle(fontWeight:FontWeight.w700)),
                    DropdownButtonFormField<int>(
                      key:ValueKey('match-${questions[i]['id']}-$j-${answers[questions[i]['id'].toString()]}'),
                      isExpanded:true,
                      initialValue:answers[questions[i]['id'].toString()] is List &&
                            (answers[questions[i]['id'].toString()] as List).length>j
                        ? (answers[questions[i]['id'].toString()] as List)[j] as int?
                        : null,
                      hint:Text(labelText('اختر المقابل','Choose match')),
                      items:[
                        for(int k=0;k<(questions[i]['options']['right'] as List).length;k++)
                          DropdownMenuItem<int>(value:k,
                            enabled:matchingChoiceAvailable(answers[questions[i]['id'].toString()],j,k),
                            child:Text(questions[i]['options']['right'][k].toString())),
                      ],
                      onChanged:canSubmit&&!busy ? (int? value){
                        final id=questions[i]['id'].toString();
                        if(value!=null&&!matchingChoiceAvailable(answers[id],j,value))return;
                        final count=(questions[i]['options']['left'] as List).length;
                        final chosen=answers[id] is List
                          ? List<dynamic>.from(answers[id] as List)
                          : List<dynamic>.filled(count,null);
                        chosen[j]=value;
                        setState((){answers[id]=chosen;error=null;});
                      } : null,
                    ),
                  ])),
              TextButton.icon(
                onPressed:busy?null:()=>setState((){answers.remove(questions[i]['id'].toString());error=null;}),
                icon:const Icon(Icons.restart_alt),
                label:Text(labelText('مسح التوصيل وإعادة الاختيار','Clear matches and choose again'))),
            ] else if(questions[i]['type']=='ordering') ...[
              Text(labelText('رتب الجمل بالسهم لفوق أو لتحت.',
                'Move sentences up/down to arrange the correct order.'),
                style:const TextStyle(color:Brand.muted)),
              for(int slot=0;slot<(questions[i]['options'] as List).length;slot++)
                Builder(builder:(context){
                  final id=questions[i]['id'].toString();
                  final opts=(questions[i]['options'] as List);
                  final current=answers[id] is List
                    ? List<int>.from(answers[id] as List)
                    : List<int>.generate(opts.length,(n)=>n);
                  return Row(children:[
                    Text('${slot+1}. '),
                    Expanded(child:Text(opts[current[slot]].toString())),
                    IconButton(
                      tooltip:labelText('رفع الجملة','Move up'),
                      onPressed:canSubmit&&slot>0 ? (){
                        final updated=List<int>.from(current);
                        final temp=updated[slot-1];
                        updated[slot-1]=updated[slot];updated[slot]=temp;
                        setState(()=>answers[id]=updated);
                      } : null,
                      icon:const Icon(Icons.arrow_upward)),
                    IconButton(
                      tooltip:labelText('تنزيل الجملة','Move down'),
                      onPressed:canSubmit&&slot<current.length-1 ? (){
                        final updated=List<int>.from(current);
                        final temp=updated[slot+1];
                        updated[slot+1]=updated[slot];updated[slot]=temp;
                        setState(()=>answers[id]=updated);
                      } : null,
                      icon:const Icon(Icons.arrow_downward)),
                  ]);
                }),
              if(canSubmit)TextButton(
                onPressed:(){
                  final id=questions[i]['id'].toString();
                  final opts=questions[i]['options'] as List;
                  setState(()=>answers[id]=answers[id] is List
                    ? List<int>.from(answers[id] as List)
                    : List<int>.generate(opts.length,(n)=>n));
                },
                child:Text(labelText('تأكيد الترتيب الحالي','Confirm current order'))),
            ] else
              for(int j=0;j<(questions[i]['options'] as List).length;j++)
                RadioListTile<int>(dense:true,
                  title:Text(questions[i]['options'][j].toString()),
                  value:j,
                  groupValue:canSubmit ? answers[questions[i]['id'].toString()] as int?
                      : (previous == null ? null :
                        previous[questions[i]['id'].toString()] as int?),
                  onChanged:canSubmit ? (int? value) {
                    if(value!=null)setState(()=>
                      answers[questions[i]['id'].toString()]=value);
                  } : null,
                ),
          ]))));}),
      if(!canSubmit)Padding(padding:const EdgeInsets.all(10),child:Text(
        labelText('لا يمكن تسليم محاولة أخرى لهذا الواجب.',
          'No further submissions are allowed for this assignment.'),
        style:const TextStyle(color:Brand.muted))),
    ])),
    if(canSubmit && questions.isNotEmpty)
      Material(elevation:4,color:Theme.of(context).colorScheme.surface,
        child:Padding(padding:const EdgeInsets.fromLTRB(12,8,12,8),
          child:Column(mainAxisSize:MainAxisSize.min,children:[
            if(questions.length>1)SizedBox(height:42,child:ListView(scrollDirection:Axis.horizontal,children:[
              for(var i=0;i<questions.length;i++)Padding(padding:const EdgeInsetsDirectional.only(end:4),child:ChoiceChip(label:Text('${i+1}'),selected:i==position,
                backgroundColor:_completeAnswer(questions[i])?const Color(0xFFE1F5EB):const Color(0xFFF0F3F8),onSelected:busy?null:(_)=>_goToQuestion(i))),
            ])),
            if(questions.length>1)Row(children:[
              Expanded(child:OutlinedButton(
                key:const Key('homework-previous'),
                onPressed:!busy&&position>0?()=>_goToQuestion(position-1):null,
                child:Row(mainAxisAlignment:MainAxisAlignment.center,children:[
                  Icon(widget.english?Icons.chevron_left:Icons.chevron_right),
                  Flexible(child:Text(labelText('السؤال السابق','Previous question'),textAlign:TextAlign.center)),
                ]))),
              const SizedBox(width:8),
              Expanded(child:FilledButton(
                key:const Key('homework-next'),
                onPressed:!busy&&position<questions.length-1?()=>_goToQuestion(position+1):null,
                child:Row(mainAxisAlignment:MainAxisAlignment.center,children:[
                  Flexible(child:Text(labelText('السؤال التالي','Next question'),textAlign:TextAlign.center)),
                  Icon(widget.english?Icons.chevron_right:Icons.chevron_left),
                ]))),
            ]),
            if(position==questions.length-1)
              SizedBox(width:double.infinity,child:FilledButton(
                key:const Key('homework-submit'),
                style:FilledButton.styleFrom(backgroundColor:Brand.green),
                onPressed:busy?null:submit,
                child:busy?const SizedBox(width:20,height:20,child:CircularProgressIndicator(strokeWidth:2)):
                  Text(submitted is Map?labelText('تسليم محاولة جديدة','Submit another attempt'):
                    labelText('تسليم الواجب','Submit homework')))),
          ]))),
    ]);
  }
  @override Widget build(BuildContext context){
    final focus=widget.active&&detail!=null;
    if(_reportedFocus!=focus){_reportedFocus=focus;WidgetsBinding.instance.addPostFrameCallback((_){if(mounted&&_reportedFocus==focus)widget.onFocusChanged?.call(focus);});}
    return Directionality(
    textDirection:widget.english?TextDirection.ltr:TextDirection.rtl,
    child:Column(children:[
      if(error!=null)MaterialBanner(content:Text(error!),actions:[
        TextButton(onPressed:()=>setState(()=>error=null),
          child:Text(labelText('إغلاق','Dismiss')))]),
      Expanded(child:loading?const Center(child:CircularProgressIndicator())
        :token==null?loginView():detail==null?listView():quizView()),
    ]));
  }
}
/// Validate shape and bounds, not correctness: wrong answers are gradeable.
bool isCompleteHomeworkAnswer(dynamic question,dynamic answer) {
  final type=question['type']??'mcq';
  final options=question['options'];
  if(type=='matching'||type=='ordering'){
    final count=type=='matching'?(options['left'] as List).length:(options as List).length;
    final upper=type=='matching'?(options['right'] as List).length:count;
    return answer is List && answer.length==count &&
      answer.every((value)=>value is int&&value>=0&&value<upper) &&
      answer.toSet().length==count;
  }
  return options is List && answer is int && answer>=0 && answer<options.length;
}

bool matchingChoiceAvailable(dynamic selected,int row,int choice) {
  if(selected is! List)return true;
  for(var i=0;i<selected.length;i++){
    if(i!=row&&selected[i]==choice)return false;
  }
  return true;
}

class SessionReplaced implements Exception {const SessionReplaced();}
