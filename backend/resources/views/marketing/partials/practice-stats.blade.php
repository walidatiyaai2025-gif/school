@if(!empty($stats))
@php
$labels = [
'ar'=>['بنك أسئلة التدريب','الأسئلة','المواد','المراحل','الدول'],
'en'=>['Public practice question bank','Questions','Subjects','Grades','Countries'],
'id'=>['Bank soal latihan','Soal','Mata pelajaran','Tingkat','Negara'],
'hi'=>['अभ्यास प्रश्न बैंक','प्रश्न','विषय','कक्षाएँ','देश'],
'pt-BR'=>['Banco de questões','Questões','Disciplinas','Séries','Países'],
'es-419'=>['Banco de preguntas','Preguntas','Materias','Grados','Países'],
'vi'=>['Ngân hàng câu hỏi','Câu hỏi','Môn học','Lớp','Quốc gia'],
'bn'=>['অনুশীলন প্রশ্নব্যাংক','প্রশ্ন','বিষয়','শ্রেণি','দেশ'],
'tr'=>['Alıştırma soru bankası','Sorular','Dersler','Sınıflar','Ülkeler'],
'ur'=>['مشق کے سوالات','سوالات','مضامین','جماعتیں','ممالک'],
'th'=>['คลังคำถามฝึกฝน','คำถาม','วิชา','ระดับชั้น','ประเทศ'],
'fr'=>['Banque de questions','Questions','Matières','Niveaux','Pays'],
'de'=>['Übungsfragen','Fragen','Fächer','Klassen','Länder'],
'fil'=>['Bangko ng mga tanong','Mga tanong','Asignatura','Baitang','Bansa'],
];
$l = $labels[$locale] ?? $labels['en'];
@endphp
<section id="practice-statistics" class="section"><div class="wrap">
<h2 class="section-heading" data-practice-locale="title">{{ $l[0] }}</h2>
<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-block:20px">
@foreach(['questions','subjects','grades','countries'] as $i=>$key)
<div style="border:1px solid #dbeafe;border-radius:16px;padding:20px;text-align:center;background:#f8fbff;color:#164173">
<strong style="display:block;font-size:clamp(24px,4vw,38px)">{{ number_format($stats[$key]) }}</strong><span data-practice-locale="{{ ['questions','subjects','grades','countries'][$i] }}">{{ $l[$i+1] }}</span>
</div>
@endforeach
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px">
@foreach(['subject','grade','country'] as $i=>$field)
<div style="border:1px solid #dbeafe;border-radius:16px;padding:18px">
<h3 data-practice-locale="{{ ['subjects','grades','countries'][$i] }}">{{ $l[$i+2] }}</h3>
@foreach($stats[$field.'_breakdown'] as $row)
<div style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid #e5e7eb"><span>{{ $row->label }}</span><strong>{{ number_format($row->total) }}</strong></div>
@endforeach
</div>
@endforeach
</div></div></section>
@endif
