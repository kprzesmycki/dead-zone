<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Game\Support\Rng;
use PHPUnit\Framework\TestCase;

final class RngTest extends TestCase
{
    public function test_same_seed_gives_same_sequence(): void
    {
        $a = Rng::seeded(42);
        $b = Rng::seeded(42);

        for ($i = 0; $i < 50; $i++) {
            $this->assertSame($a->nextInt32(), $b->nextInt32());
        }
    }

    public function test_different_seeds_give_different_sequences(): void
    {
        $this->assertNotSame(Rng::seeded(1)->nextInt32(), Rng::seeded(2)->nextInt32());
    }

    public function test_known_values_for_seed_42(): void
    {
        $rng = Rng::seeded(42);
        $rolls = [];
        for ($i = 0; $i < 8; $i++) {
            $rolls[] = $rng->int(1, 6);
        }

        $this->assertSame([2, 1, 2, 1, 4, 1, 1, 5], $rolls);
        $this->assertSame(3310440901, $rng->state());
    }

    public function test_restore_continues_the_sequence_from_saved_state(): void
    {
        $original = Rng::seeded(42);
        $original->int(1, 6);

        $copy = Rng::restore($original->state());

        $this->assertSame(
            [$original->int(1, 1000), $original->int(1, 1000)],
            [$copy->int(1, 1000), $copy->int(1, 1000)],
        );
    }

    public function test_zero_state_does_not_get_stuck(): void
    {
        $rng = Rng::restore(0);

        $this->assertNotSame(0, $rng->state());
        $this->assertNotSame(0, $rng->nextInt32());
    }

    public function test_float_is_in_half_open_unit_interval(): void
    {
        $rng = Rng::seeded(11);

        for ($i = 0; $i < 10000; $i++) {
            $f = $rng->float();
            $this->assertGreaterThanOrEqual(0.0, $f);
            $this->assertLessThan(1.0, $f);
        }
    }

    public function test_int_is_inclusive_and_hits_every_value(): void
    {
        $rng = Rng::seeded(3);
        $seen = [];

        for ($i = 0; $i < 1000; $i++) {
            $seen[$rng->int(1, 6)] = true;
        }

        $values = array_keys($seen);
        sort($values);

        $this->assertSame([1, 2, 3, 4, 5, 6], $values);
    }

    public function test_int_with_invalid_range_returns_min_and_keeps_state(): void
    {
        $rng = Rng::seeded(9);
        $before = $rng->state();

        $this->assertSame(5, $rng->int(5, 5));
        $this->assertSame(8, $rng->int(8, 3));
        $this->assertSame($before, $rng->state());
    }

    public function test_chance_extremes(): void
    {
        $rng = Rng::seeded(4);

        for ($i = 0; $i < 500; $i++) {
            $this->assertFalse($rng->chance(0.0));
            $this->assertTrue($rng->chance(1.0));
        }
    }

    public function test_chance_is_close_to_given_probability(): void
    {
        $rng = Rng::seeded(1);
        $hits = 0;

        for ($i = 0; $i < 10000; $i++) {
            $hits += $rng->chance(0.3) ? 1 : 0;
        }

        $this->assertGreaterThan(2850, $hits);
        $this->assertLessThan(3150, $hits);
    }

    public function test_pick_returns_an_element_even_with_gaps_in_keys(): void
    {
        $rng = Rng::seeded(2);

        for ($i = 0; $i < 50; $i++) {
            $this->assertContains($rng->pick([10 => 'a', 20 => 'b', 30 => 'c']), ['a', 'b', 'c']);
        }
    }

    public function test_weighted_respects_weights_and_never_picks_zero(): void
    {
        $rng = Rng::seeded(5);
        $counts = ['a' => 0, 'b' => 0, 'c' => 0];

        for ($i = 0; $i < 6000; $i++) {
            $counts[$rng->weighted(['a' => 5, 'b' => 1, 'c' => 0])]++;
        }

        $this->assertSame(0, $counts['c']);
        $this->assertGreaterThan(4800, $counts['a']);
        $this->assertLessThan(5200, $counts['a']);
        $this->assertGreaterThan(800, $counts['b']);
        $this->assertLessThan(1200, $counts['b']);
    }

    public function test_weighted_with_only_zero_weights_returns_first_key(): void
    {
        $this->assertSame('q', Rng::seeded(1)->weighted(['q' => 0, 'w' => 0]));
    }

    public function test_shuffle_keeps_elements_does_not_mutate_input_and_returns_list(): void
    {
        $input = ['x' => 1, 'y' => 2, 'z' => 3, 'w' => 4];

        $result = Rng::seeded(7)->shuffle($input);

        $this->assertSame(['x' => 1, 'y' => 2, 'z' => 3, 'w' => 4], $input);
        $this->assertTrue(array_is_list($result));

        sort($result);
        $this->assertSame([1, 2, 3, 4], $result);
    }

    public function test_shuffle_is_deterministic_for_same_seed(): void
    {
        $items = range(1, 10);

        $this->assertSame(Rng::seeded(7)->shuffle($items), Rng::seeded(7)->shuffle($items));
    }
}
