import 'language_catalog.dart';
/// Offline UI copy with compatibility for the existing Arabic/English call sites.
class S {
  final bool en;
  const S(this.en);
  static String activeLanguageCode = 'en';
  String t(String ar, String english) {
    final code = activeLanguageCode;
    if (code == 'ar' || code == 'en') return en ? english : ar;
    return LanguageCatalog.translate(code, english);
  }
  String get app => 'School PDF';
  String get home => t('الرئيسية','Home');
  String get files => t('ملفاتي','My Files');
  String get devicePdfs => t('PDF الهاتف','Device PDFs');
  String get play => t('العب','Play');
  String get settings => t('الإعدادات','Settings');
  String get name => t('اسم الطالب','Student name');
  String get level => t('المرحلة الدراسية','Education level');
  String get className => t('الصف / الفصل / المجموعة','Class / year / group');
  String get subject => t('المادة الدراسية','Subject');
  String get camera => t('تصوير بالكاميرا','Take a photo');
  String get gallery => t('اختيار صور من المعرض','Choose photos');
  String get share => t('مشاركة PDF','Share PDF');
  String get add => t('إضافة صور','Add photos');
  String get done => t('تم','Done');
  String get save => t('حفظ','Save');
  String get ready => t('ملفك جاهز!','Your PDF is ready!');
  String get pages => t('الصفحات','Pages');
  String get cancel => t('إلغاء','Cancel');
  String get retry => t('إعادة المحاولة','Try again');
  String get noFiles => t('لسه ما أنشأتش ملفات PDF','No PDFs created yet');
  String get open => t('فتح الملف','Open file');
  String get delete => t('حذف','Delete');
  String get error => t('حدث خطأ. جرّب مرة أخرى.','Something went wrong. Please retry.');
  String get pdfReadyBody => t('ملف PDF جاهز للمشاركة','Your PDF is ready to share');
  String get reminderBody => t('وقت مراجعة واجباتك 📚','Time to review your homework 📚');
  /// Localize builtin subjects, keeping stored IDs/previous PDF records intact.
  /// Custom user-entered subjects remain exactly as entered.
  String subjectName(String value) {
    const names = <String, (String, String)>{
      'الرياضيات': ('الرياضيات', 'Mathematics'),
      'اللغة العربية': ('اللغة العربية', 'Arabic Language'),
      'English': ('اللغة الإنجليزية', 'English'),
      'العلوم': ('العلوم', 'Science'),
      'الدراسات الاجتماعية': ('الدراسات الاجتماعية', 'Social Studies'),
      'ICT': ('تكنولوجيا المعلومات', 'ICT'),
      'التربية الدينية': ('التربية الدينية', 'Religious Education'),
      'الفيزياء': ('الفيزياء', 'Physics'),
      'الكيمياء': ('الكيمياء', 'Chemistry'),
      'الأحياء': ('الأحياء', 'Biology'),
      'التاريخ': ('التاريخ', 'History'),
      'الجغرافيا': ('الجغرافيا', 'Geography'),
      'Statistics': ('الإحصاء', 'Statistics'),
      'Accounting': ('المحاسبة', 'Accounting'),
      'Computer Science': ('علوم الحاسوب', 'Computer Science'),
      'Economics': ('الاقتصاد', 'Economics'),
    };
    final pair = names[value];
    return pair == null ? value : t(pair.$1, pair.$2);
  }
  String grade(String level) => switch (level) {
    'primary' => t('ابتدائي','Primary'),
    'middle' => t('إعدادي','Middle school'),
    'secondary' => t('ثانوي','Secondary'),
    'university' => t('جامعة','University'),
    'other' => t('أخرى','Other'),
    _ => t('أخرى','Other'),
  };
}
