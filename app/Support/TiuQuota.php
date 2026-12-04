<?php

namespace App\Support;

/**
 * TIU is drawn per sub-materi with a fixed number of questions each, and
 * shown in this order. Inside a sub-materi the questions are random.
 */
final class TiuQuota
{
    /** @var array<string, int> sub-materi slug => number of questions, in display order */
    public const SLUGS = [
        // Kemampuan Verbal
        'analogi-verbal' => 3,
        'silogisme' => 3,
        'analitis' => 3,
        // Kemampuan Numerik
        'berhitung' => 4,
        'deret-angka' => 4,
        'perbandingan-kuantitatif' => 3,
        'soal-cerita' => 3,
        // Kemampuan Figural
        'analogi-figural' => 4,
        'ketidaksamaan' => 4,
        'serial' => 4,
    ];

    /**
     * @param  array<int, string>  $groups  question id => "materialId|difficulty"
     * @param  array<int, string>  $slugByMaterialId  material id => slug
     * @param  list<int>  $avoid  questions already seen, used last
     * @return list<int> $count ids, in slug order
     */
    public static function pick(array $groups, array $slugByMaterialId, int $count, array $avoid = []): array
    {
        $order = array_flip(array_keys(self::SLUGS));
        $bySlug = [];

        foreach ($groups as $id => $group) {
            $slug = $slugByMaterialId[(int) strtok($group, '|')] ?? null;
            $bySlug[isset($order[$slug]) ? $slug : ''][$id] = $group;
        }

        $buckets = [];
        $taken = [];

        foreach (self::SLUGS as $slug => $quota) {
            $subset = $bySlug[$slug] ?? [];
            $ids = $subset === [] ? [] : QuestionPool::sampleBalanced($subset, min($quota, count($subset)), $avoid);

            $buckets[$order[$slug]] = $ids;
            $taken = array_merge($taken, $ids);
        }

        // A sub-materi with too few questions: fill from whatever is left of the TIU bank.
        $short = $count - count($taken);
        if ($short > 0) {
            $rest = array_diff_key($groups, array_flip($taken));
            $extra = $rest === [] ? [] : QuestionPool::sampleBalanced($rest, min($short, count($rest)), $avoid);

            foreach ($extra as $id) {
                $slug = $slugByMaterialId[(int) strtok($groups[$id], '|')] ?? null;
                $buckets[$order[$slug] ?? count($order)][] = $id;
            }
        }

        ksort($buckets);

        return array_values(array_map('intval', array_merge(...array_values($buckets))));
    }
}
