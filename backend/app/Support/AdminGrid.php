<?php
namespace App\Support;

use Illuminate\Http\Request;

final class AdminGrid
{
    public const SIZES = [10,25,50,100];

    public static function size(Request $request, string $page = 'page'): int
    {
        $value=$request->query('size_'.$page,10);
        return is_scalar($value) && in_array((string)$value,array_map('strval',self::SIZES),true) ? (int)$value : 10;
    }
}
