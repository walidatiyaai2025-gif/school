import '../widgets/loading_popup.dart';
import '../widgets/clean_3d_dialog.dart';
import 'dart:io';
import 'package:flutter/material.dart';
import '../services/meta_attribution_service.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';
import '../core/brand.dart';
import '../core/strings.dart';
import '../core/language_catalog.dart';
import '../widgets/language_toggle.dart';
import '../data/app_store.dart';
import '../data/models.dart';
import '../services/notifications_service.dart';
import '../services/daily_fact_service.dart';
import '../services/fact_widget_bridge.dart';
import '../widgets/brand_widgets.dart';
import '../services/telemetry_service.dart';
import '../services/public_practice_api.dart';
import '../services/practice_draft_store.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:package_info_plus/package_info_plus.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key,required this.store,required this.notifications,this.onPracticeDeleted,this.facts});
  final DailyFactService? facts;
  final VoidCallback? onPracticeDeleted;
  final AppStore store;final NotificationService notifications;
  @override State<SettingsScreen> createState()=>_SettingsScreenState();
}
class _SettingsScreenState extends State<SettingsScreen> {
  late final Future<PackageInfo> _packageInfo=PackageInfo.fromPlatform();
  late final TextEditingController name=TextEditingController(text:widget.store.settings.name);
  late final TextEditingController group=TextEditingController(text:widget.store.settings.schoolClass);
  @override void dispose(){name.dispose();group.dispose();super.dispose();}
  bool _deletingPractice=false,_deletingLocal=false,_savingProfile=false;
  Future<void> _deletePractice() async {
    if(_deletingPractice)return;
    final s=S(widget.store.settings.english);
    final confirm=await showDialog<bool>(context:context,builder:(d)=>AlertDialog(
      title:Text(s.t('حذف ملف التدريبات؟','Delete practice profile?')),
      content:Text(s.t('سيُحذف ملف التدريبات ونتائجه المرتبطة نهائيًا. ملفات PDF لن تتأثر.','The practice profile and associated results will be permanently deleted. Your PDF files are unaffected.')),
      actions:[TextButton(onPressed:()=>Navigator.pop(d,false),child:Text(s.cancel)),FilledButton(onPressed:()=>Navigator.pop(d,true),child:Text(s.t('حذف','Delete')))],
    ));
    if(confirm!=true||!mounted)return;
    setState(()=>_deletingPractice=true);
    try{
      final api=PracticeApi();await api.restore();
      if(api.token==null){if(mounted)feedback(context,s.t('لا توجد جلسة تدريبات على هذا الجهاز. تواصل مع الدعم إذا لزم الأمر.','No practice session on this device. Contact support if needed.'));return;}
      final profile=await api.call('me');final id=(profile['id'] as num).toInt();
      await api.call('me',method:'DELETE');
      await api.clear();widget.onPracticeDeleted?.call();
      await PracticeDraftStore().clearStudent(id);
      if(mounted)feedback(context,s.t('تم حذف ملف التدريبات.','Practice profile deleted.'));
    }catch(_){if(mounted)feedback(context,s.t('تعذر تأكيد الحذف الكامل. حاول مرة أخرى أو تواصل مع الدعم.','Could not confirm complete deletion. Retry or contact support.'));}
    finally{if(mounted)setState(()=>_deletingPractice=false);}
  }
  Future<void> _save() async {
    if(_savingProfile)return;
    if(name.text.trim().isEmpty||group.text.trim().isEmpty){
      feedback(context,S(widget.store.settings.english).t('الاسم والفصل مطلوبان','Name and class are required'));return;
    }
    setState(()=>_savingProfile=true);
    try{
      widget.store.settings..name=name.text.trim()..schoolClass=group.text.trim();
      await widget.store.saveSettings();
      if(mounted)feedback(context,S(widget.store.settings.english).t('تم حفظ الإعدادات','Settings saved'));
    }finally{if(mounted)setState(()=>_savingProfile=false);}
  }
  Future<void> _notificationPermission()async{
    try{
      final ok=await widget.notifications.requestPermission();
      if(ok) TelemetryService.sync(widget.store,widget.notifications);
      if(mounted){setState((){});feedback(context,S(widget.store.settings.english).t(ok?'الإشعارات مفعّلة':'لم يُمنح الإذن. راجع إعدادات الهاتف.',ok?'Notifications enabled':'Permission not granted. Check device settings.'));}
    }catch(_){if(mounted)feedback(context,S(widget.store.settings.english).t('تعذر طلب إذن الإشعارات','Unable to request notification permission'));}
  }
  Future<void> _syncReminders()async{
    try{
      await widget.notifications.configureReminder(
        enabled:widget.store.settings.notifyReminders,
        time:widget.store.settings.reminderTime,
        english:widget.store.settings.english);
    }catch(_){if(mounted)feedback(context,S(widget.store.settings.english).t('تعذر جدولة التذكير','Could not schedule study reminder'));}
  }
  TimeOfDay get _reminderTime {
    final parts = widget.store.settings.reminderTime.split(':');
    final hour = int.tryParse(parts.first) ?? 18;
    final minute = parts.length > 1 ? int.tryParse(parts[1]) ?? 0 : 0;
    return TimeOfDay(hour: hour.clamp(0, 23), minute: minute.clamp(0, 59));
  }

  Future<void> _chooseReminderTime() async {
    final time = await showTimePicker(
      context: context,
      initialTime: _reminderTime,
      builder: (ctx, child) => MediaQuery(
        data: MediaQuery.of(ctx).copyWith(alwaysUse24HourFormat: false),
        child: child!,
      ),
    );
    if (time == null) return;
    widget.store.settings.reminderTime =
        '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';
    await widget.store.saveSettings();
    await _syncReminders();
    if (mounted) setState(() {});
  }

  Future<void> _chooseFactTime() async {
    final u = widget.store.settings;
    final parts = u.factNotificationTime.split(':').map(int.parse).toList();
    final time = await showTimePicker(context: context,
      initialTime: TimeOfDay(hour: parts.first, minute: parts.last));
    if (time == null || !mounted) return;
    u.factNotificationTime =
        '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';
    await widget.notifications.cancelDailyFacts();
    await widget.store.saveSettings();
    if (mounted) setState(() {});
  }

  Future<void> _addSubject() async {
    // Read the value directly, avoiding disposing a TextEditingController
    // while Flutter's dialog exit animation still owns its TextField.
    var entered = '';
    final strings = S(widget.store.settings.english);
    final selected = await showClean3DDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(strings.t('أضف مادة', 'Add subject')),
        content: TextField(
          autofocus: true,
          maxLength: 60,
          onChanged: (value) => entered = value,
          decoration: InputDecoration(
            hintText: strings.t('مثلاً: رياضيات متقدمة', 'E.g. Advanced Mathematics'),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: Text(strings.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, entered.trim()),
            child: Text(strings.t('إضافة', 'Add')),
          ),
        ],
      ),
    );
    if (selected == null || selected.isEmpty) return;
    final base = schoolSubjects[widget.store.settings.level] ?? const <String>[];
    if (base.contains(selected) ||
        base.any((v) => v.toLowerCase() == selected.toLowerCase()) ||
        widget.store.settings.customSubjects.any(
            (v) => v.toLowerCase() == selected.toLowerCase())) {
      if (mounted) feedback(context, strings.t('المادة موجودة بالفعل', 'Subject already exists'));
      return;
    }
    widget.store.settings.customSubjects.add(selected);
    await widget.store.saveSettings();
    if (mounted) setState(() {});
  }
  Future<void> _deleteLocalProfileAndPdfs() async {
    if(_deletingLocal)return;
    final s = S(widget.store.settings.english);
    final confirmed = await showClean3DDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(s.t('حذف بيانات هذا الجهاز نهائيًا', 'Delete data on this device?')),
        content: Text(s.t(
          'سيُحذف اسم الطالب والمواد وملفات PDF داخل التطبيق نهائيًا. '
          'الصور الأصلية في المعرض والنسخ المصدرة لن تُحذف. '
          'سنبعث طلبًا لحذف سجل الجهاز الاختياري من الخادم أيضًا.',
          'Your student profile, subjects and app-managed PDFs will be deleted permanently. '
          'Original gallery photos and exported copies stay untouched. '
          'We will also request removal of the optional server device record.',
        )),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog, false),
            child: Text(s.cancel)),
          FilledButton(
            onPressed: () => Navigator.pop(dialog, true),
            child: Text(s.t('تأكيد الحذف', 'Delete data')),
          ),
        ],
      ),
    );
    if (confirmed != true||!mounted) return;
    setState(()=>_deletingLocal=true);
    try {
      // Remote deletion is attempted before local reset. If offline, the
      // pending-delete marker and secret are intentionally retained for retry.
      // Stop analytics before unregistering so a resumed app cannot create
      // a fresh installation record during the deletion window.
      widget.store.settings.analyticsConsent = false;
      widget.store.settings.metaAdsConsent = false;
      widget.store.settings.serviceUpdatesConsent = false;
      widget.store.settings.notifyUpdates = false;
      await widget.store.saveSettings();
      final serverDeleted = await TelemetryService.unregister();
      if (!serverDeleted && mounted) {
        await showClean3DDialog<void>(
          context: context,
          builder: (dialog) => AlertDialog(
            title: Text(s.t('حذف سجل الخادم معلّق', 'Server deletion pending')),
            content: Text(s.t(
              'لا يوجد اتصال بالخادم حاليًا. سنحتفظ بمعلومات إعادة المحاولة الآمنة '
              'ونحاول حذف السجل عند فتح التطبيق مجددًا.',
              'The server could not confirm deletion. A pending request is '
              'retained and retried when the app next starts online.',
            )),
            actions: [TextButton(
              onPressed: () => Navigator.pop(dialog),
              child: Text(s.t('متابعة', 'Continue')),
            )],
          ),
        );
      }
      await widget.facts?.reset();
      await widget.notifications.disableForDataReset();
      await widget.store.deleteLocalProfileAndPdfs();
    } catch (_) {
      if (mounted) feedback(context, s.t(
        'تعذر إكمال حذف البيانات. حاول مرة أخرى.',
        'Could not finish deleting local data. Please retry.',
      ));
    }finally{if(mounted)setState(()=>_deletingLocal=false);}
  }

  Future<void> _showAdPrivacyOptions() async {
    try {
      final needed = await ConsentInformation.instance
          .getPrivacyOptionsRequirementStatus();
      if (!mounted) return;
      if (needed != PrivacyOptionsRequirementStatus.required) {
        feedback(context, S(widget.store.settings.english).t(
          'لا توجد رسالة إضافية مطلوبة حاليًا. راجع سياسة الخصوصية.',
          'No additional ad privacy form is currently required. See our privacy policy.'));
        return;
      }
      await ConsentForm.showPrivacyOptionsForm((error) {
        if (error != null && mounted) {
          feedback(context, S(widget.store.settings.english).t(
            'تعذر فتح إعدادات الإعلانات، حاول مرة أخرى.',
            'Unable to open ad privacy options. Please retry.'));
        }
      });
    } catch (_) {
      if (mounted) feedback(context, S(widget.store.settings.english).t(
        'تعذر تحميل إعدادات خصوصية الإعلانات.',
        'Unable to load advertising privacy settings.'));
    }
  }

  @override Widget build(BuildContext context){
    final s=S(widget.store.settings.english),u=widget.store.settings;
    return LoadingPopup(active:_deletingPractice||_deletingLocal||_savingProfile,child:ListView(padding:const EdgeInsets.fromLTRB(17,18,17,30),children:[
      Row(children:[const Icon(Icons.settings_rounded,color:Brand.blue,size:31),
        const SizedBox(width:9),Text(s.settings,style:const TextStyle(
          color:Brand.navy,fontWeight:FontWeight.w900,fontSize:27))]),
      const SizedBox(height:17),SectionHeader(s.t('بيانات الطالب','Student information')),
      WhitePanel(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        Text(s.name,style:const TextStyle(fontWeight:FontWeight.w700)),
        const SizedBox(height:8),TextField(controller:name),
        const SizedBox(height:14),Text(s.level,
          style:const TextStyle(fontWeight:FontWeight.w700)),
        const SizedBox(height:8),DropdownButtonFormField<String>(
          initialValue:u.level,isExpanded:true,
          items:['primary','middle','secondary','university','other'].map((x)=>DropdownMenuItem(
            value:x,child:Text(s.grade(x)))).toList(),
          onChanged:(v)async{if(v!=null){u.level=v;await widget.store.saveSettings();setState((){});}}),
        const SizedBox(height:14),Text(s.className,
          style:const TextStyle(fontWeight:FontWeight.w700)),
        const SizedBox(height:8),TextField(controller:group),
        const SizedBox(height:16),FilledButton(onPressed:_save,child:Text(s.t('حفظ البيانات','Save profile'))),
      ])),
      const SizedBox(height:20),SectionHeader(s.t('المواد الدراسية','Subjects'),
        action:TextButton.icon(onPressed:_addSubject,icon:const Icon(Icons.add),
          label:Text(s.t('إضافة مادة','Add')))),
      WhitePanel(child:Column(children:[
        Text(s.t('المواد الإضافية فقط يمكن حذفها. المواد المدرسية الافتراضية محفوظة.',
          'Custom subjects can be removed; standard subjects are built in.'),
          style:const TextStyle(color:Brand.muted,fontSize:12)),
        ...u.customSubjects.map((item)=>ListTile(
          contentPadding:EdgeInsets.zero,title:Text(item),
          trailing:IconButton(icon:const Icon(Icons.close_rounded,color:Colors.redAccent),
            onPressed:()async{u.customSubjects.remove(item);
              await widget.store.saveSettings();if(mounted)setState((){});}))),
      ])),
      const SizedBox(height:20),SectionHeader(s.t('خيارات PDF','PDF options')),
      WhitePanel(child:Column(children:[
        SwitchListTile.adaptive(value:u.pdfHeader,
          title:Text(s.t('إظهار البيانات داخل PDF','Student details inside PDF')),
          subtitle:Text(s.t('في رأس الصفحة الأولى فقط','Header on first page only')),
          onChanged:(v)async{u.pdfHeader=v;await widget.store.saveSettings();setState((){});}),
        const Divider(),
        DropdownButtonFormField<String>(initialValue:u.pdfQuality,
          decoration:InputDecoration(labelText:s.t('جودة صور PDF','PDF image quality')),
          items:[DropdownMenuItem(value:'small',child:Text(s.t('حجم أصغر','Smaller file'))),
            DropdownMenuItem(value:'balanced',child:Text(s.t('متوازنة','Balanced'))),
            DropdownMenuItem(value:'high',child:Text(s.t('عالية','High quality')))],
          onChanged:(value)async{if(value!=null){u.pdfQuality=value;
            await widget.store.saveSettings();setState((){});}}),
        if (Platform.isAndroid) ...[
          const Divider(height:22),
          SwitchListTile.adaptive(
            key:const Key('auto-export-downloads-setting'),
            value:u.autoExportToDownloads,
            title:Text(s.t('حفظ ملفات PDF الجديدة في التنزيلات تلقائيًا',
              'Automatically save new PDFs to Downloads')),
            subtitle:Text(s.t(
              'نسخة إضافية في Download/SchoolPDF يمكن للتطبيقات الأخرى فتحها. قد تبقى بعد حذف التطبيق.',
              'An extra copy in Download/SchoolPDF is accessible to other apps and may remain after uninstall.')),
            onChanged:(v)async {
              u.autoExportToDownloads=v;
              await widget.store.saveSettings();
              setState((){});
            },
          ),
        ],
        const SizedBox(height:12),
        InfoBanner(text:s.t('ملفات History القديمة لا تتغير عند تعديل الإعدادات.',
          'Changing settings does not modify previous PDFs.')),
      ])),
      const SizedBox(height:20),SectionHeader(s.t('الإشعارات','Notifications')),
      WhitePanel(child:Column(children:[
        Row(children:[Icon(widget.notifications.permissionGranted
          ?Icons.notifications_active_rounded:Icons.notifications_off_outlined,
          color:widget.notifications.permissionGranted?Brand.green:Brand.muted),
          const SizedBox(width:8),Expanded(child:Text(widget.notifications.permissionGranted
            ?s.t('إشعارات الهاتف مفعلة','Device notifications on')
            :s.t('إشعارات الهاتف غير مفعلة','Device notifications off')))]),
        if(!widget.notifications.permissionGranted)...[
          const SizedBox(height:12),OutlinedButton.icon(
            onPressed:_notificationPermission,icon:const Icon(Icons.notifications_active_outlined),
            label:Text(s.t('طلب تفعيل الإشعارات','Enable notifications'))),
          Text(s.t('إذا رفضت الإذن سابقًا، يمكنك تفعيله من إعدادات نظام الهاتف.',
            'If previously denied, enable permission in device settings.'),
            style:const TextStyle(fontSize:11,color:Brand.muted)),
        ],
        const Divider(height:22),
        SwitchListTile.adaptive(value:u.notifyReady,
          title:Text(s.t('ملف PDF جاهز','PDF ready alerts')),
          onChanged:(v)async{u.notifyReady=v;await widget.store.saveSettings();setState((){});}),
        SwitchListTile.adaptive(value:u.notifyReminders,
          title:Text(s.t('تذكير يومي للمذاكرة','Daily study reminder')),
          onChanged:widget.notifications.permissionGranted?(v)async{
            u.notifyReminders=v;await widget.store.saveSettings();await _syncReminders();
            setState((){});
          }:null),
        if(u.notifyReminders)ListTile(
          contentPadding: EdgeInsets.zero,
          leading: const Icon(Icons.schedule_outlined),
          title: Text(s.t('وقت التذكير', 'Reminder time')),
          subtitle: Text(MaterialLocalizations.of(context).formatTimeOfDay(
            _reminderTime, alwaysUse24HourFormat: false)),
          trailing: const Icon(Icons.edit_calendar_outlined),
          onTap: _chooseReminderTime,
        ),
        SwitchListTile.adaptive(value:u.notifyUpdates && u.serviceUpdatesConsent,
          title:Text(s.t('أخبار الخدمة المهمة','Important service updates')),
          onChanged:(v)async{u.notifyUpdates=v;u.serviceUpdatesConsent=v;
            await widget.store.saveSettings();
            await TelemetryService.sync(widget.store,widget.notifications);
            if(mounted)setState((){});}),
        const SizedBox(height:7),Text(s.t('الإشعارات التي تتطلب إذن النظام لا تعمل دون الموافقة. جميع أدوات PDF ستظل متاحة.',
          'Permission-dependent notifications are unavailable without approval. PDF tools remain available.'),
          style:const TextStyle(fontSize:11,color:Brand.muted)),
      ])),
      const SizedBox(height:20),SectionHeader(s.t('معلومة كل يوم', 'Daily fact')),
      WhitePanel(child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        SwitchListTile.adaptive(
          key: const Key('fact-notifications'),
          value: u.factNotifications,
          title: Text(s.t('تنبيه بمعلومة اليوم', 'Daily fact notification')),
          onChanged: widget.notifications.permissionGranted ? (value) async {
            setState(() => u.factNotifications = value);
            if (!value) await widget.notifications.cancelDailyFacts();
            await widget.store.saveSettings();
          } : null,
        ),
        ListTile(
          enabled: widget.notifications.permissionGranted && u.factNotifications,
          leading: const Icon(Icons.schedule_outlined),
          title: Text(s.t('وقت التذكير', 'Reminder time')),
          subtitle: Text('${s.t('حوالي', 'around')} ${u.factNotificationTime}'),
          trailing: const Icon(Icons.edit_calendar_outlined),
          onTap: _chooseFactTime,
        ),
        if (FactWidgetBridge.supported)
          Text(s.t('أضف ويدجت المعلومة من الشاشة الرئيسية لهاتفك.',
            'Add the fact widget from your phone’s home screen.'),
            style: const TextStyle(fontSize: 12, color: Brand.muted)),
      ])),
      const SizedBox(height:20),SectionHeader(s.t('اللغة والخصوصية','Language & privacy')),
      WhitePanel(child:Column(children:[
        ListTile(
          title: Text(s.t('لغة التطبيق', 'App language')),
          subtitle: Text(LanguageCatalog.names[u.languageCode] ?? 'English'),
          trailing: LanguageToggle(store:widget.store,notifications:widget.notifications),
        ),
        const Divider(),
        ListTile(title:Text(s.t('تأكيد العمر','Age confirmation')),
          subtitle:Text(s.t('تم تأكيد أن عمرك 16 سنة أو أكثر. لا نستخدم اسمك أو ملفاتك لاستهداف الإعلانات.',
            'Confirmed 16 or older. We do not use your name or PDFs for ad targeting.'))),
        if(u.ageGroup=='adult') SwitchListTile.adaptive(
          value:u.analyticsConsent,
          title:Text(s.t('إحصاءات أجهزة مجهولة','Anonymous install analytics')),
          subtitle:Text(s.t('عدد الأجهزة والدولة التقريبية فقط؛ اختياري','Approximate country and device counts; optional')),
          onChanged:(v)async{u.analyticsConsent=v;await widget.store.saveSettings();
            await TelemetryService.sync(widget.store,widget.notifications);
            if(mounted)setState((){});}),
        if(u.age16Confirmed && (u.ageGroup=='adult' || u.ageGroup=='confirmed16') && MetaAttributionService.available) SwitchListTile.adaptive(
          value:u.metaAdsConsent,
          title:Text(s.t('قياس تثبيت التطبيق عبر Meta','Meta app install measurement')),
          subtitle:Text(s.t('اختياري للبالغين؛ بيانات تقنية للإسناد فقط، بدون ملفات أو واجبات.','Optional adult consent; technical attribution data, no files or homework.')),
          onChanged:(v)async{u.metaAdsConsent=v;await widget.store.saveSettings();if(mounted)setState((){});}),
        ListTile(leading:const Icon(Icons.privacy_tip_outlined),
          title:Text(s.t('سياسة الخصوصية','Privacy policy')),
          onTap:()=>launchUrl(Uri.https('sclpdf.50sols.com','/privacy',{'lang':widget.store.settings.english?'en':'ar'}),mode:LaunchMode.externalApplication)),
        ListTile(leading:const Icon(Icons.delete_outline),
          title:Text(s.t('حذف ملف التدريبات','Delete practice profile')),
          subtitle:Text(s.t('متاح حتى في وضع PDF فقط','Available even in PDF-only mode')),
          onTap:_deletingPractice?null:_deletePractice),
        ListTile(leading:const Icon(Icons.delete_outline),
          title:Text(s.t('حذف سجل الجهاز من الخادم','Delete server device record')),
          subtitle:Text(s.t('لا يحذف ملفات PDF من جهازك','Does not delete local PDFs')),
          onTap:()async{u.analyticsConsent=false;u.metaAdsConsent=false;u.notifyUpdates=false;
            u.serviceUpdatesConsent=false;
            await widget.store.saveSettings();
            final deleted=await TelemetryService.unregister();if(mounted){setState((){});feedback(context,deleted?s.t('تم حذف سجل هذا الجهاز','Device record deleted'):s.t('لم يتصل بالخادم؛ سيتم إعادة محاولة الحذف عند التشغيل','Deletion pending; will retry on next launch'));}}),
        const Divider(),
        ListTile(
          leading: const Icon(Icons.delete_forever_outlined, color: Colors.redAccent),
          title: Text(s.t('حذف بيانات الطالب وملفات PDF', 'Delete local profile and PDFs')),
          subtitle: Text(s.t('حذف نهائي داخل التطبيق، دون حذف صور المعرض أو النسخ المصدرة',
            'Permanent in-app deletion; gallery originals and exports remain')),
          onTap: _deleteLocalProfileAndPdfs,
        ),
        if (u.age16Confirmed) ListTile(
          leading: const Icon(Icons.shield_outlined),
          title: Text(s.t('خيارات خصوصية الإعلانات', 'Advertising privacy options')),
          subtitle: Text(s.t('مراجعة أو تعديل موافقات الإعلانات',
              'Review or change your advertising privacy choices')),
          onTap: _showAdPrivacyOptions,
        ),
        ListTile(
          leading: const Icon(Icons.help_outline),
          title: Text(s.t('كيفية حذف البيانات', 'Data deletion instructions')),
          onTap: () => launchUrl(Uri.https('sclpdf.50sols.com','/data-deletion',{'lang':widget.store.settings.english?'en':'ar'}),
            mode: LaunchMode.externalApplication),
        ),
        ListTile(
          leading: const Icon(Icons.email_outlined),
          title: Text(s.t('التواصل مع الدعم', 'Contact support')),
          subtitle: const Text('info@50sols.com'),
          onTap: () => launchUrl(Uri(scheme: 'mailto', path: 'info@50sols.com'),
            mode: LaunchMode.externalApplication),
        ),
        InfoBanner(text:s.t('الصور والملفات محفوظة محليًا. حذف التطبيق قد يحذف الملفات التي لم تحفظ نسخة منها.',
          'Scans stay locally on your device. Unexported files can be lost on uninstall.'),
          icon:Icons.shield_outlined),
      ])),
      const SizedBox(height:15),Center(child:FutureBuilder<PackageInfo>(
        future:_packageInfo,
        builder:(context,snapshot){
          final info=snapshot.data;
          return Text(info==null?'School PDF':'School PDF ${info.version} (Build ${info.buildNumber})',
            key:const Key('installed-app-version'),
            style:const TextStyle(color:Brand.muted,fontSize:11));
        },
      )),
    ]));
  }
}
