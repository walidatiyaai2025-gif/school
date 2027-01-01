import '../widgets/loading_popup.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../data/app_store.dart';
import '../data/models.dart';
import '../services/pdf_service.dart';
import '../services/notifications_service.dart';
import '../services/sharing_service.dart';
import '../widgets/brand_widgets.dart';
import '../widgets/clean_3d_dialog.dart';
import '../widgets/motion_fx.dart';
import '../widgets/app_news_ticker.dart';
import '../widgets/daily_fact_card.dart';
import '../services/daily_fact_service.dart';
import 'review_screen.dart';
import 'pdf_tools_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key,required this.store,required this.scanner,
    required this.notifications,required this.onGoFiles,
    this.facts, this.onOpenFact, this.onCaptureFlowChanged, this.onNewsDestination, this.onOpenLearning, this.isLearningLocked, this.newsActive = false});
  final ValueChanged<int>? onOpenLearning;
  final bool Function(int)? isLearningLocked;
  final AppStore store;final ScanEngine scanner;
  final NotificationService notifications;final VoidCallback onGoFiles;
  final ValueChanged<bool>? onCaptureFlowChanged;
  final ValueChanged<String>? onNewsDestination;
  final bool newsActive;
  final DailyFactService? facts;
  final VoidCallback? onOpenFact;
  @override State<HomeScreen> createState()=>_HomeScreenState();
}
class _HomeScreenState extends State<HomeScreen> {
  static const _addSubjectOption = _AddSubjectOption();
  String? selectedSubject;bool picking=false;
  int _subjectPickerRevision = 0;
  final picker=ImagePicker();
  @override void initState(){super.initState();_recoverPicker();}
  Future<void> _recoverPicker() async {
    // Android may reclaim this process while the external picker is open.
    // The chosen subject is persisted so recovered images remain usable.
    try {
      final lost = await picker.retrieveLostData();
      if (!mounted) return;
      if (lost.files?.isNotEmpty == true) {
        final subject = selectedSubject ?? widget.store.pendingCaptureSubject;
        if (subject == null || subject.isEmpty) {
          feedback(context, S(widget.store.settings.english).t(
            'تم استرجاع صور؛ اختر المادة ثم أعد تحديدها',
            'Photos were recovered; select a subject and choose them again.'));
        } else {
          setState(() => selectedSubject = subject);
          widget.onCaptureFlowChanged?.call(true);
          try {
            await _openReview(lost.files!, subject);
          } finally {
            widget.onCaptureFlowChanged?.call(false);
          }
        }
      }
    } catch (_) {
      // A failed restore must not block creating a new PDF.
    } finally {
      await widget.store.clearPendingCaptureSubject();
    }
  }

  Future<void> _pick(bool camera) async {
    final subject = selectedSubject;
    if (subject == null || picking) return;
    setState(() => picking = true);
    widget.onCaptureFlowChanged?.call(true);
    try {
      await widget.store.rememberCaptureSubject(subject);
      // Dispose banner platform views before launching the external camera.
      await WidgetsBinding.instance.endOfFrame;
      if (!mounted) return;
      final List<XFile> photos;
      if (camera) {
        final shot = await picker.pickImage(
          source: ImageSource.camera, imageQuality: 88, maxWidth: 2400);
        photos = shot == null ? <XFile>[] : <XFile>[shot];
      } else {
        photos = await picker.pickMultiImage(
          imageQuality: 88, maxWidth: 2400);
      }
      if (photos.isNotEmpty && mounted) await _openReview(photos, subject);
    } catch (_) {
      if (mounted) {
        feedback(context, S(widget.store.settings.english).t(
          'تعذر الوصول للصور أو الكاميرا. راجع الأذونات وحاول مجددًا.',
          'Could not access photos or camera. Check permissions and try again.'));
      }
    } finally {
      await widget.store.clearPendingCaptureSubject();
      if (mounted) setState(() => picking = false);
      widget.onCaptureFlowChanged?.call(false);
    }
  }

  /// Allow students to create a subject from the same picker they use to
  /// scan homework. Existing built-in/custom subjects remain unchanged.
  Future<void> _addSubjectFromPicker(List<String> visibleSubjects) async {
    final s = S(widget.store.settings.english);
    var draft = '';
    final chosen = await showClean3DDialog<String>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (dialogContext, refreshDialog) => AlertDialog(
          key: const Key('home-new-subject-dialog'),
          title: Text(s.t('أضف مادة', 'Add subject')),
          content: TextField(
            key: const Key('home-new-subject-name'),
            autofocus: true,
            maxLength: 60,
            textCapitalization: TextCapitalization.sentences,
            onChanged: (value) => refreshDialog(() => draft = value),
            onSubmitted: (value) {
              if (value.trim().isNotEmpty) {
                Navigator.pop(dialogContext, value.trim());
              }
            },
            decoration: InputDecoration(
              hintText: s.t('مثلاً: رياضيات متقدمة',
                'E.g. Advanced Mathematics'),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: Text(s.cancel),
            ),
            FilledButton(
              key: const Key('home-new-subject-save'),
              onPressed: draft.trim().isEmpty ? null :
                  () => Navigator.pop(dialogContext, draft.trim()),
              child: Text(s.t('إضافة', 'Add')),
            ),
          ],
        ),
      ),
    );
    if (!mounted || chosen == null) return;
    final name = chosen.replaceAll(RegExp(r'\s+'), ' ').trim();
    if (name.isEmpty) return;
    final lowered = name.toLowerCase();
    // Compare against both IDs and displayed translations: a built-in
    // 'Mathematics' must not be duplicated under its Arabic storage ID.
    final existing = <String>{
      ...visibleSubjects,
      ...(schoolSubjects[widget.store.settings.level] ?? const <String>[]),
      ...widget.store.settings.customSubjects,
    };
    if (existing.any((subject) =>
        subject.trim().toLowerCase() == lowered ||
        s.subjectName(subject).trim().toLowerCase() == lowered)) {
      feedback(context, s.t('المادة موجودة بالفعل',
          'Subject already exists'));
      return;
    }
    widget.store.settings.customSubjects.add(name);
    try {
      await widget.store.saveSettings();
      if (mounted) {
        setState(() {
          selectedSubject = name;
          _subjectPickerRevision++;
        });
      }
    } catch (_) {
      widget.store.settings.customSubjects.remove(name);
      if (mounted) feedback(context, s.t(
        'تعذر حفظ الإعدادات', 'Could not save settings'));
    }
  }

  Future<void> _openReview(List<XFile> files, String subject) async {
    if (!mounted) return;
    await Navigator.push<void>(context, MaterialPageRoute<void>(
      builder: (_) => ReviewScreen(
        store: widget.store, scanner: widget.scanner,
        notifications: widget.notifications,
        subject: subject,
        images: files.map((x) => ScanPage(x.path)).toList())));
  }

  @override Widget build(BuildContext context){
    final s=S(widget.store.settings.english), u=widget.store.settings;
    final subjects=<String>{
      ...(schoolSubjects[u.level]??const <String>[]),
      ...u.customSubjects,
    }.toList();
    final latest=widget.store.records.isEmpty?null:widget.store.records.first;
    final firstName=u.name.trim().split(RegExp(r'\s+')).first;
    final selected=subjects.contains(selectedSubject);
    return LoadingPopup(active:widget.newsActive&&picking,child:LayoutBuilder(builder:(context,bounds){
      final compact=bounds.maxHeight<650;
      final inset=compact?10.0:16.0;
      final ready=selected&&!picking;
      final top=<Widget>[
            Container(
              key:const Key('home-premium-hero'),
              clipBehavior:Clip.antiAlias,
              decoration:const BoxDecoration(
                borderRadius:BorderRadius.all(Radius.circular(30)),
                gradient:LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,
                  colors:[Color(0xFF102443),Color(0xFF174B91),Color(0xFF226CC5)])),
              child:Stack(children:[
                const PositionedDirectional(end:-78,top:-90,child:_HomeOrbit(size:250)),
                const PositionedDirectional(start:-65,bottom:-108,child:_HomeOrbit(size:210)),
                Padding(padding:EdgeInsets.fromLTRB(inset,compact?6:15,inset,compact?10:18),
                  child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                    MotionReveal(order:0,distance:8,fromScale:1,child:Row(children:[
                      Container(width:compact?36:44,height:compact?36:44,
                        decoration:BoxDecoration(color:const Color(0x20FFFFFF),
                          borderRadius:BorderRadius.circular(14),border:Border.all(color:const Color(0x35FFFFFF))),
                        child:const Icon(Icons.person_outline_rounded,color:Colors.white,size:23)),
                      const SizedBox(width:10),
                      Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                        Text(s.t('أهلًا، ','Hello, ')+firstName,maxLines:1,overflow:TextOverflow.ellipsis,
                          style:TextStyle(color:Colors.white,fontSize:compact?19:24,fontWeight:FontWeight.w800)),
                        Text(s.grade(u.level)+' • '+u.schoolClass,maxLines:1,overflow:TextOverflow.ellipsis,
                          style:const TextStyle(color:Color(0xFFC9DDF8),fontSize:12,fontWeight:FontWeight.w500)),
                      ])),
                      IconButton(onPressed:widget.onGoFiles,tooltip:s.t('ملفاتي','My PDFs'),
                        style:IconButton.styleFrom(backgroundColor:const Color(0x20FFFFFF),foregroundColor:Colors.white),
                        icon:const Icon(Icons.folder_open_rounded)),
                    ])),
                    SizedBox(height:compact?3:10),
                    MotionReveal(order:1,distance:8,fromScale:1,child:Row(children:[
                      Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
                        Text(s.t('واجبك جاهز في دقائق!','Homework ready in minutes!'),
                          style:TextStyle(color:Colors.white,fontSize:compact?17:23,height:1.15,fontWeight:FontWeight.w800)),
                        const SizedBox(height:5),
                        Text(s.t('صوّر • حسّن • احفظ PDF','Capture • Enhance • Save PDF'),
                          maxLines:2,overflow:TextOverflow.ellipsis,
                          style:const TextStyle(color:Color(0xFFBBDDFB),fontSize:12,height:1.3)),
                      ])),
                      const SizedBox(width:8),
                      MotionReveal(order:2,distance:10,fromScale:.92,child:Image.asset(
                        'assets/branding/home_promo.webp',key:const Key('home-promo-image'),
                        width:compact?48:100,height:compact?48:100,fit:BoxFit.contain)),
                    ])),
                    SizedBox(height:compact?5:12),
                    Column(key:const Key('home-capture-workspace'),crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                      Row(children:[
                        Expanded(child:Text(s.subject,style:const TextStyle(color:Colors.white,fontSize:14,fontWeight:FontWeight.w800))),
                        if(selected)const Icon(Icons.check_circle_rounded,color:Color(0xFF8CF0BE),size:18),
                      ]),
                      const SizedBox(height:3),
                      Text(s.t(
                        'من فضلك اختر المادة لتستطيع تجهيز الواجب أو الملف',
                        'Please select a subject to prepare your homework or file'),
                        key:const Key('subject-required-warning'),maxLines:2,overflow:TextOverflow.ellipsis,
                        style:TextStyle(color:selected?const Color(0xFF9FF5C6):const Color(0xFFFFC5C5),fontSize:11,fontWeight:FontWeight.w600)),
                      const SizedBox(height:4),
      DropdownButtonFormField<Object>(
        key: ValueKey('home-subject-picker-$_subjectPickerRevision'),
        initialValue: subjects.contains(selectedSubject) ? selectedSubject : null,
        isExpanded: true,
        decoration: InputDecoration(filled:true,fillColor:Colors.white,isDense:true,prefixIcon:Icon(Icons.school_outlined,color:selected?Brand.blue:const Color(0xFFB91C1C),size:20),prefixIconConstraints:const BoxConstraints(minWidth:38,minHeight:40),contentPadding:const EdgeInsets.symmetric(horizontal:10,vertical:8),border:OutlineInputBorder(borderRadius:BorderRadius.circular(13),borderSide:BorderSide.none),enabledBorder:OutlineInputBorder(borderRadius:BorderRadius.circular(13),borderSide:selected?BorderSide.none:const BorderSide(color:Color(0xFFEF4444),width:1.5))),
        hint: Text(s.t('اختر المادة أولًا','Choose a subject first'),maxLines:1,overflow:TextOverflow.ellipsis,style:const TextStyle(color:Color(0xFFB91C1C),fontWeight:FontWeight.w800)),
        items: <DropdownMenuItem<Object>>[
          for (final subject in subjects)
            DropdownMenuItem<Object>(
              value: subject,
              child: Text(s.subjectName(subject),
                overflow: TextOverflow.ellipsis),
            ),
          DropdownMenuItem<Object>(
            value: _addSubjectOption,
            child: Row(children: [
              const Icon(Icons.add_circle_outline_rounded,
                color: Brand.green, size: 20),
              const SizedBox(width: 8),
              Expanded(child: Text(s.t('أضف مادة', 'Add subject'),
                maxLines: 1, overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: Brand.green,
                  fontWeight: FontWeight.w800))),
            ]),
          ),
        ],
        onChanged: (value) {
          if (value == _addSubjectOption) {
            // Reset the visual field before opening the modal. Cancel must
            // never leave the sentinel selected as a fake school subject.
            setState(() => _subjectPickerRevision++);
            _addSubjectFromPicker(subjects);
          } else if (value is String) {
            setState(() => selectedSubject = value);
          }
        },
      ),
                      SizedBox(height:compact?6:12),
                      Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
                        Expanded(child:_LaunchCard(icon:Icons.camera_alt_rounded,
                          label:s.camera,actionKey:const Key('home-camera-action'),compact:compact,active:ready,
                          gradient:const [Color(0xFF087FBA),Color(0xFF0758B8)],onTap:()=>_pick(true))),
                        const SizedBox(width:10),
                        Expanded(child:_LaunchCard(icon:Icons.photo_library_rounded,
                          label:s.gallery,actionKey:const Key('home-gallery-action'),compact:compact,active:ready,
                          gradient:const [Color(0xFFEDF5FF),Color(0xFFD9E9FF)],onTap:()=>_pick(false))),
                      ]),
                    ]),
                  ])),
              ]),
            ),

            Padding(padding:EdgeInsets.fromLTRB(inset,12,inset,0),child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
              FilledButton.icon(key:const Key('home-scan-pdf'),onPressed:ready?()=>_pick(true):null,
                style:FilledButton.styleFrom(minimumSize:const Size.fromHeight(72),backgroundColor:const Color(0xFF0758B8),
                  shape:RoundedRectangleBorder(borderRadius:BorderRadius.circular(24))),
                icon:const Icon(Icons.document_scanner_rounded,size:34),
                label:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
                  Text(s.t('مسح إلى PDF','Scan to PDF'),style:const TextStyle(fontSize:22,fontWeight:FontWeight.w900)),
                  Text(s.t('جودة عالية • تحسين تلقائي','High quality • Auto enhance'),style:const TextStyle(fontSize:12)),
                ])),
              const SizedBox(height:12),
              Row(children:[
                Expanded(child:_ToolCard(icon:Icons.upload_file_rounded,color:const Color(0xFF2F80ED),label:s.t('استيراد PDF','Import PDF'),sub:s.t('من الملفات','From files'),onTap:()=>widget.onOpenLearning?.call(1))),
                const SizedBox(width:8),
                Expanded(child:_ToolCard(icon:Icons.merge_type_rounded,color:const Color(0xFF7C5CFC),label:s.t('دمج','Merge'),sub:s.t('دمج ملفات PDF','Combine PDFs'),onTap:()=>Navigator.push(context,MaterialPageRoute(builder:(_)=>PdfToolsScreen(store:widget.store,mode:PdfToolMode.merge))))),
                const SizedBox(width:8),
                Expanded(child:_ToolCard(icon:Icons.text_fields_rounded,color:const Color(0xFFFF8A00),label:'OCR',sub:s.t('استخراج النص','Extract text'),onTap:()=>Navigator.push(context,MaterialPageRoute(builder:(_)=>PdfToolsScreen(store:widget.store,mode:PdfToolMode.ocr))))),
                const SizedBox(width:8),
                Expanded(child:_ToolCard(icon:Icons.assignment_turned_in_rounded,color:const Color(0xFF20A464),label:s.t('تدريب','Practice'),sub:s.t('تمارين','Exercises'),onTap:()=>widget.onOpenLearning?.call(3))),
              ]),
            ])),
            if(widget.newsActive&&widget.onNewsDestination!=null)
              Padding(padding:EdgeInsets.symmetric(horizontal:inset,vertical:2),
                child:AppNewsTicker(locale:S.activeLanguageCode,onDestination:widget.onNewsDestination!)),
      ];
      Widget recent({required bool showFile})=>Padding(
        padding:EdgeInsets.fromLTRB(inset,2,inset,0),
        child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.stretch,children:[

          InkWell(key:const Key('home-english-practice'),onTap:()=>widget.onOpenLearning?.call(3),borderRadius:BorderRadius.circular(22),
            child:Container(padding:const EdgeInsets.all(16),decoration:BoxDecoration(borderRadius:BorderRadius.circular(22),
              gradient:const LinearGradient(colors:[Color(0xFFEAF3FF),Color(0xFFF0E9FF)])),
              child:Row(children:[const Icon(Icons.menu_book_rounded,size:48,color:Brand.blue),const SizedBox(width:12),
                Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                  Text(s.t('IG الصف 6-7','IG Grade 6-7'),style:const TextStyle(color:Brand.blue,fontWeight:FontWeight.w800)),
                  Text(s.t('تدريب الإنجليزية','English Practice'),style:const TextStyle(color:Brand.navy,fontSize:20,fontWeight:FontWeight.w900)),
                  Text(s.t('قواعد • كلمات • قراءة','Grammar • Vocabulary • Reading'),style:const TextStyle(color:Brand.muted)),
                ])),
                const CircleAvatar(backgroundColor:Brand.blue,child:Text('IG',style:TextStyle(color:Colors.white,fontWeight:FontWeight.w900))),
              ]))),
          const SizedBox(height:12),
          if (widget.facts != null && widget.onOpenFact != null)
            DailyFactCard(service: widget.facts!, onOpen: widget.onOpenFact!),
          Row(key:const Key('home-recent-heading'),children:[
            Expanded(child:Text(s.t('آخر الملفات','Recent files'),maxLines:1,overflow:TextOverflow.ellipsis,
              style:const TextStyle(color:Brand.navy,fontWeight:FontWeight.w800,fontSize:14))),
            TextButton(onPressed:widget.onGoFiles,
              style:TextButton.styleFrom(minimumSize:const Size(48,30),
                padding:const EdgeInsets.symmetric(horizontal:8,vertical:4),
                tapTargetSize:MaterialTapTargetSize.shrinkWrap),
              child:Text(s.t('عرض الكل','See all'),style:const TextStyle(fontSize:12))),
          ]),
          if(showFile)Container(key:const Key('home-recent-file'),
            padding:const EdgeInsets.symmetric(horizontal:9,vertical:3),
            decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(14),
              border:Border.all(color:const Color(0xFFE3EAF4))),
            child:Row(children:[
              Container(width:34,height:34,alignment:Alignment.center,
                decoration:BoxDecoration(color:const Color(0xFFFFEEF0),borderRadius:BorderRadius.circular(10)),
                child:const Icon(Icons.picture_as_pdf_rounded,color:Color(0xFFCC3448),size:21)),
              const SizedBox(width:8),
              Expanded(child:Column(mainAxisSize:MainAxisSize.min,crossAxisAlignment:CrossAxisAlignment.start,children:[
                Text(latest?.filename??s.noFiles,maxLines:1,overflow:TextOverflow.ellipsis,
                  style:const TextStyle(color:Brand.navy,fontSize:12,fontWeight:FontWeight.w700)),
                if(latest==null)Text(s.t('ملفاتك الممسوحة ستظهر هنا','Your scanned PDFs will appear here'),style:const TextStyle(color:Brand.muted,fontSize:10)),
                if(latest!=null)Text('${latest.pageCount} ${s.pages} • ${s.subjectName(latest.subject)}',
                  maxLines:1,overflow:TextOverflow.ellipsis,
                  style:const TextStyle(color:Brand.muted,fontSize:10)),
              ])),
              IconButton(tooltip:latest!=null?s.t('مشاركة','Share'):s.t('ملفاتي','My PDFs'),
                constraints:const BoxConstraints(minWidth:40,minHeight:40),
                padding:EdgeInsets.zero,
                icon:Icon(latest!=null?Icons.share_outlined:Icons.chevron_right_rounded,color:Brand.blue,size:20),
                onPressed:latest==null?widget.onGoFiles:()=>SharingService(widget.store).share(latest,context).catchError((Object _){
                  if(context.mounted)feedback(context,S(widget.store.settings.english).t(
                    'تعذرت مشاركة الملف. حاول مرة أخرى.','Could not share the PDF. Please try again.'));
                })),
            ])),
        ]));
      // Let the capture header and news take their natural height; allocate
      // only the remaining measured viewport to recent files. Never spread
      // these sections apart or force the file row past the footer.
      return SizedBox(key:const Key('home-fit-canvas'),width:bounds.maxWidth,height:bounds.maxHeight,
        child:SingleChildScrollView(child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[...top,recent(showFile:true),const SizedBox(height:16)])));

    }));
  }
}
class _LaunchCard extends StatelessWidget {
  const _LaunchCard({required this.icon, required this.label,
    required this.active, required this.gradient, required this.onTap,
    required this.actionKey, this.compact = false});
  final IconData icon;
  final String label;
  final Key actionKey;
  final bool active, compact;
  final List<Color> gradient;
  final VoidCallback onTap;

  @override Widget build(BuildContext context) {
    final primary=icon==Icons.camera_alt_rounded;
    final foreground=primary?Colors.white:const Color(0xFF173C6E);
    final colors=active?gradient:(primary?
      const [Color(0xFF416E9F),Color(0xFF355982)]:
      const [Color(0xFFB6CBE5),Color(0xFF9FB8D8)]);
    return Semantics(button:true,enabled:active,child:Material(
      color:Colors.transparent,borderRadius:BorderRadius.circular(17),clipBehavior:Clip.antiAlias,
      child:Ink(decoration:BoxDecoration(
        borderRadius:BorderRadius.circular(17),
        gradient:LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,colors:colors),
        border:Border.all(color:active?const Color(0x55FFFFFF):const Color(0x25FFFFFF))),
        child:InkWell(key:actionKey,onTap:active?onTap:null,
          splashColor:const Color(0x30FFFFFF),
          child:Padding(padding:EdgeInsets.symmetric(horizontal:9,vertical:compact?7:12),
            child:compact?Row(children:[
              Container(width:30,height:30,alignment:Alignment.center,
                decoration:BoxDecoration(color:primary?const Color(0x24FFFFFF):const Color(0xAAFFFFFF),
                  borderRadius:BorderRadius.circular(10)),
                child:Icon(icon,size:21,color:foreground)),
              const SizedBox(width:6),
              Expanded(child:Text(label,maxLines:2,overflow:TextOverflow.ellipsis,
                style:TextStyle(color:foreground,fontSize:12,height:1.2,fontWeight:FontWeight.w800))),
            ]):Column(mainAxisSize:MainAxisSize.min,children:[
              Container(width:compact?30:40,height:compact?30:40,alignment:Alignment.center,
                decoration:BoxDecoration(color:primary?const Color(0x24FFFFFF):const Color(0xAAFFFFFF),
                  borderRadius:BorderRadius.circular(12)),
                child:Icon(icon,size:compact?21:25,color:foreground)),
              const SizedBox(height:6),
              SizedBox(height:34,child:Center(child:Text(label,textAlign:TextAlign.center,
                maxLines:2,overflow:TextOverflow.ellipsis,
                style:TextStyle(color:foreground,fontSize:13,height:1.2,fontWeight:FontWeight.w800)))),
            ]),
          ),
        ),
      ),
    ));
  }
}

class _HomeOrbit extends StatelessWidget {
  const _HomeOrbit({required this.size});
  final double size;
  @override Widget build(BuildContext context)=>IgnorePointer(child:Container(width:size,height:size,
    decoration:BoxDecoration(shape:BoxShape.circle,color:const Color(0x08FFFFFF),
      border:Border.all(color:const Color(0x16FFFFFF),width:1.5))));
}

/// Sentinel item, never persisted as a subject name.
class _AddSubjectOption {
  const _AddSubjectOption();
}

class _ToolCard extends StatelessWidget {
  const _ToolCard({required this.icon,required this.color,required this.label,required this.sub,required this.onTap});
  final IconData icon; final Color color; final String label; final String sub; final VoidCallback onTap;
  @override Widget build(BuildContext context)=>Material(color:Colors.white,borderRadius:BorderRadius.circular(18),
    child:InkWell(onTap:onTap,borderRadius:BorderRadius.circular(18),child:Container(padding:const EdgeInsets.symmetric(vertical:14,horizontal:4),
      decoration:BoxDecoration(borderRadius:BorderRadius.circular(18),border:Border.all(color:const Color(0xFFE3EAF4))),
      child:Column(children:[Container(width:46,height:46,decoration:BoxDecoration(color:color.withValues(alpha:.14),borderRadius:BorderRadius.circular(14)),
        child:Icon(icon,color:color,size:27)),const SizedBox(height:7),
        Text(label,maxLines:1,overflow:TextOverflow.ellipsis,style:const TextStyle(color:Brand.navy,fontWeight:FontWeight.w900,fontSize:12)),
        Text(sub,maxLines:1,overflow:TextOverflow.ellipsis,style:const TextStyle(color:Brand.muted,fontSize:9))]))));
}
