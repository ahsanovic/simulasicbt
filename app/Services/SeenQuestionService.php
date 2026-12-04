<?php

namespace App\Services;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptType;
use App\Models\ExamAnswer;

/**
 * Questions a user already got in a finished full simulation, so the next
 * draw can prefer ones they have not seen.
 */
class SeenQuestionService
{
    /** @return list<int> */
    public function questionIds(int $userId): array
    {
        return ExamAnswer::query()
            ->join('exam_attempts', 'exam_attempts.id', '=', 'exam_answers.exam_attempt_id')
            ->where('exam_attempts.user_id', $userId)
            ->where('exam_attempts.attempt_type', ExamAttemptType::Full)
            ->whereIn('exam_attempts.status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::Expired])
            ->distinct()
            ->pluck('exam_answers.question_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
