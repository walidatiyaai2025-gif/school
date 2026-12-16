import '../widgets/loading_popup.dart';
import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../core/brand.dart';
import '../widgets/motion_fx.dart';
import '../services/practice_draft_store.dart';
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
  Timer? timer,_restoreDeadline;
  Completer<String?>? _restoreResult;
  void _cancelRestore(){
    _restoreDeadline?.cancel();_restoreDeadline=null;
    final pending=_restoreResult;_restoreResult=null;
    if(pending!=null&&!pending.isCompleted)pending.complete(null);
  }
  Future<String?> _readRestoredSession()async{
    _cancelRestore();
    final pending=Completer<String?>();_restoreResult=pending;
    final deadline=Timer(const Duration(seconds:5),(){
      if(!pending.isCompleted)pending.completeError(TimeoutException('Session restore timed out'));
    });
    _restoreDeadline=deadline;
    unawaited(secure.read(key:key).then<void>((value){
      if(!pending.isCompleted)pending.complete(value);
    },onError:(Object error,StackTrace stack){
      if(!pending.isCompleted)pending.completeError(error,stack);
    }));
    try{return await pending.future;}finally{
      deadline.cancel();
      if(identical(_restoreResult,pending)){_restoreResult=null;_restoreDeadline=null;}
    }
  }
  String? token,error;
  bool busy=false,loading=true;
  bool _refreshing=false;
  int _refreshStep=0;
  int _loginGeneration=0;
  Map<String,dynamic>? me,detail;
  List<dynamic> assignments=[],notices=[];
  int? selectedSubject;
  int _homeSection=0;
  bool? _reportedFocus;
  int _questionIndex=0;
  final Map<String,dynamic> answers={};
  final _quizScroll=ScrollController();
  DateTime? _startedAt;
  Future<void> _draftTail=Future.value();
  String? _activeDraftKey;
  bool _canSubmit(Map current)=>current['can_submit']==true||(current['submitted']==null&&current['can_submit']!=false);
  int get _elapsedSeconds=>_startedAt==null?0:DateTime.now().toUtc().difference(_startedAt!).inSeconds.clamp(0,2147483647).toInt();
  String? _draftKey(Map current){
    final student=me?['id'];if(student==null)return null;
    return 'schoolpdf_homework_draft_v1_${student}_${current['id']}_${(current['attempts_count'] as num? ?? 0).toInt()+1}';
  }
  String _questionSignature(List questions)=>jsonEncode([for(final q in questions)[q['id'],q['type'],q['options']]]);
  Future<void> _saveHomeworkDraft(){
    final current=detail,k=_activeDraftKey;if(current==null||k==null||!_canSubmit(current))return Future.value();
    final snapshot=jsonEncode({'signature':_questionSignature(current['questions'] as List? ?? []),'answers':answers,'position':_questionIndex,'started':_startedAt?.millisecondsSinceEpoch});
    _draftTail=_draftTail.then((_)async{try{await secure.write(key:k,value:snapshot);}catch(_){debugPrint('Homework draft storage unavailable');}});
    return _draftTail;
  }
  Future<void> _closeAssignment()async{
    if(busy)return;
    setState(()=>busy=true);
    try{
      await _saveHomeworkDraft();if(!mounted)return;
      setState((){detail=null;_activeDraftKey=null;_startedAt=null;answers.clear();_questionIndex=0;});
      try{await refresh();}catch(_){}
    }finally{if(mounted)setState(()=>busy=false);}
  }
  void _answerAndAdvance(List questions,int index,dynamic value,{bool advance=true}){
    if(busy||detail==null||index!=_questionIndex)return;
    final q=questions[index];
    final id=q['id'].toString();
    setState((){answers[id]=value;error=null;if(advance&&_completeAnswer(q)&&index<questions.length-1)_questionIndex=index+1;});
    if(_questionIndex!=index&&_quizScroll.hasClients)_quizScroll.jumpTo(0);
    unawaited(_saveHomeworkDraft());
  }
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
    WidgetsBinding.instance.removeObserver(this);timer?.cancel();_cancelRestore();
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
      me=null;detail=null;assignments=[];notices=[];answers.clear();_activeDraftKey=null;_startedAt=null;
      selectedSubject=null;_questionIndex=0;
      error=replaced?labelText('تم تسجيل الدخول من جهاز أو متصفح آخر؛ انتهت جلستك هنا.',
       'A new login on another device ended this session.'):null;
    });
  }
  Future<void> restore() async {
    final generation=_loginGeneration;
    try{
      final saved=await _readRestoredSession();
      if(!mounted||generation!=_loginGeneration)return;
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
      detail=null;_activeDraftKey=null;_startedAt=null;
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
    if(token==null||_refreshing)return;
    if(mounted)setState((){_refreshing=true;_refreshStep=0;});
    try{
      final m=await request('/me');
      if(mounted)setState(()=>_refreshStep=1);
      final a=await request('/assignments');
      if(mounted)setState(()=>_refreshStep=2);
      final n=await request('/notifications');
      if(mounted)setState((){
        me=m;assignments=(a['assignments'] as List?)??[];
        notices=(n['notices'] as List?)??[];
        _refreshStep=3;
      });
      await registerNotifications();
    }finally{if(mounted)setState((){_refreshing=false;_refreshStep=0;});}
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
    if(busy)return;
    setState((){busy=true;error=null;});
    try{
      final d=await request('/assignments/$id');
      final k=_canSubmit(d)?_draftKey(d):null;
      final questions=d['questions'] as List? ?? [];
      Map? saved;
      if(k!=null){try{await _draftTail;final raw=await secure.read(key:k);final decoded=raw==null?null:jsonDecode(raw);if(decoded is Map&&decoded['signature']==_questionSignature(questions))saved=decoded;}catch(_){}}
      if(!mounted)return;
      final started=saved?['started'];
      setState((){
        detail=d;answers.clear();_questionIndex=0;_activeDraftKey=k;
        _startedAt=k==null?null:started is int&&started>0&&started<=DateTime.now().millisecondsSinceEpoch?DateTime.fromMillisecondsSinceEpoch(started,isUtc:true):DateTime.now().toUtc();
        if(saved!=null&&questions.isNotEmpty){
          if(saved['answers'] is Map)answers.addAll(PracticeDraftStore.validAnswers(questions,saved['answers'] as Map));
          _questionIndex=(saved['position'] is int?saved['position'] as int:0).clamp(0,questions.length-1).toInt();
        }
      });
      await _saveHomeworkDraft();
    }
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
    unawaited(_saveHomeworkDraft());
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
    if(detail==null||busy||!_canSubmit(detail!))return;
    final questions=(detail!['questions'] as List?)??[];
    final missing=questions.indexWhere((q)=>!_completeAnswer(q));
    if(missing>=0){
      _goToQuestion(missing);
      setState(()=>error=labelText('السؤال رقم ${missing+1}: أكمل الإجابة دون تكرار الاختيارات.',
        'Question ${missing+1}: complete the answer without duplicate choices.'));
      return;
    }
    if(questions.isEmpty)return;
    final current=detail!,id=current['id'] as int,k=_activeDraftKey;
    final seconds=_elapsedSeconds;
    final payload=Map<String,dynamic>.from(answers);
    setState((){busy=true;error=null;});
    final minimum=Future<void>.delayed(const Duration(seconds:5));
    Future<Map<String,dynamic>?> grade()async{
      try{
        await _saveHomeworkDraft();
        final result=await request('/assignments/$id/submit',method:'POST',payload:{'answers':payload});
        // A successful POST is authoritative. Never retry it because a later GET failed.
        if(k!=null){try{await _draftTail;await secure.delete(key:k);await secure.write(key:'${k}_duration',value:'$seconds');}catch(_){}}
        if(mounted)setState((){
          answers.clear();_questionIndex=0;detail=null;_startedAt=null;_activeDraftKey=null;
          assignments=assignments.map((item)=>item['id']==id
            ? <String,dynamic>{...Map<String,dynamic>.from(item as Map),
                'submitted':true,'score':result['score'],'total':result['total'],
                'attempts_count':result['attempts_count'],
                'best_score':(num.tryParse('${item['best_score']}')??0)>(num.tryParse('${result['score']}')??0)?item['best_score']:result['score']}
            : item).toList();
        });
        Map<String,dynamic> latest={'attempts_count':result['attempts_count']};
        try{latest=await request('/assignments/$id');}on SessionReplaced{}catch(_){}
        try{if(token!=null)await refresh();}catch(_){}
        await minimum;
        return {'result':result,'current':latest,'seconds':seconds};
      }on SessionReplaced{return null;}
      catch(_){if(mounted)setState(()=>error=labelText('فشل التسليم أو تم تسليم الواجب بالفعل.','Submission failed or was already submitted.'));return null;}
    }
    final grading=grade();
    try{
      if(mounted)await _showHomeworkResult(grading);
      await grading;
    }finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> _showHomeworkResult(Future<Map<String,dynamic>?> grading)async{
    if(!mounted)return;
    await showDialog<void>(context:context,barrierDismissible:false,
      builder:(context)=>Directionality(textDirection:widget.english?TextDirection.ltr:TextDirection.rtl,
        child:_HomeworkResultDialog(grading:grading,translate:labelText,reviewAnswer:_reviewAnswer)));
  }
  Future<void> showResultPopup(Map<String,dynamic> result,Map<String,dynamic> current) async {
    int? seconds;
    final student=me?['id'],assignment=current['id'],attempt=current['attempts_count'];
    if(student!=null&&assignment!=null&&attempt is num&&attempt>0){
      try{seconds=int.tryParse(await secure.read(key:'schoolpdf_homework_draft_v1_${student}_${assignment}_${attempt.toInt()}_duration')??'');}catch(_){}
    }
    if(!mounted)return;
    await _showHomeworkResult(Future.value({'result':result,'current':current,'seconds':seconds}));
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
      MotionReveal(order:0,distance:8,fromScale:1,child:Container(padding:const EdgeInsets.all(12),decoration:BoxDecoration(borderRadius:BorderRadius.circular(18),gradient:const LinearGradient(colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),child:Row(children:[
        const Icon(Icons.school_rounded,color:Color(0xFF9FE8FF),size:34),const SizedBox(width:12),
        Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Text('${me?['name']??''}',style:const TextStyle(color:Colors.white,fontSize:19,fontWeight:FontWeight.w800)),
          Text('${me?['group']??''}',style:const TextStyle(color:Color(0xFFD6E7FF),fontSize:12)),
        ])),
        PopupMenuButton<String>(icon:const Icon(Icons.account_circle_outlined,color:Colors.white),onSelected:(_)=>signOut(),itemBuilder:(_)=>[PopupMenuItem(value:'signout',child:Text(labelText('خروج','Sign out')))]),
      ]))),
      const SizedBox(height:8),
      if(selectedSubject==null)...[
        IntrinsicHeight(child:Row(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
          for(final item in [(subjects.length,labelText('المواد','Subjects'),Icons.menu_book_outlined,Brand.blue),(assignments.length,labelText('الواجبات','Assignments'),Icons.assignment_outlined,const Color(0xFF166534)),(notices.length,labelText('الإشعارات','Notifications'),Icons.notifications_outlined,const Color(0xFF92400E))])
            Expanded(child:Padding(padding:const EdgeInsets.symmetric(horizontal:2),child:Container(padding:const EdgeInsets.symmetric(vertical:9,horizontal:3),decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(13),border:Border.all(color:const Color(0xFFE0E8F4))),child:Column(mainAxisAlignment:MainAxisAlignment.center,children:[
              Icon(item.$3,color:item.$4,size:21),const SizedBox(height:4),Text('${item.$1}',style:TextStyle(fontSize:21,fontWeight:FontWeight.w800,color:item.$4)),
              Text(item.$2,textAlign:TextAlign.center,style:const TextStyle(fontSize:11,color:Brand.navy,fontWeight:FontWeight.w600),maxLines:2),
            ])))),
        ])),
        const SizedBox(height:6),
        Container(padding:const EdgeInsets.all(4),decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(14),border:Border.all(color:const Color(0xFFE0E8F4))),
          child:Row(children:[
            for(final item in [(0,labelText('المواد','Subjects'),Icons.school_outlined),(1,labelText('النتائج','Results'),Icons.bar_chart_rounded),(2,labelText('الإشعارات','Notifications'),Icons.notifications_none_rounded)])
              Expanded(child:Semantics(selected:_homeSection==item.$1,button:true,child:Material(color:Colors.transparent,child:InkWell(
                onTap:()=>setState(()=>_homeSection=item.$1),borderRadius:BorderRadius.circular(10),
                child:AnimatedContainer(duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:180),
                  padding:const EdgeInsets.symmetric(vertical:7,horizontal:2),
                  decoration:BoxDecoration(color:_homeSection==item.$1?const Color(0xFFE8F1FF):Colors.transparent,borderRadius:BorderRadius.circular(10)),
                  child:Column(mainAxisSize:MainAxisSize.min,children:[
                    Icon(item.$3,color:_homeSection==item.$1?Brand.blue:Brand.muted,size:21),const SizedBox(height:4),
                    Text(item.$2,maxLines:2,textAlign:TextAlign.center,style:TextStyle(color:_homeSection==item.$1?Brand.blue:Brand.navy,fontWeight:FontWeight.w700,fontSize:12)),
                  ])))))),
          ])),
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
            assignmentCard(item),
      ],
      if(selectedSubject==null&&_homeSection==1)
        for(final item in assignments.where((a)=>a['submitted']==true))
          Card(child:ListTile(leading:const Icon(Icons.assessment_outlined,color:Brand.green),title:Text('${item['title']}'),
            subtitle:Text('${item['score']} / ${item['total']}'),trailing:const Icon(Icons.chevron_right),
            onTap:busy?null:()=>showAssignmentHistory(item['id'] as int))),
      if(assignments.isEmpty)Padding(padding:const EdgeInsets.all(20),
        child:Text(labelText('لا توجد واجبات منشورة.','No published homework yet.'))),
      const SizedBox(height:15),
      if(selectedSubject==null&&_homeSection==2)Text(labelText('الإشعارات','Recent activity'),
        style:const TextStyle(fontSize:19,fontWeight:FontWeight.bold,
          color:Brand.navy)),
      if(selectedSubject==null&&_homeSection==2)for(final notice in notices)
        Card(child:ListTile(leading:const Icon(Icons.notifications_none,color:Brand.aqua),
          title:Text((notice[widget.english?'title_en':'title_ar']??'').toString()),
          subtitle:Text((notice[widget.english?'body_en':'body_ar']??'').toString()))),
    ]));
  }
  Widget assignmentCard(dynamic item){
    final submitted=item['submitted']==true,retry=item['can_retry']==true,id=item['id'] as int;
    final accent=submitted?const Color(0xFF166534):Brand.blue;
    return Container(margin:const EdgeInsets.only(bottom:8),padding:const EdgeInsets.all(12),
      decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(16),border:Border.all(color:const Color(0xFFE0E8F4))),
      child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
        Row(children:[
          Container(width:39,height:39,alignment:Alignment.center,decoration:BoxDecoration(color:const Color(0xFFEAF2FF),borderRadius:BorderRadius.circular(11)),
            child:Icon(item['kind']=='quiz'?Icons.quiz_outlined:Icons.assignment_outlined,color:Brand.blue,size:23)),
          const SizedBox(width:9),
          Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
            Text(item['title'].toString(),style:const TextStyle(color:Brand.navy,fontSize:15,fontWeight:FontWeight.w800)),
            Text(item['kind']=='quiz'?labelText('اختبار','Quiz'):labelText('واجب','Homework'),style:const TextStyle(color:Brand.muted,fontSize:12)),
          ])),
          IconButton(tooltip:labelText('كل النتائج','All attempts'),onPressed:busy?null:()=>showAssignmentHistory(id),icon:const Icon(Icons.bar_chart_rounded,color:Brand.blue)),
          IconButton(tooltip:labelText('PDF ومشاركة','PDF / Share'),onPressed:busy?null:()=>shareAssignmentPdf(id),icon:const Icon(Icons.picture_as_pdf_outlined,color:Color(0xFFB91C1C))),
        ]),
        const SizedBox(height:8),
        IntrinsicHeight(child:Row(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
          for(final metric in [(labelText('المحاولات','Attempts'),'${item['attempts_count']??0}'),(labelText('آخر درجة','Latest'),submitted?'${item['score']} / ${item['total']}':'—'),(labelText('أفضل درجة','Best'),submitted?'${item['best_score']??item['score']}':'—')])
            Expanded(child:Container(margin:const EdgeInsets.symmetric(horizontal:2),padding:const EdgeInsets.symmetric(horizontal:3,vertical:7),
              decoration:BoxDecoration(color:const Color(0xFFF3F7FC),borderRadius:BorderRadius.circular(10)),
              child:Column(mainAxisAlignment:MainAxisAlignment.center,children:[
                FittedBox(fit:BoxFit.scaleDown,child:Text(metric.$2,style:TextStyle(color:accent,fontSize:16,fontWeight:FontWeight.w800))),
                Text(metric.$1,textAlign:TextAlign.center,style:const TextStyle(color:Brand.muted,fontSize:11,fontWeight:FontWeight.w600)),
              ]))),
        ])),
        const SizedBox(height:7),
        Row(children:[
          Icon(submitted?Icons.check_circle_outline_rounded:Icons.schedule_rounded,color:accent,size:17),const SizedBox(width:5),
          Expanded(child:Text(submitted?retry?labelText('إعادة متاحة','Retry allowed'):labelText('تم التسليم','Submitted'):labelText('لم يتم التسليم','Not submitted'),style:TextStyle(color:accent,fontSize:12,fontWeight:FontWeight.w700))),
          FilledButton.icon(onPressed:busy?null:()=>openAssignment(id),style:FilledButton.styleFrom(minimumSize:const Size(0,42),backgroundColor:const Color(0xFF1756B2)),
            icon:Icon(submitted&&!retry?Icons.fact_check_outlined:Icons.play_arrow_rounded,size:19),
            label:Text(submitted&&!retry?labelText('مراجعة','Review'):labelText('فتح','Open'))),
        ]),
      ]));
  }
  Widget quizView(){
    final current=detail!,questions=(current['questions'] as List?)??[];
    final submitted=current['submitted'];
    final canSubmit=_canSubmit(current);
    final answered=questions.where((q)=>_completeAnswer(q)).length;
    final position=questions.isEmpty?0:_questionIndex.clamp(0,questions.length-1);
    return ColoredBox(color:Brand.bg,child:Column(children:[
      Container(key:const Key('homework-quiz-header'),padding:const EdgeInsets.fromLTRB(6,3,6,10),
        decoration:const BoxDecoration(borderRadius:BorderRadius.vertical(bottom:Radius.circular(20)),
          gradient:LinearGradient(colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),
        child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
          Row(children:[
            IconButton(tooltip:labelText('رجوع','Back'),onPressed:busy?null:_closeAssignment,
              icon:Icon(widget.english?Icons.arrow_back_rounded:Icons.arrow_forward_rounded,color:Colors.white)),
            Expanded(child:Text(current['title'].toString(),maxLines:2,overflow:TextOverflow.ellipsis,
              style:const TextStyle(color:Colors.white,fontSize:16,fontWeight:FontWeight.w800))),
            if(submitted is Map)IconButton(tooltip:labelText('كل النتائج','All attempts'),onPressed:busy?null:()=>showResultPopup({'score':submitted['score'],'total':submitted['total']},current),
              icon:const Icon(Icons.assessment_outlined,color:Colors.white)),
            IconButton(tooltip:labelText('واجب PDF للمشاركة أو الطباعة','Printable PDF / Share'),onPressed:busy?null:()=>shareAssignmentPdf(current['id'] as int),
              icon:const Icon(Icons.picture_as_pdf_outlined,color:Colors.white)),
          ]),
          if(canSubmit&&questions.isNotEmpty)Padding(padding:const EdgeInsets.symmetric(horizontal:10),child:Column(children:[
            Row(children:[
              Expanded(child:Text('${labelText('السؤال','Question')} ${position+1}/${questions.length}',style:const TextStyle(color:Colors.white,fontSize:13,fontWeight:FontWeight.w700))),
              _HomeworkClock(startedAt:_startedAt,label:labelText('الوقت المستغرق','Time elapsed')),
            ]),
            const SizedBox(height:7),
            Row(children:[
              Expanded(child:ClipRRect(borderRadius:BorderRadius.circular(8),child:LinearProgressIndicator(value:answered/questions.length,minHeight:6,color:const Color(0xFF9FE8FF),backgroundColor:const Color(0x38FFFFFF)))),
              const SizedBox(width:10),Text('$answered/${questions.length}',style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w800)),
              const SizedBox(width:4),const Icon(Icons.check_circle_outline_rounded,color:Color(0xFF9FF5C6),size:17),
            ]),
          ])),
        ])),
      Expanded(child:ListView(controller:_quizScroll,padding:const EdgeInsets.all(10),children:[
      if(current['allow_retakes']==true&&submitted is Map&&canSubmit)
        Padding(padding:const EdgeInsets.only(bottom:8),child:Text(labelText('المحاولة السابقة محفوظة؛ يمكنك الحل مرة أخرى.','Previous attempts are saved; you can answer again.'),style:const TextStyle(color:Brand.muted,fontSize:12))),
      if(!canSubmit&&submitted is Map)
        FilledButton.icon(onPressed:busy?null:()=>showResultPopup({'score':submitted['score'],'total':submitted['total']},current),icon:const Icon(Icons.fact_check_outlined),label:Text(labelText('مراجعة الإجابات','Review answers'))),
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
            Text(questions[i]['body'].toString(),style:const TextStyle(color:Brand.navy,fontSize:17,height:1.45,fontWeight:FontWeight.w800)),
            const SizedBox(height:12),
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
                        _answerAndAdvance(questions,i,chosen);
                      } : null,
                    ),
                  ])),
              TextButton.icon(
                onPressed:busy?null:(){setState((){answers.remove(questions[i]['id'].toString());error=null;});unawaited(_saveHomeworkDraft());},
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
                      onPressed:canSubmit&&!busy&&slot>0 ? (){
                        final updated=List<int>.from(current);
                        final temp=updated[slot-1];
                        updated[slot-1]=updated[slot];updated[slot]=temp;
                        _answerAndAdvance(questions,i,updated,advance:false);
                      } : null,
                      icon:const Icon(Icons.arrow_upward)),
                    IconButton(
                      tooltip:labelText('تنزيل الجملة','Move down'),
                      onPressed:canSubmit&&!busy&&slot<current.length-1 ? (){
                        final updated=List<int>.from(current);
                        final temp=updated[slot+1];
                        updated[slot+1]=updated[slot];updated[slot]=temp;
                        _answerAndAdvance(questions,i,updated,advance:false);
                      } : null,
                      icon:const Icon(Icons.arrow_downward)),
                  ]);
                }),
              if(canSubmit)TextButton(
                onPressed:busy?null:(){
                  final id=questions[i]['id'].toString();
                  final opts=questions[i]['options'] as List;
                  _answerAndAdvance(questions,i,answers[id] is List?List<int>.from(answers[id] as List):List<int>.generate(opts.length,(n)=>n));
                },
                child:Text(labelText('تأكيد الترتيب الحالي','Confirm current order'))),
            ] else
              for(int j=0;j<(questions[i]['options'] as List).length;j++)
                Padding(padding:const EdgeInsets.only(bottom:8),child:Semantics(
                  selected:answers[questions[i]['id'].toString()]==j,button:true,
                  child:Material(
                    color:answers[questions[i]['id'].toString()]==j?const Color(0xFFE8F1FF):Colors.white,
                    shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12),side:BorderSide(
                      color:answers[questions[i]['id'].toString()]==j?Brand.blue:const Color(0xFFE0E8F4))),
                    clipBehavior:Clip.antiAlias,
                    child:ListTile(contentPadding:const EdgeInsets.symmetric(horizontal:10,vertical:3),
                      leading:Container(width:32,height:32,alignment:Alignment.center,
                        decoration:BoxDecoration(color:answers[questions[i]['id'].toString()]==j?Brand.blue:const Color(0xFFF0F4FA),borderRadius:BorderRadius.circular(9)),
                        child:Text(String.fromCharCode(65+j),style:TextStyle(fontWeight:FontWeight.w800,color:answers[questions[i]['id'].toString()]==j?Colors.white:Brand.navy))),
                      title:Text(questions[i]['options'][j].toString(),style:const TextStyle(color:Brand.navy,fontSize:15,height:1.4)),
                      trailing:Icon(answers[questions[i]['id'].toString()]==j?Icons.radio_button_checked:Icons.radio_button_off,color:answers[questions[i]['id'].toString()]==j?Brand.blue:Brand.muted,size:21),
                      onTap:canSubmit&&!busy?()=>_answerAndAdvance(questions,i,j):null)))),
          ]))));}),
      if(!canSubmit)Padding(padding:const EdgeInsets.all(10),child:Text(
        labelText('لا يمكن تسليم محاولة أخرى لهذا الواجب.',
          'No further submissions are allowed for this assignment.'),
        style:const TextStyle(color:Brand.muted))),
    ])),
    if(canSubmit && questions.isNotEmpty)
      Material(elevation:4,color:Theme.of(context).colorScheme.surface,
        child:Padding(padding:const EdgeInsets.fromLTRB(10,4,10,6),
          child:Column(mainAxisSize:MainAxisSize.min,children:[
            if(questions.length>1)SizedBox(height:42,child:ListView(scrollDirection:Axis.horizontal,children:[
              for(var i=0;i<questions.length;i++)Padding(padding:const EdgeInsetsDirectional.only(end:4),child:ChoiceChip(label:Text('${i+1}'),selected:i==position,
                backgroundColor:_completeAnswer(questions[i])?const Color(0xFFE1F5EB):const Color(0xFFF0F3F8),selectedColor:const Color(0xFFD7E7FF),showCheckmark:false,onSelected:busy?null:(_)=>_goToQuestion(i))),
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
                key:position==questions.length-1?const Key('homework-submit'):const Key('homework-next'),
                style:FilledButton.styleFrom(backgroundColor:const Color(0xFF1756B2)),
                onPressed:busy?null:position==questions.length-1?submit:()=>_goToQuestion(position+1),
                child:Row(mainAxisAlignment:MainAxisAlignment.center,children:[
                  Flexible(child:Text(position==questions.length-1?labelText('إنهاء وتسليم','Finish & submit'):labelText('السؤال التالي','Next question'),textAlign:TextAlign.center)),
                  Icon(position==questions.length-1?Icons.check_rounded:widget.english?Icons.chevron_right:Icons.chevron_left),
                ]))),
            ]),
            if(questions.length==1)
              SizedBox(width:double.infinity,child:FilledButton(
                key:const Key('homework-submit'),
                style:FilledButton.styleFrom(backgroundColor:const Color(0xFF1756B2)),
                onPressed:busy?null:submit,
                child:Text(submitted is Map?labelText('تسليم محاولة جديدة','Submit another attempt'):
                    labelText('تسليم الواجب','Submit homework')))),
          ]))),
    ]));
  }
  @override Widget build(BuildContext context){
    final focus=widget.active&&detail!=null;
    if(_reportedFocus!=focus){_reportedFocus=focus;WidgetsBinding.instance.addPostFrameCallback((_){if(mounted&&_reportedFocus==focus)widget.onFocusChanged?.call(focus);});}
    return LoadingPopup(active:widget.active&&(busy||loading||_refreshing),progress:_refreshing?_refreshStep/4:null,detail:_refreshing?'$_refreshStep / 4':null,child:Directionality(
    textDirection:widget.english?TextDirection.ltr:TextDirection.rtl,
    child:Column(children:[
      if(error!=null)MaterialBanner(content:Text(error!),actions:[
        TextButton(onPressed:()=>setState(()=>error=null),
          child:Text(labelText('إغلاق','Dismiss')))]),
      Expanded(child:loading?const SizedBox.expand()
        :token==null?loginView():detail==null?listView():quizView()),
    ])));
  }
}
String homeworkElapsedLabel(int seconds){
  final n=seconds<0?0:seconds;
  final hours=n~/3600,m=(n~/60)%60,sec=n%60;
  final mm=m.toString().padLeft(2,'0'),ss=sec.toString().padLeft(2,'0');
  return hours>0?'$hours:$mm:$ss':'$mm:$ss';
}

class _HomeworkClock extends StatefulWidget {
  const _HomeworkClock({required this.startedAt,required this.label});
  final DateTime? startedAt;
  final String label;
  @override State<_HomeworkClock> createState()=>_HomeworkClockState();
}
class _HomeworkClockState extends State<_HomeworkClock>{
  Timer? _ticker;
  @override void initState(){
    super.initState();_ticker=Timer.periodic(const Duration(seconds:1),(_){if(mounted)setState((){});});
  }
  @override void dispose(){_ticker?.cancel();super.dispose();}
  @override Widget build(BuildContext context){
    final started=widget.startedAt;
    final seconds=started==null?0:DateTime.now().toUtc().difference(started).inSeconds;
    return Tooltip(message:widget.label,child:Row(mainAxisSize:MainAxisSize.min,children:[
      const Icon(Icons.timer_outlined,color:Colors.white,size:17),const SizedBox(width:4),
      Text(homeworkElapsedLabel(seconds),key:const Key('homework-elapsed-clock'),style:const TextStyle(color:Colors.white,fontSize:13,fontWeight:FontWeight.w800)),
    ]));
  }
}

class _HomeworkResultDialog extends StatefulWidget{
  const _HomeworkResultDialog({required this.grading,required this.translate,required this.reviewAnswer});
  final Future<Map<String,dynamic>?> grading;
  final String Function(String,String) translate;
  final String Function(dynamic,dynamic,{required bool correct}) reviewAnswer;
  @override State<_HomeworkResultDialog> createState()=>_HomeworkResultDialogState();
}
class _HomeworkResultDialogState extends State<_HomeworkResultDialog>{
  int section=0,position=0;
  String labelText(String ar,String en)=>widget.translate(ar,en);
  bool get reduced=>MediaQuery.disableAnimationsOf(context);
  @override Widget build(BuildContext context)=>FutureBuilder<Map<String,dynamic>?>(
    future:widget.grading,builder:(context,snapshot){
      final waiting=snapshot.connectionState!=ConnectionState.done;
      return PopScope(canPop:!waiting,child:Dialog(
        key:const Key('homework-result-dialog'),backgroundColor:Colors.white,clipBehavior:Clip.antiAlias,
        insetPadding:const EdgeInsets.symmetric(horizontal:16,vertical:18),
        shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(24)),
        child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:420),
          child:SingleChildScrollView(child:Padding(padding:const EdgeInsets.all(14),
            child:AnimatedSwitcher(duration:reduced?Duration.zero:const Duration(milliseconds:300),
              child:waiting?_loading():snapshot.data==null?_error():_result(snapshot.data!))))),
      ));
    });
  Widget _loading()=>TweenAnimationBuilder<double>(
    key:const ValueKey('homework-grading'),tween:Tween(begin:0.0,end:1.0),duration:const Duration(seconds:5),
    builder:(context,value,_){
      final remaining=(5*(1-value)).ceil().clamp(0,5);
      return Padding(padding:const EdgeInsets.symmetric(vertical:20),child:Column(mainAxisSize:MainAxisSize.min,children:[
        SizedBox(width:112,height:112,child:Stack(alignment:Alignment.center,children:[
          SizedBox(width:106,height:106,child:CircularProgressIndicator(value:value>=1&&!reduced?null:value,strokeWidth:7,color:Brand.blue,backgroundColor:const Color(0xFFE5EDF7))),
          Column(mainAxisSize:MainAxisSize.min,children:[const Icon(Icons.fact_check_outlined,color:Brand.blue,size:27),
            Text(remaining>0?'$remaining':'…',style:const TextStyle(color:Brand.navy,fontSize:28,fontWeight:FontWeight.w900))]),
        ])),
        const SizedBox(height:17),
        Text(remaining>0?labelText('جاري تصحيح الإجابات…','Checking your answers…'):labelText('في انتظار النتيجة…','Waiting for your result…'),
          textAlign:TextAlign.center,style:const TextStyle(color:Brand.navy,fontSize:18,fontWeight:FontWeight.w800)),
      ]));
    });
  Widget _error()=>Column(key:const ValueKey('homework-grading-error'),mainAxisSize:MainAxisSize.min,children:[
    const Icon(Icons.info_outline_rounded,color:Color(0xFFB91C1C),size:42),
    const SizedBox(height:10),Text(labelText('تعذر تأكيد التسليم. راجع سجل المحاولات.','Could not confirm submission. Check attempt history.'),
      textAlign:TextAlign.center,style:const TextStyle(color:Brand.navy,fontWeight:FontWeight.w700)),
    const SizedBox(height:12),FilledButton(onPressed:()=>Navigator.of(context).pop(),child:Text(labelText('إغلاق','Close'))),
  ]);
  Widget _metric(String title,String value,IconData icon,Color color)=>Container(
    padding:const EdgeInsets.symmetric(horizontal:6,vertical:10),
    decoration:BoxDecoration(color:const Color(0xFFF1F6FD),borderRadius:BorderRadius.circular(12)),
    child:Column(mainAxisAlignment:MainAxisAlignment.center,children:[
      Icon(icon,size:21,color:color),const SizedBox(height:4),
      FittedBox(fit:BoxFit.scaleDown,child:Text(value,style:TextStyle(color:color,fontSize:19,fontWeight:FontWeight.w800))),
      Text(title,textAlign:TextAlign.center,style:const TextStyle(color:Brand.navy,fontSize:11,fontWeight:FontWeight.w600)),
    ]));
  Widget _result(Map<String,dynamic> data){
    final result=data['result'] as Map,current=data['current'] as Map;
    final questions=current['questions'] as List? ?? const [],attempts=current['attempts'] as List? ?? const [];
    final previous=(current['submitted'] as Map?)?['answers'] as Map?;
    final score=double.tryParse('${result['score']}'),total=double.tryParse('${result['total']}');
    final ratio=score!=null&&total!=null&&total>0?(score/total).clamp(0.0,1.0).toDouble():null;
    final seconds=data['seconds'];
    final canReview=previous!=null&&questions.isNotEmpty;
    final i=questions.isEmpty?0:position.clamp(0,questions.length-1).toInt();
    return Column(key:const ValueKey('homework-result'),crossAxisAlignment:CrossAxisAlignment.stretch,mainAxisSize:MainAxisSize.min,children:[
      Row(children:[
        Expanded(child:Text(labelText('نتيجة الواجب','Homework results'),style:const TextStyle(color:Brand.navy,fontSize:17,fontWeight:FontWeight.w800))),
        IconButton(tooltip:labelText('إغلاق','Close'),onPressed:()=>Navigator.of(context).pop(),icon:const Icon(Icons.close_rounded,color:Brand.muted)),
      ]),
      Container(padding:const EdgeInsets.all(14),decoration:BoxDecoration(borderRadius:BorderRadius.circular(18),
        gradient:const LinearGradient(colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),
        child:TweenAnimationBuilder<double>(tween:Tween(begin:reduced?1.0:0.0,end:1.0),
          duration:reduced?Duration.zero:const Duration(milliseconds:700),curve:Curves.easeOutCubic,
          builder:(context,value,_)=>Column(children:[
            Row(mainAxisAlignment:MainAxisAlignment.center,children:[
              Transform.rotate(angle:-0.3*value,child:const Icon(Icons.auto_awesome_rounded,color:Color(0xFF9FE8FF),size:25)),
              const SizedBox(width:8),Transform.scale(scale:0.8+0.2*value,child:const Icon(Icons.emoji_events_rounded,color:Color(0xFFFFD68A),size:42)),
              const SizedBox(width:8),Transform.rotate(angle:0.3*value,child:const Icon(Icons.auto_awesome_rounded,color:Color(0xFFFFD68A),size:25)),
            ]),
            const SizedBox(height:8),
            SizedBox(width:94,height:94,child:Stack(alignment:Alignment.center,children:[
              SizedBox(width:90,height:90,child:CircularProgressIndicator(value:(ratio??0)*value,strokeWidth:6,color:const Color(0xFF9FF5C6),backgroundColor:const Color(0x38FFFFFF))),
              Text(ratio==null?'—':'${(ratio*100*value).round()}%',style:const TextStyle(color:Colors.white,fontSize:23,fontWeight:FontWeight.w900)),
            ])),
            const SizedBox(height:6),
            Text('${result['score']??'—'} / ${result['total']??'—'}',style:const TextStyle(color:Colors.white,fontSize:19,fontWeight:FontWeight.w800)),
          ]))),
      const SizedBox(height:9),
      IntrinsicHeight(child:Row(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
        Expanded(child:_metric(labelText('أفضل درجة','Best score'),'${current['best_score']??result['score']??'—'}',Icons.emoji_events_outlined,const Color(0xFF166534))),
        const SizedBox(width:6),
        Expanded(child:_metric(labelText('المحاولات','Attempts'),'${current['attempts_count']??attempts.length}',Icons.history_rounded,Brand.blue)),
        if(seconds is int&&seconds>=0)...[const SizedBox(width:6),Expanded(child:_metric(labelText('الوقت','Elapsed time'),homeworkElapsedLabel(seconds),Icons.timer_outlined,const Color(0xFF92400E)))],
      ])),
      const SizedBox(height:10),
      Row(children:[
        for(final item in [(0,labelText('المحاولات','Attempts')),(1,labelText('مراجعة الإجابات','Review answers'))])
          Expanded(child:Padding(padding:const EdgeInsets.symmetric(horizontal:2),child:ChoiceChip(
            selected:section==item.$1,showCheckmark:false,selectedColor:const Color(0xFFE2EDFF),
            label:Center(child:Text(item.$2,textAlign:TextAlign.center,maxLines:2)),onSelected:item.$1==1&&!canReview?null:(_)=>setState((){section=item.$1;position=0;})))),
      ]),
      const SizedBox(height:6),
      if(section==0)...[
        if(attempts.isEmpty)Text(labelText('لا توجد تفاصيل للمحاولات متاحة الآن.','Attempt details are not available right now.'),style:const TextStyle(color:Brand.muted,fontSize:12)),
        for(final attempt in attempts)Container(margin:const EdgeInsets.only(bottom:5),decoration:BoxDecoration(color:const Color(0xFFF5F8FD),borderRadius:BorderRadius.circular(11)),child:ListTile(
          dense:true,leading:const Icon(Icons.assessment_outlined,color:Brand.blue),
          title:Text('${labelText('محاولة','Attempt')} ${attempt['attempt_number']}',style:const TextStyle(color:Brand.navy,fontWeight:FontWeight.w700)),
          subtitle:Text('${attempt['submitted_at']??''}',style:const TextStyle(fontSize:11)),
          trailing:Text('${attempt['score']} / ${attempt['total']}',style:const TextStyle(color:Brand.blue,fontWeight:FontWeight.w800)))),
      ]else if(canReview)...[
        _reviewQuestion(questions[i],previous,current,i),
        const SizedBox(height:8),
        Row(children:[
          Expanded(child:OutlinedButton(onPressed:i>0?()=>setState(()=>position=i-1):null,child:Text(labelText('السابق','Previous')))),
          const SizedBox(width:6),Text('${i+1}/${questions.length}',style:const TextStyle(color:Brand.muted,fontWeight:FontWeight.w700)),const SizedBox(width:6),
          Expanded(child:FilledButton(onPressed:i<questions.length-1?()=>setState(()=>position=i+1):null,child:Text(labelText('التالي','Next')))),
        ]),
      ],
      const SizedBox(height:5),
      if(section==0&&canReview)FilledButton.icon(onPressed:()=>setState(()=>section=1),icon:const Icon(Icons.fact_check_outlined),label:Text(labelText('راجع إجاباتك','Review your answers'))),
    ]);
  }
  Widget _reviewQuestion(dynamic q,Map previous,Map current,int index){
    final chosen=previous[q['id'].toString()];
    final type=q['type'];
    final key=type=='matching'||type=='ordering'?q['answer_key']:q['correct_index'];
    final correct=key!=null&&jsonEncode(chosen)==jsonEncode(key);
    final studentColor=key==null?Brand.navy:correct?const Color(0xFF166534):const Color(0xFFB91C1C);
    final part=(current['matching_breakdown'] as Map?)?[q['id'].toString()];
    return Container(key:ValueKey('homework-review-${q['id']}'),padding:const EdgeInsets.all(12),
      decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(15),border:Border.all(color:const Color(0xFFE0E8F4))),
      child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
        Row(children:[
          Icon(key==null?Icons.info_outline_rounded:correct?Icons.check_circle_rounded:Icons.cancel_outlined,color:studentColor,size:20),
          const SizedBox(width:6),Expanded(child:Text('${labelText('السؤال','Question')} ${index+1}',style:TextStyle(color:studentColor,fontWeight:FontWeight.w800))),
        ]),
        const SizedBox(height:9),Text('${q['body']}',style:const TextStyle(color:Brand.navy,fontSize:16,height:1.45,fontWeight:FontWeight.w700)),
        const SizedBox(height:12),
        _answerBox(labelText('إجابتك','Your answer'),widget.reviewAnswer(q,chosen,correct:false),studentColor,
          key==null?const Color(0xFFF5F8FD):correct?const Color(0xFFE8F7EF):const Color(0xFFFFEEEE)),
        if(key!=null&&!correct)...[
          const SizedBox(height:8),_answerBox(labelText('الإجابة الصحيحة','Correct answer'),widget.reviewAnswer(q,null,correct:true),const Color(0xFF166534),const Color(0xFFE8F7EF)),
        ],
        if(part is Map)...[
          const SizedBox(height:8),Text("${labelText('أزواج صحيحة','Correct pairs')}: ${part['correct_pairs']} / ${part['total_pairs']} · ${part['awarded']} / ${part['possible']}",
            style:const TextStyle(color:Brand.muted,fontSize:12,fontWeight:FontWeight.w600)),
        ],
      ]));
  }
  Widget _answerBox(String title,String value,Color color,Color background)=>Container(
    padding:const EdgeInsets.all(10),decoration:BoxDecoration(color:background,borderRadius:BorderRadius.circular(11)),
    child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Text(title,style:TextStyle(color:color,fontSize:12,fontWeight:FontWeight.w800)),const SizedBox(height:4),
      Text(value,style:TextStyle(color:color,fontSize:14,height:1.4,fontWeight:FontWeight.w600)),
    ]));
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
