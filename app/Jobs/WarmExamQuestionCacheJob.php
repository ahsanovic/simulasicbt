<?php

namespace App\Jobs;

use App\Support\ExamQuestionCache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Admin "Panaskan Cache Soal": same work as `php artisan exam:warm`, run on the
 * queue so a large question bank cannot hit the web request timeout. Progress
 * is a small status record in the cache that the admin page polls.
 */
class WarmExamQuestionCacheJob implements ShouldQueue
{
    use Queueable;

    public const STATUS_KEY = 'exam:warm:status';

    public int $tries = 1;

    public int $timeout = 900;

    public function handle(): void
    {
        $started = microtime(true);
        $counts = ExamQuestionCache::warm();

        self::putStatus([
            'state' => 'done',
            'skd' => $counts['skd'],
            'skb' => $counts['skb'],
            'seconds' => round(microtime(true) - $started, 1),
            'finished_at' => now()->getTimestamp(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        self::putStatus([
            'state' => 'failed',
            'error' => mb_substr($exception->getMessage(), 0, 300),
            'finished_at' => now()->getTimestamp(),
        ]);
    }

    /** @return array{state: string, skd?: int, skb?: int, seconds?: float, error?: string, finished_at?: int, started_at?: int}|null */
    public static function status(): ?array
    {
        return Cache::get(self::STATUS_KEY);
    }

    public static function markQueued(): void
    {
        self::putStatus(['state' => 'running', 'started_at' => now()->getTimestamp()]);
    }

    private static function putStatus(array $status): void
    {
        Cache::put(self::STATUS_KEY, $status, ExamQuestionCache::WARM_TTL_SECONDS * 2);
    }
}
