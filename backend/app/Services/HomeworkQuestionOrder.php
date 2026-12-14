<?php
namespace App\Services;

/**
 * Stable within an attempt, shuffled between retakes. First question changes
 * on EVERY consecutive attempt where there are at least two questions.
 * Grading continues to use immutable homework_item IDs, never display positions.
 */
final class HomeworkQuestionOrder {
    public static function arrange(array $questions, int $student, int $assignment, int $attempt): array {
        if (count($questions)<2) return $questions;
        $base=$questions;
        usort($base,static function($a,$b)use($student,$assignment){
            $key=static fn($q)=>hash('sha256',"base|$student|$assignment|".$q['id']);
            return strcmp($key($a),$key($b));
        });
        $firstIndex=(max(1,$attempt)-1)%count($base);
        $first=$base[$firstIndex];
        array_splice($base,$firstIndex,1);
        usort($base,static function($a,$b)use($student,$assignment,$attempt){
            $key=static fn($q)=>hash('sha256',"attempt|$student|$assignment|$attempt|".$q['id']);
            return strcmp($key($a),$key($b));
        });
        return array_merge([$first],$base);
    }
}
