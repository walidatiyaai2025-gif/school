import 'language_catalog.dart';
class PracticeCopy {
 static const labels=<String,String>{'en':'Practice','ar':'اتدرب','id':'Latihan','hi':'अभ्यास','pt-BR':'Praticar','es-419':'Practicar','vi':'Luyện tập','bn':'অনুশীলন','tr':'Alıştırma','ur':'مشق','th':'ฝึกฝน','fr':'S’exercer','de':'Üben','fil':'Magsanay'};
 static String label(String code)=>labels[code]??labels['en']!;
 static String t(String code,String en,String ar)=>code=='ar'?ar:LanguageCatalog.translate(code,en);
}
