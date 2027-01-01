import '../widgets/loading_popup.dart';
import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:printing/printing.dart';
import '../core/brand.dart';
import '../widgets/motion_fx.dart';
import '../services/homework_worksheet_pdf.dart';
import '../core/practice_copy.dart';
import '../services/public_practice_api.dart';
import '../services/meta_attribution_service.dart';
import '../data/app_store.dart';
import '../services/practice_curriculum_filters.dart';
import '../services/practice_draft_store.dart';
import 'homework_screen.dart' show isCompleteHomeworkAnswer;

String practiceElapsedLabel(int seconds){
 final safe=seconds<0?0:seconds;
 final hours=safe~/3600,minutes=(safe~/60)%60,secs=safe%60;
 final mm=minutes.toString().padLeft(2,'0'),ss=secs.toString().padLeft(2,'0');
 return hours>0?'$hours:$mm:$ss':'$mm:$ss';
}

List<int> practiceQuestionChoices(int available){
 if(available<=0)return [];
 final cap=available>100?100:available;
 if(cap<=5)return List.generate(cap,(i)=>i+1);
 return ({5,10,20,30,50,100}.where((n)=>n<=cap).toSet()..add(cap)).toList()..sort();
}

class PublicPracticeScreen extends StatefulWidget {
 const PublicPracticeScreen({super.key,required this.locale,required this.active,this.onFocusChanged,this.store});
 final ValueChanged<bool>? onFocusChanged;
 final String locale;final bool active;final AppStore? store;
 @override State<PublicPracticeScreen> createState()=>_PublicPracticeScreenState();
}
class _PublicPracticeScreenState extends State<PublicPracticeScreen>{
 final api=PracticeApi();
 final drafts=PracticeDraftStore();
 final email=TextEditingController();
 String topicSearch='';
 final searchController=TextEditingController();
 DateTime? practiceStartedAt;
 int? completedDurationSeconds;
 int get elapsedPracticeSeconds=>practiceStartedAt==null?0:DateTime.now().toUtc().difference(practiceStartedAt!).inSeconds.clamp(0,2147483647).toInt();
 void resetPracticeClock(){practiceStartedAt=DateTime.now().toUtc();completedDurationSeconds=null;}
 Map<String,dynamic> facets={};
 int totalTopics=0,totalQuestions=0;
 bool allMatching=true;
 bool showTopicDetails=false;
 String reviewFilter='all';
 String progressTab='overview';
 String? masterySubject;
 int reviewPosition=0;
 final expandedFilters=<String>{};
 bool? _reportedFocus;
 final filters=<String,String>{};
 final selected=<int>{};
 final answers=<String,dynamic>{};
 Map<String,dynamic>? account,attempt,achievement;
 List<dynamic> options=[],history=[],favorites=[];
 int favoritePage=1,favoriteCount=10,favoriteTotal=0;
 bool moreFavorites=false,moreHistory=false;
 final expandedFavoriteTopics=<int>{};
 String historyFilter='all';
 String? favoriteRequestId;int? favoriteRequestTopic;
 String level='country',page='catalog',mode='normal';
 String? error,requestId;
 bool initialized=false,busy=false,available=false,changing=false,moreTopics=false;
 double? _loadProgress;
 String? _loadDetail;
 int count=10,index=0,topicPage=1,historyPage=1;
 String practiceText(String en,String ar)=>PracticeCopy.t(widget.locale,en,ar);
 @override void initState(){super.initState();if(widget.active)initialize();}
 @override void didUpdateWidget(covariant PublicPracticeScreen old){super.didUpdateWidget(old);if(widget.active&&!old.active&&!initialized&&!busy)initialize();}
 @override void dispose(){email.dispose();searchController.dispose();super.dispose();}
 Future<void> run(Future<void> Function() job)async{
  if(busy)return;
  setState((){busy=true;error=null;_loadProgress=null;_loadDetail=null;});
  try{await job();}catch(e){
   if(mounted){
    if(api.token==null&&account!=null){account=null;attempt=null;answers.clear();achievement=null;history=[];favorites=[];favoriteRequestId=null;page='catalog';initialized=false;available=false;mode='normal';}
    final message=e is FormatException?e.message.toString():'';
    if(message.contains('(503)')){error=practiceText('Practice is temporarily unavailable.','التدريبات غير متاحة مؤقتًا.');}
    else if(message.contains('(429)')){error=practiceText('Too many requests. Try again later.','محاولات كثيرة. حاول لاحقًا.');}
    else if(message.contains('(422)')){error=practiceText('Check the entered information or selected questions.','راجع البيانات المدخلة أو الأسئلة المختارة.');}
    else if(message.contains('(409)')){error=practiceText('This profile is already used on this device.','هذا الملف مستخدم بالفعل على الجهاز.');}
    else if(message.contains('(404)')){error=practiceText('Practice update is required.','يلزم تحديث نظام التدريبات.');}
    else if(message.contains('Session expired')){error=practiceText('Session expired. Open practice again.','انتهت الجلسة. افتح التدريبات مجددًا.');}
    else{error=practiceText('Unable to complete request. Please try again.','تعذر إتمام الطلب. حاول مرة أخرى.');}
   }
  }finally{if(mounted)setState((){busy=false;_loadProgress=null;_loadDetail=null;});}
 }
 Future<void> initialize()=>run(()async{
  await api.restore();
  if(api.token!=null){
   // Never restore another student's draft or show a stale session before verification.
   account=await api.call('me');
   final student=studentId!;
   final recent=await drafts.latest(student);
   if(recent!=null){
    try{
     await restoreAttempt(recent);
     await catalog();initialized=true;available=true;return;
    }on FormatException catch(e){
     if(!e.message.toString().contains('(404)'))rethrow;
     await drafts.remove(student,recent);
    }
   }
  }
  await catalog();initialized=true;available=true;
 });
 Future<void> catalog({bool append=false,Map<String,String>? nextFilters,String? nextSearch,String? nextMode})async{
  final f=Map<String,String>.of(nextFilters??filters);
  final search=nextSearch??topicSearch;
  final m=nextMode??mode;
  final nextPage=append?topicPage+1:1;
  Future<Map<String,dynamic>> fetch(Map<String,String> scope,{int page=1,String querySearch=''})=>api.call('catalog',query:{...scope,'browse':'1','mode':m,'page':'$page',if(querySearch.isNotEmpty)'search':querySearch});
  if(mounted)setState((){_loadProgress=0;_loadDetail=append?'0 / 1':'0 / 2';});
  final data=await fetch(f,page:nextPage,querySearch:search);
  if(data['facets'] is! Map)throw const FormatException('Request unavailable (404)');
  if(!append&&mounted)setState((){_loadProgress=0.5;_loadDetail='1 / 2';});
  final nextFacets=append?facets:await loadPracticeCurriculumFacets(f,data,(scope)=>fetch(scope));
  final list=data['items'] as List;
  final newFilters=Map<String,String>.of(f);
  filters..clear()..addAll(newFilters);
  topicSearch=search;mode=m;topicPage=nextPage;
  facets=nextFacets;
  totalTopics=(data['total_topics'] as num).toInt();
  totalQuestions=(data['total_questions'] as num?)?.toInt()??list.fold<int>(0,(sum,v)=>sum+topicCount(v));
  level='topic';
  options=append?[...options,...list]:list;
  if(!append){selected.clear();allMatching=true;requestId=null;showTopicDetails=false;}
  moreTopics=data['has_more']==true;page='catalog';available=true;
  syncCount();
 }
 Future<void> selectFilter(String fieldName,String? value)=>run(()async{
  final next=practiceFiltersAfterSelection(filters,fieldName,value);
  expandedFilters.clear();
  await catalog(nextFilters:next);
 });
 Future<void> resetFilters()=>run(()async{
  expandedFilters.clear();await catalog(nextFilters:{},nextSearch:'');searchController.clear();
 });
 int topicCount(dynamic v)=>int.tryParse('${v['question_count']}')??0;
 int get selectedCount=>allMatching?totalQuestions:options.where((v)=>selected.contains(v['id'])).fold<int>(0,(sum,v)=>sum+topicCount(v));
 int get selectedTopicCount=>allMatching?totalTopics:selected.length;
 // The API accepts at most 100 explicit topic IDs; allMatching covers
 // the entire filtered catalog, including unloaded pages.
 static const maxExplicitTopics=100;
 void chooseAllTopics(){
  if(busy)return;
  setState((){allMatching=true;selected.clear();syncCount();});
 }
 void toggleTopic(int id){
  if(busy)return;
  if(!allMatching&&!selected.contains(id)&&selected.length>=maxExplicitTopics)return;
  setState((){
   if(allMatching){allMatching=false;selected.clear();}
   if(!selected.remove(id))selected.add(id);
   syncCount();
  });
 }
 List<int> get countChoices=>practiceQuestionChoices(selectedCount);
 bool get hasSubject=>(filters['subject']??'').trim().isNotEmpty;
 bool get canStartPractice=>available&&hasSubject&&selectedCount>0&&countChoices.contains(count);
 void syncCount(){
  final choices=countChoices;
  if(choices.isNotEmpty&&!choices.contains(count)){count=choices.where((v)=>v<=count).fold<int>(choices.first,(prev,v)=>v);}
  requestId=null;
 }
 bool validEmail(String value)=>value.length<=254&&RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]+$').hasMatch(value);
 Future<void> send()=>run(()async{
  final value=email.text.trim();
  if(!validEmail(value)){error=practiceText('Enter a valid email address.','أدخل بريدًا إلكترونيًا بصيغة صحيحة.');return;}
  final wasChanging=changing;
  final r=await api.call(wasChanging?'profile/email':'profile',method:wasChanging?'PUT':'POST',body:{'email':value,'device':api.device});
  await api.save(r['token'] as String);
  account=await api.call('me');changing=false;page='catalog';
  if(!wasChanging&&canStartPractice)await beginAttempt();
 });
 Future<void> start()=>run(()async{
  if(!canStartPractice)return;
  if(attempt!=null&&attempt!['submitted_at']==null){page='quiz';return;}
  if(api.token==null){page='email';return;}
  await beginAttempt();
 });
 Future<void> beginAttempt()async{
  if(!canStartPractice)return;
  requestId??=PracticeApi.uuid();
  attempt=await api.call('attempts',method:'POST',body:{'request_id':requestId,if(allMatching)...{'all_matching':true,'filters':filters,'search':topicSearch}else 'topic_ids':selected.toList(),'count':count,'mode':mode,'mixed_curriculum':true});
  requestId=null;answers.clear();index=0;resetPracticeClock();page='quiz';
  await persistDraft();
 }
 Future<void> submit()=>run(()async{
  final student=studentId!,id=(attempt!['id'] as num).toInt();
  final questions=attempt!['questions'] as List;
  if(attempt!['submitted_at']!=null||!questions.every((q)=>isCompleteHomeworkAnswer(q,answers['${q['id']}'])))return;
  final durationSeconds=elapsedPracticeSeconds;
  // Run the real submission concurrently with the minimum presentation time.
  // Never display a grade until the server acknowledges it.
  Object? failure;
  final minimum=Future<void>.delayed(const Duration(seconds:5));
  Future<Map<String,dynamic>?> grade() async{
   try{
    await persistDraft();
    final result=await api.call('attempts/$id/submit',method:'POST',body:{'answers':answers});
    if(result['submitted_at']==null)throw const FormatException('Submission not acknowledged');
    // The server result is authoritative even if local cleanup must be retried.
    try{await drafts.saveDuration(student,id,durationSeconds);await drafts.remove(student,id);}catch(_){debugPrint('Practice draft cleanup deferred');}
    await minimum;
    return result;
   }catch(e){failure=e;return null;}
  }
  final grading=grade();
  if(mounted){
   await showDialog<void>(
    context:context,barrierDismissible:false,
    builder:(dialogContext)=>Directionality(
     textDirection:rtl?TextDirection.rtl:TextDirection.ltr,
     child:_PracticeGradingDialog(grading:grading,translate:practiceText,durationSeconds:durationSeconds)));
  }
  final result=await grading;
  if(result==null)throw failure??const FormatException('Submission not acknowledged');
  unawaited(MetaAttributionService.logEvent('practice_completed'));
  unawaited(MetaAttributionService.logEvent('fb_mobile_content_view',
      {'fb_content_type': 'practice_completed'}));
  if(mounted)setState((){attempt=result;completedDurationSeconds=durationSeconds;page='result';reviewFilter='all';reviewPosition=0;});
 });
 Future<void> loadFavorites({bool append=false})=>run(()async{
  final next=append?favoritePage+1:1;
  final r=await api.call('favorites',query:{'page':'$next'});
  final list=r['data'] as List;
  favorites=append?[...favorites,...list]:list;favoritePage=next;
  favoriteTotal=(r['total'] as num?)?.toInt()??favorites.length;
  if(!append)expandedFavoriteTopics.clear();
  moreFavorites=r['next_page_url']!=null;page='favorites';
 });
 Future<void> toggleFavorite(Map q)=>run(()async{
  final r=await api.call("items/${q['id']}/favorite",method:'PUT',body:{'favorite':q['favorite']!=true});
  q['favorite']=r['favorite'];
 });
 Future<void> toggleLike(Map q)=>run(()async{
  final r=await api.call("items/${q['id']}/like",method:'PUT',body:{'liked':q['liked']!=true});
  q['liked']=r['liked'];
 });
 Future<void> reportQuestion(Map q)async{
  final reason=await showDialog<String>(context:context,builder:(c)=>AlertDialog(
   title:Text(practiceText('Report a question','الإبلاغ عن سؤال')),
   content:SingleChildScrollView(child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.stretch,children:[
    Text(practiceText('What needs review?','ما الخطأ الذي يحتاج مراجعة؟')),
    for(final entry in [
     ('wrong_answer',practiceText('Incorrect answer','الإجابة الصحيحة خاطئة')),
     ('unclear_question',practiceText('Unclear question','السؤال غير واضح')),
     ('wrong_options',practiceText('Incorrect choices','الاختيارات غير صحيحة')),
     ('other',practiceText('Other issue','خطأ آخر'))
    ])OutlinedButton(onPressed:()=>Navigator.pop(c,entry.$1),child:Text(entry.$2))
   ])),
   actions:[TextButton(onPressed:()=>Navigator.pop(c),child:Text(practiceText('Cancel','إلغاء')))]
  ));
  if(reason==null||!mounted)return;
  await run(()async{
   final r=await api.call("items/${q['id']}/report",method:'POST',body:{'reason':reason});
   q['reported']=r['reported'];
   if(mounted&&q['reported']==true)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(practiceText('Report sent for review.','تم إرسال البلاغ للمراجعة.'))));
  });
 }
 Future<void> removeFavorite(dynamic q)=>run(()async{
  await api.call("favorites/${q['id']}",method:'DELETE');
  final r=await api.call('favorites',query:{'page':'1'});
  favorites=r['data'] as List;favoritePage=1;moreFavorites=r['next_page_url']!=null;
  favoriteTotal=(r['total'] as num?)?.toInt()??favorites.length;
  if(attempt!=null){
   final id=(attempt!['id'] as num).toInt();
   attempt=await api.call('attempts/$id');
  }
 });
 Future<void> startFavorites(int topic)=>run(()async{
  if(favoriteRequestTopic!=topic){favoriteRequestTopic=topic;favoriteRequestId=null;}
  favoriteRequestId??=PracticeApi.uuid();
  attempt=await api.call('attempts',method:'POST',body:{'request_id':favoriteRequestId,'topic_ids':[topic],'count':favoriteCount,'mode':'favorites'});
  favoriteRequestId=null;answers.clear();index=0;resetPracticeClock();page='quiz';await persistDraft();
 });
 Future<void> editGoal(int current)async{
  var target=current;
  final result=await showDialog<int>(context:context,builder:(c)=>StatefulBuilder(builder:(c,change)=>AlertDialog(
   title:Text(practiceText('Edit daily goal','تعديل الهدف اليومي')),
   content:Column(mainAxisSize:MainAxisSize.min,children:[Text('$target'),Slider(value:target.toDouble(),min:1,max:100,divisions:99,onChanged:(v)=>change(()=>target=v.round()))]),
   actions:[TextButton(onPressed:()=>Navigator.pop(c,0),child:Text(practiceText('Use default goal','استخدام الهدف الافتراضي'))),TextButton(onPressed:()=>Navigator.pop(c),child:Text(practiceText('Cancel','إلغاء'))),FilledButton(onPressed:()=>Navigator.pop(c,target),child:Text(practiceText('Save','حفظ')))]
  )));
  if(result!=null&&mounted)await run(()async{achievement=await api.call('goal',method:'PUT',body:{'target':result==0?null:result});});
 }
 String levelLabel(dynamic value)=>switch(value){
  'review'=>practiceText('Needs review','يحتاج مراجعة'),
  'developing'=>practiceText('Developing','في طور التحسن'),
  'strong'=>practiceText('Strong','متقن'),
  _=>practiceText('Insufficient data','بيانات غير كافية')
 };
 String badgeLabel(dynamic badge)=>switch(badge){
  'first_attempt'=>practiceText('First practice','أول تدريب'),
  'questions_50'=>practiceText('50 questions','٥٠ سؤالاً'),
  'questions_100'=>practiceText('100 questions','١٠٠ سؤال'),
  'streak_7'=>practiceText('7-day streak','٧ أيام متتالية'),
  _=>''
 };
 Widget sectionHero(IconData icon,String title,String subtitle,{Color accent=const Color(0xFF9FE8FF),Widget? trailing})=>
  MotionReveal(order:0,distance:8,fromScale:1,child:Container(
   padding:const EdgeInsets.all(14),
   decoration:BoxDecoration(borderRadius:BorderRadius.circular(19),
    gradient:const LinearGradient(begin:AlignmentDirectional.topStart,end:AlignmentDirectional.bottomEnd,
     colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),
   child:Row(children:[
    Container(width:46,height:46,alignment:Alignment.center,
     decoration:BoxDecoration(color:const Color(0x20FFFFFF),borderRadius:BorderRadius.circular(14)),
     child:Icon(icon,color:accent,size:27)),
    const SizedBox(width:11),
    Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
     Text(title,style:const TextStyle(color:Colors.white,fontSize:19,fontWeight:FontWeight.w800)),
     const SizedBox(height:4),
     Text(subtitle,style:const TextStyle(color:Color(0xFFE1EEFF),fontSize:12,height:1.4,fontWeight:FontWeight.w500)),
    ])),
    if(trailing!=null)...[const SizedBox(width:6),trailing],
   ])));
 Widget learningEmpty(IconData icon,String message,Color color)=>panel(Padding(
  padding:const EdgeInsets.symmetric(vertical:18,horizontal:8),child:Column(mainAxisSize:MainAxisSize.min,children:[
   Container(width:60,height:60,alignment:Alignment.center,
    decoration:BoxDecoration(color:const Color(0xFFEDF4FF),borderRadius:BorderRadius.circular(18)),
    child:Icon(icon,color:color,size:32)),
   const SizedBox(height:12),
   Text(message,textAlign:TextAlign.center,style:const TextStyle(color:Brand.navy,fontSize:15,fontWeight:FontWeight.w700)),
  ])));
 List<Widget> favoritesWidgets(){
  final groups=<int,List<dynamic>>{};
  for(final q in favorites){groups.putIfAbsent((q['topic_id'] as num).toInt(),()=>[]).add(q);}
  return [
   sectionHero(Icons.favorite_rounded,practiceText('Favorites','المفضلة'),
    '$favoriteTotal ${practiceText('questions','سؤال')}',accent:const Color(0xFFFFB9CC)),
   if(groups.isEmpty)learningEmpty(Icons.favorite_border_rounded,practiceText('No favorites yet','لا توجد مفضلة بعد'),const Color(0xFFB91C1C)),
   for(final entry in groups.entries)
    panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
     Row(children:[
      Container(width:38,height:38,alignment:Alignment.center,
       decoration:BoxDecoration(color:const Color(0xFFEAF2FF),borderRadius:BorderRadius.circular(11)),
       child:const Icon(Icons.menu_book_outlined,color:Brand.blue,size:21)),
      const SizedBox(width:9),
      Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
       Text('${entry.value.first['topic']}',style:const TextStyle(color:Brand.navy,fontSize:15,fontWeight:FontWeight.w800)),
       const SizedBox(height:3),
       Text('${entry.value.first['subject']} · ${entry.value.length} ${practiceText('questions','سؤال')}',
        style:const TextStyle(color:Brand.muted,fontSize:12)),
       Text([for(final k in ['country','certificate','grade','term'])if(entry.value.first[k]!=null) '${entry.value.first[k]}'].join(' · '),
        style:const TextStyle(color:Brand.muted,fontSize:10)),
      ])),
      IconButton(tooltip:practiceText('questions','الأسئلة'),
       onPressed:()=>setState((){if(!expandedFavoriteTopics.remove(entry.key))expandedFavoriteTopics.add(entry.key);}),
       icon:AnimatedRotation(turns:expandedFavoriteTopics.contains(entry.key)?0.5:0,
        duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:180),
        child:const Icon(Icons.keyboard_arrow_down_rounded,color:Brand.blue))),
     ]),
     const SizedBox(height:8),
     Row(children:[
      Expanded(child:DropdownButtonFormField<int>(
       key:ValueKey('favorite-count-${entry.key}-$favoriteCount-${entry.value.length}'),
       initialValue:practiceQuestionChoices(entry.value.length).contains(favoriteCount)?favoriteCount:practiceQuestionChoices(entry.value.length).last,
       isExpanded:true,decoration:practiceField(practiceText('Number of questions','عدد الأسئلة')),
       items:[for(final n in practiceQuestionChoices(entry.value.length))DropdownMenuItem(value:n,child:Text('$n'))],
       onChanged:busy?null:(n){if(n!=null)setState((){favoriteCount=n;favoriteRequestId=null;});})),
      const SizedBox(width:8),
      Expanded(child:FilledButton.icon(onPressed:busy?null:(){
       final choices=practiceQuestionChoices(entry.value.length);
       final n=choices.contains(favoriteCount)?favoriteCount:choices.last;
       if(n!=favoriteCount){favoriteCount=n;favoriteRequestId=null;}
       startFavorites(entry.key);
      },style:FilledButton.styleFrom(backgroundColor:const Color(0xFF1756B2),
       shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12))),
       icon:const Icon(Icons.play_arrow_rounded,size:19),
       label:Text(practiceText('Practice','تدرب'),textAlign:TextAlign.center))),
     ]),
     if(expandedFavoriteTopics.contains(entry.key))...[
      const Divider(height:18),
      for(final q in entry.value)
       Padding(padding:const EdgeInsets.symmetric(vertical:3),child:Container(
        decoration:BoxDecoration(color:const Color(0xFFF5F8FD),borderRadius:BorderRadius.circular(11)),
        child:ListTile(contentPadding:const EdgeInsetsDirectional.only(start:11,end:2),
         title:Text('${q['body']}',style:const TextStyle(color:Brand.navy,fontSize:14,height:1.4)),
         trailing:IconButton(tooltip:practiceText('Remove favorite','إزالة من المفضلة'),
          onPressed:busy?null:()=>removeFavorite(q),icon:const Icon(Icons.favorite_rounded,color:Color(0xFFB91C1C)))))),
     ],
    ])),
   if(moreFavorites)action(practiceText('Load more','عرض المزيد'),()=>loadFavorites(append:true)),
  ];
 }
 Future<void> loadAchievement()=>run(()async{
  achievement=await api.call('achievement');progressTab='overview';masterySubject=null;page='achievement';
 });
 Future<void> loadHistory({bool append=false})=>run(()async{
  final next=append?historyPage+1:1;
  final r=await api.call('attempts',query:{'page':'$next'});
  final list=r['data'] as List;
  history=append?[...history,...list]:list;historyPage=next;
  moreHistory=r['next_page_url']!=null;
  if(!append)historyFilter='all';
  page='history';
 });
 int? get studentId=>(account?['id'] as num?)?.toInt();
 Future<void> persistDraft({int? position}) async{
  final student=studentId,a=attempt;
  if(student==null||a==null||a['submitted_at']!=null)return;
  await drafts.save(student:student,attempt:(a['id'] as num).toInt(),position:position??index,answers:answers,startedAtMillis:practiceStartedAt?.millisecondsSinceEpoch);
 }
 Future<void> editDraft(VoidCallback edit)=>run(()async{
  edit();await persistDraft();
 });
 // Advance only for a complete answer, after the draft (including its next
 // position) has been saved. Manual navigation and ordering edits stay put.
 Future<void> answerAndAdvance(String id,VoidCallback edit)=>run(()async{
  final questions=attempt?['questions'] as List?;
  if(page!='quiz'||questions==null||index<0||index>=questions.length)return;
  final question=questions[index];
  if('${question['id']}'!=id)return;
  edit();
  final next=isCompleteHomeworkAnswer(question,answers[id])&&index<questions.length-1?index+1:index;
  await persistDraft(position:next);
  if(mounted)setState(()=>index=next);
 });
 Future<void> restoreAttempt(int id) async {
  final student=studentId!;
  final data=await api.call('attempts/$id');
  final saved=await drafts.read(student,id);
  attempt=data;answers.clear();index=0;practiceStartedAt=null;completedDurationSeconds=null;
  if(data['submitted_at']!=null){
   completedDurationSeconds=await drafts.readDuration(student,id);
   page='result';reviewFilter='all';reviewPosition=0;await drafts.remove(student,id);return;
  }
  final started=saved?['started_at_millis'];
  practiceStartedAt=started is int&&started>0&&started<=DateTime.now().millisecondsSinceEpoch?DateTime.fromMillisecondsSinceEpoch(started,isUtc:true):DateTime.now().toUtc();
  final questions=data['questions'] as List;
  if(saved!=null&&questions.isNotEmpty){
   answers.addAll(PracticeDraftStore.validAnswers(questions,saved['answers'] as Map));
   index=(saved['position'] as int).clamp(0,questions.length-1).toInt();
  }
  page='quiz';await persistDraft();
 }
 Future<void> openAttempt(dynamic id)=>run(()=>restoreAttempt((id as num).toInt()));
 Future<void> discardPractice()async{
  final confirm=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(
   title:Text(practiceText('Discard practice?','إنهاء التدريب دون احتساب؟')),
   content:Text(practiceText('This unfinished attempt will not count toward your progress.','لن تُحتسب هذه المحاولة غير المكتملة ضمن نتائجك.')),
   actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(practiceText('Cancel','إلغاء'))),TextButton(onPressed:()=>Navigator.pop(c,true),child:Text(practiceText('Discard','إنهاء')))]));
  if(confirm!=true||!mounted)return;
  await run(()async{
   final id=(attempt!['id'] as num).toInt();
   await api.call('attempts/$id',method:'DELETE');
   await drafts.remove(studentId!,id);
   attempt=null;answers.clear();requestId=null;await catalog();
  });
 }
 String field(String name)=>switch(name){
  'country'=>practiceText('Country','الدولة'),'certificate'=>practiceText('Certificate','الشهادة'),
  'grade'=>practiceText('Grade','الصف الدراسي'),'term'=>practiceText('Term','الفصل الدراسي'),
  'subject'=>practiceText('Subject','المادة'),'topic'=>practiceText('Topics','الموضوعات'),_=>name};
 Widget action(String label,VoidCallback? onTap)=>Padding(
  padding:const EdgeInsets.symmetric(vertical:4),
  child:FilledButton(onPressed:busy?null:onTap,style:FilledButton.styleFrom(
   minimumSize:const Size.fromHeight(48),backgroundColor:const Color(0xFF1756B2),
   foregroundColor:Colors.white,shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(14))),
   child:Text(label,textAlign:TextAlign.center,style:const TextStyle(fontWeight:FontWeight.w700))));
 Widget panel(Widget child,{EdgeInsetsGeometry padding=const EdgeInsets.all(12)})=>Container(
  margin:const EdgeInsets.symmetric(vertical:4),
  decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(18),
   border:Border.all(color:const Color(0xFFE0E8F4))),
  padding:padding,child:child);
 InputDecoration practiceField(String label,{IconData? icon})=>InputDecoration(
  labelText:label,labelStyle:const TextStyle(fontSize:12,fontWeight:FontWeight.w600,color:Brand.muted),
  floatingLabelStyle:const TextStyle(fontSize:12,fontWeight:FontWeight.w700,color:Brand.blue),
  isDense:true,filled:true,fillColor:const Color(0xFFF5F8FD),
  prefixIcon:icon==null?null:Icon(icon,size:19,color:Brand.blue),
  prefixIconConstraints:const BoxConstraints(minWidth:38,minHeight:40),
  contentPadding:const EdgeInsets.symmetric(horizontal:10,vertical:12),
  border:OutlineInputBorder(borderRadius:BorderRadius.circular(12),borderSide:BorderSide.none),
  enabledBorder:OutlineInputBorder(borderRadius:BorderRadius.circular(12),
   borderSide:const BorderSide(color:Color(0xFFE2E9F4))),
  focusedBorder:OutlineInputBorder(borderRadius:BorderRadius.circular(12),
   borderSide:const BorderSide(color:Brand.blue,width:1.5)));
 List<dynamic> get visibleTopics=>options;
 String topicUnit(dynamic v){final name='${v['topic']}';final at=name.indexOf(' - ');return at>0?name.substring(0,at):practiceText('Topics','الموضوعات');}
 String topicLabel(dynamic v){final name='${v['topic']}';final at=name.indexOf(' - ');return at>0?name.substring(at+3):name;}
 List<Widget> topicRows(){
  final groups=<String,List<dynamic>>{};
  for(final v in visibleTopics){groups.putIfAbsent(topicUnit(v),()=>[]).add(v);}
  final summary=allMatching?practiceText('All topics','كل الموضوعات'):
   selected.isEmpty?practiceText('Select topics','اختر الموضوعات'):
   selected.length==1?topicLabel(visibleTopics.firstWhere((v)=>selected.contains(v['id']))):
   '$selectedTopicCount ${practiceText('topics selected','موضوع محدد')}';
  return [
   Material(
    color:const Color(0xFFEDF4FF),
    shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(14),
     side:const BorderSide(color:Color(0xFFD5E4FA))),
    clipBehavior:Clip.antiAlias,
    child:Semantics(button:true,expanded:showTopicDetails,
     child:InkWell(key:const Key('practice-topic-summary'),
      onTap:groups.isEmpty?null:()=>setState(()=>showTopicDetails=!showTopicDetails),
      child:Padding(padding:const EdgeInsets.symmetric(horizontal:12,vertical:10),
       child:Row(children:[
        Container(width:38,height:38,alignment:Alignment.center,
         decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(11)),
         child:const Icon(Icons.menu_book_rounded,color:Brand.blue,size:21)),
        const SizedBox(width:10),
        Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
         Text(field('topic'),style:const TextStyle(color:Brand.muted,fontSize:11,fontWeight:FontWeight.w600)),
         const SizedBox(height:3),
         Text(summary,maxLines:2,overflow:TextOverflow.ellipsis,
          style:const TextStyle(color:Brand.navy,fontSize:14,fontWeight:FontWeight.w800)),
        ])),
        const SizedBox(width:8),
        Column(mainAxisSize:MainAxisSize.min,children:[
         Text('$selectedCount',key:const Key('practice-selected-question-total'),
          style:const TextStyle(color:Brand.blue,fontSize:19,fontWeight:FontWeight.w800)),
         Text(practiceText('questions','سؤال'),style:const TextStyle(color:Brand.muted,fontSize:11)),
        ]),
        const SizedBox(width:6),
        AnimatedRotation(turns:showTopicDetails?0.5:0.0,
         duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:180),
         child:const Icon(Icons.keyboard_arrow_down_rounded,color:Brand.blue,size:24)),
       ]))))),
   if(groups.isEmpty)Padding(padding:const EdgeInsets.all(10),child:Text(practiceText('No matching topics','لا توجد موضوعات مطابقة'))),
   if(showTopicDetails&&groups.isNotEmpty)...[
    const SizedBox(height:6),
    Semantics(selected:allMatching,button:true,child:ListTile(
     key:const Key('practice-all-topics'),
     leading:Icon(allMatching?Icons.radio_button_checked:Icons.radio_button_off,color:Brand.blue),
     onTap:busy?null:chooseAllTopics,
     title:Text(practiceText('All topics','كل الموضوعات'),style:const TextStyle(fontWeight:FontWeight.w700,fontSize:13)),
     trailing:Text('$totalQuestions',style:const TextStyle(color:Brand.blue,fontWeight:FontWeight.w800)),
     contentPadding:const EdgeInsets.symmetric(horizontal:4))),
    Padding(padding:const EdgeInsets.symmetric(horizontal:8,vertical:4),
     child:Text(practiceText('Select topics','اختر الموضوعات'),style:const TextStyle(color:Brand.muted,fontSize:12,fontWeight:FontWeight.w700))),
    if(!allMatching&&selected.length>=maxExplicitTopics)
     Padding(padding:const EdgeInsets.all(6),child:Text(
      practiceText('Choose up to 100 topics or select all.','اختر حتى 100 موضوع أو اختر الكل.'),
      style:const TextStyle(color:Brand.muted,fontSize:12))),
    for(final group in groups.entries)...[
     if(group.key!=practiceText('Topics','الموضوعات'))
      Padding(padding:const EdgeInsets.fromLTRB(6,8,6,3),child:Text(group.key,
       style:const TextStyle(color:Brand.muted,fontSize:12,fontWeight:FontWeight.w700))),
     for(final v in group.value)Padding(padding:const EdgeInsets.only(top:5),child:Material(
      color:!allMatching&&selected.contains(v['id'])?const Color(0xFFF0F6FF):Colors.white,
      shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(11),
       side:BorderSide(color:!allMatching&&selected.contains(v['id'])?const Color(0xFFB5CDF5):const Color(0xFFE0E8F4))),
      clipBehavior:Clip.antiAlias,
      child:CheckboxListTile(
       key:ValueKey('practice-topic-${v['id']}'),
       value:!allMatching&&selected.contains(v['id']),
       activeColor:Brand.blue,controlAffinity:ListTileControlAffinity.leading,
       contentPadding:const EdgeInsets.symmetric(horizontal:8),
       title:Text(topicLabel(v),style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w600)),
       secondary:Container(padding:const EdgeInsets.symmetric(horizontal:9,vertical:5),
        decoration:BoxDecoration(color:const Color(0xFFEAF2FF),borderRadius:BorderRadius.circular(9)),
        child:Text('${topicCount(v)}',style:const TextStyle(color:Brand.blue,fontWeight:FontWeight.w800))),
       onChanged:busy||(!allMatching&&selected.length>=maxExplicitTopics&&!selected.contains(v['id']))?
        null:(_)=>toggleTopic(v['id'] as int)))),
    ],
    if(moreTopics)TextButton(onPressed:busy?null:()=>run(()=>catalog(append:true)),
     child:Text(practiceText('More topics','موضوعات أخرى'))),
   ],
  ];
 }
 Widget questionCountFilter(){
  final choices=countChoices;
  return DropdownButtonFormField<int>(
   key:ValueKey('practice-question-count:$count:${choices.join(",")}'),
   initialValue:choices.contains(count)?count:null,isExpanded:true,
   decoration:practiceField(practiceText('Number of questions','عدد الأسئلة'),icon:Icons.quiz_outlined),
   hint:Text(practiceText('Select topics','اختر الموضوعات'),maxLines:1,overflow:TextOverflow.ellipsis),
   items:[for(final n in choices)DropdownMenuItem(value:n,child:Text('$n'))],
   onChanged:busy||choices.isEmpty?null:(n){if(n!=null)setState((){count=n;requestId=null;});});
 }
 Widget practiceOptions()=>panel(SwitchListTile(dense:true,contentPadding:EdgeInsets.zero,
  title:Text(practiceText('Practice my mistakes','تدرب على أخطائي'),style:const TextStyle(fontSize:13,fontWeight:FontWeight.w600)),
  value:mode=='mistakes',onChanged:busy?null:(v)=>run(()=>catalog(nextMode:v?'mistakes':'normal'))));
 Widget curriculumFilter(String name){
  final values=(facets[name] as List? ?? []).where((v)=>v!=null&&v.toString().trim().isNotEmpty).map((v)=>v.toString()).toSet();
  if(filters[name]!=null)values.add(filters[name]!);
  return DropdownButtonFormField<String>(
   key:ValueKey('$name:${filters[name]??''}:${values.join('|')}'),
   initialValue:filters[name]??'',isExpanded:true,
   decoration:practiceField(field(name)).copyWith(
    fillColor:filters.containsKey(name)?const Color(0xFFEDF4FF):const Color(0xFFF5F8FD),
    enabledBorder:OutlineInputBorder(borderRadius:BorderRadius.circular(12),
     borderSide:BorderSide(color:name=='subject'&&!hasSubject?const Color(0xFFDC2626):
      filters.containsKey(name)?const Color(0xFFB5CDF5):const Color(0xFFE2E9F4)))),
   style:TextStyle(color:name=='subject'&&!hasSubject?const Color(0xFFB91C1C):Brand.navy,fontSize:14,fontWeight:FontWeight.w600),
   items:[DropdownMenuItem(value:'',child:Text(name=='subject'?practiceText('Choose a subject first','اختر المادة أولًا'):practiceText('All','الكل'),maxLines:1,overflow:TextOverflow.ellipsis)),
    for(final v in values)DropdownMenuItem(value:v,child:Text(v,maxLines:1,overflow:TextOverflow.ellipsis))],
   onChanged:busy?null:(v)=>selectFilter(name,v));
 }
 List<Widget> catalogWidgets()=>[
  if(!available&&!busy)action(practiceText('Retry','إعادة المحاولة'),initialize),
  if(available)...[
   Container(
    key:const Key('practice-curriculum-grid'),
    padding:const EdgeInsets.all(12),
    decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(18),
     border:Border.all(color:const Color(0xFFE0E8F4))),
    child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
     LayoutBuilder(builder:(context,bounds){
      final twoColumns=bounds.maxWidth>=260&&MediaQuery.textScalerOf(context).scale(14)<=18;
      final width=twoColumns?(bounds.maxWidth-8)/2:bounds.maxWidth;
      return Wrap(spacing:8,runSpacing:10,children:[
       for(final name in practiceCurriculumOrder)SizedBox(
        width:width,child:curriculumFilter(name)),
       SizedBox(width:width,child:questionCountFilter()),
      ]);
     }),
     if(filters.isNotEmpty||topicSearch.isNotEmpty)
      Align(alignment:AlignmentDirectional.centerEnd,child:TextButton.icon(onPressed:busy?null:resetFilters,
       icon:const Icon(Icons.filter_alt_off_outlined,size:17),
       label:Text(practiceText('Clear filters','مسح الفلاتر')))),
    ])),
   const SizedBox(height:5),
   panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:topicRows())),
  ]
 ];
 List<Widget> emailWidgets()=>[
  panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   Icon(Icons.alternate_email_rounded,size:44,color:Theme.of(context).colorScheme.primary),
   const SizedBox(height:12),
   Text(practiceText('Use your own email or an authorized guardian email to save your results.','استخدم بريدك أو بريد ولي أمر مصرح به لحفظ نتائجك.'),style:Theme.of(context).textTheme.titleMedium,textAlign:TextAlign.center),
   const SizedBox(height:8),
   Text(practiceText('Your practice profile stays on this device. Email ownership is not verified.','ملف تدريباتك مرتبط بهذا الجهاز. لا يتم التحقق من ملكية البريد.'),textAlign:TextAlign.center,style:Theme.of(context).textTheme.bodySmall),
   const SizedBox(height:16),
   TextField(controller:email,keyboardType:TextInputType.emailAddress,autocorrect:false,textDirection:TextDirection.ltr,textInputAction:TextInputAction.done,onSubmitted:(_)=>send(),decoration:InputDecoration(prefixIcon:const Icon(Icons.email_outlined),labelText:practiceText('Email','البريد الإلكتروني'))),
   const SizedBox(height:8),
   action(practiceText('Save','متابعة'),send),
   TextButton(onPressed:busy?null:()=>setState((){page='catalog';changing=false;error=null;}),child:Text(practiceText('Cancel','إلغاء')))
  ]))
 ];
 Widget quizHeader(){
  final questions=attempt!['questions'] as List;
  final q=questions[index] as Map;
  final answered=questions.where((v)=>isCompleteHomeworkAnswer(v,answers['${v['id']}'])).length;
  final favorite=q['favorite']==true;
  return Container(
   key:const Key('practice-quiz-header'),
   padding:const EdgeInsets.fromLTRB(6,4,6,10),
   decoration:const BoxDecoration(
    borderRadius:BorderRadius.vertical(bottom:Radius.circular(20)),
    gradient:LinearGradient(colors:[Color(0xFF102443),Color(0xFF205CAB),Color(0xFF2276B8)],
     begin:AlignmentDirectional.topStart,end:AlignmentDirectional.bottomEnd)),
   child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,mainAxisSize:MainAxisSize.min,children:[
    Row(children:[
     IconButton(tooltip:practiceText('Save & exit','حفظ وخروج'),color:Colors.white,
      onPressed:busy?null:()=>run(()async{await persistDraft();await catalog();}),
      icon:Icon(rtl?Icons.arrow_forward_rounded:Icons.arrow_back_rounded,size:22)),
     Expanded(child:Text('${practiceText('Question','السؤال')} ${index+1}/${questions.length}',
      key:const Key('practice-quiz-position'),maxLines:2,overflow:TextOverflow.ellipsis,
      style:const TextStyle(color:Colors.white,fontSize:16,fontWeight:FontWeight.w800))),
     IconButton(key:const Key('practice-quiz-favorite'),
      tooltip:favorite?practiceText('Remove favorite','إزالة من المفضلة'):practiceText('Add favorite','إضافة إلى المفضلة'),
      onPressed:busy?null:()=>toggleFavorite(q),
      color:favorite?const Color(0xFFFFA9B9):Colors.white,
      icon:Icon(favorite?Icons.favorite_rounded:Icons.favorite_border_rounded,size:23)),
     IconButton(tooltip:practiceText('Printable PDF','PDF للطباعة'),color:Colors.white,
      onPressed:busy?null:shareWorksheet,icon:const Icon(Icons.picture_as_pdf_outlined,size:22)),
     PopupMenuButton<String>(
      tooltip:practiceText('More','المزيد'),enabled:!busy,
      icon:const Icon(Icons.more_vert_rounded,color:Colors.white),
      onSelected:(value){if(value=='discard')discardPractice();},
      itemBuilder:(_)=>[
       PopupMenuItem(value:'discard',child:Row(children:[
        const Icon(Icons.close_rounded,color:Color(0xFFB91C1C),size:20),
        const SizedBox(width:8),
        Flexible(child:Text(practiceText('Discard','إنهاء'),style:const TextStyle(color:Color(0xFFB91C1C)))),
       ])),
      ]),
    ]),
    Padding(padding:const EdgeInsets.symmetric(horizontal:12),child:Row(children:[
     Expanded(child:ClipRRect(borderRadius:BorderRadius.circular(8),child:LinearProgressIndicator(
      value:answered/questions.length,minHeight:7,backgroundColor:const Color(0x38FFFFFF),
      color:const Color(0xFF9FE8FF),semanticsLabel:practiceText('Practice progress','تقدم التدريب'),
      semanticsValue:'$answered/${questions.length}'))),
     const SizedBox(width:10),
     Text('$answered/${questions.length}',style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w800)),
     const SizedBox(width:4),
     const Icon(Icons.check_circle_outline_rounded,color:Color(0xFF9FF5C6),size:16),
     const SizedBox(width:10),
     _PracticeElapsedClock(startedAt:practiceStartedAt,label:practiceText('Time elapsed','الوقت المستغرق')),
    ])),
   ]));
 }
 List<Widget> quizWidgets(){
  final questions=attempt!['questions'] as List;
  if(questions.isEmpty)return [Text(practiceText('No questions','لا توجد أسئلة'))];
  final q=(questions[index] as Map).cast<String,dynamic>(),id='${q['id']}',opts=q['options'],type=q['type'];
  final answer=answers[id];
  return [
   Container(key:ValueKey('practice-question-$id'),width:double.infinity,
    padding:const EdgeInsets.fromLTRB(14,14,14,15),
    decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(16),
     border:Border.all(color:const Color(0xFFE0E8F4))),
    child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
     if(type=='matching'||type=='ordering')...[
      Text(type=='matching'?practiceText('Matching','توصيل'):practiceText('Ordering','ترتيب'),
       style:const TextStyle(color:Brand.blue,fontSize:12,fontWeight:FontWeight.w700)),
      const SizedBox(height:6),
     ],
     Text('${q['body']}',style:const TextStyle(color:Brand.navy,fontSize:17,height:1.45,fontWeight:FontWeight.w700)),
    ])),
   const SizedBox(height:10),
   if(type=='matching'&&opts is Map)...[
    for(int i=0;i<(opts['left'] as List).length;i++) ListTile(title:Text('${opts['left'][i]}'),subtitle:DropdownButtonFormField<int>(key:ValueKey('practice-match-$id-$i-${answer is List&&i<answer.length?answer[i]:null}'),isExpanded:true,initialValue:answer is List&&i<answer.length?answer[i] as int?:null,hint:Text(practiceText('Select a function','اختر الإجابة')),items:List.generate((opts['right'] as List).length,(j)=>DropdownMenuItem(value:j,child:Text('${opts['right'][j]}',overflow:TextOverflow.ellipsis))),onChanged:busy?null:(v)=>answerAndAdvance(id,(){final a=answer is List?List<dynamic>.from(answer):List<dynamic>.filled((opts['left'] as List).length,null);for(int k=0;k<a.length;k++){if(a[k]==v)a[k]=null;}a[i]=v;answers[id]=a;})))
   ]else if(type=='ordering'&&opts is List)...[
    for(int i=0;i<opts.length;i++)ListTile(title:Text('${opts[(answer is List?answer:List.generate(opts.length,(n)=>n))[i] as int]}'),trailing:Row(mainAxisSize:MainAxisSize.min,children:[
     IconButton(onPressed:busy||i==0?null:()=>move(id,opts.length,i,i-1),icon:const Icon(Icons.arrow_upward)),
     IconButton(onPressed:busy||i==opts.length-1?null:()=>move(id,opts.length,i,i+1),icon:const Icon(Icons.arrow_downward))])),
    action(practiceText('Confirm order','تأكيد الترتيب'),()=>answerAndAdvance(id,()=>answers[id]??=List.generate(opts.length,(n)=>n)))
   ]else if(opts is List)...[
    for(int i=0;i<opts.length;i++) Padding(padding:const EdgeInsets.only(bottom:8),child:Semantics(selected:answer==i,button:true,child:Material(
     color:answer==i?const Color(0xFFE8F1FF):Colors.white,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(14),
      side:BorderSide(color:answer==i?Brand.blue:const Color(0xFFE0E8F4),width:answer==i?1.5:1)),
     clipBehavior:Clip.antiAlias,child:ListTile(
      contentPadding:const EdgeInsets.symmetric(horizontal:12,vertical:3),
      leading:Container(width:32,height:32,alignment:Alignment.center,
       decoration:BoxDecoration(color:answer==i?Brand.blue:const Color(0xFFF0F4FA),
        borderRadius:BorderRadius.circular(10)),
       child:Text(String.fromCharCode(65+i),style:TextStyle(color:answer==i?Colors.white:Brand.navy,fontWeight:FontWeight.w700))),
      title:Text('${opts[i]}',style:const TextStyle(fontSize:15,height:1.4,color:Brand.navy)),
      trailing:Icon(answer==i?Icons.radio_button_checked:Icons.radio_button_off,
       color:answer==i?Brand.blue:Brand.muted,size:21),
      onTap:busy?null:()=>answerAndAdvance(id,()=>answers[id]=i))))),
   ],

  ];
 }
 void move(String id,int length,int from,int to){editDraft((){final a=answers[id] is List?List<dynamic>.from(answers[id] as List):List.generate(length,(i)=>i);final v=a.removeAt(from);a.insert(to,v);answers[id]=a;});}
 bool reviewCorrect(dynamic q)=>q['earned']!=null&&q['earned']==q['points'];
 List<dynamic> get reviewQuestions=>attempt?['questions'] as List? ?? const [];
 List<int> get reviewIndices=>[
  for(int i=0;i<reviewQuestions.length;i++)
   if(reviewFilter=='all'||(reviewFilter=='correct'&&reviewCorrect(reviewQuestions[i]))||
    (reviewFilter=='review'&&!reviewCorrect(reviewQuestions[i])))i,
 ];
 void setReviewFilter(String filter)=>setState((){reviewFilter=filter;reviewPosition=0;});
 String answerText(dynamic q,dynamic value){
  final opts=q['options'];
  String option(List values,dynamic i)=>i is int&&i>=0&&i<values.length?'${values[i]}':'—';
  if(value is int&&opts is List)return option(opts,value);
  if(value is List&&opts is Map&&q['type']=='matching'&&opts['left'] is List&&opts['right'] is List){
   final left=opts['left'] as List,right=opts['right'] as List;
   return List.generate(left.length,(i)=>'${left[i]} → ${option(right,i<value.length?value[i]:null)}').join('\n');
  }
  if(value is List&&opts is List)return value.map((i)=>option(opts,i)).join(' → ');
  return '—';
 }
 Widget reviewAction({required String tooltip,required IconData icon,required VoidCallback? onTap,Color color=Brand.muted})=>
  IconButton(tooltip:tooltip,onPressed:onTap,icon:Icon(icon,color:color,size:21),
   style:IconButton.styleFrom(minimumSize:const Size(44,44),padding:EdgeInsets.zero));
 Widget answerBlock(String label,String value,Color color,Color background,IconData icon)=>Container(
  width:double.infinity,padding:const EdgeInsets.all(12),
  decoration:BoxDecoration(color:background,borderRadius:BorderRadius.circular(12)),
  child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
   Row(children:[Icon(icon,color:color,size:17),const SizedBox(width:6),
    Expanded(child:Text(label,style:TextStyle(color:color,fontSize:12,fontWeight:FontWeight.w800)))]),
   const SizedBox(height:5),
   Text(value,style:TextStyle(color:color,fontSize:15,height:1.4,fontWeight:FontWeight.w600)),
  ]));
 Widget reviewedQuestion(Map q,int number){
  final correct=reviewCorrect(q);
  const good=Color(0xFF166534),bad=Color(0xFFB91C1C);
  final options=q['options'],key=q['answer_key']??q['correct_index'];
  final chosen=q['answer'];
  final choices=options is List&&(q['type']=='mcq'||q['type']=='true_false')&&
   key is int&&key>=0&&key<options.length;
  final canFeedback=q['feedback_available']==true;
  return Container(key:ValueKey('review-question-$number'),
   decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(17),
    border:Border.all(color:const Color(0xFFE0E8F4))),
   child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
    Padding(padding:const EdgeInsetsDirectional.fromSTEB(12,3,3,3),child:Row(children:[
     Container(width:32,height:32,alignment:Alignment.center,
      decoration:BoxDecoration(color:correct?const Color(0xFFE1F5EB):const Color(0xFFFEECEC),borderRadius:BorderRadius.circular(10)),
      child:Icon(correct?Icons.check_rounded:Icons.close_rounded,color:correct?good:bad,size:21)),
     const SizedBox(width:8),
     Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
      Text('${practiceText('Question','السؤال')} $number',maxLines:2,
       style:const TextStyle(color:Brand.navy,fontWeight:FontWeight.w800,fontSize:14)),
      Text('${q['earned']??'—'} / ${q['points']??'—'}',style:TextStyle(color:correct?good:bad,fontSize:12,fontWeight:FontWeight.w700)),
     ])),
     reviewAction(tooltip:q['favorite']==true?practiceText('Remove favorite','إزالة من المفضلة'):practiceText('Add favorite','إضافة إلى المفضلة'),
      icon:q['favorite']==true?Icons.favorite_rounded:Icons.favorite_border_rounded,color:q['favorite']==true?bad:Brand.muted,onTap:busy?null:()=>toggleFavorite(q)),
     if(canFeedback)reviewAction(tooltip:q['liked']==true?practiceText('Remove like','إلغاء الإعجاب'):practiceText('Like question','أعجبني السؤال'),
      icon:q['liked']==true?Icons.thumb_up_rounded:Icons.thumb_up_outlined,color:q['liked']==true?Brand.blue:Brand.muted,onTap:busy?null:()=>toggleLike(q)),
     if(canFeedback)reviewAction(tooltip:q['reported']==true?practiceText('Reported','تم الإبلاغ'):practiceText('Report a question','الإبلاغ عن سؤال'),
      icon:q['reported']==true?Icons.flag_rounded:Icons.outlined_flag,color:q['reported']==true?bad:Brand.muted,
      onTap:busy||q['reported']==true?null:()=>reportQuestion(q)),
    ])),
    const Divider(height:1,color:Color(0xFFE8EDF5)),
    Padding(padding:const EdgeInsets.all(12),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
     Text('${q['body']}',style:const TextStyle(color:Brand.navy,fontSize:17,height:1.45,fontWeight:FontWeight.w700)),
     const SizedBox(height:12),
     if(choices)...[
      for(int i=0;i<options.length;i++)...[
       Container(padding:const EdgeInsets.all(10),decoration:BoxDecoration(
        color:i==key?const Color(0xFFE8F7EF):i==chosen?const Color(0xFFFFEEEE):const Color(0xFFF6F8FC),
        border:Border.all(color:i==key?const Color(0xFF83CFA5):i==chosen?const Color(0xFFE5A3A3):const Color(0xFFE0E8F4)),
        borderRadius:BorderRadius.circular(12)),
        child:Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
         Container(width:30,height:30,alignment:Alignment.center,
          decoration:BoxDecoration(color:i==key?good:i==chosen?bad:Colors.white,borderRadius:BorderRadius.circular(9)),
          child:Text(String.fromCharCode(65+i),style:TextStyle(color:i==key||i==chosen?Colors.white:Brand.navy,fontWeight:FontWeight.w800))),
         const SizedBox(width:9),
         Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
          Text('${options[i]}',style:TextStyle(color:i==key?good:i==chosen?bad:Brand.navy,fontSize:15,height:1.35,fontWeight:FontWeight.w600)),
          if(i==key||i==chosen)...[
           const SizedBox(height:4),
           Text(i==key&&i==chosen?'${practiceText('Your answer','إجابتك')} · ${practiceText('Correct answer','الإجابة الصحيحة')}':
            i==key?practiceText('Correct answer','الإجابة الصحيحة'):practiceText('Your answer','إجابتك'),
            style:TextStyle(color:i==key?good:bad,fontSize:11,fontWeight:FontWeight.w700)),
          ],
         ])),
         if(i==key||i==chosen)Icon(i==key?Icons.check_circle_rounded:Icons.cancel_rounded,color:i==key?good:bad,size:20),
        ])),
       const SizedBox(height:6),
      ],
      if(chosen is! int||chosen<0||chosen>=options.length)
       answerBlock(practiceText('Your answer','إجابتك'),answerText(q,chosen),bad,const Color(0xFFFFEEEE),Icons.info_outline_rounded),
     ]else...[
      answerBlock(practiceText('Your answer','إجابتك'),answerText(q,chosen),correct?good:bad,
       correct?const Color(0xFFE8F7EF):const Color(0xFFFFEEEE),correct?Icons.check_circle_outline_rounded:Icons.info_outline_rounded),
      if(!correct||answerText(q,chosen)!=answerText(q,key))...[
       const SizedBox(height:8),
       answerBlock(practiceText('Correct answer','الإجابة الصحيحة'),answerText(q,key),good,const Color(0xFFE8F7EF),Icons.check_circle_outline_rounded),
      ],
     ],
     if(q['reported']==true)Padding(padding:const EdgeInsets.only(top:7),
      child:Text(practiceText('Report sent for review.','تم إرسال البلاغ للمراجعة.'),style:const TextStyle(color:Brand.muted,fontSize:12))),
    ])),
   ]));
 }
 Widget reviewHeader(){
  final questions=reviewQuestions,correct=questions.where(reviewCorrect).length;
  final score=double.tryParse('${attempt?['score']}')??0,total=double.tryParse('${attempt?['total']}')??0;
  final ratio=total>0?(score/total).clamp(0.0,1.0).toDouble():0.0;
  return Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   Container(key:const Key('practice-review-header'),
    padding:const EdgeInsets.fromLTRB(8,3,8,12),
    decoration:const BoxDecoration(borderRadius:BorderRadius.vertical(bottom:Radius.circular(20)),
     gradient:LinearGradient(colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),
    child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
     Row(children:[
      IconButton(tooltip:practiceText('Back','رجوع'),color:Colors.white,
       onPressed:busy?null:()=>run(()=>catalog()),icon:Icon(rtl?Icons.arrow_forward_rounded:Icons.arrow_back_rounded)),
      Expanded(child:Text(practiceText('Review your answers','راجع إجاباتك'),maxLines:2,overflow:TextOverflow.ellipsis,
       style:const TextStyle(color:Colors.white,fontSize:16,fontWeight:FontWeight.w800))),
      IconButton(tooltip:practiceText('Printable PDF','PDF للطباعة'),color:Colors.white,onPressed:busy?null:shareWorksheet,icon:const Icon(Icons.picture_as_pdf_outlined)),
      IconButton(tooltip:practiceText('My achievement','تحصيلي الدراسي'),color:Colors.white,onPressed:busy?null:loadAchievement,icon:const Icon(Icons.bar_chart_rounded)),
     ]),
     Padding(padding:const EdgeInsets.symmetric(horizontal:10),child:Row(children:[
      SizedBox(width:64,height:64,child:Stack(alignment:Alignment.center,children:[
       SizedBox(width:60,height:60,child:CircularProgressIndicator(value:ratio,strokeWidth:5,
        backgroundColor:const Color(0x33FFFFFF),color:const Color(0xFF9FF5C6))),
       Text('${(ratio*100).round()}%',style:const TextStyle(color:Colors.white,fontSize:16,fontWeight:FontWeight.w900)),
      ])),
      const SizedBox(width:12),
      Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
       Text('${practiceText('Score','النتيجة')}: ${attempt?['score']} / ${attempt?['total']}',
        style:const TextStyle(color:Colors.white,fontSize:17,fontWeight:FontWeight.w800)),
       const SizedBox(height:6),
       Text('$correct / ${questions.length} ${practiceText('Correct answers','إجابات صحيحة')}',
        style:const TextStyle(color:Color(0xFFBDF6D5),fontSize:12,fontWeight:FontWeight.w600)),
       if(completedDurationSeconds!=null)...[
        const SizedBox(height:4),
        Text('${practiceText('Time elapsed','الوقت المستغرق')}: ${practiceElapsedLabel(completedDurationSeconds!)}',style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w700)),
       ],
      ])),
     ])),
    ])),
   Padding(padding:const EdgeInsets.fromLTRB(10,8,10,0),child:Row(children:[
    for(final item in [('all',practiceText('All','الكل'),questions.length),('correct',practiceText('Correct answers','إجابات صحيحة'),correct),('review',practiceText('Questions to review','أسئلة للمراجعة'),questions.length-correct)])
     Expanded(child:Padding(padding:const EdgeInsets.symmetric(horizontal:2),child:Material(
      color:reviewFilter==item.$1?const Color(0xFFE2EDFF):Colors.white,
      shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(11),
       side:BorderSide(color:reviewFilter==item.$1?Brand.blue:const Color(0xFFE0E8F4))),
      clipBehavior:Clip.antiAlias,child:InkWell(onTap:()=>setReviewFilter(item.$1),
       child:Semantics(selected:reviewFilter==item.$1,button:true,
        child:Padding(padding:const EdgeInsets.symmetric(vertical:7,horizontal:3),child:Column(children:[
         Text('${item.$3}',style:TextStyle(color:item.$1=='correct'?const Color(0xFF166534):item.$1=='review'?const Color(0xFFB91C1C):Brand.blue,fontSize:16,fontWeight:FontWeight.w800)),
         Text(item.$2,maxLines:2,textAlign:TextAlign.center,overflow:TextOverflow.ellipsis,
          style:const TextStyle(color:Brand.navy,fontSize:11,fontWeight:FontWeight.w600)),
        ]))))))),
   ])),
  ]);
 }
 List<Widget> resultWidgets(){
  final indices=reviewIndices;
  if(indices.isEmpty)return [
   Padding(padding:const EdgeInsets.all(24),child:Column(children:[
    const Icon(Icons.check_circle_outline_rounded,color:Brand.green,size:44),
    const SizedBox(height:10),
    Text(practiceText('No questions','لا توجد أسئلة'),textAlign:TextAlign.center,
     style:const TextStyle(color:Brand.navy,fontWeight:FontWeight.w700)),
   ])),
  ];
  final questionIndex=indices[reviewPosition.clamp(0,indices.length-1).toInt()];
  return [reviewedQuestion(reviewQuestions[questionIndex] as Map,questionIndex+1)];
 }
 Widget reviewFooter(){
  final indices=reviewIndices;
  if(indices.isEmpty)return const SizedBox.shrink();
  final position=reviewPosition.clamp(0,indices.length-1).toInt();
  return Material(color:Colors.white,elevation:2,child:Padding(
   padding:const EdgeInsets.fromLTRB(10,6,10,8),
   child:Column(mainAxisSize:MainAxisSize.min,children:[
    Text('${position+1} / ${indices.length}',style:const TextStyle(color:Brand.muted,fontWeight:FontWeight.w700,fontSize:12)),
    const SizedBox(height:4),
    Row(children:[
     Expanded(child:OutlinedButton.icon(onPressed:busy||position==0?null:()=>setState(()=>reviewPosition=position-1),
      icon:Icon(rtl?Icons.arrow_forward_rounded:Icons.arrow_back_rounded,size:18),
      label:Text(practiceText('Previous','السابق'),textAlign:TextAlign.center))),
     const SizedBox(width:8),
     Expanded(child:FilledButton.icon(onPressed:busy?null:position<indices.length-1?
      ()=>setState(()=>reviewPosition=position+1):()=>run(()=>catalog()),
      icon:Icon(position<indices.length-1?(rtl?Icons.arrow_back_rounded:Icons.arrow_forward_rounded):Icons.check_rounded,size:18),
      label:Text(position<indices.length-1?practiceText('Next','التالي'):practiceText('Back','رجوع'),textAlign:TextAlign.center))),
    ]),
   ])));
 }
 bool get rtl=>widget.locale=='ar'||widget.locale=='ur';
 String pct(dynamic n)=>n==null?'—':'$n%';
 Future<void> shareWorksheet()=>run(()async{
  final a=attempt!;
  final data={'title':practiceText('Practice','اتدرب'),'subject_name':a['curriculum']?['subject'],'questions':a['questions']};
  final bytes=await HomeworkWorksheetPdf.generate(data,english:!rtl,rightToLeft:rtl,heading:practiceText('Printable practice','تدريب قابل للطباعة'),translate:practiceText);
  await Printing.sharePdf(bytes:bytes,filename:'SchoolPDF-Practice.pdf');
 });
 Future<void> shareAchievement()=>run(()async{
  final a=achievement!;
  final goal=a['daily_goal'] as Map?;
  final lines=<String>[
   "${practiceText('Achievement level','مستوى التحصيل')}: ${levelLabel(a['level'])}",
   if(goal!=null)...["${practiceText('Daily goal','الهدف اليومي')}: ${goal['answered']} / ${goal['target']}","${practiceText('Practice streak (days)','أيام التدريب المتتالية')}: ${goal['streak']}",for(final badge in goal['badges'] as List? ?? [])badgeLabel(badge)],
   '${practiceText('Completed attempts','المحاولات المكتملة')}: ${a['completed_attempts']}',
   '${practiceText('Average score','متوسط النتائج')}: ${pct(a['attempt_average'])}',
   '${practiceText('Mastery','الإتقان')}: ${pct(a['mastery'])}',
   '${practiceText('Unique questions','الأسئلة المختلفة')}: ${a['unique_questions']}',
   '${practiceText('Questions to review','أسئلة تحتاج مراجعة')}: ${a['questions_to_review']??0}',
   practiceText('Subjects','المواد'),
   for(final r in a['subjects'] as List? ?? []) '${r['country']} / ${r['certificate']} / ${r['grade']} / ${r['term']} / ${r['subject']}: ${pct(r['percent'])}',
   practiceText('Topic mastery','إتقان الموضوعات'),
   for(final r in a['topics'] as List? ?? []) '${r['subject']} / ${r['topic']}: ${pct(r['percent'])} (${r['questions']})',
   practiceText('Strengths','نقاط القوة'),
   for(final r in a['strengths'] as List? ?? []) '${r['subject']} / ${r['topic']}: ${pct(r['percent'])}',
   practiceText('Review topics','موضوعات للمراجعة'),
   for(final r in a['weaknesses'] as List? ?? []) '${r['subject']} / ${r['topic']}: ${pct(r['percent'])}',
   practiceText('Daily performance','تطور النتائج اليومي'),
   for(final r in a['daily_trend'] as List? ?? []) '${r['day']}: ${pct(r['percent'])} (${r['attempts']})',
   practiceText('Attempt history','سجل المحاولات'),
   for(final r in a['recent_attempts'] as List? ?? []) '${r['submitted_at']} / ${r['curriculum']?['subject']}: ${r['score']} / ${r['total']}',
   practiceText('Practice results are not official grades.','نتائج التدريب ليست درجات رسمية.'),
  ];
  final bytes=await HomeworkWorksheetPdf.generate({'title':practiceText('My achievement','تحصيلي الدراسي')},english:!rtl,rightToLeft:rtl,heading:practiceText('Achievement report','تقرير التحصيل'),reportLines:lines,translate:practiceText);
  await Printing.sharePdf(bytes:bytes,filename:'SchoolPDF-Achievement.pdf');
 });
 double? progressNumber(dynamic value)=>double.tryParse('$value');
 double progressRatio(dynamic value)=>((progressNumber(value)??0)/100).clamp(0.0,1.0).toDouble();
 Color masteryColor(dynamic level)=>switch(level){
  'strong'=>const Color(0xFF166534),'review'=>const Color(0xFF92400E),
  'developing'=>const Color(0xFF1756B2),_=>const Color(0xFF52647E),
 };
 Widget progressBar(double value,Color color,{double height=7})=>TweenAnimationBuilder<double>(
  tween:Tween(begin:MediaQuery.disableAnimationsOf(context)?value:0.0,end:value),
  duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:550),
  curve:Curves.easeOutCubic,builder:(context,v,_)=>ClipRRect(
   borderRadius:BorderRadius.circular(8),child:LinearProgressIndicator(value:v,minHeight:height,
    color:color,backgroundColor:const Color(0xFFE5EDF7))));
 Widget progressTitle(String label,IconData icon,{Widget? trailing})=>Row(children:[
  Icon(icon,color:Brand.blue,size:20),const SizedBox(width:7),
  Expanded(child:Text(label,style:const TextStyle(color:Brand.navy,fontSize:15,fontWeight:FontWeight.w800))),
  if(trailing!=null)trailing,
 ]);
 Widget progressMetric(String label,String value,IconData icon,Color color,Color surface)=>Container(
  padding:const EdgeInsets.symmetric(horizontal:8,vertical:10),
  decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(15),
   border:Border.all(color:const Color(0xFFE0E8F4))),
  child:Column(mainAxisAlignment:MainAxisAlignment.center,mainAxisSize:MainAxisSize.min,children:[
   Container(width:34,height:34,alignment:Alignment.center,decoration:BoxDecoration(color:surface,borderRadius:BorderRadius.circular(10)),
    child:Icon(icon,color:color,size:20)),
   const SizedBox(height:6),
   FittedBox(fit:BoxFit.scaleDown,child:Text(value,style:TextStyle(color:color,fontSize:20,fontWeight:FontWeight.w800))),
   const SizedBox(height:3),
   Text(label,textAlign:TextAlign.center,maxLines:2,overflow:TextOverflow.ellipsis,
    style:const TextStyle(color:Brand.navy,fontSize:11,fontWeight:FontWeight.w600)),
  ]));
 Widget achievementHero(Map<String,dynamic> a){
  final mastery=progressNumber(a['mastery']);
  final ratio=progressRatio(mastery);
  return MotionReveal(order:0,distance:8,fromScale:1,child:Container(
   key:const Key('practice-progress-hero'),
   padding:const EdgeInsets.all(15),
   decoration:BoxDecoration(borderRadius:BorderRadius.circular(20),
    gradient:const LinearGradient(begin:AlignmentDirectional.topStart,end:AlignmentDirectional.bottomEnd,
     colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),
   child:Row(children:[
    Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
     Row(children:[
      const Icon(Icons.auto_awesome_rounded,color:Color(0xFFFFD68A),size:19),
      const SizedBox(width:7),
      Expanded(child:Text(practiceText('Achievement level','مستوى التحصيل'),
       style:const TextStyle(color:Color(0xFFD6E7FF),fontSize:12,fontWeight:FontWeight.w600))),
     ]),
     const SizedBox(height:6),
     Text(levelLabel(a['level']),style:const TextStyle(color:Colors.white,fontSize:21,fontWeight:FontWeight.w800)),
     const SizedBox(height:7),
     Text('${practiceText('Average score','متوسط النتائج')}: ${pct(a['attempt_average'])}',
      style:const TextStyle(color:Colors.white,fontSize:13,fontWeight:FontWeight.w600)),
     const SizedBox(height:4),
     Text(practiceText('Practice results are not official grades.','نتائج التدريب ليست درجات رسمية.'),
      style:const TextStyle(color:Color(0xFFD6E7FF),fontSize:10,height:1.3)),
    ])),
    const SizedBox(width:12),
    TweenAnimationBuilder<double>(
     tween:Tween(begin:MediaQuery.disableAnimationsOf(context)?ratio:0.0,end:ratio),
     duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:850),
     curve:Curves.easeOutCubic,
     builder:(context,value,_)=>SizedBox(width:100,height:100,child:Stack(alignment:Alignment.center,children:[
      SizedBox(width:94,height:94,child:CircularProgressIndicator(value:value,strokeWidth:7,
       color:const Color(0xFF9FF5C6),backgroundColor:const Color(0x38FFFFFF))),
      Padding(padding:const EdgeInsets.all(12),child:Column(mainAxisSize:MainAxisSize.min,children:[
       FittedBox(fit:BoxFit.scaleDown,child:Text(mastery==null?'—':'${(value*100).round()}%',
        style:const TextStyle(color:Colors.white,fontSize:23,fontWeight:FontWeight.w900))),
       Text(practiceText('Mastery','الإتقان'),maxLines:2,textAlign:TextAlign.center,
        style:const TextStyle(color:Color(0xFFD6E7FF),fontSize:11,fontWeight:FontWeight.w600)),
      ])),
     ]))),
   ])));
 }
 Widget dailyGoalCard(Map goal){
  final answered=progressNumber(goal['answered'])??0,target=progressNumber(goal['target'])??0;
  final ratio=target>0?(answered/target).clamp(0.0,1.0).toDouble():0.0;
  final reached=goal['reached']==true;
  final badges=(goal['badges'] as List? ?? []).map(badgeLabel).where((label)=>label.isNotEmpty).toList();
  return panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   progressTitle(practiceText('Daily goal','الهدف اليومي'),Icons.track_changes_rounded,
    trailing:IconButton(tooltip:practiceText('Edit daily goal','تعديل الهدف اليومي'),
     onPressed:busy||target<=0?null:()=>editGoal(target.toInt()),icon:const Icon(Icons.edit_outlined,color:Brand.blue,size:20))),
   Row(children:[
    Expanded(child:Text('${goal['answered']} / ${goal['target']} ${practiceText('questions','سؤال')}',
     style:const TextStyle(color:Brand.navy,fontSize:19,fontWeight:FontWeight.w800))),
    if(reached)const Icon(Icons.check_circle_rounded,color:Color(0xFF166534),size:23),
   ]),
   const SizedBox(height:8),
   progressBar(ratio,reached?const Color(0xFF168453):Brand.blue,height:9),
   const SizedBox(height:7),
   if(reached)Text(practiceText('Goal reached','تم تحقيق الهدف'),
    style:const TextStyle(color:Color(0xFF166534),fontSize:12,fontWeight:FontWeight.w700)),
   Text('${goal['date']??''} · ${goal['timezone']??''}',style:const TextStyle(color:Brand.muted,fontSize:11)),
   const Divider(height:18),
   Row(children:[
    const Icon(Icons.local_fire_department_rounded,color:Color(0xFFD97706),size:25),
    const SizedBox(width:8),
    Expanded(child:Text(practiceText('Practice streak (days)','أيام التدريب المتتالية'),
     style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w600))),
    Text('${goal['streak']??0}',style:const TextStyle(color:Color(0xFF92400E),fontSize:21,fontWeight:FontWeight.w900)),
   ]),
   if(badges.isNotEmpty)...[
    const SizedBox(height:6),
    Wrap(spacing:5,runSpacing:4,children:[
     for(final badge in badges)Chip(avatar:const Icon(Icons.emoji_events_rounded,color:Color(0xFFB7791F),size:17),
      backgroundColor:const Color(0xFFFFF4DC),side:BorderSide.none,
      label:Text(badge,style:const TextStyle(color:Color(0xFF92400E),fontSize:11,fontWeight:FontWeight.w700))),
    ]),
   ],
  ]));
 }
 Widget progressEmpty()=>Padding(padding:const EdgeInsets.symmetric(vertical:18,horizontal:10),
  child:Column(mainAxisSize:MainAxisSize.min,children:[
   const Icon(Icons.insights_outlined,size:36,color:Brand.muted),const SizedBox(height:8),
   Text(practiceText('No matching topics or insufficient data','لا توجد موضوعات مطابقة أو البيانات غير كافية'),
    textAlign:TextAlign.center,style:const TextStyle(color:Brand.muted,fontSize:13)),
  ]));
 Widget masteryRow(dynamic row,{required bool topic}){
  final value=progressNumber(row['percent']),color=masteryColor(row['level']);
  return Padding(padding:const EdgeInsets.symmetric(vertical:8),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   Row(children:[
    Expanded(child:Text(topic?'${row['topic']}':'${row['subject']}',style:const TextStyle(color:Brand.navy,fontSize:14,fontWeight:FontWeight.w700))),
    const SizedBox(width:8),
    Text(pct(row['percent']),style:TextStyle(color:color,fontSize:16,fontWeight:FontWeight.w800)),
   ]),
   const SizedBox(height:3),
   Text(topic?'${row['subject']} · ${levelLabel(row['level'])}':'${row['country']} · ${row['certificate']} · ${row['grade']} · ${row['term']}',
    style:const TextStyle(color:Brand.muted,fontSize:11,height:1.3)),
   const SizedBox(height:5),
   if(!topic)Text(levelLabel(row['level']),style:TextStyle(color:color,fontSize:12,fontWeight:FontWeight.w600)),
   if(value!=null)progressBar(progressRatio(value),color),
   const SizedBox(height:5),
   Text('${row['questions']??'—'} ${practiceText('questions','سؤال')}',style:const TextStyle(color:Brand.muted,fontSize:11)),
  ]));
 }
 Widget masteryPanel(String label,IconData icon,List rows,{required bool topic})=>panel(
  Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   progressTitle(label,icon),const SizedBox(height:6),
   if(rows.isEmpty)progressEmpty(),
   for(int i=0;i<rows.length;i++)...[
    if(i>0)const Divider(height:1,color:Color(0xFFE8EDF5)),
    masteryRow(rows[i],topic:topic),
   ],
  ]));
 Widget dailyChart(List daily){
  final recent=daily.length>7?daily.sublist(daily.length-7):daily;
  return panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   progressTitle(practiceText('Daily performance','تطور النتائج اليومي'),Icons.bar_chart_rounded),
   const SizedBox(height:10),
   if(recent.isEmpty)progressEmpty()else
    Row(crossAxisAlignment:CrossAxisAlignment.end,children:[
     for(final day in recent)Expanded(child:Padding(padding:const EdgeInsets.symmetric(horizontal:3),child:
      Semantics(label:'${day['day']}: ${pct(day['percent'])}',child:Column(mainAxisSize:MainAxisSize.min,children:[
       FittedBox(fit:BoxFit.scaleDown,child:Text(pct(day['percent']),
        style:const TextStyle(color:Brand.navy,fontSize:10,fontWeight:FontWeight.w700))),
       const SizedBox(height:5),
       SizedBox(height:92,child:Align(alignment:Alignment.bottomCenter,child:TweenAnimationBuilder<double>(
        tween:Tween(begin:MediaQuery.disableAnimationsOf(context)?progressRatio(day['percent']):0.0,end:progressRatio(day['percent'])),
        duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:650),
        curve:Curves.easeOutCubic,builder:(context,v,_)=>Container(
         height:92*v,width:25,decoration:BoxDecoration(borderRadius:BorderRadius.circular(5),
          gradient:const LinearGradient(begin:Alignment.bottomCenter,end:Alignment.topCenter,
           colors:[Color(0xFF1756B2),Color(0xFF25B3CE)])))))),
       const SizedBox(height:5),
       FittedBox(fit:BoxFit.scaleDown,child:Text('${day['day']}'.split('-').skip(1).join('/'),
        style:const TextStyle(color:Brand.muted,fontSize:10))),
      ])))),
    ]),
   if(daily.isNotEmpty)...[
    const Divider(height:18),
    for(final day in daily.reversed)Padding(padding:const EdgeInsets.symmetric(vertical:5),child:Row(children:[
     Expanded(child:Text('${day['day']}',style:const TextStyle(color:Brand.navy,fontSize:12))),
     Text('${day['attempts']} · ${pct(day['percent'])}',style:const TextStyle(color:Brand.blue,fontWeight:FontWeight.w700,fontSize:12)),
    ])),
   ],
  ]));
 }
 List<Widget> topicMasteryWidgets(List topics,Map<String,dynamic> report){
  final names=topics.map((row)=>row['subject']?.toString()??'')
   .where((name)=>name.trim().isNotEmpty).toSet().toList()
   ..sort((a,b)=>a.toLowerCase().compareTo(b.toLowerCase()));
  final subject=names.contains(masterySubject)?masterySubject:null;
  final matching=subject==null?<dynamic>[]:topics.where((row)=>row['subject']?.toString()==subject).toList();
  return [
   panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
    progressTitle(practiceText('Topic mastery','إتقان الموضوعات'),Icons.menu_book_outlined),
    const SizedBox(height:10),
    DropdownButtonFormField<String>(
     key:ValueKey('practice-mastery-subject:${subject??""}:${names.join("|")}'),
     initialValue:subject,isExpanded:true,
     decoration:practiceField(practiceText('Subject','المادة'),icon:Icons.school_outlined),
     hint:Text(practiceText('Choose a subject first','اختر المادة أولًا'),maxLines:1,overflow:TextOverflow.ellipsis),
     items:[for(final name in names)DropdownMenuItem(value:name,child:Text(name,maxLines:1,overflow:TextOverflow.ellipsis))],
     onChanged:busy||names.isEmpty?null:(value)=>setState(()=>masterySubject=value)),
    if(subject!=null)...[
     const SizedBox(height:10),
     Row(children:[
      const Icon(Icons.menu_book_outlined,color:Brand.blue,size:18),
      const SizedBox(width:6),
      Expanded(child:Text('${matching.length} ${practiceText('Topics','الموضوعات')}',style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w700))),
     ]),
    ],
    if(names.isEmpty)progressEmpty(),
    if(subject==null&&names.isNotEmpty)Padding(padding:const EdgeInsets.only(top:12,bottom:2),
     child:Text(practiceText('Choose a subject first','اختر المادة أولًا'),style:const TextStyle(color:Brand.muted,fontSize:12),textAlign:TextAlign.center)),
   ])),
   if(subject!=null)...[
    panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
     Text("${practiceText('Minimum unique questions','الحد الأدنى للأسئلة الفريدة')}: ${report['minimum_topic_sample']}",
      style:const TextStyle(color:Brand.muted,fontSize:12)),
     const SizedBox(height:6),
     for(int i=0;i<matching.length;i++)...[
      if(i>0)const Divider(height:1,color:Color(0xFFE8EDF5)),
      masteryRow(matching[i],topic:true),
     ],
    ])),
   ],
  ];
 }
 List<Widget> achievementWidgets(){
  final a=achievement!;
  final goal=a['daily_goal'] as Map?;
  final subjects=a['subjects'] as List? ?? const [],topics=a['topics'] as List? ?? const [];
  final strengths=a['strengths'] as List? ?? const [],weaknesses=a['weaknesses'] as List? ?? const [];
  final daily=a['daily_trend'] as List? ?? const [];
  return [
   achievementHero(a),
   const SizedBox(height:8),
   IntrinsicHeight(child:Row(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
    for(final item in [
     (practiceText('Completed','المكتمل'),'${a['completed_attempts']??0}',Icons.task_alt_rounded,const Color(0xFF1756B2),const Color(0xFFEAF2FF)),
     (practiceText('Unique questions','الأسئلة المختلفة'),'${a['unique_questions']??0}',Icons.quiz_outlined,const Color(0xFF166534),const Color(0xFFE7F5ED)),
     (practiceText('Questions to review','أسئلة للمراجعة'),'${a['questions_to_review']??0}',Icons.replay_rounded,const Color(0xFF92400E),const Color(0xFFFFF4DC)),
    ])Expanded(child:Padding(padding:const EdgeInsets.symmetric(horizontal:2),
     child:progressMetric(item.$1,item.$2,item.$3,item.$4,item.$5))),
   ])),
   const SizedBox(height:8),
   Container(key:const Key('practice-progress-tabs'),padding:const EdgeInsets.all(4),
    decoration:BoxDecoration(color:const Color(0xFFE9EFF8),borderRadius:BorderRadius.circular(13)),
    child:Row(children:[
     for(final item in [('overview',practiceText('Progress','تحصيلي'),Icons.dashboard_outlined),
      ('subjects',practiceText('Subjects','المواد'),Icons.school_outlined),
      ('topics',practiceText('Topics','الموضوعات'),Icons.menu_book_outlined),
      ('trend',practiceText('Daily performance','التطور اليومي'),Icons.insights_outlined)])
      Expanded(child:Material(color:progressTab==item.$1?Colors.white:Colors.transparent,
       borderRadius:BorderRadius.circular(10),child:InkWell(
        onTap:()=>setState(()=>progressTab=item.$1),borderRadius:BorderRadius.circular(10),
        child:Semantics(selected:progressTab==item.$1,button:true,
         child:Padding(padding:const EdgeInsets.symmetric(vertical:8,horizontal:2),
          child:Column(mainAxisSize:MainAxisSize.min,children:[
           Icon(item.$3,color:progressTab==item.$1?Brand.blue:Brand.muted,size:19),
           const SizedBox(height:3),
           Text(item.$2,maxLines:2,overflow:TextOverflow.ellipsis,textAlign:TextAlign.center,
            style:TextStyle(color:progressTab==item.$1?Brand.blue:Brand.navy,fontSize:11,fontWeight:FontWeight.w700)),
          ])))))),
    ])),
   const SizedBox(height:4),
   if(progressTab=='overview')...[
    if(goal!=null)dailyGoalCard(goal),
    masteryPanel(practiceText('Strengths','نقاط القوة'),Icons.emoji_events_outlined,strengths,topic:true),
    masteryPanel(practiceText('Review topics','موضوعات للمراجعة'),Icons.replay_rounded,weaknesses,topic:true),
   ]else if(progressTab=='subjects')
    masteryPanel(practiceText('Subjects','المواد'),Icons.school_outlined,subjects,topic:false)
   else if(progressTab=='topics')...topicMasteryWidgets(topics,a)
   else dailyChart(daily),
   const SizedBox(height:4),
   SizedBox(width:double.infinity,child:OutlinedButton.icon(onPressed:busy?null:shareAchievement,
    icon:const Icon(Icons.picture_as_pdf_outlined,size:18),
    label:Text(practiceText('Achievement report PDF','تقرير التحصيل PDF'),textAlign:TextAlign.center))),
  ];
 }
 Map historyCurriculum(dynamic value){
  if(value is Map)return value;
  if(value is String){try{final decoded=jsonDecode(value);if(decoded is Map)return decoded;}catch(_){}}
  return const {};
 }
 String historyDate(dynamic value){
  final raw='${value??''}';
  final parsed=DateTime.tryParse(raw);
  return parsed==null?raw:raw.replaceFirst('T',' ').split('.').first;
 }
 List<Widget> historyWidgets(){
  final rows=history.where((h)=>historyFilter=='all'||(historyFilter=='completed'&&h['submitted_at']!=null)||
   (historyFilter=='unfinished'&&h['submitted_at']==null)).toList();
  return [
   sectionHero(Icons.history_rounded,practiceText('Attempt history','سجل المحاولات'),practiceText('Practice results are not official grades.','نتائج التدريب ليست درجات رسمية.')),
   const SizedBox(height:7),
   Row(children:[
    for(final item in [('all',practiceText('All','الكل')),('completed',practiceText('Completed','المكتمل')),('unfinished',practiceText('Unfinished','غير المكتمل'))])
     Expanded(child:Padding(padding:const EdgeInsets.symmetric(horizontal:2),child:ChoiceChip(
      label:Center(child:Text(item.$2,maxLines:2,overflow:TextOverflow.ellipsis,textAlign:TextAlign.center,style:const TextStyle(fontSize:11,fontWeight:FontWeight.w700))),
      selected:historyFilter==item.$1,showCheckmark:false,selectedColor:const Color(0xFFDDEBFF),
      onSelected:(_)=>setState(()=>historyFilter=item.$1)))),
   ]),
   if(rows.isEmpty)learningEmpty(Icons.history_rounded,practiceText('No matching topics or insufficient data','لا توجد نتائج مطابقة'),Brand.blue),
   for(final h in rows)Builder(builder:(context){
    final done=h['submitted_at']!=null,c=historyCurriculum(h['curriculum']);
    final total=progressNumber(h['total'])??0,score=progressNumber(h['score']);
    final ratio=done&&score!=null&&total>0?(score/total).clamp(0.0,1.0).toDouble():null;
    return panel(Material(color:Colors.white,child:InkWell(
     onTap:busy?null:()=>openAttempt(h['id']),borderRadius:BorderRadius.circular(12),
     child:Padding(padding:const EdgeInsets.symmetric(vertical:5),child:Row(children:[
      SizedBox(width:62,height:62,child:Stack(alignment:Alignment.center,children:[
       SizedBox(width:57,height:57,child:CircularProgressIndicator(value:ratio??0,strokeWidth:5,
        color:const Color(0xFF168453),backgroundColor:const Color(0xFFE5EDF7))),
       if(ratio!=null)Text('${(ratio*100).round()}%',style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w800))
       else const Icon(Icons.schedule_rounded,color:Brand.blue,size:26),
      ])),
      const SizedBox(width:12),
      Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
       Text('${c['subject']??practiceText('Practice','التدريب')}',style:const TextStyle(color:Brand.navy,fontSize:15,fontWeight:FontWeight.w800)),
       const SizedBox(height:4),
       Text(historyDate(h['submitted_at']??h['created_at']),style:const TextStyle(color:Brand.muted,fontSize:11)),
       const SizedBox(height:5),
       Text(done?'${practiceText('Score','النتيجة')}: ${h['score']??'—'} / ${h['total']}':practiceText('Unfinished','غير مكتمل'),
        style:TextStyle(color:done?const Color(0xFF166534):Brand.blue,fontSize:13,fontWeight:FontWeight.w700)),
      ])),
      Icon(rtl?Icons.chevron_left_rounded:Icons.chevron_right_rounded,color:Brand.blue),
     ])))));
   }),
   if(moreHistory)action(practiceText('Load more','عرض المزيد'),()=>loadHistory(append:true)),
  ];
 }
 Future<void> deletePracticeProfile()async{
  final confirm=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(
   title:Text(practiceText('Delete practice data?','حذف بيانات التدريبات؟')),
   actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(practiceText('Cancel','إلغاء'))),
    TextButton(onPressed:()=>Navigator.pop(c,true),child:Text(practiceText('Delete','حذف'),style:const TextStyle(color:Color(0xFFB91C1C))))]));
  if(confirm==true&&mounted)await run(()async{
   final student=studentId!;await api.call('me',method:'DELETE');await api.clear();await drafts.clearStudent(student);
   account=null;attempt=null;achievement=null;history.clear();favorites.clear();favoriteTotal=0;favoriteRequestId=null;answers.clear();mode='normal';await catalog();
  });
 }
 Widget accountTile(IconData icon,String title,VoidCallback? tap,{Color color=Brand.blue})=>ListTile(
  contentPadding:const EdgeInsets.symmetric(horizontal:3),
  leading:Container(width:38,height:38,alignment:Alignment.center,decoration:BoxDecoration(
   color:color==const Color(0xFFB91C1C)?const Color(0xFFFFEEEE):const Color(0xFFEAF2FF),borderRadius:BorderRadius.circular(11)),
   child:Icon(icon,color:color,size:21)),
  title:Text(title,style:TextStyle(color:color==const Color(0xFFB91C1C)?color:Brand.navy,fontWeight:FontWeight.w700,fontSize:14)),
  trailing:Icon(rtl?Icons.chevron_left_rounded:Icons.chevron_right_rounded,color:color),
  onTap:busy?null:tap);
 List<Widget> accountWidgets()=>[
  sectionHero(Icons.account_circle_rounded,practiceText('Account','حسابي'),'${account?['email']??''}'),
  panel(Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
   progressTitle(practiceText('Email','البريد الإلكتروني'),Icons.mail_outline_rounded),
   const SizedBox(height:8),
   if(account?['email_verified']!=true)Container(padding:const EdgeInsets.all(10),
    decoration:BoxDecoration(color:const Color(0xFFFFF4DC),borderRadius:BorderRadius.circular(11)),
    child:Row(children:[
     const Icon(Icons.info_outline_rounded,color:Color(0xFF92400E),size:20),const SizedBox(width:8),
     Expanded(child:Text(practiceText('Email ownership is not verified.','ملكية البريد غير مؤكدة.'),
      style:const TextStyle(color:Color(0xFF92400E),fontSize:12,fontWeight:FontWeight.w600))),
    ])),
   accountTile(Icons.edit_outlined,practiceText('Change email','تغيير البريد الإلكتروني'),()=>setState((){
    changing=true;email.text='${account?['email']??''}';page='email';
   })),
   const Divider(height:1),
   Padding(padding:const EdgeInsets.symmetric(vertical:9),child:Text(
    practiceText('Your practice profile stays on this device. Email ownership is not verified.','ملف تدريباتك مرتبط بهذا الجهاز. لا يتم التحقق من ملكية البريد.'),
    style:const TextStyle(color:Brand.muted,fontSize:12,height:1.4))),
  ])),
  panel(Column(children:[
   accountTile(Icons.bar_chart_rounded,practiceText('My achievement','تحصيلي الدراسي'),loadAchievement),
   const Divider(height:1),
   accountTile(Icons.history_rounded,practiceText('Attempt history','سجل المحاولات'),()=>loadHistory()),
   const Divider(height:1),
   accountTile(Icons.favorite_border_rounded,practiceText('Favorites','المفضلة'),()=>loadFavorites()),
  ])),
  panel(accountTile(Icons.delete_outline_rounded,practiceText('Delete my practice data','حذف بيانات التدريبات'),
   deletePracticeProfile,color:const Color(0xFFB91C1C))),
 ];
 Widget quizFooter(){
  final questions=attempt!['questions'] as List;
  final complete=questions.every((v)=>isCompleteHomeworkAnswer(v,answers['${v['id']}']));
  final last=index==questions.length-1;
  return Material(color:Colors.white,elevation:2,child:Padding(
   key:const Key('practice-quiz-footer'),
   padding:const EdgeInsets.fromLTRB(10,4,10,6),
   child:Column(mainAxisSize:MainAxisSize.min,children:[
    SizedBox(height:42,child:ListView.separated(
     scrollDirection:Axis.horizontal,itemCount:questions.length,
     separatorBuilder:(_,__)=>const SizedBox(width:5),
     itemBuilder:(context,i){
      final answered=isCompleteHomeworkAnswer(questions[i],answers['${questions[i]['id']}']);
      final current=i==index;
      return ChoiceChip(
       key:ValueKey('practice-question-nav-$i'),
       label:Text('${i+1}'),selected:current,
       backgroundColor:answered?const Color(0xFFE1F5EB):const Color(0xFFF0F3F8),
       selectedColor:const Color(0xFFD7E7FF),showCheckmark:false,
       labelStyle:TextStyle(fontWeight:FontWeight.w700,
        color:current?Brand.blue:answered?const Color(0xFF166534):Brand.navy),
       shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(10),
        side:BorderSide(color:current?Brand.blue:answered?const Color(0xFF9AD5B2):const Color(0xFFE0E8F4))),
       onSelected:busy?null:(_)=>editDraft(()=>index=i));
     })),
    const SizedBox(height:3),
    Row(children:[
     Expanded(child:OutlinedButton.icon(
      style:OutlinedButton.styleFrom(minimumSize:const Size(0,46),shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12))),
      onPressed:busy||index==0?null:()=>editDraft(()=>index--),
      icon:Icon(rtl?Icons.arrow_forward_rounded:Icons.arrow_back_rounded,size:18),
      label:Text(practiceText('Previous','السابق'),maxLines:2,textAlign:TextAlign.center))),
     const SizedBox(width:8),
     Expanded(child:FilledButton.icon(
      style:FilledButton.styleFrom(minimumSize:const Size(0,46),backgroundColor:const Color(0xFF1756B2),
       shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(12))),
      onPressed:busy?null:last?(complete?submit:null):()=>editDraft(()=>index++),
      icon:Icon(last?Icons.check_rounded:rtl?Icons.arrow_back_rounded:Icons.arrow_forward_rounded,size:18),
      label:Text(last?practiceText('Finish & submit','إنهاء وتسليم'):practiceText('Next','التالي'),
       maxLines:2,textAlign:TextAlign.center))),
    ]),
    if(complete&&!last)TextButton.icon(onPressed:busy?null:submit,
     icon:const Icon(Icons.check_circle_outline_rounded,size:18),
     label:Text(practiceText('Finish & submit','إنهاء وتسليم'))),
   ])));
 }
 Widget practiceNavigation()=>Container(key:const Key('practice-section-tabs'),margin:const EdgeInsets.fromLTRB(10,6,10,0),padding:const EdgeInsets.all(4),
      decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(16),
       border:Border.all(color:const Color(0xFFE0E8F4))),
      child:Row(children:[
       for(final item in <(String,IconData,String,VoidCallback)>[
        ('catalog',Icons.school_outlined,practiceText('Practice','التدريب'),()=>run(()async{await catalog();available=true;})),
        ('achievement',Icons.bar_chart_outlined,practiceText('Progress','تحصيلي'),loadAchievement),
        ('favorites',Icons.favorite_border,practiceText('Favorites','المفضلة'),()=>loadFavorites()),
        ('history',Icons.history,practiceText('History','السجل'),loadHistory),
        ('account',Icons.account_circle_outlined,practiceText('Account','حسابي'),()=>setState(()=>page='account')),
       ])Expanded(child:Semantics(selected:page==item.$1,button:true,child:Material(
        color:Colors.transparent,
        borderRadius:BorderRadius.circular(11),child:InkWell(
         borderRadius:BorderRadius.circular(11),onTap:busy?null:item.$4,
         child:AnimatedContainer(duration:MediaQuery.disableAnimationsOf(context)?Duration.zero:const Duration(milliseconds:180),decoration:BoxDecoration(color:page==item.$1?const Color(0xFFE8F1FF):Colors.transparent,borderRadius:BorderRadius.circular(11)),padding:const EdgeInsets.symmetric(vertical:7,horizontal:2),
          child:Column(mainAxisSize:MainAxisSize.min,children:[
           Icon(item.$2,color:page==item.$1?Brand.blue:Brand.muted,size:21),
           const SizedBox(height:4),
           Text(item.$3,maxLines:2,textAlign:TextAlign.center,overflow:TextOverflow.ellipsis,
            style:TextStyle(fontSize:11,color:page==item.$1?Brand.blue:Brand.navy,fontWeight:FontWeight.w700)),
           const SizedBox(height:4),
           Container(width:18,height:3,decoration:BoxDecoration(color:page==item.$1?Brand.blue:Colors.transparent,borderRadius:BorderRadius.circular(4))),
          ])))))),
      ]));
 Widget resumeCard(){
  final questions=attempt?['questions'] as List? ?? const [];
  final answered=questions.where((q)=>isCompleteHomeworkAnswer(q,answers['${q['id']}'])).length;
  final ratio=questions.isEmpty?0.0:answered/questions.length;
  return Container(key:const Key('practice-resume-card'),
   margin:const EdgeInsets.only(bottom:8),padding:const EdgeInsets.all(10),
   decoration:BoxDecoration(color:const Color(0xFFEAF2FF),borderRadius:BorderRadius.circular(16),
    border:Border.all(color:const Color(0xFFCFDFF8))),
   child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
    Row(children:[
     Container(width:38,height:38,alignment:Alignment.center,
      decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(11)),
      child:const Icon(Icons.play_circle_outline_rounded,color:Brand.blue,size:25)),
     const SizedBox(width:9),
     Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
      Text(practiceText('Resume practice','استكمال التدريب'),style:const TextStyle(color:Brand.navy,fontSize:14,fontWeight:FontWeight.w800)),
      Text('$answered / ${questions.length} ${practiceText('questions','سؤال')}',
       style:const TextStyle(color:Brand.muted,fontSize:12,fontWeight:FontWeight.w600)),
     ])),
     IconButton(tooltip:practiceText('Discard','إنهاء'),onPressed:busy?null:discardPractice,
      icon:const Icon(Icons.close_rounded,color:Brand.muted,size:20)),
    ]),
    const SizedBox(height:5),
    progressBar(ratio,Brand.blue,height:5),
    const SizedBox(height:8),
    FilledButton.icon(key:const Key('practice-resume-button'),onPressed:busy||questions.isEmpty?null:()=>setState(()=>page='quiz'),
     style:FilledButton.styleFrom(minimumSize:const Size(0,44),backgroundColor:const Color(0xFF1756B2),
      shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(11))),
     icon:const Icon(Icons.play_arrow_rounded,size:20),
     label:Text(practiceText('Resume practice','استكمال التدريب'),textAlign:TextAlign.center)),
   ]));
 }
 @override Widget build(BuildContext context){
  final focus=widget.active&&page=='quiz';
  if(_reportedFocus!=focus){
   _reportedFocus=focus;
   WidgetsBinding.instance.addPostFrameCallback((_){if(mounted&&_reportedFocus==focus)widget.onFocusChanged?.call(focus);});
  }
  final topics=page=='catalog'&&available&&level=='topic';
  final inQuiz=page=='quiz'&&attempt!=null&&(attempt!['questions'] as List).isNotEmpty;
  final inReview=page=='result'&&attempt!=null;
  return LoadingPopup(active:widget.active&&busy,progress:_loadProgress,detail:_loadDetail,child:Directionality(textDirection:rtl?TextDirection.rtl:TextDirection.ltr,child:ColoredBox(color:Brand.bg,child:Column(children:[
   if(inQuiz)quizHeader(),
   if(inReview)reviewHeader(),
   if(account!=null&&!inQuiz&&!inReview&&page!='quiz')practiceNavigation(),
   Expanded(child:ListView(key:inQuiz?ValueKey('practice-quiz-body-$index'):inReview?ValueKey('practice-review-body-$reviewFilter-$reviewPosition'):ValueKey('practice-page-body-$page'),padding:const EdgeInsets.fromLTRB(10,8,10,8),children:[
    if(page=='catalog'&&account!=null&&attempt!=null&&attempt!['submitted_at']==null)resumeCard(),
    if(page=='quiz'&&!inQuiz)TextButton.icon(
     onPressed:busy?null:()=>run(()async{await persistDraft();await catalog();}),
     icon:const Icon(Icons.arrow_back),label:Text(practiceText('Save & exit','حفظ وخروج'))),
    if(error!=null)panel(Row(children:[Icon(Icons.info_outline,color:Theme.of(context).colorScheme.error),const SizedBox(width:8),Expanded(child:Text(error!,style:TextStyle(color:Theme.of(context).colorScheme.error)))])),
    ...switch(page){
     'email'=>emailWidgets(),'quiz'=>quizWidgets(),'result'=>resultWidgets(),'achievement'=>achievementWidgets(),'account'=>accountWidgets(),'favorites'=>favoritesWidgets(),
     'history'=>historyWidgets(),
     _=>catalogWidgets()
    },
    if(topics&&account!=null)practiceOptions(),
   ])),
   if(topics)Material(color:Colors.white,elevation:2,child:Padding(padding:const EdgeInsets.fromLTRB(12,7,12,4),child:Column(mainAxisSize:MainAxisSize.min,children:[
    Row(mainAxisAlignment:MainAxisAlignment.center,children:[
     Icon(hasSubject?Icons.info_outline_rounded:Icons.error_outline_rounded,size:16,color:hasSubject?Brand.blue:const Color(0xFFB91C1C)),
     const SizedBox(width:6),
     Flexible(child:Text(hasSubject?'$selectedTopicCount ${practiceText('topics selected','موضوع محدد')} · $selectedCount ${practiceText('questions','سؤال')}':practiceText('Choose a subject first','اختر المادة أولًا'),
      textAlign:TextAlign.center,style:TextStyle(color:hasSubject?Brand.navy:const Color(0xFFB91C1C),fontWeight:FontWeight.w700,fontSize:12))),
    ]),
    _PracticeStartButton(label:practiceText('Start practice','ابدأ التدريب'),
     enabled:canStartPractice&&!busy,onTap:start,rtl:rtl),
   ]))),
   if(inQuiz)quizFooter(),
   if(inReview)reviewFooter(),
  ]))));
 }
}

class _PracticeStartButton extends StatelessWidget {
 const _PracticeStartButton({required this.label,required this.enabled,required this.onTap,required this.rtl});
 final String label;
 final bool enabled,rtl;
 final VoidCallback onTap;
 @override Widget build(BuildContext context){
  final reduced=MediaQuery.disableAnimationsOf(context);
  return Padding(padding:const EdgeInsets.symmetric(vertical:5),child:
   TweenAnimationBuilder<double>(
    key:ValueKey(enabled),tween:Tween(begin:enabled&&!reduced?0.0:1.0,end:1.0),
    duration:reduced?Duration.zero:const Duration(milliseconds:420),
    curve:Curves.easeOutCubic,
    builder:(context,value,child)=>Transform.scale(scale:0.97+0.03*value,child:child),
    child:Semantics(button:true,enabled:enabled,child:Material(
     color:Colors.transparent,borderRadius:BorderRadius.circular(15),clipBehavior:Clip.antiAlias,
     child:Ink(decoration:BoxDecoration(
      borderRadius:BorderRadius.circular(15),
      gradient:LinearGradient(begin:AlignmentDirectional.centerStart,end:AlignmentDirectional.centerEnd,
       colors:enabled?const [Color(0xFF17468C),Color(0xFF1756B2),Color(0xFF087A99)]:
        const [Color(0xFFE0E7F0),Color(0xFFD7E1ED)])),
      child:InkWell(key:const Key('practice-start-button'),onTap:enabled?onTap:null,
       child:ConstrainedBox(constraints:const BoxConstraints(minHeight:50,minWidth:double.infinity),
        child:Padding(padding:const EdgeInsets.symmetric(horizontal:14,vertical:12),
         child:Row(mainAxisAlignment:MainAxisAlignment.center,children:[
          Icon(Icons.play_circle_outline_rounded,color:enabled?Colors.white:Brand.muted,size:23),
          const SizedBox(width:9),
          Flexible(child:Text(label,textAlign:TextAlign.center,
           style:TextStyle(color:enabled?Colors.white:Brand.muted,fontSize:15,fontWeight:FontWeight.w800))),
          const SizedBox(width:9),
          Icon(rtl?Icons.arrow_back_rounded:Icons.arrow_forward_rounded,color:enabled?Colors.white:Brand.muted,size:18),
         ])))))))));
 }
}


/// The countdown represents presentation time, not a fabricated server status.
class _PracticeGradingDialog extends StatelessWidget {
 const _PracticeGradingDialog({required this.grading,required this.translate,required this.durationSeconds});
 final int durationSeconds;
 final Future<Map<String,dynamic>?> grading;
 final String Function(String,String) translate;
 @override Widget build(BuildContext context){
  final reduced=MediaQuery.disableAnimationsOf(context);
  return FutureBuilder<Map<String,dynamic>?>(
   future:grading,builder:(context,snapshot){
    final waiting=snapshot.connectionState!=ConnectionState.done;
    final result=snapshot.data;
    return PopScope(canPop:!waiting,child:Dialog(
     key:const Key('practice-grading-dialog'),
     insetPadding:const EdgeInsets.symmetric(horizontal:20,vertical:20),
     backgroundColor:Colors.white,
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(26)),
     clipBehavior:Clip.antiAlias,
     child:ConstrainedBox(constraints:const BoxConstraints(maxWidth:390),
      child:SingleChildScrollView(child:Padding(
       padding:const EdgeInsets.fromLTRB(18,22,18,16),
       child:AnimatedSwitcher(
        duration:reduced?Duration.zero:const Duration(milliseconds:320),
        child:waiting?_loading(reduced):result==null?_failed(context):_result(context,result,reduced),
       )))),
    ));
   });
 }
 Widget _loading(bool reduced)=>Column(
  key:const ValueKey('grading-loading'),mainAxisSize:MainAxisSize.min,children:[
   TweenAnimationBuilder<double>(
    tween:Tween(begin:0.0,end:1.0),duration:const Duration(seconds:5),
    builder:(context,progress,_){
     final remaining=(5*(1-progress)).ceil().clamp(0,5);
     return Column(mainAxisSize:MainAxisSize.min,children:[
      SizedBox(width:116,height:116,child:Stack(alignment:Alignment.center,children:[
       Container(width:112,height:112,decoration:const BoxDecoration(
        shape:BoxShape.circle,gradient:LinearGradient(colors:[Color(0xFFEDF4FF),Color(0xFFDCEEFF)]))),
       SizedBox(width:104,height:104,child:CircularProgressIndicator(
        value:progress>=1&&!reduced?null:progress,strokeWidth:6,
        backgroundColor:const Color(0xFFCFDDF0),color:Brand.blue)),
       Column(mainAxisSize:MainAxisSize.min,children:[
        const Icon(Icons.fact_check_outlined,color:Brand.blue,size:26),
        Text(remaining>0?'$remaining':'…',key:const Key('practice-grading-countdown'),
         style:const TextStyle(color:Brand.navy,fontSize:29,fontWeight:FontWeight.w900)),
       ]),
      ])),
      const SizedBox(height:18),
      Text(remaining>0?translate('Checking your answers…','جاري تصحيح إجاباتك…'):
       translate('Waiting for your result…','في انتظار النتيجة…'),
       textAlign:TextAlign.center,style:const TextStyle(color:Brand.navy,fontSize:19,fontWeight:FontWeight.w800)),
      const SizedBox(height:7),
      Text(translate('Please keep this window open.','يرجى إبقاء هذه النافذة مفتوحة.'),
       textAlign:TextAlign.center,style:const TextStyle(color:Brand.muted,fontSize:13)),
     ]);
    }),
  ]);
 Widget _failed(BuildContext context)=>Column(
  key:const ValueKey('grading-error'),mainAxisSize:MainAxisSize.min,children:[
   const Icon(Icons.info_outline_rounded,color:Color(0xFFB91C1C),size:48),
   const SizedBox(height:12),
   Text(translate('Unable to complete request. Please try again.','تعذر إتمام الطلب. حاول مرة أخرى.'),
    textAlign:TextAlign.center,style:const TextStyle(color:Brand.navy,fontSize:16,fontWeight:FontWeight.w700)),
   const SizedBox(height:14),
   FilledButton(onPressed:()=>Navigator.of(context).pop(),child:Text(translate('Back','رجوع'))),
  ]);
 Widget _result(BuildContext context,Map<String,dynamic> result,bool reduced){
  final questions=result['questions'] as List? ?? const [];
  final correct=questions.where((q)=>q['earned']!=null&&q['earned']==q['points']).length;
  final score=double.tryParse('${result['score']}')??0;
  final total=double.tryParse('${result['total']}')??0;
  final fraction=total>0?(score/total).clamp(0.0,1.0).toDouble():0.0;
  return Column(key:const ValueKey('grading-result'),mainAxisSize:MainAxisSize.min,children:[
   Container(width:double.infinity,padding:const EdgeInsets.symmetric(vertical:15,horizontal:8),
    decoration:BoxDecoration(borderRadius:BorderRadius.circular(20),
     gradient:const LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,
      colors:[Color(0xFF102443),Color(0xFF1756B2),Color(0xFF087A99)])),
    child:TweenAnimationBuilder<double>(
     tween:Tween(begin:reduced?1.0:0.0,end:1.0),
     duration:reduced?Duration.zero:const Duration(milliseconds:900),curve:Curves.easeOutCubic,
     builder:(context,value,_){
      return Column(mainAxisSize:MainAxisSize.min,children:[
       Row(mainAxisAlignment:MainAxisAlignment.center,children:[
        Transform.rotate(angle:-0.3*value,child:Icon(Icons.auto_awesome_rounded,size:24+5*value,color:const Color(0xFFFFD68A))),
        const SizedBox(width:9),
        Transform.scale(scale:0.75+0.25*value,child:const Icon(Icons.emoji_events_rounded,size:54,color:Color(0xFFFFD68A))),
        const SizedBox(width:9),
        Transform.rotate(angle:0.3*value,child:Icon(Icons.auto_awesome_rounded,size:24+5*value,color:const Color(0xFF9FE8FF))),
       ]),
       const SizedBox(height:8),
       Text(translate('Practice complete!','أحسنت، أكملت التدريب!'),textAlign:TextAlign.center,
        style:const TextStyle(color:Colors.white,fontSize:19,fontWeight:FontWeight.w800)),
       const SizedBox(height:12),
       SizedBox(width:112,height:112,child:Stack(alignment:Alignment.center,children:[
        SizedBox(width:108,height:108,child:CircularProgressIndicator(
         value:fraction*value,strokeWidth:7,color:const Color(0xFF9FF5C6),backgroundColor:const Color(0x38FFFFFF))),
        Column(mainAxisSize:MainAxisSize.min,children:[
         Text('${(fraction*100*value).round()}%',style:const TextStyle(color:Colors.white,fontSize:27,fontWeight:FontWeight.w900)),
         Text('${result['score']} / ${result['total']}',key:const Key('practice-popup-score'),
          style:const TextStyle(color:Color(0xFFD8E8FF),fontSize:13,fontWeight:FontWeight.w700)),
        ]),
       ])),
      ]);
     })),
   const SizedBox(height:12),
   Row(children:[
    Expanded(child:_metric(Icons.check_circle_outline_rounded,'$correct',translate('Correct answers','إجابات صحيحة'),const Color(0xFF166534),const Color(0xFFE7F5ED))),
    const SizedBox(width:8),
    Expanded(child:_metric(Icons.replay_rounded,'${questions.length-correct}',translate('Questions to review','أسئلة للمراجعة'),const Color(0xFF92400E),const Color(0xFFFFF4DC))),
   ]),
   const SizedBox(height:12),
   Container(width:double.infinity,padding:const EdgeInsets.all(10),decoration:BoxDecoration(color:const Color(0xFFEDF4FF),borderRadius:BorderRadius.circular(12)),
    child:Row(children:[const Icon(Icons.timer_outlined,color:Brand.blue,size:22),const SizedBox(width:8),
     Expanded(child:Text(translate('Time elapsed','الوقت المستغرق'),style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w700))),
     Text(practiceElapsedLabel(durationSeconds),key:const Key('practice-completion-duration'),style:const TextStyle(color:Brand.blue,fontSize:19,fontWeight:FontWeight.w800)),
    ])),
   const SizedBox(height:10),
   FilledButton.icon(
    style:FilledButton.styleFrom(minimumSize:const Size.fromHeight(48),backgroundColor:const Color(0xFF1756B2),
     shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(14))),
    onPressed:()=>Navigator.of(context).pop(),
    icon:const Icon(Icons.fact_check_outlined),
    label:Text(translate('Review your answers','راجع إجاباتك'),textAlign:TextAlign.center)),
  ]);
 }
 Widget _metric(IconData icon,String value,String label,Color color,Color background)=>Container(
  padding:const EdgeInsets.symmetric(horizontal:6,vertical:10),
  decoration:BoxDecoration(color:background,borderRadius:BorderRadius.circular(13)),
  child:Column(mainAxisSize:MainAxisSize.min,children:[
   Icon(icon,color:color,size:22),
   const SizedBox(height:4),
   Text(value,style:TextStyle(color:color,fontSize:21,fontWeight:FontWeight.w900)),
   Text(label,textAlign:TextAlign.center,style:TextStyle(color:color,fontSize:12,fontWeight:FontWeight.w600)),
  ]));
}


/// Only this small clock widget rebuilds once per second.
class _PracticeElapsedClock extends StatefulWidget {
 const _PracticeElapsedClock({required this.startedAt,required this.label});
 final DateTime? startedAt;
 final String label;
 @override State<_PracticeElapsedClock> createState()=>_PracticeElapsedClockState();
}
class _PracticeElapsedClockState extends State<_PracticeElapsedClock>{
 Timer? _ticker;
 @override void initState(){
  super.initState();
  _ticker=Timer.periodic(const Duration(seconds:1),(_){if(mounted)setState((){});});
 }
 @override void dispose(){_ticker?.cancel();super.dispose();}
 @override Widget build(BuildContext context){
  final started=widget.startedAt;
  final text=practiceElapsedLabel(started==null?0:DateTime.now().toUtc().difference(started).inSeconds);
  return Tooltip(message:widget.label,child:Row(mainAxisSize:MainAxisSize.min,children:[
   const Icon(Icons.timer_outlined,size:16,color:Colors.white),
   const SizedBox(width:4),
   Text(text,key:const Key('practice-elapsed-clock'),style:const TextStyle(color:Colors.white,fontSize:12,fontWeight:FontWeight.w800)),
  ]));
 }
}
