<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The IDs of the active questions an exam may draw from (per SKD subject and
 * difficulty, per SKB jabatan), shared by every participant.
 *
 * Starting an exam used to pick questions with ORDER BY RAND(): MySQL read and
 * sorted the whole bank once per subject per participant, so hundreds of
 * participants pressing "Mulai" together meant hundreds of full sorts of the
 * same rows. Now the bank is read once into the cache and each participant's
 * random pick happens in PHP.
 *
 * The cache only speeds things up: callers re-check the picked IDs against the
 * database and fall back to the old query when the pool is stale, the feature
 * is switched off (EXAM_QUESTION_POOL=false) or the cache is unreachable.
 * Editing a question in the admin drops the pools (model events); bulk changes
 * that skip model events are bounded by the short fresh time.
 */
final class QuestionPool
{
    /** Seconds a pool is fresh, then seconds it may still be served while it is refreshed. */
    public const FRESH_SECONDS = 120;

    public const STALE_SECONDS = 600;

    /**
     * The cached IDs for $scope, or null when the pool cannot be used and the
     * caller must query the database itself.
     *
     * @param  'skd'|'skb'  $type
     * @param  Closure(): array<int, int>  $load
     * @return list<int>|null
     */
    public static function ids(string $type, string $scope, Closure $load): ?array
    {
        if (! config('exam.question_pool')) {
            return null;
        }

        try {
            $key = "question-pool:{$type}:v".self::version($type).":{$scope}";

            return array_map('intval', Cache::flexible($key, [self::FRESH_SECONDS, self::STALE_SECONDS], fn () => array_values($load())));
        } catch (Throwable $e) {
            Log::warning('Question pool unavailable, using the database', ['type' => $type, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * $count distinct IDs from $ids in random order (all of them, shuffled,
     * when there are not more than that).
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public static function sample(array $ids, int $count): array
    {
        if ($count >= count($ids)) {
            shuffle($ids);

            return $ids;
        }

        $picked = array_map(fn ($key) => $ids[$key], (array) array_rand($ids, $count));
        shuffle($picked);

        return $picked;
    }

    /**
     * Like ids(), but each question id keeps its group key (e.g. "material|difficulty"),
     * so sampleBalanced() can spread a draw over the groups.
     *
     * @param  'skd'|'skb'  $type
     * @param  Closure(): array<int, string>  $load  question id => group key
     * @return array<int, string>|null
     */
    public static function map(string $type, string $scope, Closure $load): ?array
    {
        if (! config('exam.question_pool')) {
            return null;
        }

        try {
            $key = "question-pool:{$type}:v".self::version($type).":{$scope}:map";
            $map = Cache::flexible($key, [self::FRESH_SECONDS, self::STALE_SECONDS], fn () => $load());

            return is_array($map) ? array_map('strval', $map) : null;
        } catch (Throwable $e) {
            Log::warning('Question pool unavailable, using the database', ['type' => $type, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * $count distinct ids where every group contributes in proportion to its
     * share of the bank (a group of 10 in a bank of 100 gives about a tenth of
     * the draw; fractions are rounded at random so the average is exact).
     * Ids in $avoid (questions the user already saw) are used last: first the
     * group quotas from unseen ids, then any unseen id, then seen ones.
     *
     * @param  array<int, string>  $groups  question id => group key
     * @param  list<int>  $avoid
     * @return list<int>
     */
    public static function sampleBalanced(array $groups, int $count, array $avoid = []): array
    {
        $all = array_keys($groups);
        $total = count($all);

        if ($count >= $total) {
            shuffle($all);

            return $all;
        }

        $seen = array_flip($avoid);
        $byGroup = [];
        foreach ($groups as $id => $group) {
            $byGroup[$group][] = $id;
        }

        $quota = [];
        $remainder = [];
        foreach ($byGroup as $group => $ids) {
            $exact = count($ids) * $count / $total;
            $quota[$group] = (int) floor($exact);
            $remainder[$group] = $exact - $quota[$group];
        }

        // Hand out the missing slots at random, weighted by the fractions.
        $missing = $count - array_sum($quota);
        $weighted = [];
        foreach ($remainder as $group => $fraction) {
            if ($fraction > 0) {
                $weighted[$group] = (mt_rand(1, mt_getrandmax()) / mt_getrandmax()) ** (1 / $fraction);
            }
        }
        arsort($weighted);
        foreach (array_slice(array_keys($weighted), 0, max(0, $missing)) as $group) {
            $quota[$group]++;
        }

        $picked = [];
        $leftUnseen = [];
        $leftSeen = [];
        foreach ($byGroup as $group => $ids) {
            shuffle($ids);
            $unseen = array_values(array_filter($ids, fn ($id) => ! isset($seen[$id])));
            $old = array_values(array_filter($ids, fn ($id) => isset($seen[$id])));

            $take = array_slice($unseen, 0, $quota[$group]);
            $picked = array_merge($picked, $take);
            $leftUnseen = array_merge($leftUnseen, array_slice($unseen, count($take)));
            $leftSeen = array_merge($leftSeen, $old);
        }

        $short = $count - count($picked);
        if ($short > 0) {
            shuffle($leftUnseen);
            $extra = array_slice($leftUnseen, 0, $short);
            $picked = array_merge($picked, $extra);

            $short -= count($extra);
            if ($short > 0) {
                shuffle($leftSeen);
                $picked = array_merge($picked, array_slice($leftSeen, 0, $short));
            }
        }

        shuffle($picked);

        return array_values(array_map('intval', $picked));
    }

    /** @param  'skd'|'skb'  $type */
    public static function bust(string $type): void
    {
        try {
            $key = "question-pool:{$type}:version";
            Cache::add($key, 1, now()->addDays(30));
            Cache::increment($key);
        } catch (Throwable) {
            // The cache is down: nothing is being served from it either.
        }
    }

    private static function version(string $type): int
    {
        return (int) Cache::get("question-pool:{$type}:version", 1);
    }
}
