<?php

namespace Tests\Unit;

use App\Support\QuestionPool;
use PHPUnit\Framework\TestCase;

class QuestionPoolBalancedTest extends TestCase
{
    /** @return array<int, string> */
    private function bank(array $sizes): array
    {
        $groups = [];
        $id = 1;
        foreach ($sizes as $group => $size) {
            for ($i = 0; $i < $size; $i++) {
                $groups[$id++] = $group;
            }
        }

        return $groups;
    }

    public function test_quota_is_proportional_to_group_size(): void
    {
        $bank = $this->bank(['A' => 60, 'B' => 30, 'C' => 10]);

        for ($run = 0; $run < 50; $run++) {
            $picked = QuestionPool::sampleBalanced($bank, 30);

            $this->assertCount(30, array_unique($picked));
            $counts = array_count_values(array_map(fn ($id) => $bank[$id], $picked));
            $this->assertSame(['A' => 18, 'B' => 9, 'C' => 3], [
                'A' => $counts['A'], 'B' => $counts['B'], 'C' => $counts['C'],
            ]);
        }
    }

    public function test_fractional_quota_averages_out(): void
    {
        $bank = $this->bank(['A' => 7, 'B' => 3]); // count 5 -> 3.5 / 1.5
        $a = 0;
        $runs = 2000;

        for ($run = 0; $run < $runs; $run++) {
            $picked = QuestionPool::sampleBalanced($bank, 5);
            $this->assertCount(5, array_unique($picked));
            $a += count(array_filter($picked, fn ($id) => $bank[$id] === 'A'));
        }

        $this->assertEqualsWithDelta(3.5, $a / $runs, 0.15);
    }

    public function test_small_group_never_overfilled(): void
    {
        $bank = $this->bank(['A' => 99, 'D' => 1]);

        for ($run = 0; $run < 100; $run++) {
            $picked = QuestionPool::sampleBalanced($bank, 30);
            $this->assertLessThanOrEqual(1, count(array_filter($picked, fn ($id) => $bank[$id] === 'D')));
            $this->assertCount(30, array_unique($picked));
        }
    }

    public function test_avoided_ids_are_used_last(): void
    {
        $bank = $this->bank(['A' => 40, 'B' => 20]);
        $avoid = array_slice(array_keys($bank), 0, 20);

        for ($run = 0; $run < 50; $run++) {
            $picked = QuestionPool::sampleBalanced($bank, 30, $avoid);
            $this->assertSame([], array_intersect($picked, $avoid));
            $this->assertCount(30, array_unique($picked));
        }
    }

    public function test_no_repeat_when_bank_is_twice_the_need_even_with_small_groups(): void
    {
        $bank = $this->bank(['A' => 20, 'B' => 21, 'C' => 3, 'D' => 16]); // 60, need 30

        for ($run = 0; $run < 100; $run++) {
            $first = QuestionPool::sampleBalanced($bank, 30);
            $second = QuestionPool::sampleBalanced($bank, 30, $first);
            $this->assertSame([], array_intersect($first, $second));
        }
    }

    public function test_falls_back_to_avoided_when_unseen_not_enough(): void
    {
        $bank = $this->bank(['A' => 40]);
        $avoid = array_slice(array_keys($bank), 0, 20);

        $picked = QuestionPool::sampleBalanced($bank, 30, $avoid);

        $this->assertCount(30, array_unique($picked));
        $this->assertCount(20, array_diff($picked, $avoid));
        $this->assertCount(10, array_intersect($picked, $avoid));
    }

    public function test_count_equal_to_bank_returns_everything(): void
    {
        $bank = $this->bank(['A' => 5, 'B' => 5]);
        $picked = QuestionPool::sampleBalanced($bank, 10, [1, 2, 3]);

        $this->assertEqualsCanonicalizing(array_keys($bank), $picked);
    }
}
