<?php

namespace App\Jobs;

use App\Models\ExamAttempt;
use App\Models\SkbExamAttempt;
use App\Services\ExamService;
use App\Services\SkbExamService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Closes the attempts of an event whose time ran out while the participant was
 * offline (so nothing submitted them). The livescore boards used to do this
 * inside a viewer's request; at the deadline that meant one request scoring
 * the whole room. Now the boards only dispatch this job, so a viewer's request
 * stays fast and the scoring runs on the queue worker.
 *
 * Unique per event: while one runs (or is waiting), further dispatches from
 * the polling boards are dropped.
 */
class CloseExpiredEventAttemptsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public int $tries = 1;

    /** Upper bound for the unique lock, in case the worker dies mid-job. */
    public int $uniqueFor = 60;

    public function __construct(public int $eventId) {}

    public function uniqueId(): string
    {
        return (string) $this->eventId;
    }

    public function handle(ExamService $examService, SkbExamService $skbExamService): void
    {
        $expired = ExamAttempt::query()
            ->where('event_id', $this->eventId)
            ->expiredButOpen()
            ->get();

        if ($expired->isNotEmpty()) {
            $examService->finalizeExpiredAttempts($expired);
        }

        $expiredSkb = SkbExamAttempt::query()
            ->where('event_id', $this->eventId)
            ->expiredButOpen()
            ->get();

        if ($expiredSkb->isNotEmpty()) {
            $skbExamService->finalizeExpiredAttempts($expiredSkb);
        }
    }
}
