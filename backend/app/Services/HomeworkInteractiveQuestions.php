<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Canonical interactive question encoding. The teacher enters paired matches
 * or the CORRECT sentence order. The engine shuffles displayed alternatives
 * once at bank creation; both the options and answer_key are copied into the
 * immutable assignment snapshot. Student answers are never trusted as keys.
 *
 * Matching:
 *   options = {"left":["..."],"right":["... shuffled ..."]}
 *   answer_key = [right_index_for_left_0, right_index_for_left_1, ...]
 * Ordering:
 *   options = ["shuffled sentence", ...]
 *   answer_key = [option_index_for_first_sentence, ...]
 */
final class HomeworkInteractiveQuestions {
    public const MAX_PARTS = 8;
    public const TYPES = ['mcq', 'true_false', 'matching', 'ordering'];

    private static function failure(string $field, string $message): never {
        throw ValidationException::withMessages([$field => $message]);
    }

    private static function entries(array $raw, string $field): array {
        if (count($raw) > self::MAX_PARTS) {
            self::failure($field, 'Maximum eight items per question / الحد الأقصى ٨ عناصر.');
        }
        $out = []; $sawEmpty = false;
        foreach ($raw as $value) {
            if (!is_string($value) && !is_numeric($value) && $value !== null) {
                self::failure($field, 'Invalid item type.');
            }
            $value = trim((string) ($value ?? ''));
            if ($value === '') {
                $sawEmpty = true;
                continue;
            }
            if ($sawEmpty) {
                self::failure($field, 'Do not leave gaps between items / لا تترك فراغات بين العناصر.');
            }
            if (mb_strlen($value) > 400) {
                self::failure($field, 'Each item is limited to 400 characters.');
            }
            $out[] = $value;
        }
        if (count($out) < 2 || count($out) > self::MAX_PARTS) {
            self::failure($field, 'Provide 2–8 items / أدخل من عنصرين إلى ٨ عناصر.');
        }
        if (count(array_unique(array_map('mb_strtolower', $out))) !== count($out)) {
            self::failure($field, 'Items must be distinct / ممنوع تكرار نفس العنصر.');
        }
        return $out;
    }

    /** @return array{options:string,answer_key:string,correct_index:int} */
    public static function compose(string $type, array $payload): array {
        if ($type === 'matching') {
            $left = self::entries($payload['left_items'] ?? [], 'left_items');
            $right = self::entries($payload['right_items'] ?? [], 'right_items');
            if (count($left) !== count($right)) {
                self::failure('right_items', 'Both columns must contain the same number of items.');
            }
            // Input row i is the teacher's correct pair. Never show the right
            // answers aligned with the left column to the student.
            $shuffle = self::shuffledIndices(count($right));
            $shownRight = array_map(fn($original) => $right[$original], $shuffle);
            $key = array_map(fn($original) => array_search($original, $shuffle, true),
                array_keys($left));
            return [
                'options' => json_encode(['left'=>$left, 'right'=>$shownRight],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'answer_key' => json_encode($key, JSON_THROW_ON_ERROR),
                'correct_index' => 0,
            ];
        }
        if ($type === 'ordering') {
            $ordered = self::entries($payload['order_items'] ?? [], 'order_items');
            $shuffle = self::shuffledIndices(count($ordered));
            $shown = array_map(fn($original) => $ordered[$original], $shuffle);
            $key = array_map(fn($original) => array_search($original, $shuffle, true),
                array_keys($ordered));
            return [
                'options' => json_encode($shown, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'answer_key' => json_encode($key, JSON_THROW_ON_ERROR),
                'correct_index' => 0,
            ];
        }
        self::failure('type', 'Unsupported interactive question type.');
    }

    private static function shuffledIndices(int $count): array {
        $indices = range(0, $count-1);
        shuffle($indices);
        // Important for two-item examples, where a random shuffle may be the
        // identity permutation half the time.
        if ($indices === range(0, $count-1)) {
            $first = array_shift($indices);
            $indices[] = $first;
        }
        return $indices;
    }

    /**
     * Matching awards proportional credit for correctly connected pairs, rounded
     * to two decimals. Ordering still requires the entire sequence to be correct.
     * Always validate the complete one-to-one permutation before grading.
     * A full match returns an integer to preserve the pre-existing API contract.
     */
    public static function awarded(object $question, mixed $answer): int|float {
        $type = $question->type ?? 'mcq';
        $options = json_decode($question->options ?? '', true);
        if (!is_array($options)) self::failure('answers', 'Invalid stored question.');
        if (in_array($type, ['mcq','true_false'], true)) {
            if (!is_int($answer) && !(is_string($answer) && ctype_digit($answer))) {
                self::failure('answers', 'Choose one answer for each question.');
            }
            $index = (int)$answer;
            if (!array_is_list($options) || $index < 0 || $index >= count($options)) {
                self::failure('answers', 'Invalid answer option.');
            }
            return $index === (int)$question->correct_index ? (int)$question->points : 0;
        }
        if (!in_array($type, ['matching','ordering'], true)) {
            self::failure('answers', 'Unknown homework question type.');
        }
        $key = json_decode($question->answer_key ?? '', true);
        $size = $type === 'matching' ? count($options['left'] ?? []) : count($options);
        if ($size < 2 || $size > self::MAX_PARTS || !is_array($key) ||
            !array_is_list($key) || count($key) !== $size) {
            self::failure('answers', 'Invalid stored interactive question.');
        }
        if (!is_array($answer) || !array_is_list($answer) || count($answer) !== $size) {
            self::failure('answers', 'Complete all matches/order positions / أكمل كل العناصر.');
        }
        $normalized = [];
        foreach ($answer as $index) {
            if (!is_int($index) && !(is_string($index) && ctype_digit($index))) {
                self::failure('answers', 'Answer positions must be whole numbers.');
            }
            $index = (int)$index;
            if ($index < 0 || $index >= $size) {
                self::failure('answers', 'Answer position out of range.');
            }
            $normalized[] = $index;
        }
        if (count(array_unique($normalized)) !== $size) {
            self::failure('answers', 'Use each option exactly once / لا تكرر نفس الاختيار.');
        }
        if ($type === 'matching') {
            $correct = 0;
            foreach ($normalized as $leftIndex => $rightIndex) {
                if ($rightIndex === (int)$key[$leftIndex]) $correct++;
            }
            if ($correct === $size) return (int)$question->points;
            if ($correct === 0) return 0;
            return round((int)$question->points * $correct / $size, 2);
        }
        return $normalized === array_map('intval', $key) ? (int)$question->points : 0;
    }

    /**
     * Expose the breakdown only after a submission; use the same canonical
     * answer key as the grading engine, never an untrusted displayed option.
     */
    public static function matchingBreakdown(object $question, mixed $answer): array {
        if (($question->type ?? '') !== 'matching') {
            self::failure('answers', 'Not a matching question.');
        }
        $earned = self::awarded($question, $answer);
        $key = json_decode($question->answer_key, true);
        $count = 0;
        foreach ($answer as $i => $right) {
            if ((int)$right === (int)$key[$i]) $count++;
        }
        return [
            'correct_pairs' => $count,
            'total_pairs' => count($key),
            'awarded' => $earned,
            'possible' => (int)$question->points,
        ];
    }

    public static function teacherInput(object $question): array {
        $options = json_decode($question->options ?? '', true) ?: [];
        $key = json_decode($question->answer_key ?? '', true) ?: [];
        if ($question->type === 'matching') {
            $right = [];
            foreach ($key as $index) $right[] = $options['right'][$index] ?? '';
            return ['left_items'=>$options['left'] ?? [], 'right_items'=>$right, 'order_items'=>[]];
        }
        if ($question->type === 'ordering') {
            $ordered = [];
            foreach ($key as $index) $ordered[] = $options[$index] ?? '';
            return ['left_items'=>[], 'right_items'=>[], 'order_items'=>$ordered];
        }
        return ['left_items'=>[], 'right_items'=>[], 'order_items'=>[]];
    }
}
