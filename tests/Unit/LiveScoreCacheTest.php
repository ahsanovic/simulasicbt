<?php

namespace Tests\Unit;

use App\Support\LiveScoreCache;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LiveScoreCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_board_is_built_once_until_the_snapshot_is_busted(): void
    {
        $builds = 0;
        $build = function () use (&$builds) {
            $builds++;

            return [['name' => 'A']];
        };

        $this->assertSame([['name' => 'A']], LiveScoreCache::remember(1, 'admin:1:skd', $build));
        $this->assertSame([['name' => 'A']], LiveScoreCache::remember(1, 'admin:1:skd', $build));
        $this->assertSame(1, $builds);

        LiveScoreCache::bust(1);
        LiveScoreCache::remember(1, 'admin:1:skd', $build);

        $this->assertSame(2, $builds);
    }

    public function test_an_empty_board_is_cached_too(): void
    {
        $builds = 0;
        $build = function () use (&$builds) {
            $builds++;

            return [];
        };

        LiveScoreCache::remember(2, 'public:all:skb', $build);
        LiveScoreCache::remember(2, 'public:all:skb', $build);

        $this->assertSame(1, $builds);
    }

    public function test_boards_of_different_events_do_not_share_a_snapshot(): void
    {
        LiveScoreCache::remember(3, 'public:all:skd', fn () => ['event 3']);

        $this->assertSame(['event 4'], LiveScoreCache::remember(4, 'public:all:skd', fn () => ['event 4']));
    }
}
