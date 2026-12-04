<?php

namespace Tests\Unit;

use App\Support\TiuQuota;
use PHPUnit\Framework\TestCase;

class TiuQuotaTest extends TestCase
{
    /** @return array{0: array<int, string>, 1: array<int, string>} */
    private function bank(int $perSlug = 20, array $skip = []): array
    {
        $groups = [];
        $slugs = [];
        $id = 1;
        $materialId = 1;

        foreach (array_keys(TiuQuota::SLUGS) as $slug) {
            $slugs[$materialId] = $slug;

            if (! in_array($slug, $skip, true)) {
                for ($i = 0; $i < $perSlug; $i++) {
                    $groups[$id++] = $materialId.'|easy';
                }
            }

            $materialId++;
        }

        return [$groups, $slugs];
    }

    /** @param list<int> $ids */
    private function slugsOf(array $ids, array $groups, array $slugs): array
    {
        return array_map(fn ($id) => $slugs[(int) strtok($groups[$id], '|')], $ids);
    }

    public function test_quota_sums_to_35(): void
    {
        $this->assertSame(35, array_sum(TiuQuota::SLUGS));
    }

    public function test_follows_the_fixed_quota_and_order(): void
    {
        [$groups, $slugs] = $this->bank();
        $expected = [];
        foreach (TiuQuota::SLUGS as $slug => $n) {
            $expected = array_merge($expected, array_fill(0, $n, $slug));
        }

        for ($run = 0; $run < 20; $run++) {
            $picked = TiuQuota::pick($groups, $slugs, 35);

            $this->assertCount(35, array_unique($picked));
            $this->assertSame($expected, $this->slugsOf($picked, $groups, $slugs));
        }
    }

    public function test_questions_inside_a_submateri_are_random(): void
    {
        [$groups, $slugs] = $this->bank(30);
        $firsts = [];

        for ($run = 0; $run < 30; $run++) {
            $firsts[] = TiuQuota::pick($groups, $slugs, 35)[0];
        }

        $this->assertGreaterThan(5, count(array_unique($firsts)));
    }

    public function test_missing_submateri_is_filled_from_the_rest_and_still_35(): void
    {
        [$groups, $slugs] = $this->bank(20, ['silogisme']);
        $picked = TiuQuota::pick($groups, $slugs, 35);

        $this->assertCount(35, array_unique($picked));
        $this->assertNotContains('silogisme', $this->slugsOf($picked, $groups, $slugs));
    }

    public function test_questions_outside_the_slug_list_go_last(): void
    {
        [$groups, $slugs] = $this->bank(2); // 20 questions inside the listed slugs
        $slugs[99] = 'lain';
        for ($i = 0; $i < 30; $i++) {
            $groups[1000 + $i] = '99|easy';
        }

        $picked = TiuQuota::pick($groups, $slugs, 35);

        $this->assertCount(35, array_unique($picked));
        $tail = array_slice($this->slugsOf($picked, $groups, $slugs), -15);
        $this->assertSame(array_fill(0, 15, 'lain'), $tail);
    }

    public function test_seen_questions_are_used_last(): void
    {
        [$groups, $slugs] = $this->bank(8);
        $first = TiuQuota::pick($groups, $slugs, 35);
        $second = TiuQuota::pick($groups, $slugs, 35, $first);

        $this->assertSame([], array_intersect($first, $second));
    }
}
