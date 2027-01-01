import 'dart:convert';
import 'dart:ui' as ui;
import '../core/language_catalog.dart';

class PdfRecord {
  const PdfRecord({required this.id, required this.filename,
    required this.path, required this.student, required this.schoolClass,
    required this.subject, required this.level, required this.createdAt,
    required this.pageCount, required this.bytes, this.shareAttempts = 0,
    this.lastShareAttempt, this.publicLocation, this.publicUri});
  final String id;
  final String filename;
  final String path;
  final String student;
  final String schoolClass;
  final String subject;
  final String level;
  final DateTime createdAt;
  final int pageCount;
  final int bytes;
  final int shareAttempts;
  final DateTime? lastShareAttempt;
  /// Last explicitly exported public copy; the original remains app-private.
  final String? publicLocation;
  final String? publicUri;

  PdfRecord copyWith({String? filename, int? shareAttempts,
    DateTime? lastShareAttempt, String? publicLocation,
    String? publicUri}) => PdfRecord(
      id: id, filename: filename ?? this.filename, path: path,
      student: student, schoolClass: schoolClass, subject: subject,
      level: level, createdAt: createdAt, pageCount: pageCount, bytes: bytes,
      shareAttempts: shareAttempts ?? this.shareAttempts,
      lastShareAttempt: lastShareAttempt ?? this.lastShareAttempt,
      publicLocation: publicLocation ?? this.publicLocation,
      publicUri: publicUri ?? this.publicUri);

  Map<String,dynamic> toJson() => {
    'id':id,'filename':filename,'path':path,'student':student,
    'schoolClass':schoolClass,'subject':subject,'level':level,
    'createdAt':createdAt.toIso8601String(),'pageCount':pageCount,
    'bytes':bytes,'shareAttempts':shareAttempts,
    'lastShareAttempt':lastShareAttempt?.toIso8601String(),
    'publicLocation':publicLocation,'publicUri':publicUri,
  };
  factory PdfRecord.fromJson(Map<String,dynamic> j) => PdfRecord(
    id:j['id'] as String,filename:j['filename'] as String,
    path:j['path'] as String,student:j['student'] as String,
    schoolClass:j['schoolClass'] as String,subject:j['subject'] as String,
    level:j['level'] as String,createdAt:DateTime.parse(j['createdAt'] as String),
    pageCount:j['pageCount'] as int,bytes:j['bytes'] as int,
    shareAttempts:(j['shareAttempts'] as int?)??0,
    lastShareAttempt:j['lastShareAttempt'] == null ? null : DateTime.parse(j['lastShareAttempt'] as String),
    publicLocation:j['publicLocation'] as String?,
    publicUri:j['publicUri'] as String?);
}

class StudentSettings {
  StudentSettings();
  String name = '';
  String schoolClass = '';
  String level = 'primary';
  String ageGroup = 'unknown'; // unknown, child, teen, adult
  bool ageScreenCompleted=false;
  // New 16+ confirmation for mothers/parents. Legacy profiles do not
  // inherit it from child/teen/adult/unknown, so everyone confirms once.
  bool age16Confirmed=false;
  // Existing saved Arabic/English profiles keep their language. New profiles
  // follow the phone language until the user explicitly chooses one.
  String languageCode = 'auto';
  bool get english => LanguageCatalog.resolved(
    languageCode, ui.PlatformDispatcher.instance.locale.toLanguageTag()) != 'ar';
  set english(bool selected) => languageCode = selected ? 'en' : 'ar';
  /// Explicit opt-in: public Downloads copies are visible outside this app.
  bool autoExportToDownloads = false;
  bool pdfHeader = false;
  String pdfQuality = 'balanced';
  bool notifyReady = true;
  bool notifyReminders = false;
  bool factNotifications = false;
  String factNotificationTime = '09:00';
  bool notifyUpdates = true;
  // Separate, affirmative opt-in to server-delivered service announcements.
  // Existing profiles never inherit consent from a previous OS permission.
  bool serviceUpdatesConsent = false;
  String reminderTime = '18:00';
  bool introDone = false;
  bool metaAdsConsent = false; // Separate 16+ opt-in, defaults off.
  bool analyticsConsent = false; // Adult opt-in only; off by default
  List<String> customSubjects = [];

  bool get ready => introDone && name.trim().isNotEmpty && schoolClass.trim().isNotEmpty;
  Map<String,dynamic> toJson() => {
    'name':name,'schoolClass':schoolClass,'level':level,
    'ageGroup':ageGroup,'ageScreenCompleted':ageScreenCompleted,
    'age16Confirmed':age16Confirmed,'languageCode':languageCode,
    'english':english,'autoExportToDownloads':autoExportToDownloads,
    'pdfHeader':pdfHeader,
    'pdfQuality':pdfQuality,'notifyReady':notifyReady,
    'factNotifications':factNotifications,'factNotificationTime':factNotificationTime,
    'notifyReminders':notifyReminders,'notifyUpdates':notifyUpdates,
    'reminderTime':reminderTime,'introDone':introDone,'analyticsConsent':analyticsConsent,
    'serviceUpdatesConsent':serviceUpdatesConsent,
    'metaAdsConsent':age16Confirmed && (ageGroup=='adult' || ageGroup=='confirmed16') && metaAdsConsent,
    'customSubjects':customSubjects,
  };
  factory StudentSettings.fromJson(Map<String,dynamic> j) {
    final x = StudentSettings();
    x.name = (j['name'] as String?)??'';
    x.schoolClass = (j['schoolClass'] as String?)??'';
    x.level = (j['level'] as String?)??'primary';
    x.ageGroup = (j['ageGroup'] as String?)??'unknown';
    x.ageScreenCompleted=(j['ageScreenCompleted'] as bool?)??(x.ageGroup!='unknown');
    x.age16Confirmed=j['age16Confirmed']==true;
    final chosen = j['languageCode'] as String?;
    x.languageCode = chosen != null &&
        (chosen == 'auto' || LanguageCatalog.codes.contains(chosen))
        ? chosen : ((j['english'] as bool?) ?? true ? 'en' : 'ar');
    x.autoExportToDownloads = (j['autoExportToDownloads'] as bool?) ?? false;
    x.pdfHeader = (j['pdfHeader'] as bool?)??false;
    x.pdfQuality = (j['pdfQuality'] as String?)??'balanced';
    x.notifyReady = (j['notifyReady'] as bool?)??true;
    x.factNotifications = j['factNotifications'] == true;
    final factTime = j['factNotificationTime'];
    if (factTime is String && RegExp(r'^(?:[01]\d|2[0-3]):[0-5]\d$').hasMatch(factTime)) {
      x.factNotificationTime = factTime;
    }
    x.notifyReminders = (j['notifyReminders'] as bool?)??false;
    x.notifyUpdates = (j['notifyUpdates'] as bool?)??true;
    x.serviceUpdatesConsent = (j['serviceUpdatesConsent'] as bool?)??false;
    x.reminderTime = (j['reminderTime'] as String?)??'18:00';
    x.introDone = (j['introDone'] as bool?)??false;
    x.analyticsConsent = (j['analyticsConsent'] as bool?)??false;
    x.metaAdsConsent = x.age16Confirmed && (x.ageGroup=='adult' || x.ageGroup=='confirmed16') && j['metaAdsConsent']==true;
    x.customSubjects = ((j['customSubjects'] as List?)??[]).cast<String>();
    return x;
  }
}

const schoolSubjects = <String, List<String>>{
  'primary':['الرياضيات','اللغة العربية','English','العلوم','الدراسات الاجتماعية','ICT','التربية الدينية'],
  'middle':['الرياضيات','اللغة العربية','English','العلوم','الدراسات الاجتماعية','ICT','التربية الدينية'],
  'secondary':['الرياضيات','اللغة العربية','English','الفيزياء','الكيمياء','الأحياء','التاريخ','الجغرافيا','ICT'],
  'university':['Statistics','Accounting','Computer Science','Economics'],
  'other':['الرياضيات','اللغة العربية','English','العلوم','ICT'],
};

String encodeRecords(List<PdfRecord> records) => jsonEncode(records.map((e)=>e.toJson()).toList());
