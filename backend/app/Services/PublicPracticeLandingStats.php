<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PublicPracticeLandingStats
{
    public static function read(): ?array
    {
        try {
        if (!Schema::hasTable('public_practice_settings') ||
            !Schema::hasTable('public_practice_topics') ||
            !Schema::hasTable('public_practice_questions') ||
            !DB::table('public_practice_settings')->where('id', 1)->where('enabled', true)->exists()) {
            return null;
        }

        // Public, published practice only. Never join private teacher or homework tables.
        $query = DB::table('public_practice_questions as q')
            ->join('public_practice_topics as t', 't.id', '=', 'q.topic_id')
            ->where('q.published', true)->where('t.published', true);
        $totals = (clone $query)->selectRaw('COUNT(*) as questions, COUNT(DISTINCT t.subject) as subjects, COUNT(DISTINCT t.grade) as grades, COUNT(DISTINCT t.country) as countries')->first();
        $result = array_map('intval', (array) $totals);
        foreach (['subject', 'grade', 'country'] as $field) {
            $result[$field.'_breakdown'] = (clone $query)->select('t.'.$field.' as label')
                ->selectRaw('COUNT(*) as total')->groupBy('t.'.$field)
                ->orderByDesc('total')->orderBy('label')->limit(12)->get();
        }
        return $result;
        } catch (\PDOException $e) {
            // Public marketing remains accessible before installation / during DB outages.
            return null;
        }
    }
}
