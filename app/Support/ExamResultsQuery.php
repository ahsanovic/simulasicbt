<?php

namespace App\Support;

use App\Data\ExamResultsExportFilters;
use App\Enums\ExamAttemptStatus;
use App\Enums\ExamAttemptType;
use App\Enums\SkdTarget;
use App\Models\ExamAttempt;
use Illuminate\Database\Eloquent\Builder;

final class ExamResultsQuery
{
    public static function filtered(ExamResultsExportFilters $filters): Builder
    {
        $query = ExamAttempt::query()
            ->whereNotNull('submitted_at');

        self::applyFilters($query, $filters);

        return $query;
    }

    public static function applyFilters(Builder $query, ExamResultsExportFilters $filters): void
    {
        if ($filters->search !== '') {
            $query->whereHas('user', function (Builder $userQuery) use ($filters) {
                $userQuery->where('name', 'like', "%{$filters->search}%")
                    ->orWhere('email', 'like', "%{$filters->search}%");
            });
        }

        if ($filters->examTypeFilter === 'duel') {
            $query->where(function (Builder $duelQuery) {
                $duelQuery->whereNotNull('duel_session_id')
                    ->orWhereHas('exam', fn (Builder $examQuery) => $examQuery->where('settings->is_duel', true));
            });
        }

        if ($filters->examTypeFilter === 'simulasi') {
            $query
                ->where('attempt_type', ExamAttemptType::Full)
                ->whereNull('duel_session_id')
                ->whereNull('event_id')
                ->whereDoesntHave('exam', fn (Builder $examQuery) => $examQuery->where('settings->is_duel', true));
        }

        if ($filters->examTypeFilter === 'drill') {
            $query->where('attempt_type', ExamAttemptType::Drill);
        }

        if ($filters->examTypeFilter === 'remedial') {
            $query->where('attempt_type', ExamAttemptType::Remedial);
        }

        if ($filters->skdTargetFilter !== '' && SkdTarget::tryFrom($filters->skdTargetFilter) !== null) {
            $query->where('skd_target', $filters->skdTargetFilter);
        }

        // Plain range on the column (not DATE(column)) so an index on submitted_at can be used.
        if ($filters->dateFrom !== '' && ($from = self::day($filters->dateFrom)) !== null) {
            $query->where('submitted_at', '>=', $from->startOfDay());
        }

        if ($filters->dateTo !== '' && ($to = self::day($filters->dateTo)) !== null) {
            $query->where('submitted_at', '<=', $to->endOfDay());
        }
    }

    private static function day(string $value): ?\Carbon\CarbonImmutable
    {
        try {
            return \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{total: int, passed: int} */
    public static function submittedStats(ExamResultsExportFilters $filters): array
    {
        $baseQuery = ExamAttempt::query()
            ->where('status', ExamAttemptStatus::Submitted);

        self::applyFilters($baseQuery, $filters);

        $attempts = (clone $baseQuery)->get([
            'score_twk',
            'score_tiu',
            'score_tkp',
            'total_score',
            'skd_target',
        ]);

        return [
            'total' => $attempts->count(),
            'passed' => $attempts
                ->filter(fn (ExamAttempt $attempt) => $attempt->passes())
                ->count(),
        ];
    }
}
