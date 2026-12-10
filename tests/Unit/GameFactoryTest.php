<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Game\Data\Definitions as D;
use App\Game\Domain\GameFactory;
use App\Game\Support\Rng;
use PHPUnit\Framework\TestCase;

final class GameFactoryTest extends TestCase
{
    public function test_same_seed_creates_identical_games(): void
    {
        $this->assertSame(GameFactory::create(42), GameFactory::create(42));
    }

    public function test_different_seeds_create_different_games(): void
    {
        $a = GameFactory::create(1);
        $b = GameFactory::create(2);

        $this->assertNotSame($a['locations'], $b['locations']);
        $this->assertNotSame($a['survivors'], $b['survivors']);
    }

    public function test_initial_state_basics(): void
    {
        $s = GameFactory::create(42, 'Twierdza');

        $this->assertSame(1, $s['day']);
        $this->assertSame('autumn', $s['season']);
        $this->assertSame('running', $s['status']);
        $this->assertSame(42, $s['seed']);
        $this->assertSame(50, $s['humanity']);
        $this->assertSame('Twierdza', $s['settlement']['name']);
        $this->assertSame(D::START_RESOURCES, $s['settlement']['resources']);
        $this->assertNull($s['expedition']);
    }

    public function test_starting_buildings_follow_definitions(): void
    {
        $buildings = GameFactory::create(42)['settlement']['buildings'];

        $this->assertSame(array_keys(D::BUILDINGS), array_keys($buildings));
        $this->assertSame(1, $buildings['farm']);
        $this->assertSame(1, $buildings['filter']);
        $this->assertSame(1, $buildings['palisade']);
        $this->assertSame(0, $buildings['radio']);
        $this->assertSame(0, $buildings['storage']);
    }

    public function test_saved_rng_state_is_present_and_restorable(): void
    {
        $s = GameFactory::create(42);

        $this->assertGreaterThan(0, $s['rng']);
        $this->assertSame($s['rng'], Rng::restore($s['rng'])->state());
    }

    public function test_game_starts_with_six_survivors_and_a_welcome_entry(): void
    {
        $s = GameFactory::create(42);

        $this->assertSame([1, 2, 3, 4, 5, 6], array_keys($s['survivors']));
        $this->assertSame(7, $s['next_id']);
        $this->assertCount(1, $s['journal']);
        $this->assertSame('system', $s['journal'][0]['channel']);
    }

    public function test_first_five_survivors_have_fixed_roles(): void
    {
        $roles = array_column(GameFactory::create(42)['survivors'], 'role');

        $this->assertSame(['scout', 'soldier', 'medic', 'mechanic', 'farmer'], array_slice($roles, 0, 5));
        $this->assertContains($roles[5], array_keys(D::ROLES));
    }

    public function test_survivors_are_valid(): void
    {
        foreach ([1, 2, 3, 42, 99] as $seed) {
            foreach (GameFactory::create($seed)['survivors'] as $sv) {
                $this->assertTrue($sv['alive']);
                $this->assertFalse($sv['away']);
                $this->assertSame(D::ROLES[$sv['role']]['task'], $sv['task']);
                $this->assertSame(array_keys(D::ROLES[$sv['role']]['skills']), array_keys($sv['skills']));
                $this->assertGreaterThanOrEqual(1, count($sv['traits']));
                $this->assertLessThanOrEqual(2, count($sv['traits']));
                $this->assertSame($sv['traits'], array_values(array_unique($sv['traits'])));
                $this->assertGreaterThanOrEqual(0, $sv['stress']);
                $this->assertLessThanOrEqual(10, $sv['stress']);
                foreach ($sv['skills'] as $level) {
                    $this->assertLessThanOrEqual(5, $level);
                }
            }
        }
    }

    public function test_starting_hp_respects_sickly_trait(): void
    {
        foreach ([1, 2, 3, 42, 99] as $seed) {
            foreach (GameFactory::create($seed)['survivors'] as $sv) {
                $this->assertSame(in_array('sickly', $sv['traits'], true) ? 70 : 100, $sv['hp']);
            }
        }
    }

    public function test_starting_survivors_have_distinct_first_names(): void
    {
        foreach ([1, 2, 3, 42, 99] as $seed) {
            $firsts = array_map(
                fn (array $sv) => explode(' ', $sv['name'])[0],
                GameFactory::create($seed)['survivors'],
            );

            $this->assertSame(count($firsts), count(array_unique($firsts)));
        }
    }

    public function test_new_survivor_takes_the_only_free_first_name_and_gets_next_id(): void
    {
        $s = GameFactory::create(42);
        $s['survivors'] = [];
        foreach (array_diff(D::FIRST_NAMES, ['Natalia']) as $i => $first) {
            $s['survivors'][100 + $i] = ['name' => $first . ' „Test”'];
        }
        $s['next_id'] = 200;

        $sv = GameFactory::newSurvivor($s, Rng::seeded(1), 'medic');

        $this->assertSame(200, $sv['id']);
        $this->assertSame(201, $s['next_id']);
        $this->assertTrue(str_starts_with($sv['name'], 'Natalia '));
        $this->assertTrue($sv['female']);
        $this->assertSame('medic', $sv['role']);
        $this->assertArrayNotHasKey(200, $s['survivors']);
    }

    public function test_gender_flag_follows_first_name(): void
    {
        $females = 0;
        $males = 0;

        foreach (range(1, 30) as $seed) {
            foreach (GameFactory::create($seed)['survivors'] as $sv) {
                $first = explode(' ', $sv['name'])[0];
                $expected = str_ends_with($first, 'a') && $first !== 'Kuba';
                $this->assertSame($expected, $sv['female']);
                $sv['female'] ? $females++ : $males++;
            }
        }

        $this->assertGreaterThan(0, $females);
        $this->assertGreaterThan(0, $males);
    }

    public function test_factions_and_player_relations(): void
    {
        $s = GameFactory::create(42);

        $this->assertSame(array_keys(D::FACTIONS), array_keys($s['factions']));
        foreach (D::FACTIONS as $key => $def) {
            $this->assertSame($def['rel'], $s['relations']['player'][$key]);
            $this->assertSame($def['strength'], $s['factions'][$key]['strength']);
            $this->assertTrue($s['factions'][$key]['active']);
            $this->assertSame(-99, $s['factions'][$key]['last']['raid']);
        }
    }

    public function test_faction_relations_are_symmetric_and_match_definitions(): void
    {
        $rel = GameFactory::create(42)['relations']['factions'];

        foreach (array_keys(D::FACTIONS) as $a) {
            foreach (array_keys(D::FACTIONS) as $b) {
                $this->assertSame($rel[$a][$b], $rel[$b][$a]);
            }
        }
        $this->assertSame(-50, $rel['garrison']['wolves']);
        $this->assertSame(20, $rel['caravan']['hope']);
        $this->assertSame(0, $rel['garrison']['garrison']);
    }

    public function test_map_has_every_location_type_plus_three_extras(): void
    {
        foreach ([1, 2, 3, 42, 99] as $seed) {
            $locations = GameFactory::create($seed)['locations'];
            $types = array_column($locations, 'type');

            $this->assertCount(count(D::LOCATION_TYPES) + 3, $locations);
            foreach (array_keys(D::LOCATION_TYPES) as $type) {
                $this->assertContains($type, $types);
            }
        }
    }

    public function test_locations_are_valid(): void
    {
        foreach ([1, 2, 3, 42, 99] as $seed) {
            foreach (GameFactory::create($seed)['locations'] as $key => $loc) {
                $this->assertSame($key, $loc['key']);
                $this->assertGreaterThanOrEqual(12.0, hypot($loc['x'] - 50, $loc['y'] - 50));
                $this->assertGreaterThanOrEqual(1, $loc['days']);
                $this->assertLessThanOrEqual(3, $loc['days']);
                $this->assertContains($loc['name'], D::LOCATION_TYPES[$loc['type']]['names']);
                $this->assertSame(
                    D::LOCATION_TYPES[$loc['type']]['danger'] + ($loc['days'] >= 3 ? 1 : 0),
                    $loc['danger'],
                );
                $this->assertSame(D::LOCATION_TYPES[$loc['type']]['zone'], $loc['zone']);
                $this->assertSame(0, $loc['visits']);
            }
        }
    }

    public function test_factions_control_the_location_types_from_definitions(): void
    {
        foreach ([1, 2, 3, 42, 99] as $seed) {
            $locations = GameFactory::create($seed)['locations'];

            foreach (D::FACTIONS as $fk => $def) {
                foreach ($def['controls'] as $type) {
                    $controlled = array_filter(
                        $locations,
                        fn (array $l) => $l['type'] === $type && $l['control'] === $fk,
                    );
                    $this->assertCount(1, $controlled, "$fk powinna kontrolować dokładnie jedną lokację typu $type");
                }
            }
        }
    }

    public function test_state_survives_a_json_roundtrip(): void
    {
        $s = GameFactory::create(42);

        // assertEquals (luźne), bo json_encode zamienia 5.0 na 5; wartości pozostają równe.
        $this->assertEquals($s, json_decode(json_encode($s), true));
    }
}
