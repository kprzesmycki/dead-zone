<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Game\Domain\Ops;
use App\Game\Support\Rng;
use PHPUnit\Framework\TestCase;

final class OpsTest extends TestCase
{
    /** Minimalny stan gry potrzebny metodom Ops. */
    private function state(array $overrides = []): array
    {
        return array_replace_recursive([
            'day' => 5,
            'next_id' => 1,
            'journal' => [],
            'today' => [],
            'humanity' => 50,
            'relations' => ['player' => []],
            'settlement' => [
                'resources' => ['food' => 10, 'materials' => 30],
                'buildings' => [],
            ],
            'survivors' => [],
        ], $overrides);
    }

    /** Pojedynczy ocalały z domyślnymi wartościami; wybrane pola można nadpisać. */
    private function survivor(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Marek',
            'female' => false,
            'alive' => true,
            'away' => false,
            'task' => 'guard',
            'hp' => 100,
            'stress' => 10,
            'traits' => [],
            'skills' => ['combat' => 3],
            'infected_in' => null,
        ], $overrides);
    }

    // ---------- magazyn ----------

    public function test_cap_grows_with_storage_level(): void
    {
        $this->assertSame(150, Ops::cap($this->state()));
        $this->assertSame(350, Ops::cap($this->state(['settlement' => ['buildings' => ['storage' => 2]]])));
    }

    public function test_building_returns_level_or_zero(): void
    {
        $s = $this->state(['settlement' => ['buildings' => ['palisade' => 3]]]);

        $this->assertSame(3, Ops::building($s, 'palisade'));
        $this->assertSame(0, Ops::building($s, 'radio'));
    }

    public function test_add_puts_resource_into_storage(): void
    {
        $s = $this->state();

        $this->assertSame(5, Ops::add($s, 'food', 5));
        $this->assertSame(15, $s['settlement']['resources']['food']);
    }

    public function test_add_respects_the_cap_and_returns_what_fit(): void
    {
        $s = $this->state();

        $this->assertSame(140, Ops::add($s, 'food', 500));
        $this->assertSame(150, $s['settlement']['resources']['food']);
        $this->assertSame(0, Ops::add($s, 'food', 10));
    }

    public function test_add_ignores_non_positive_amounts_and_creates_missing_resource(): void
    {
        $s = $this->state();

        $this->assertSame(0, Ops::add($s, 'food', 0));
        $this->assertSame(0, Ops::add($s, 'food', -5));
        $this->assertSame(10, $s['settlement']['resources']['food']);

        $this->assertSame(4, Ops::add($s, 'fuel', 4));
        $this->assertSame(4, $s['settlement']['resources']['fuel']);
    }

    public function test_take_removes_resource_and_never_goes_below_zero(): void
    {
        $s = $this->state();

        $this->assertSame(4, Ops::take($s, 'food', 4));
        $this->assertSame(6, $s['settlement']['resources']['food']);

        $this->assertSame(6, Ops::take($s, 'food', 1000));
        $this->assertSame(0, $s['settlement']['resources']['food']);
    }

    public function test_take_ignores_negative_amounts_and_missing_resources(): void
    {
        $s = $this->state();

        $this->assertSame(0, Ops::take($s, 'food', -3));
        $this->assertSame(10, $s['settlement']['resources']['food']);
        $this->assertSame(0, Ops::take($s, 'fuel', 5));
    }

    public function test_can_afford_checks_the_whole_cost(): void
    {
        $s = $this->state();

        $this->assertTrue(Ops::canAfford($s, ['materials' => 25]));
        $this->assertTrue(Ops::canAfford($s, ['materials' => 30, 'food' => 10]));
        $this->assertFalse(Ops::canAfford($s, ['materials' => 31]));
        $this->assertFalse(Ops::canAfford($s, ['materials' => 10, 'fuel' => 1]));
    }

    public function test_pay_subtracts_every_item_of_the_cost(): void
    {
        $s = $this->state();

        Ops::pay($s, ['materials' => 25, 'food' => 4]);

        $this->assertSame(5, $s['settlement']['resources']['materials']);
        $this->assertSame(6, $s['settlement']['resources']['food']);
    }

    // ---------- identyfikatory i dziennik ----------

    public function test_next_id_returns_consecutive_numbers(): void
    {
        $s = $this->state();

        $this->assertSame(1, Ops::nextId($s));
        $this->assertSame(2, Ops::nextId($s));
        $this->assertSame(3, $s['next_id']);
    }

    public function test_log_appends_an_entry_with_current_day(): void
    {
        $s = $this->state();

        Ops::log($s, 'system', 'info', 'Test');

        $this->assertSame(
            [['day' => 5, 'channel' => 'system', 'level' => 'info', 'message' => 'Test']],
            $s['journal'],
        );
    }

    public function test_news_always_logs_with_radio(): void
    {
        $s = $this->state(['settlement' => ['buildings' => ['radio' => 1]]]);

        Ops::news($s, Rng::seeded(1), 'Wilki szykują rajd.');

        $this->assertCount(1, $s['journal']);
        $this->assertSame('faction', $s['journal'][0]['channel']);
        $this->assertSame('Wilki szykują rajd.', $s['journal'][0]['message']);
    }

    public function test_news_without_radio_is_only_a_rumour_sometimes(): void
    {
        // Seed 3 daje trafienie szansy 20%, seed 1 nie daje.
        $lucky = $this->state();
        Ops::news($lucky, Rng::seeded(3), 'Wilki szykują rajd.');
        $this->assertCount(1, $lucky['journal']);
        $this->assertSame('Plotka (niepewna): Wilki szykują rajd.', $lucky['journal'][0]['message']);

        $unlucky = $this->state();
        Ops::news($unlucky, Rng::seeded(1), 'Wilki szykują rajd.');
        $this->assertCount(0, $unlucky['journal']);
    }

    public function test_news_without_radio_leaks_about_one_in_five(): void
    {
        $s = $this->state();
        $rng = Rng::seeded(1);

        for ($i = 0; $i < 1000; $i++) {
            Ops::news($s, $rng, 'x');
        }

        $this->assertGreaterThan(150, count($s['journal']));
        $this->assertLessThan(250, count($s['journal']));
    }

    // ---------- ocaleli ----------

    public function test_alive_and_present_filter_survivors_and_keep_ids(): void
    {
        $s = $this->state(['survivors' => [
            1 => $this->survivor(['name' => 'A']),
            2 => $this->survivor(['name' => 'B', 'away' => true]),
            3 => $this->survivor(['name' => 'C', 'alive' => false]),
        ]]);

        $this->assertSame([1, 2], array_keys(Ops::alive($s)));
        $this->assertSame([1], array_keys(Ops::present($s)));
    }

    public function test_g_picks_the_form_by_gender(): void
    {
        $this->assertSame('zginął', Ops::g($this->survivor(), 'zginął', 'zginęła'));
        $this->assertSame('zginęła', Ops::g($this->survivor(['female' => true]), 'zginął', 'zginęła'));
        $this->assertSame('zginął', Ops::g(['name' => 'X'], 'zginął', 'zginęła'));
    }

    public function test_max_hp_is_lower_for_sickly(): void
    {
        $this->assertSame(100, Ops::maxHp($this->survivor()));
        $this->assertSame(70, Ops::maxHp($this->survivor(['traits' => ['sickly']])));
    }

    public function test_eff_skill_adds_trait_bonuses(): void
    {
        $this->assertSame(3, Ops::effSkill($this->survivor(), 'combat'));
        $this->assertSame(5, Ops::effSkill($this->survivor(['traits' => ['veteran']]), 'combat'));
        $this->assertSame(0, Ops::effSkill($this->survivor(), 'stealth'));
    }

    public function test_eff_skill_has_penalties_for_wounds_and_stress(): void
    {
        $this->assertSame(2, Ops::effSkill($this->survivor(['hp' => 39]), 'combat'));
        $this->assertSame(3, Ops::effSkill($this->survivor(['hp' => 40]), 'combat'));
        $this->assertSame(2, Ops::effSkill($this->survivor(['stress' => 71]), 'combat'));
        $this->assertSame(1, Ops::effSkill($this->survivor(['hp' => 10, 'stress' => 90]), 'combat'));
    }

    public function test_eff_skill_is_clamped_between_zero_and_eight(): void
    {
        $this->assertSame(0, Ops::effSkill($this->survivor(['skills' => ['combat' => 0], 'traits' => ['coward']]), 'combat'));
        $this->assertSame(8, Ops::effSkill($this->survivor(['skills' => ['combat' => 9]]), 'combat'));
    }

    public function test_stress_mult_multiplies_trait_multipliers(): void
    {
        $this->assertEqualsWithDelta(1.0, Ops::stressMult($this->survivor()), 0.0001);
        $this->assertEqualsWithDelta(0.8, Ops::stressMult($this->survivor(['traits' => ['veteran']])), 0.0001);
        $this->assertEqualsWithDelta(1.12, Ops::stressMult($this->survivor(['traits' => ['veteran', 'coward']])), 0.0001);
    }

    public function test_add_stress_scales_by_traits_and_clamps(): void
    {
        $s = $this->state(['survivors' => [
            1 => $this->survivor(['stress' => 10, 'traits' => ['veteran']]),
            2 => $this->survivor(['stress' => 95]),
            3 => $this->survivor(['stress' => 5]),
        ]]);

        Ops::addStress($s, 1, 10);
        Ops::addStress($s, 2, 30);
        Ops::addStress($s, 3, -20);

        $this->assertSame(18, $s['survivors'][1]['stress']);
        $this->assertSame(100, $s['survivors'][2]['stress']);
        $this->assertSame(0, $s['survivors'][3]['stress']);
    }

    // ---------- obrażenia i śmierć ----------

    public function test_damage_reduces_hp_without_killing(): void
    {
        $s = $this->state(['survivors' => [1 => $this->survivor()]]);

        $this->assertFalse(Ops::damage($s, 1, 30, 'rany'));
        $this->assertSame(70, $s['survivors'][1]['hp']);
        $this->assertTrue($s['survivors'][1]['alive']);
    }

    public function test_damage_kills_at_zero_hp_or_below(): void
    {
        $s = $this->state(['survivors' => [
            1 => $this->survivor(),
            2 => $this->survivor(['name' => 'Ola']),
        ]]);

        $this->assertTrue(Ops::damage($s, 1, 100, 'rany po walce'));
        $this->assertTrue(Ops::damage($s, 2, 500, 'wybuch'));
        $this->assertFalse($s['survivors'][1]['alive']);
        $this->assertFalse($s['survivors'][2]['alive']);
    }

    public function test_kill_resets_state_counts_the_death_and_logs_it(): void
    {
        $s = $this->state(['survivors' => [
            1 => $this->survivor(['away' => true, 'task' => 'guard', 'infected_in' => 2]),
        ]]);

        Ops::kill($s, 1, 'głód');

        $sv = $s['survivors'][1];
        $this->assertFalse($sv['alive']);
        $this->assertFalse($sv['away']);
        $this->assertSame(0, $sv['hp']);
        $this->assertSame('rest', $sv['task']);
        $this->assertNull($sv['infected_in']);
        $this->assertSame(1, $s['today']['deaths']);
        $this->assertSame('Marek: głód', $s['journal'][0]['message']);
        $this->assertSame('death', $s['journal'][0]['level']);
    }

    public function test_kill_does_not_count_the_same_death_twice(): void
    {
        $s = $this->state(['survivors' => [1 => $this->survivor()]]);

        Ops::kill($s, 1, 'głód');
        Ops::kill($s, 1, 'rajd');

        $this->assertSame(1, $s['today']['deaths']);
        $this->assertCount(1, $s['journal']);
    }

    // ---------- relacje i człowieczeństwo ----------

    public function test_shift_relation_changes_and_clamps(): void
    {
        $s = $this->state();

        Ops::shiftRelation($s, 'wolves', -30);
        $this->assertSame(-30, $s['relations']['player']['wolves']);

        Ops::shiftRelation($s, 'wolves', -500);
        $this->assertSame(-100, $s['relations']['player']['wolves']);

        Ops::shiftRelation($s, 'caravan', 500);
        $this->assertSame(100, $s['relations']['player']['caravan']);
    }

    public function test_shift_humanity_changes_and_clamps(): void
    {
        $s = $this->state();

        Ops::shiftHumanity($s, 20);
        $this->assertSame(70, $s['humanity']);

        Ops::shiftHumanity($s, 500);
        $this->assertSame(100, $s['humanity']);

        Ops::shiftHumanity($s, -500);
        $this->assertSame(0, $s['humanity']);
    }

    // ---------- obrona ----------

    public function test_guards_are_present_healthy_survivors_on_guard_duty(): void
    {
        $s = $this->state(['survivors' => [
            1 => $this->survivor(),
            2 => $this->survivor(['task' => 'farm']),
            3 => $this->survivor(['hp' => 30]),
            4 => $this->survivor(['hp' => 31]),
            5 => $this->survivor(['away' => true]),
            6 => $this->survivor(['alive' => false]),
        ]]);

        $this->assertSame([1, 4], array_keys(Ops::guards($s)));
    }

    public function test_defense_sums_buildings_and_guards(): void
    {
        $this->assertSame(0.0, Ops::defense($this->state()));

        $s = $this->state([
            'settlement' => ['buildings' => ['palisade' => 2, 'watchtower' => 1]],
            'survivors' => [1 => $this->survivor()],
        ]);

        // palisada 2*6 + wieża 1*4 + strażnik (walka 3 + 1) * 3 = 28
        $this->assertSame(28.0, Ops::defense($s));
    }
}
