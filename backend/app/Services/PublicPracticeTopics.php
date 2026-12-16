<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PublicPracticeTopics
{
    public const FIELDS=['country','certificate','grade','term','subject','topic'];
    public static function normalize(array $input): array
    {
        $out=[];
        foreach(self::FIELDS as $field){
            $value=$input[$field]??null;
            if(!is_string($value)||trim($value)===''||mb_strlen(trim($value))>120)
                throw ValidationException::withMessages([$field=>'Required curriculum field (maximum 120 characters).']);
            $out[$field]=trim($value);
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
