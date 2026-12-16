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
    this.onCaptureFlowChanged, this.onNewsDestination, this.newsActive = false});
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
    // Primary capture controls must remain visible above the navigation/ad
    // allocation. Scale the compact fixed-width design as a unit rather than
    // allowing an extra vertical ListView when an ad becomes eligible.
    return LayoutBuilder(builder:(context, bounds) {
      final compact = bounds.maxHeight < 580;
      final ultraCompact = bounds.maxHeight < 385;
      return Align(alignment: Alignment.topCenter,
        child: FittedBox(
          key: const Key('home-fit-canvas'),
          alignment: Alignment.topCenter,
          fit: BoxFit.scaleDown,
          child: SizedBox(width: bounds.maxWidth, child: Padding(
            padding: EdgeInsets.fromLTRB(6, compact ? 5 : 11, 6, 9),
            child: Column(mainAxisSize: MainAxisSize.min, children: [

      if (!compact) Row(children:[const Logo(size:46),const SizedBox(width:10),
        const Expanded(child:Text('School PDF',style:TextStyle(color:Brand.navy,
          fontSize:21,fontWeight:FontWeight.w900))),
        IconButton(onPressed:widget.onGoFiles,icon:const Icon(Icons.folder_open_rounded,
          color:Brand.blue))]),
      SizedBox(height: compact ? 2 : 13),
      if (widget.newsActive && widget.onNewsDestination != null)
        AppNewsTicker(locale:S.activeLanguageCode,onDestination:widget.onNewsDestination!),
      MotionReveal(order: 0, child:
      Container(
        padding: EdgeInsets.fromLTRB(compact ? 12 : 17,compact ? 8 : 13,8,compact ? 8 : 13),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(26),
          gradient: const LinearGradient(
            begin: Alignment.topLeft, end: Alignment.bottomRight,
            colors: [Color(0xFF0E70F0), Color(0xFF10338F)]),
          boxShadow: const [BoxShadow(color: Color(0x55345AB6),
            blurRadius: 16, offset: Offset(0, 8))]),
        child: Row(children: [
          Expanded(child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(s.t('أهلًا، ' + u.name.split(' ').first + ' 👋',
                'Hello, ' + u.name.split(' ').first + ' 👋'),
                maxLines: 1, overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 22,
                  fontWeight: FontWeight.w900, color: Colors.white)),
              SizedBox(height: compact ? 2 : 5),
              Text(s.grade(u.level) + ' • ' + u.schoolClass,
                style: const TextStyle(color: Color(0xFFDCEAFF),
                  fontSize: 12)),
              SizedBox(height: compact ? 5 : 11),
              Text(s.t('واجبك جاهز في دقائق!',
                'Homework ready in minutes!'),
                style: const TextStyle(color: Colors.white,
                  fontSize: 15, fontWeight: FontWeight.w900)),
              SizedBox(height: compact ? 2 : 5),
              Text(s.t('صوّر • حسّن • احفظ PDF',
                'Capture • Enhance • Save PDF'),
                style: const TextStyle(color: Color(0xFFE3F7FF),
                  fontSize: 12, fontWeight: FontWeight.w700)),
            ],
          )),
          Image.asset('assets/branding/home_promo.webp',
            key: const Key('home-promo-image'),
            width: compact ? 86 : 112, height: compact ? 100 : 135, fit: BoxFit.contain),
        ]),
      )),
      SizedBox(height: compact ? 8 : 14),
      Row(crossAxisAlignment: CrossAxisAlignment.center, children: [
        Text(s.subject, style: const TextStyle(color: Brand.navy,
          fontWeight: FontWeight.w900, fontSize: 16)),
        const SizedBox(width: 8),
        Expanded(child: Tooltip(
          message: s.t(
            'من فضلك اختر المادة لتستطيع تجهيز الواجب أو الملف',
            'Please select a subject to prepare your homework or file'),
          child: Text(s.t(
            'من فضلك اختر المادة لتستطيع تجهيز الواجب أو الملف',
            'Please select a subject to prepare your homework or file'),
            key: const Key('subject-required-warning'),
            maxLines: 2, overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: Color(0xFFCB2438),
              fontSize: 12, fontWeight: FontWeight.w900)))),
      ]),
      SizedBox(height: compact ? 6 : 10),
      DropdownButtonFormField<Object>(
        key: ValueKey('home-subject-picker-$_subjectPickerRevision'),
        initialValue: subjects.contains(selectedSubject) ? selectedSubject : null,
        isExpanded: true,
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
      SizedBox(height: compact ? 9 : 14),
      Row(children:[
        Expanded(child:MotionReveal(order:1,child:_LaunchCard(icon:Icons.camera_alt_rounded,
          label:s.camera,actionKey:const Key('home-camera-action'),compact:compact,active:selectedSubject!=null&&!picking,
          gradient:const [Color(0xFF0966F5),Color(0xFF043FB8)],
          onTap:()=>_pick(true)))),
        const SizedBox(width:12),
        Expanded(child:MotionReveal(order:2,child:_LaunchCard(icon:Icons.photo_library_rounded,
          label:s.gallery,actionKey:const Key('home-gallery-action'),compact:compact,active:selectedSubject!=null&&!picking,
          gradient:const [Color(0xFF6854F6),Color(0xFF4329BF)],
          onTap:()=>_pick(false)))),
      ]),
      if(picking)...[const SizedBox(height:4),const Center(child:SizedBox(
        width:18,height:18,child:CircularProgressIndicator(strokeWidth:2)))],
      if (!compact) ...[
        const SizedBox(height: 10),
        InfoBanner(text:s.t(
          'بعد اختيار الصور، يمكنك تعديل زوايا الورقة وقص الخلفية وتحسين الوضوح قبل إنشاء PDF.',
          'Adjust paper corners, remove the background and enhance text before saving your PDF.'),
          icon:Icons.crop_rotate_rounded),
      ],
      SizedBox(height: compact ? 4 : 12),
      // On very short viewports the Files tab remains available; the
      // secondary recent-file card must never shrink Camera/Gallery targets.
      if (!ultraCompact) SectionHeader(s.t('آخر الملفات','Recent files'),
        action:TextButton(onPressed:widget.onGoFiles,
          child:Text(s.t('عرض الكل','See all')))),
      if (!ultraCompact && latest==null) WhitePanel(padding:EdgeInsets.all(compact ? 8 : 13),
        child:Center(child:Padding(
        padding:const EdgeInsets.all(6),child:Text(s.noFiles,
          style:const TextStyle(color:Brand.muted))))),
      if (!ultraCompact && latest != null)
        WhitePanel(padding:EdgeInsets.all(compact ? 8 : 13),
        child:Row(children:[
        const Icon(Icons.picture_as_pdf_rounded,color:Color(0xFFE33444),size:37),
        const SizedBox(width:12),Expanded(child:Column(
          crossAxisAlignment:CrossAxisAlignment.start,children:[
            Text(latest.filename,maxLines:1,overflow:TextOverflow.ellipsis,
              style:const TextStyle(fontWeight:FontWeight.w700,color:Brand.navy)),
            Text('${latest.pageCount} ${s.pages} • ${s.subjectName(latest.subject)}',
              style:const TextStyle(fontSize:12,color:Brand.muted)),
          ])),IconButton(icon:const Icon(Icons.share_outlined,color:Brand.blue),
          onPressed:()=>SharingService(widget.store).share(latest,context).catchError(
            (Object _){if(context.mounted)feedback(context,S(widget.store.settings.english).t('تعذرت مشاركة الملف. حاول مرة أخرى.','Could not share the PDF. Please try again.'));})),
      ])),
            ]),
          )),
        ),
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
    return Opacity(
      opacity: active ? 1 : .55,
      child: SizedBox(height: compact ? 112 : 145, child: Stack(children: [
        Positioned.fill(top: 9, child: DecoratedBox(
          decoration: BoxDecoration(color: gradient.last.withValues(alpha: .9),
            borderRadius: BorderRadius.circular(22)))),
        Positioned.fill(bottom: 7,
          child: Container(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft, end: Alignment.bottomRight,
                colors: gradient),
              borderRadius: BorderRadius.circular(22),
              border: Border.all(color: const Color(0x88FFFFFF), width: 1.2),
              boxShadow: const [BoxShadow(color: Color(0x330A39A3),
                blurRadius: 10, offset: Offset(0, 6))]),
            child: Material(color: Colors.transparent,
              child: MotionPress(
                key: actionKey, radius: 22,
                onTap: active ? onTap : null,
                child: Column(mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Container(width: compact ? 44 : 55, height: compact ? 44 : 55,
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(colors: [
                          Color(0xCCFFFFFF), Color(0x22FFFFFF)]),
                        borderRadius: BorderRadius.circular(19),
                        border: Border.all(color: const Color(0x99FFFFFF)),
                        boxShadow: const [BoxShadow(color: Color(0x44051C64),
                          blurRadius: 7, offset: Offset(2, 5))]),
                      child: Icon(icon, size: compact ? 25 : 30, color: Colors.white,
                        shadows: const [Shadow(color: Color(0x88002980),
                          blurRadius: 3, offset: Offset(2, 3))])),
                    SizedBox(height: compact ? 5 : 10),
                    Text(label, textAlign: TextAlign.center, maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(color: Colors.white,
                        fontSize: 13, fontWeight: FontWeight.w900)),
                  ]),
              )),
          )),
      ])),
    );
  }
}

/// Sentinel item, never persisted as a subject name.
class _AddSubjectOption {
  const _AddSubjectOption();
}
