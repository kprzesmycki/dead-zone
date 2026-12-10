<?php

declare(strict_types=1);

namespace App\Game\Domain;

use App\Game\Data\Definitions as D;
use App\Game\Support\Rng;

/**
 * Tworzy nową grę: osadę, ocalałych, frakcje i mapę strefy wygenerowane z seeda.
 *
 * Ten sam seed zawsze daje tę samą grę (ci sami ocalali, ta sama mapa), bo cała losowość
 * pochodzi z deterministycznego Rng. Wynikiem jest zwykła tablica, którą zapisujemy jako JSON.
 */
final class GameFactory
{
    /**
     * Buduje stan startowy nowej gry.
     *
     * @param int    $seed           liczba, z której wynika cała losowość gry
     * @param string $settlementName nazwa osady pokazywana graczowi
     * @return array pełny stan gry gotowy do zapisu
     */
    public static function create(int $seed, string $settlementName = 'Schron'): array
    {
        $rng = Rng::seeded($seed);

        // Wszystkie budynki zaczynają od poziomu 0, a potem nadajemy poziomy startowe.
        $buildings = array_fill_keys(array_keys(D::BUILDINGS), 0);
        foreach (D::START_BUILDINGS as $k => $lvl) {
            $buildings[$k] = $lvl;
        }

        $s = [
            'schema' => 1,              // wersja formatu zapisu (przyda się przy migracji starych zapisów)
            'seed' => $seed,
            'rng' => 0,                 // stan generatora, uzupełniany na końcu tej metody
            'day' => 1,
            'season' => 'autumn',
            'status' => 'running',      // running, won lub lost
            'next_id' => 1,             // licznik identyfikatorów (patrz Ops::nextId)
            'humanity' => 50,
            'settlement' => [
                'name' => $settlementName,
                'resources' => D::START_RESOURCES,
                'morale' => 60,
                'threat' => 5.0,        // poziom zagrożenia, który rośnie z czasem
                'buildings' => $buildings,
                'construction' => null, // aktualnie budowany obiekt
            ],
            'survivors' => [],
            'factions' => [],
            'relations' => ['player' => [], 'factions' => []],
            'locations' => [],
            'incoming' => [],           // zapowiedziane ataki i wizyty
            'decisions' => [],          // decyzje czekające na gracza (np. danina)
            'market' => null,
            'expedition' => null,       // trwająca wyprawa
            'last_expedition' => null,
            'today' => ['deaths' => 0, 'food_ok' => true, 'water_ok' => true, 'fuel_ok' => true, 'morale_hit' => 0],
            'journal' => [],
        ];

        // Pięć ról na stałe (po jednej każdego rodzaju) i szósta losowa.
        $roles = ['scout', 'soldier', 'medic', 'mechanic', 'farmer', $rng->pick(array_keys(D::ROLES))];
        foreach ($roles as $role) {
            $sv = self::newSurvivor($s, $rng, $role);
            $s['survivors'][$sv['id']] = $sv;
        }

        self::makeFactions($s);
        self::makeLocations($s, $rng);

        Ops::log($s, 'system', 'info', "Dzień 1. {$settlementName} liczy sześć osób. Zbliża się zima. Przygotujcie się.");
        $s['rng'] = $rng->state();

        return $s;
    }

    /**
     * Tworzy ocalałego. Nie dodaje go do osady, tylko pobiera dla niego id ze stanu;
     * wstawienie do $s['survivors'] należy do wołającego (np. przy rekrutacji na wyprawie).
     *
     * @param string|null $role klucz roli z Definitions::ROLES albo null dla losowej
     * @return array dane nowego ocalałego
     */
    public static function newSurvivor(array &$s, Rng $rng, ?string $role = null): array
    {
        $role ??= (string) $rng->pick(array_keys(D::ROLES));
        $roleDef = D::ROLES[$role];

        // Imię: wybieramy takie, którego jeszcze nikt w osadzie (ani wśród rekrutów) nie nosi.
        // Gdy wszystkie są zajęte, dopuszczamy powtórzenia.
        $used = array_map(fn (array $sv) => explode(' ', $sv['name'])[0], $s['survivors']);
        foreach ($s['expedition']['recruits'] ?? [] as $r) {
            $used[] = explode(' ', $r['name'])[0];
        }
        $free = array_values(array_diff(D::FIRST_NAMES, $used)) ?: D::FIRST_NAMES;
        $first = (string) $rng->pick($free);
        $name = $first . ' „' . $rng->pick(D::NICKNAMES) . '”';

        // Umiejętności z roli, każda z 35% szansą na +1 (maksymalnie 5).
        $skills = [];
        foreach ($roleDef['skills'] as $skill => $base) {
            $skills[$skill] = min(5, $base + ($rng->chance(0.35) ? 1 : 0));
        }

        // Jedna cecha na pewno, a z 30% szansą druga, różna od pierwszej.
        $traitKeys = array_keys(D::TRAITS);
        $traits = [(string) $rng->pick($traitKeys)];
        if ($rng->chance(0.3)) {
            $second = (string) $rng->pick(array_diff($traitKeys, $traits));
            $traits[] = $second;
        }

        $sv = [
            'id' => Ops::nextId($s),
            'name' => $name,
            // Płeć wynika z imienia: końcówka „a” oznacza kobietę, z wyjątkiem imienia Kuba.
            'female' => str_ends_with($first, 'a') && $first !== 'Kuba',
            'role' => $role,
            'role_name' => $roleDef['name'],
            'traits' => $traits,
            'skills' => $skills,
            'hp' => 100,
            'stress' => $rng->int(0, 10),
            'alive' => true,
            'away' => false,            // true, gdy jest na wyprawie
            'left' => false,            // true, gdy odszedł z osady (dezercja)
            'task' => $roleDef['task'],
            'infected_in' => null,      // za ile dni się zmieni, jeśli jest zakażony
        ];
        // Zdrowie startowe zależy od cech (np. Chorowity ma mniej), więc liczymy je na końcu.
        $sv['hp'] = Ops::maxHp($sv);

        return $sv;
    }

    /**
     * Zapełnia stan frakcjami oraz macierzami relacji: gracz z frakcjami
     * i każdej frakcji z każdą inną (symetrycznie).
     */
    private static function makeFactions(array &$s): void
    {
        $keys = array_keys(D::FACTIONS);
        foreach (D::FACTIONS as $k => $def) {
            $s['factions'][$k] = [
                'name' => $def['name'],
                'strength' => $def['strength'],
                'supplies' => $def['supplies'],
                'active' => true,
                // Dzień ostatniej akcji danego typu; -99 oznacza „nigdy”, więc nie blokuje odpoczynku między akcjami.
                'last' => ['raid' => -99, 'tribute' => -99, 'trade' => -99],
            ];
            $s['relations']['player'][$k] = $def['rel'];
            foreach ($keys as $o) {
                $s['relations']['factions'][$k][$o] = 0;
            }
        }
        // Relacje startowe zapisujemy w obie strony, żeby A->B i B->A były zawsze równe.
        foreach (D::FACTION_RELATIONS as [$a, $b, $v]) {
            $s['relations']['factions'][$a][$b] = $v;
            $s['relations']['factions'][$b][$a] = $v;
        }
    }

    /**
     * Generuje mapę strefy: każdy typ lokacji raz plus trzy dodatkowe losowe, rozrzucone
     * na planszy 100x100 wokół osady (środek w punkcie 50,50). Potem przydziela
     * frakcjom lokacje, które kontrolują.
     */
    private static function makeLocations(array &$s, Rng $rng): void
    {
        $types = array_keys(D::LOCATION_TYPES);

        // Trzy dodatkowe lokacje ze „zwykłych” typów, żeby mapa nie była za uboga.
        $extra = [];
        for ($i = 0; $i < 3; $i++) {
            $extra[] = $rng->pick(['supermarket', 'farmhouse', 'village', 'gas_station', 'bunker']);
        }
        $list = $rng->shuffle(array_merge($types, $extra));

        $usedNames = [];
        $counts = [];
        foreach ($list as $type) {
            $def = D::LOCATION_TYPES[$type];

            // Losujemy pozycję tak długo, aż wypadnie co najmniej 12 jednostek od osady.
            do {
                $x = $rng->int(5, 95);
                $y = $rng->int(5, 95);
            } while (hypot($x - 50, $y - 50) < 12);

            // Odległość od osady przekłada się na liczbę dni drogi (od 1 do 3).
            $dist = hypot($x - 50, $y - 50) / 30;
            $days = (int) max(1, min(3, ceil($dist)));

            // Nazwy staramy się nie powtarzać, ale gdy się skończą, dopuszczamy powtórzenia.
            $names = array_values(array_diff($def['names'], $usedNames)) ?: $def['names'];
            $name = (string) $rng->pick($names);
            $usedNames[] = $name;

            // Klucz lokacji to typ z numerem, np. hospital_1, supermarket_2.
            $counts[$type] = ($counts[$type] ?? 0) + 1;
            $key = $type . '_' . $counts[$type];
            $s['locations'][$key] = [
                'key' => $key,
                'type' => $type,
                'name' => $name,
                'x' => $x,
                'y' => $y,
                'days' => $days,
                // Dalsze miejsca mają więcej węzłów (dłuższa wyprawa) i są groźniejsze.
                'nodes' => $rng->int(3, 4) + ($days - 1),
                'danger' => $def['danger'] + ($days >= 3 ? 1 : 0),
                'zone' => $def['zone'],
                'control' => null,      // klucz frakcji, która kontroluje to miejsce
                'visits' => 0,
            ];
        }

        // Każda frakcja przejmuje pierwszą wolną lokację z każdego kontrolowanego typu.
        foreach (D::FACTIONS as $fk => $def) {
            foreach ($def['controls'] as $type) {
                foreach ($s['locations'] as $lk => $loc) {
                    if ($loc['type'] === $type && $loc['control'] === null) {
                        $s['locations'][$lk]['control'] = $fk;
                        break;
                    }
                }
            }
        }
    }
}
