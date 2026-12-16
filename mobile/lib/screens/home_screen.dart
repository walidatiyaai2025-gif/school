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
import 'review_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key,required this.store,required this.scanner,
    required this.notifications,required this.onGoFiles,
    this.onCaptureFlowChanged, this.onNewsDestination, this.onOpenLearning, this.isLearningLocked, this.newsActive = false});
  final ValueChanged<int>? onOpenLearning;
  final bool Function(int)? isLearningLocked;
  final AppStore store;final ScanEngine scanner;
  final NotificationService notifications;final VoidCallback onGoFiles;
  final ValueChanged<bool>? onCaptureFlowChanged;
  final ValueChanged<String>? onNewsDestination;
  final bool newsActive;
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
    return LayoutBuilder(builder:(context,bounds){
      final compact=bounds.maxHeight<580;
      final ultraCompact=bounds.maxHeight<385;
      final gap=compact?8.0:14.0;
      final inset=compact?8.0:12.0;
      final ready=selected&&!picking;
      return SingleChildScrollView(
        key:const Key('home-fit-canvas'),
        child:SizedBox(width:bounds.maxWidth,child:Padding(
          padding:EdgeInsets.symmetric(horizontal:inset,vertical:gap),
          child:ConstrainedBox(
            constraints:BoxConstraints(minHeight:(bounds.maxHeight-2*gap).clamp(0.0,double.infinity).toDouble()),
            child:Column(mainAxisAlignment:MainAxisAlignment.spaceBetween,crossAxisAlignment:CrossAxisAlignment.stretch,children:[
              Row(children:[
                Container(width:compact?38:46,height:compact?38:46,
                  decoration:BoxDecoration(color:const Color(0xFFE6EEFF),borderRadius:BorderRadius.circular(15)),
                  alignment:Alignment.center,
                  child:const Icon(Icons.person_outline_rounded,color:Brand.blue,size:25)),
                const SizedBox(width:10),
                Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                  Text(s.t('أهلًا، ','Hello, ')+firstName,maxLines:1,overflow:TextOverflow.ellipsis,
                    style:TextStyle(color:Brand.navy,fontSize:compact?18:22,fontWeight:FontWeight.w800)),
                  Text(s.grade(u.level)+' • '+u.schoolClass,maxLines:1,overflow:TextOverflow.ellipsis,
                    style:const TextStyle(color:Brand.muted,fontSize:12,fontWeight:FontWeight.w500)),
                ])),
                IconButton.filledTonal(onPressed:widget.onGoFiles,tooltip:s.t('ملفاتي','My PDFs'),
                  style:IconButton.styleFrom(backgroundColor:Colors.white,foregroundColor:Brand.blue),
                  icon:const Icon(Icons.folder_open_rounded)),
              ]),
              SizedBox(height:gap),
              MotionReveal(order:0,child:Container(
                key:const Key('home-premium-hero'),
                padding:EdgeInsetsDirectional.fromSTEB(16,compact?10:17,10,compact?10:17),
                decoration:BoxDecoration(borderRadius:BorderRadius.circular(22),
                  gradient:const LinearGradient(begin:Alignment.topLeft,end:Alignment.bottomRight,colors:[Color(0xFF102D61),Color(0xFF1759B8),Color(0xFF2176E7)]),
                  boxShadow:const [BoxShadow(color:Color(0x202168E9),blurRadius:14,offset:Offset(0,5))]),
                child:Row(children:[
                  Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,mainAxisSize:MainAxisSize.min,children:[
                    Row(children:[
                      const Icon(Icons.auto_awesome_rounded,color:Color(0xFF9FE8FF),size:15),
                      const SizedBox(width:5),
                      Flexible(child:Text('School PDF',maxLines:1,overflow:TextOverflow.ellipsis,
                        style:const TextStyle(color:Color(0xFFBCEBFF),fontSize:11,fontWeight:FontWeight.w700,letterSpacing:.4))),
                    ]),
                    const SizedBox(height:5),
                    Text(s.t('واجبك جاهز في دقائق!','Homework ready in minutes!'),
                      style:TextStyle(color:Colors.white,fontSize:compact?17:21,height:1.15,fontWeight:FontWeight.w800)),
                    const SizedBox(height:5),
                    Text(s.t('صوّر • حسّن • احفظ PDF','Capture • Enhance • Save PDF'),
                      maxLines:2,overflow:TextOverflow.ellipsis,
                      style:const TextStyle(color:Color(0xFFD7E8FF),fontSize:11,height:1.3,fontWeight:FontWeight.w500)),
                  ])),
                  const SizedBox(width:6),
                  Image.asset('assets/branding/home_promo.webp',key:const Key('home-promo-image'),
                    width:compact?68:100,height:compact?68:100,fit:BoxFit.contain),
                ]),
              )),
              if(widget.newsActive&&widget.onNewsDestination!=null)...[
                SizedBox(height:gap),
                AppNewsTicker(locale:S.activeLanguageCode,onDestination:widget.onNewsDestination!),
              ],
              SizedBox(height:gap),
              Container(key:const Key('home-capture-workspace'),padding:EdgeInsets.all(compact?10:14),
                decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(20),
                  border:Border.all(color:const Color(0xFFE3EAF4)),
                  boxShadow:const [BoxShadow(color:Color(0x08142C50),blurRadius:12,offset:Offset(0,4))]),
                child:Column(crossAxisAlignment:CrossAxisAlignment.stretch,children:[
                  Row(children:[
                    const Icon(Icons.document_scanner_outlined,color:Brand.blue,size:20),
                    const SizedBox(width:7),
                    Expanded(child:Text(s.subject,style:const TextStyle(color:Brand.navy,fontSize:15,fontWeight:FontWeight.w800))),
                    if(selected)const Icon(Icons.check_circle_rounded,color:Brand.green,size:19),
                  ]),
                  const SizedBox(height:5),
                  Text(selected?s.subjectName(selectedSubject!):s.t(
                    'من فضلك اختر المادة لتستطيع تجهيز الواجب أو الملف',
                    'Please select a subject to prepare your homework or file'),
                    key:const Key('subject-required-warning'),maxLines:2,overflow:TextOverflow.ellipsis,
                    style:TextStyle(color:selected?Brand.green:Brand.muted,fontSize:11,fontWeight:FontWeight.w600)),
                  const SizedBox(height:8),
      DropdownButtonFormField<Object>(
        key: ValueKey('home-subject-picker-$_subjectPickerRevision'),
        initialValue: subjects.contains(selectedSubject) ? selectedSubject : null,
        isExpanded: true,
        decoration: InputDecoration(prefixIcon: const Icon(Icons.school_outlined,color:Brand.blue),contentPadding:const EdgeInsets.symmetric(horizontal:12,vertical:10),border:OutlineInputBorder(borderRadius:BorderRadius.circular(14))),
        hint: Text(s.t('اختر المادة أولًا','Choose a subject first')),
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
                  SizedBox(height:compact?8:12),
                  Row(crossAxisAlignment:CrossAxisAlignment.start,children:[
                    Expanded(child:MotionReveal(order:1,child:_LaunchCard(icon:Icons.camera_alt_rounded,
                      label:s.camera,actionKey:const Key('home-camera-action'),compact:compact,active:ready,
                      gradient:const [Color(0xFF2168E9),Color(0xFF1448AE)],onTap:()=>_pick(true)))),
                    const SizedBox(width:8),
                    Expanded(child:MotionReveal(order:2,child:_LaunchCard(icon:Icons.photo_library_rounded,
                      label:s.gallery,actionKey:const Key('home-gallery-action'),compact:compact,active:ready,
                      gradient:const [Color(0xFF6957D8),Color(0xFF4934B4)],onTap:()=>_pick(false)))),
                  ]),
                  if(picking)...[const SizedBox(height:6),const LinearProgressIndicator(minHeight:3)],
                ]),
              ),
              if(!ultraCompact)...[
                SizedBox(height:gap),
                SectionHeader(s.t('آخر الملفات','Recent files'),action:TextButton(onPressed:widget.onGoFiles,
                  child:Text(s.t('عرض الكل','See all')))),
                Container(padding:EdgeInsets.all(compact?10:14),
                  decoration:BoxDecoration(color:Colors.white,borderRadius:BorderRadius.circular(18),
                    border:Border.all(color:const Color(0xFFE3EAF4))),
                  child:Row(children:[
                    Container(width:42,height:42,alignment:Alignment.center,
                      decoration:BoxDecoration(color:const Color(0xFFFFEEF0),borderRadius:BorderRadius.circular(12)),
                      child:const Icon(Icons.picture_as_pdf_rounded,color:Color(0xFFCC3448),size:25)),
                    const SizedBox(width:10),
                    Expanded(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
                      Text(latest?.filename??s.noFiles,maxLines:1,overflow:TextOverflow.ellipsis,
                        style:const TextStyle(color:Brand.navy,fontSize:13,fontWeight:FontWeight.w700)),
                      if(latest!=null)Text('${latest.pageCount} ${s.pages} • ${s.subjectName(latest.subject)}',
                        maxLines:1,overflow:TextOverflow.ellipsis,style:const TextStyle(color:Brand.muted,fontSize:11)),
                    ])),
                    if(latest!=null)IconButton(tooltip:s.t('مشاركة','Share'),icon:const Icon(Icons.share_outlined,color:Brand.blue),
                      onPressed:()=>SharingService(widget.store).share(latest,context).catchError((Object _){
                        if(context.mounted)feedback(context,S(widget.store.settings.english).t(
                          'تعذرت مشاركة الملف. حاول مرة أخرى.','Could not share the PDF. Please try again.'));
                      }))
                    else IconButton(onPressed:widget.onGoFiles,tooltip:s.t('ملفاتي','My PDFs'),
                      icon:const Icon(Icons.chevron_right_rounded,color:Brand.blue)),
                  ])),
              ],
            ]),
          ),
        )),
      );
    });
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
    final color=primary?Colors.white:Brand.navy;
    return Semantics(button:true,enabled:active,child:Material(
      color:Colors.transparent,borderRadius:BorderRadius.circular(16),clipBehavior:Clip.antiAlias,
      child:Ink(decoration:BoxDecoration(
        borderRadius:BorderRadius.circular(16),
        gradient:active&&primary?LinearGradient(colors:gradient):null,
        color:active?(primary?gradient.first:const Color(0xFFF0F3FD)):const Color(0xFFF2F5F9),
        border:Border.all(color:active&&primary?gradient.first:const Color(0xFFE1E8F3))),
        child:InkWell(key:actionKey,onTap:active?onTap:null,
          child:Padding(padding:EdgeInsets.symmetric(horizontal:10,vertical:compact?10:15),
            child:Row(children:[
              Container(width:32,height:32,alignment:Alignment.center,
                decoration:BoxDecoration(color:active&&primary?Colors.white.withValues(alpha:.18):Colors.white,borderRadius:BorderRadius.circular(10)),
                child:Icon(icon,size:21,color:active?(primary?Colors.white:gradient.first):Brand.muted)),
              const SizedBox(width:7),
              Expanded(child:Text(label,maxLines:2,overflow:TextOverflow.ellipsis,
                style:TextStyle(color:active?color:Brand.muted,fontSize:13,fontWeight:FontWeight.w800))),
            ]),
          ),
        ),
      ),
    ));
  }
}

/// Sentinel item, never persisted as a subject name.
class _AddSubjectOption {
  const _AddSubjectOption();
}
