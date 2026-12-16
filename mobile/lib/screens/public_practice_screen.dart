import 'package:flutter/material.dart';
import 'package:printing/printing.dart';
import '../services/homework_worksheet_pdf.dart';
import '../core/practice_copy.dart';
import '../services/public_practice_api.dart';
import '../services/practice_draft_store.dart';
import 'homework_screen.dart' show isCompleteHomeworkAnswer;

class PublicPracticeScreen extends StatefulWidget {
 const PublicPracticeScreen({super.key,required this.locale,required this.active});
 final String locale;final bool active;
 @override State<PublicPracticeScreen> createState()=>_PublicPracticeScreenState();
}
class _PublicPracticeScreenState extends State<PublicPracticeScreen>{
 final api=PracticeApi();
 final drafts=PracticeDraftStore();
 final email=TextEditingController(),code=TextEditingController();
 final filters=<String,String>{};
 final selected=<int>{};
 final answers=<String,dynamic>{};
 Map<String,dynamic>? account,attempt,achievement;
 List<dynamic> options=[],history=[],favorites=[];
 int favoritePage=1;bool moreFavorites=false;
 String? favoriteRequestId;int? favoriteRequestTopic;
 String level='country',page='catalog',mode='normal';
 String? challenge,error,requestId;
 bool initialized=false,busy=false,available=false,changing=false,moreTopics=false;
 int count=10,index=0,topicPage=1,historyPage=1;
 String practiceText(String en,String ar)=>PracticeCopy.t(widget.locale,en,ar);
 @override void initState(){super.initState();if(widget.active)initialize();}
 @override void didUpdateWidget(covariant PublicPracticeScreen old){super.didUpdateWidget(old);if(widget.active&&!old.active&&!initialized&&!busy)initialize();}
 @override void dispose(){email.dispose();code.dispose();super.dispose();}
 Future<void> run(Future<void> Function() job)async{
  if(busy)return;
  setState((){busy=true;error=null;});
  try{await job();}catch(_){
   if(mounted){if(api.token==null){account=null;attempt=null;answers.clear();achievement=null;history=[];favorites=[];favoriteRequestId=null;page='catalog';initialized=false;available=false;}error=practiceText('Unable to complete request. Please try again.','تعذر إتمام الطلب. حاول مرة أخرى.');}
  }finally{if(mounted)setState(()=>busy=false);}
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
     initialized=true;available=true;return;
    }on FormatException catch(e){
     if(!e.message.toString().contains('(404)'))rethrow;
     await drafts.remove(student,recent);
    }
   }
  }
  await catalog();initialized=true;available=true;
 });
 Future<void> catalog({bool append=false})async{
  final data=await api.call('catalog',query:{...filters,'page':'$topicPage'});
  level=data['level'] as String;
  final list=data['items'] as List;
  options=append?[...options,...list]:list;
  moreTopics=data['has_more']==true;page='catalog';
 }
 Future<void> select(String value)=>run(()async{
  filters[level]=value;topicPage=1;selected.clear();requestId=null;await catalog();
 });
 Future<void> back()=>run(()async{
  if(filters.isNotEmpty)filters.remove(filters.keys.last);
  selected.clear();requestId=null;topicPage=1;await catalog();
 });
 Future<void> send()=>run(()async{
  if(!available&&!changing)return;
  final r=await api.call(changing?'email/change/request':'email/request',method:'POST',body:{'email':email.text.trim(),'device':api.device});
  challenge=r['challenge'] as String;page='email';
 });
 Future<void> verify()=>run(()async{
  final r=await api.call(changing?'email/change/verify':'email/verify',method:'POST',body:{'challenge':challenge,'code':code.text.trim(),'device':api.device});
  await api.save(r['token'] as String);
  account=await api.call('me');challenge=null;code.clear();changing=false;page='catalog';
 });
 Future<void> start()=>run(()async{
  if(api.token==null){page='email';return;}
  requestId??=PracticeApi.uuid();
  attempt=await api.call('attempts',method:'POST',body:{'request_id':requestId,'topic_ids':selected.toList(),'count':count,'mode':mode});
  requestId=null;answers.clear();index=0;page='quiz';
  await persistDraft();
 });
 Future<void> submit()=>run(()async{
  final student=studentId!,id=(attempt!['id'] as num).toInt();
  await persistDraft();
  // Keep the local draft until the server has acknowledged submission.
  attempt=await api.call('attempts/$id/submit',method:'POST',body:{'answers':answers});
  if(attempt!['submitted_at']==null)throw const FormatException('Submission not acknowledged');
  page='result';await drafts.remove(student,id);
 });
 Future<void> loadFavorites({bool append=false})=>run(()async{
  final next=append?favoritePage+1:1;
  final r=await api.call('favorites',query:{'page':'$next'});
  final list=r['data'] as List;
  favorites=append?[...favorites,...list]:list;favoritePage=next;
  moreFavorites=r['next_page_url']!=null;page='favorites';
 });
 Future<void> toggleFavorite(Map q)=>run(()async{
  final r=await api.call("items/${q['id']}/favorite",method:'PUT',body:{'favorite':q['favorite']!=true});
  q['favorite']=r['favorite'];
 });
 Future<void> removeFavorite(dynamic q)=>run(()async{
  await api.call("favorites/${q['id']}",method:'DELETE');
  final r=await api.call('favorites',query:{'page':'1'});
  favorites=r['data'] as List;favoritePage=1;moreFavorites=r['next_page_url']!=null;
  if(attempt!=null){
   final id=(attempt!['id'] as num).toInt();
   attempt=await api.call('attempts/$id');
  }
 });
 Future<void> startFavorites(int topic)=>run(()async{
  if(favoriteRequestTopic!=topic){favoriteRequestTopic=topic;favoriteRequestId=null;}
  favoriteRequestId??=PracticeApi.uuid();
  attempt=await api.call('attempts',method:'POST',body:{'request_id':favoriteRequestId,'topic_ids':[topic],'count':count,'mode':'favorites'});
  favoriteRequestId=null;answers.clear();index=0;page='quiz';await persistDraft();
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
 Widget favoriteButton(Map q)=>IconButton(
  tooltip:q['favorite']==true?practiceText('Remove favorite','إزالة من المفضلة'):practiceText('Add favorite','إضافة إلى المفضلة'),
  onPressed:busy?null:()=>toggleFavorite(q),icon:Icon(q['favorite']==true?Icons.favorite:Icons.favorite_border));
 List<Widget> favoritesWidgets()=>[
  Text(practiceText('Favorites','المفضلة'),style:Theme.of(context).textTheme.titleLarge),
  if(favorites.isEmpty)Text(practiceText('No favorites yet','لا توجد مفضلة بعد')),
  DropdownButton<int>(value:count,items:[5,10,20,30,50,100].map((n)=>DropdownMenuItem(value:n,child:Text('$n ${practiceText('questions','سؤال')}'))).toList(),onChanged:busy?null:(n)=>setState((){count=n!;favoriteRequestId=null;})),
  for(final topic in favorites.map((q)=>q['topic_id'] as int).toSet())...[
   Builder(builder:(context){final q=favorites.firstWhere((q)=>q['topic_id']==topic);return ListTile(title:Text("${q['country']} / ${q['certificate']} / ${q['grade']} / ${q['term']} / ${q['subject']} / ${q['topic']}"),subtitle:action(practiceText('Practice favorites','تدرب على المفضلة'),()=>startFavorites(topic)));}),
   for(final q in favorites.where((q)=>q['topic_id']==topic))ListTile(title:Text("${q['body']}"),trailing:IconButton(tooltip:practiceText('Remove favorite','إزالة من المفضلة'),onPressed:busy?null:()=>removeFavorite(q),icon:const Icon(Icons.favorite)))
  ],
  if(moreFavorites)action(practiceText('Load more','عرض المزيد'),()=>loadFavorites(append:true))
 ];
 Future<void> loadAchievement()=>run(()async{
  achievement=await api.call('achievement');page='achievement';
 });
 Future<void> loadHistory({bool append=false})=>run(()async{
  if(!append)historyPage=1;
  if(append)historyPage++;
  final r=await api.call('attempts',query:{'page':'$historyPage'});
  final list=r['data'] as List;
  history=append?[...history,...list]:list;page='history';
 });
 int? get studentId=>(account?['id'] as num?)?.toInt();
 Future<void> persistDraft() async{
  final student=studentId,a=attempt;
  if(student==null||a==null||a['submitted_at']!=null)return;
  await drafts.save(student:student,attempt:(a['id'] as num).toInt(),position:index,answers:answers);
 }
 Future<void> editDraft(VoidCallback edit)=>run(()async{
  edit();await persistDraft();
 });
 Future<void> restoreAttempt(int id) async {
  final student=studentId!;
  final data=await api.call('attempts/$id');
  final saved=await drafts.read(student,id);
  attempt=data;answers.clear();index=0;
  if(data['submitted_at']!=null){
   page='result';await drafts.remove(student,id);return;
  }
  final questions=data['questions'] as List;
  if(saved!=null&&questions.isNotEmpty){
   answers.addAll(PracticeDraftStore.validAnswers(questions,saved['answers'] as Map));
   index=(saved['position'] as int).clamp(0,questions.length-1).toInt();
  }
  page='quiz';await persistDraft();
 }
 Future<void> openAttempt(dynamic id)=>run(()=>restoreAttempt((id as num).toInt()));
 String field(String name)=>switch(name){
  'country'=>practiceText('Country','الدولة'),'certificate'=>practiceText('Certificate','الشهادة'),
  'grade'=>practiceText('Grade','الصف الدراسي'),'term'=>practiceText('Term','الفصل الدراسي'),
  'subject'=>practiceText('Subject','المادة'),'topic'=>practiceText('Topics','الموضوعات'),_=>name};
 Widget action(String label,VoidCallback? onTap)=>Padding(padding:const EdgeInsets.symmetric(vertical:4),child:FilledButton(onPressed:busy?null:onTap,child:Text(label)));
 List<Widget> catalogWidgets()=>[
  if(!available)action(practiceText('Retry','إعادة المحاولة'),initialize),
  if(available)...[
   if(filters.isNotEmpty)Text(filters.values.join(' / ')),
   if(filters.isNotEmpty)TextButton(onPressed:busy?null:back,child:Text(practiceText('Back','رجوع'))),
   Text(field(level),style:Theme.of(context).textTheme.titleLarge),
   if(options.isEmpty)Text(practiceText('No published content yet','لا يوجد محتوى منشور بعد')),
   if(level!='topic')...options.map((v)=>ListTile(title:Text('$v'),trailing:const Icon(Icons.chevron_right),onTap:busy?null:()=>select('$v'))),
   if(level=='topic')...[
    TextButton(onPressed:busy?null:()=>setState((){requestId=null;selected..clear()..addAll(options.take(100).map((e)=>e['id'] as int));}),child:Text(practiceText('Select all shown','اختيار الكل الظاهر'))),
    ...options.map((v)=>CheckboxListTile(title:Text('${v['topic']}'),value:selected.contains(v['id']),onChanged:busy?null:(checked)=>setState((){requestId=null;if(checked==true&&selected.length<100){selected.add(v['id'] as int);}else{selected.remove(v['id']);}}))),
    if(moreTopics)TextButton(onPressed:busy?null:()=>run(()async{topicPage++;await catalog(append:true);}),child:Text(practiceText('More topics','موضوعات أخرى'))),
    DropdownButton<int>(value:count,items:[5,10,20,30,50,100].map((n)=>DropdownMenuItem(value:n,child:Text('$n ${practiceText('questions','سؤال')}'))).toList(),onChanged:busy?null:(n)=>setState((){count=n!;requestId=null;})),
    SwitchListTile(title:Text(practiceText('Practice my mistakes','تدرب على أخطائي')),value:mode=='mistakes',onChanged:busy?null:(v)=>setState((){mode=v?'mistakes':'normal';requestId=null;})),
    action(practiceText('Start practice','ابدأ التدريب'),selected.isEmpty?null:start)
   ]
  ]
 ];
 List<Widget> emailWidgets()=>[
  Text(practiceText('Use your own email or an authorized guardian email to save your results.','استخدم بريدك أو بريد ولي أمر مصرح به لحفظ نتائجك.')),
  TextField(controller:email,keyboardType:TextInputType.emailAddress,decoration:InputDecoration(labelText:practiceText('Email','البريد الإلكتروني'))),
  action(practiceText('Send verification code','إرسال رمز التحقق'),send),
  if(challenge!=null)...[
   TextField(controller:code,keyboardType:TextInputType.number,maxLength:6,decoration:InputDecoration(labelText:practiceText('Verification code','رمز التحقق'))),
   action(practiceText('Verify','تحقق'),verify)
  ],
  TextButton(onPressed:busy?null:()=>setState((){page='catalog';changing=false;challenge=null;}),child:Text(practiceText('Cancel','إلغاء')))
 ];
 List<Widget> quizWidgets(){
  final questions=attempt!['questions'] as List;
  if(questions.isEmpty)return [Text(practiceText('No questions','لا توجد أسئلة'))];
  final q=(questions[index] as Map).cast<String,dynamic>(),id='${q['id']}',opts=q['options'],type=q['type'];
  final answer=answers[id];
  return [
   action(practiceText('Printable PDF','PDF للطباعة'),shareWorksheet),
   Text('${index+1} / ${questions.length}'),
   LinearProgressIndicator(value:(index+1)/questions.length),
   Padding(padding:const EdgeInsets.all(12),child:Text('${q['body']}',style:Theme.of(context).textTheme.titleLarge)),
   favoriteButton(q),
   if(type=='matching'&&opts is Map)...[
    for(int i=0;i<(opts['left'] as List).length;i++) ListTile(title:Text('${opts['left'][i]}'),subtitle:DropdownButton<int>(isExpanded:true,value:answer is List&&i<answer.length?answer[i] as int?:null,items:List.generate((opts['right'] as List).length,(j)=>DropdownMenuItem(value:j,child:Text('${opts['right'][j]}',overflow:TextOverflow.ellipsis))),onChanged:busy?null:(v)=>editDraft((){final a=answer is List?List<dynamic>.from(answer):List<dynamic>.filled((opts['left'] as List).length,null);for(int k=0;k<a.length;k++){if(a[k]==v)a[k]=null;}a[i]=v;answers[id]=a;})))
   ]else if(type=='ordering'&&opts is List)...[
    for(int i=0;i<opts.length;i++)ListTile(title:Text('${opts[(answer is List?answer:List.generate(opts.length,(n)=>n))[i] as int]}'),trailing:Row(mainAxisSize:MainAxisSize.min,children:[
     IconButton(onPressed:busy||i==0?null:()=>move(id,opts.length,i,i-1),icon:const Icon(Icons.arrow_upward)),
     IconButton(onPressed:busy||i==opts.length-1?null:()=>move(id,opts.length,i,i+1),icon:const Icon(Icons.arrow_downward))])),
    action(practiceText('Confirm order','تأكيد الترتيب'),()=>editDraft(()=>answers[id]??=List.generate(opts.length,(n)=>n)))
   ]else if(opts is List)...[
    for(int i=0;i<opts.length;i++) ListTile(title:Text('${opts[i]}'),leading:Icon(answer==i?Icons.radio_button_checked:Icons.radio_button_off),onTap:busy?null:()=>editDraft(()=>answers[id]=i))
   ],
   Row(children:[
    Expanded(child:OutlinedButton(onPressed:busy||index==0?null:()=>editDraft(()=>index--),child:Text(practiceText('Previous','السابق')))),
    const SizedBox(width:8),
    Expanded(child:OutlinedButton(onPressed:busy||index==questions.length-1?null:()=>editDraft(()=>index++),child:Text(practiceText('Next','التالي'))))]),
   action(practiceText('Submit','تسليم'),questions.every((v)=>isCompleteHomeworkAnswer(v,answers['${v['id']}']))?submit:null)
  ];
 }
 void move(String id,int length,int from,int to){editDraft((){final a=answers[id] is List?List<dynamic>.from(answers[id] as List):List.generate(length,(i)=>i);final v=a.removeAt(from);a.insert(to,v);answers[id]=a;});}
 String answerText(dynamic q,dynamic value){
  final opts=q['options'];
  if(value is int&&opts is List&&value>=0&&value<opts.length)return '${opts[value]}';
  if(value is List&&opts is Map&&q['type']=='matching'){
   final left=opts['left'] as List,right=opts['right'] as List;
   return List.generate(value.length,(i)=>'${left[i]} → ${right[value[i] as int]}').join('\n');
  }
  if(value is List&&opts is List)return value.map((i)=>opts[i as int]).join(' → ');
  return '—';
 }
 List<Widget> resultWidgets()=>[
  Text('${practiceText('Score','النتيجة')}: ${attempt!['score']} / ${attempt!['total']}',style:Theme.of(context).textTheme.headlineSmall),
  for(final q in attempt!['questions'] as List)ListTile(title:Text('${q['body']}'),subtitle:Text('${practiceText('Your answer','إجابتك')}: ${answerText(q,q['answer'])}\n${practiceText('Correct answer','الإجابة الصحيحة')}: ${answerText(q,q['answer_key']??q['correct_index'])}'),trailing:Row(mainAxisSize:MainAxisSize.min,children:[Text('${q['earned']}/${q['points']}'),favoriteButton(q as Map)])),
  action(practiceText('Printable PDF','PDF للطباعة'),shareWorksheet),
  action(practiceText('My achievement','تحصيلي الدراسي'),loadAchievement)
 ];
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
 List<Widget> achievementWidgets(){
  final a=achievement!;
  final goal=a['daily_goal'] as Map?;
  return [
   Text(practiceText('My achievement','تحصيلي الدراسي'),style:Theme.of(context).textTheme.titleLarge),
   ListTile(title:Text(practiceText('Achievement level','مستوى التحصيل')),trailing:Text(levelLabel(a['level']))),
   if(goal!=null)...[
    Text("${practiceText('Daily goal','الهدف اليومي')}: ${goal['answered']} / ${goal['target']}"),
    Text("${goal['date']} · ${goal['timezone']}"),
    LinearProgressIndicator(value:((goal['answered'] as num)/(goal['target'] as num)).clamp(0.0,1.0).toDouble()),
    if(goal['reached']==true)Text(practiceText('Goal reached','تم تحقيق الهدف')),
    action(practiceText('Edit daily goal','تعديل الهدف اليومي'),()=>editGoal((goal['target'] as num).toInt())),
    Text("${practiceText('Practice streak (days)','أيام التدريب المتتالية')}: ${goal['streak']}"),
    Wrap(spacing:6,children:[for(final badge in goal['badges'] as List? ?? [])Chip(avatar:const Icon(Icons.emoji_events),label:Text(badgeLabel(badge)))])
   ],
   for(final pair in [('completed_attempts',practiceText('Completed attempts','المحاولات المكتملة')),('attempt_average',practiceText('Average score','متوسط النتائج')),('unique_questions',practiceText('Unique questions','الأسئلة المختلفة')),('mastery',practiceText('Mastery','الإتقان'))])ListTile(title:Text(pair.$2),trailing:Text('${a[pair.$1]??"—"}')),
   Text(practiceText('Subjects','المواد'),style:Theme.of(context).textTheme.titleMedium),
   for(final s in (a['subjects'] as List? ?? []))ListTile(title:Text('${s['subject']}'),trailing:Text('${s['percent']}% · ${levelLabel(s['level'])}')),
   Text(practiceText('Topic mastery','إتقان الموضوعات'),style:Theme.of(context).textTheme.titleMedium),
   for(final s in (a['topics'] as List? ?? []))ListTile(title:Text('${s['subject']} / ${s['topic']}'),subtitle:LinearProgressIndicator(value:((double.tryParse('${s['percent']}')??0)/100).clamp(0.0,1.0).toDouble()),trailing:Text('${s['percent']}% · ${levelLabel(s['level'])}')),
   Text('${practiceText('Questions to review','أسئلة تحتاج مراجعة')}: ${a['questions_to_review']??0}'),
   Text("${practiceText('Minimum unique questions','الحد الأدنى للأسئلة الفريدة')}: ${a['minimum_topic_sample']}"),
   for(final section in [('strengths',practiceText('Strengths','نقاط القوة')),('weaknesses',practiceText('Review topics','موضوعات للمراجعة'))])...[
    Text(section.$2,style:Theme.of(context).textTheme.titleMedium),
    if((a[section.$1] as List? ?? []).isEmpty)Text(practiceText('No matching topics or insufficient data','لا توجد موضوعات مطابقة أو البيانات غير كافية')),
    for(final r in a[section.$1] as List? ?? [])ListTile(title:Text('${r['subject']} / ${r['topic']}'),trailing:Text(pct(r['percent'])))
   ],
   Text(practiceText('Daily performance','تطور النتائج اليومي'),style:Theme.of(context).textTheme.titleMedium),
   for(final r in a['daily_trend'] as List? ?? [])ListTile(title:Text('${r['day']}'),subtitle:LinearProgressIndicator(value:((double.tryParse('${r['percent']}')??0)/100).clamp(0.0,1.0).toDouble()),trailing:Text(pct(r['percent']))),
   action(practiceText('Achievement report PDF','تقرير التحصيل PDF'),shareAchievement),
   action(practiceText('Attempt history','سجل المحاولات'),loadHistory)
  ];
 }
 List<Widget> accountWidgets()=>[
  Text('${account?['email']??''}'),
  action(practiceText('Change email','تغيير البريد الإلكتروني'),()=>setState((){changing=true;challenge=null;email.clear();code.clear();page='email';})),
  OutlinedButton(onPressed:busy?null:()async{
   final confirm=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(title:Text(practiceText('Delete practice data?','حذف بيانات التدريبات؟')),actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(practiceText('Cancel','إلغاء'))),TextButton(onPressed:()=>Navigator.pop(c,true),child:Text(practiceText('Delete','حذف')))]));
   if(confirm==true&&mounted)await run(()async{final student=studentId!;await api.call('me',method:'DELETE');await api.clear();await drafts.clearStudent(student);account=null;attempt=null;achievement=null;history.clear();favorites.clear();favoriteRequestId=null;answers.clear();page='catalog';});
  },child:Text(practiceText('Delete my practice data','حذف بيانات التدريبات')))
 ];
 @override Widget build(BuildContext context)=>Directionality(textDirection:rtl?TextDirection.rtl:TextDirection.ltr,child:ListView(padding:const EdgeInsets.all(12),children:[
  Text(PracticeCopy.label(widget.locale),style:Theme.of(context).textTheme.headlineSmall),
  if(account!=null)Wrap(spacing:4,children:[
   if(attempt!=null&&attempt!['submitted_at']==null&&page!='quiz')TextButton(onPressed:busy?null:()=>setState(()=>page='quiz'),child:Text(practiceText('Resume practice','استكمال التدريب'))),
   TextButton(onPressed:busy?null:()=>run(()async{await catalog();available=true;}),child:Text(practiceText('Practice','اتدرب'))),
   TextButton(onPressed:busy?null:loadAchievement,child:Text(practiceText('My achievement','تحصيلي'))),
   TextButton(onPressed:busy?null:()=>loadFavorites(),child:Text(practiceText('Favorites','المفضلة'))),
   TextButton(onPressed:busy?null:loadHistory,child:Text(practiceText('History','السجل'))),
   TextButton(onPressed:busy?null:()=>setState(()=>page='account'),child:Text(practiceText('Account','حسابي')))
  ]),
  if(busy)const LinearProgressIndicator(),
  if(error!=null)Text(error!,style:TextStyle(color:Theme.of(context).colorScheme.error)),
  ...switch(page){
   'email'=>emailWidgets(),'quiz'=>quizWidgets(),'result'=>resultWidgets(),'achievement'=>achievementWidgets(),'account'=>accountWidgets(),'favorites'=>favoritesWidgets(),
   'history'=>[for(final h in history)ListTile(title:Text('${h['created_at']}'),subtitle:Text('${h['score']??"—"} / ${h['total']}'),onTap:busy?null:()=>openAttempt(h['id'])),action(practiceText('Load more','عرض المزيد'),()=>loadHistory(append:true))],
   _=>catalogWidgets()
  }
 ]));
}
