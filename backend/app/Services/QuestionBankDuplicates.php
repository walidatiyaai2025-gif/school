<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Shared identity for manual writes, workbook rows and confirmation checks. */
final class QuestionBankDuplicates
{
    public static function key(string $type, string $body): string
    {
        $body = preg_replace('/[\p{Z}\s]+/u', ' ', $body) ?? $body;
        return hash('sha256', $type."\0".mb_strtolower(trim($body), 'UTF-8'));
    }

    /** Bank-wide within the public bank, or within one teacher's private bank. */
    public static function rows(array $records, ?int $teacher = null, ?int $except = null): array
    {
        $wanted = [];
        $duplicates = [];
        foreach ($records as $i => $record) {
            $key = self::key($record['type'], $record['body']);
            $row = (int) ($record['row'] ?? $i);
            if (isset($wanted[$key])) $duplicates[$row] = true;
            $wanted[$key][] = $row;
        }
        if (!$wanted) return [];
        $query = DB::table($teacher === null ? 'public_practice_questions' : 'homework_bank_questions');
        if ($teacher !== null) $query->where('teacher_id', $teacher);
        if ($except !== null) $query->where('id', '!=', $except);
        $query->whereIn('type', array_values(array_unique(array_column($records, 'type'))));
        foreach ($query->select('id', 'type', 'body')->lazyById(500) as $stored) {
            $key = self::key($stored->type, $stored->body);
            foreach ($wanted[$key] ?? [] as $row) $duplicates[$row] = true;
        }
        return array_keys($duplicates);
    }

    /** Call inside a transaction before reading or writing the bank. */
    public static function lock(?int $teacher = null): void
    {
        $owner = $teacher === null
            ? DB::table('public_practice_settings')->where('id', 1)->lockForUpdate()->first()
            : DB::table('users')->where('id', $teacher)->lockForUpdate()->first();
        abort_unless($owner, 409);
    }

    public static function assertNew(array $question, ?int $teacher = null, ?int $except = null): void
    {
        if (self::rows([$question], $teacher, $except)) {
            throw ValidationException::withMessages(['body' =>
                'Already present in your bank / السؤال موجود مسبقًا في بنك الأسئلة.']);
        }
    }
}
