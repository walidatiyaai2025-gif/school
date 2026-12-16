<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PublicPracticeTopics
{
    public const FIELDS=['country','certificate','grade','term','subject','topic'];
    /** Canonical storage labels; preserve curriculum and section boundaries. */
    public static function label(string $field, string $value): string
    {
        $value=trim(preg_replace('/[\p{Z}\s]+/u',' ',$value)??$value);
        $key=mb_strtolower($value);
        $aliases=[
            'country'=>['kuwait'=>'Kuwait','state of kuwait'=>'Kuwait','الكويت'=>'Kuwait','دولة الكويت'=>'Kuwait'],
            'certificate'=>['igcse'=>'IGCSE','وزارة التربية'=>'وزارة التربية'],
            'subject'=>['science'=>'Science','العلوم'=>'Science','علوم'=>'Science','arabic'=>'لغة عربية','اللغة العربية'=>'لغة عربية','لغة عربية'=>'لغة عربية'],
            'term'=>['term 1'=>'Term 1','الفصل الأول'=>'Term 1','الفصل الاول'=>'Term 1',
                'الفصل الأول - القسم الأول'=>'Term 1 - Part 1','الفصل الأول - القسم الثاني'=>'Term 1 - Part 2',
                'term 1 - part 1'=>'Term 1 - Part 1','term 1 - part 2'=>'Term 1 - Part 2'],
        ];
        if($field==='grade'){
            $ordinals=['الأول','الثاني','الثالث','الرابع','الخامس','السادس','السابع','الثامن','التاسع','العاشر','الحادي عشر','الثاني عشر'];
            foreach($ordinals as $i=>$ordinal)if($value==='الصف '.$ordinal)return 'Grade '.($i+1);
            $digits=strtr($value,['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
            if(preg_match('/^(?:grade |الصف )?(1[0-2]|[1-9])$/iu',$digits,$match))return 'Grade '.$match[1];
        }
        return $aliases[$field][$key]??$value;
    }
    public static function normalize(array $input): array
    {
        $out=[];
        foreach(self::FIELDS as $field){
            $value=$input[$field]??null;
            if(!is_string($value)||trim($value)===''||mb_strlen(trim($value))>120)
                throw ValidationException::withMessages([$field=>'Required curriculum field (maximum 120 characters).']);
            $out[$field]=self::label($field,$value);
        }
        return $out;
    }
    public static function hash(array $input): string
    {
        return hash('sha256',json_encode(array_map('mb_strtolower',self::normalize($input)),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    public static function resolve(array $input): int
    {
        $path=self::normalize($input);$hash=self::hash($path);
        DB::table('public_practice_topics')->insertOrIgnore($path+['path_hash'=>$hash,'published'=>false,'created_at'=>now(),'updated_at'=>now()]);
        return (int)DB::table('public_practice_topics')->where('path_hash',$hash)->value('id');
    }
}
