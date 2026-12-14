<?php

namespace Tests\Unit;

use App\Sites\MetricFlattener;
use PHPUnit\Framework\TestCase;

class MetricFlattenerTest extends TestCase
{
    public function test_nested_numbers_become_dotted_keys(): void
    {
        $this->assertSame([
            'users.total' => 1520.0,
            'users.today' => 12.0,
            'revenue' => 99.5,
            'shop_open' => 1.0,
            'queue.size' => 7.0,
        ], MetricFlattener::flatten([
            'users' => ['total' => 1520, 'today' => 12],
            'revenue' => '99.5',
            'shop_open' => true,
            'name' => 'My shop',      // text is skipped
            'nothing' => null,        // null is skipped
            'latest' => [1, 2, 3],    // lists are skipped
            'queue' => ['size' => 7, 'names' => ['a', 'b']],
        ]));
    }

    public function test_keys_are_cleaned_and_depth_and_count_are_limited(): void
    {
        $this->assertSame(['orders_today' => 3.0], MetricFlattener::flatten(['orders today' => 3]));

        $deep = ['a' => ['b' => ['c' => ['d' => ['e' => ['f' => 1]]]]]];
        $this->assertSame([], MetricFlattener::flatten($deep));

        $many = array_combine(array_map(fn ($i) => "m{$i}", range(1, 300)), range(1, 300));
        $this->assertCount(200, MetricFlattener::flatten($many));
    }

    public function test_a_list_at_the_top_is_ignored(): void
    {
        $this->assertSame([], MetricFlattener::flatten([1, 2, 3]));
        $this->assertSame([], MetricFlattener::flatten('nope'));
    }
}
