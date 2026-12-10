<?php

declare(strict_types=1);

namespace App\Game\Domain;

use App\Game\Data\Definitions as D;
use App\Game\Support\Rng;

/**
 * Drobne operacje na stanie gry, z których korzysta reszta domeny.
 *
 * Stan to zwykła tablica PHP (łatwy zapis do JSON). Same metody statyczne, bez własnego stanu.
 * Konwencja: argument `array &$s` (referencja) oznacza „zmieniam stan”, a `array $s`
 * (bez &) oznacza „tylko czytam”.
 */
final class Ops
{
    /** Limit zapasów KAŻDEGO surowca: 150 bazowo plus 100 za każdy poziom magazynu. */
    public static function cap(array $s): int
    {
        return 150 + 100 * self::building($s, 'storage');
    }

    /** Zwraca poziom budynku o podanym kluczu (0, jeśli go nie ma). */
    public static function building(array $s, string $key): int
    {
        return (int) ($s['settlement']['buildings'][$key] ?? 0);
    }

    /**
     * Dodaje surowiec do magazynu, nie przekraczając limitu (cap). Nadmiar przepada.
     * Zwraca, ile jednostek faktycznie weszło, żeby wołający mógł to pokazać w dzienniku.
     */
    public static function add(array &$s, string $res, int $n): int
    {
        if ($n <= 0) {
            return 0;
        }
        $have = (int) ($s['settlement']['resources'][$res] ?? 0);
        $added = min($n, max(0, self::cap($s) - $have));
        $s['settlement']['resources'][$res] = $have + $added;

        return $added;
    }

    /**
     * Zabiera do $n sztuk surowca, ale nigdy poniżej zera, więc zasoby nie bywają ujemne.
     * Zwraca, ile faktycznie zabrano.
     */
    public static function take(array &$s, string $res, int $n): int
    {
        $have = (int) ($s['settlement']['resources'][$res] ?? 0);
        $taken = min($have, max(0, $n));
        $s['settlement']['resources'][$res] = $have - $taken;

        return $taken;
    }

    /**
     * Sprawdza, czy stać nas na CAŁY koszt (mapa surowiec => ilość).
     * Zasada użycia: najpierw canAfford(), a dopiero potem pay().
     */
    public static function canAfford(array $s, array $cost): bool
    {
        foreach ($cost as $res => $n) {
            if (($s['settlement']['resources'][$res] ?? 0) < $n) {
                return false;
            }
        }

        return true;
    }

    /** Odejmuje cały koszt z magazynu. Wołaj dopiero po pozytywnym canAfford(). */
    public static function pay(array &$s, array $cost): void
    {
        foreach ($cost as $res => $n) {
            self::take($s, $res, (int) $n);
        }
    }

    /** Zwraca kolejny wolny identyfikator (osadnicy, wyprawy) i zwiększa licznik w stanie. */
    public static function nextId(array &$s): int
    {
        return $s['next_id']++;
    }

    /**
     * Dopisuje wpis do dziennika. 'channel' (np. system, faction, expedition) pozwala UI
     * grupować komunikaty, a 'level' (np. info, death) decyduje o ich wyglądzie.
     * Po każdej akcji GameService przepisze nowe wpisy do tabeli game_logs.
     */
    public static function log(array &$s, string $channel, string $level, string $message): void
    {
        $s['journal'][] = ['day' => $s['day'], 'channel' => $channel, 'level' => $level, 'message' => $message];
    }

    /**
     * Wiadomość o frakcjach. Z radiostacją trafia do dziennika zawsze, bez niej tylko
     * w 20% przypadków i jako „Plotka (niepewna)”. Losowość przychodzi z zewnątrz ($rng),
     * żeby gra pozostała deterministyczna.
     */
    public static function news(array &$s, Rng $rng, string $message): void
    {
        if (self::building($s, 'radio') > 0) {
            self::log($s, 'faction', 'info', $message);
        } elseif ($rng->chance(0.2)) {
            self::log($s, 'faction', 'info', 'Plotka (niepewna): ' . $message);
        }
    }

    /** @return array<int,array> wszyscy żywi ocalali (klucz = id; array_filter zachowuje klucze) */
    public static function alive(array $s): array
    {
        return array_filter($s['survivors'], fn (array $sv) => $sv['alive']);
    }

    /** @return array<int,array> żywi ocalali przebywający w osadzie (nie na wyprawie) */
    public static function present(array $s): array
    {
        return array_filter($s['survivors'], fn (array $sv) => $sv['alive'] && !$sv['away']);
    }

    /**
     * Dobiera końcówkę gramatyczną do płci ocalałego, np. g($sv, 'zginął', 'zginęła').
     * Rozwiązuje problem polskiej odmiany w komunikatach.
     */
    public static function g(array $sv, string $male, string $female): string
    {
        return ($sv['female'] ?? false) ? $female : $male;
    }

    /** Maksymalne zdrowie: 100, a dla cechy „Chorowity” (sickly) tylko 70. */
    public static function maxHp(array $sv): int
    {
        return in_array('sickly', $sv['traits'], true) ? 70 : 100;
    }

    /**
     * Efektywna umiejętność używana we wszystkich testach: wartość bazowa plus premie z cech,
     * minus kara za stan (ranny poniżej 40 HP: -1, wykończony stresem powyżej 70: -1).
     * Wynik jest ograniczony do przedziału 0-8.
     */
    public static function effSkill(array $sv, string $skill): int
    {
        $v = (int) ($sv['skills'][$skill] ?? 0);
        foreach ($sv['traits'] as $t) {
            $v += D::TRAITS[$t]['skills'][$skill] ?? 0;
        }
        if ($sv['hp'] < 40) {
            $v--;
        }
        if ($sv['stress'] > 70) {
            $v--;
        }

        return max(0, min(8, $v));
    }

    /** Łączny mnożnik przyrostu stresu: iloczyn mnożników ze wszystkich cech ocalałego. */
    public static function stressMult(array $sv): float
    {
        $m = 1.0;
        foreach ($sv['traits'] as $t) {
            $m *= D::TRAITS[$t]['stress'];
        }

        return $m;
    }

    /**
     * Zmienia stres ocalałego o $amount (ujemna wartość odpręża), po przemnożeniu
     * przez stressMult(). Wynik jest zaokrąglany i przycinany do zakresu 0-100.
     */
    public static function addStress(array &$s, int $id, float $amount): void
    {
        $sv = $s['survivors'][$id];
        $s['survivors'][$id]['stress'] = (int) max(0, min(100, round($sv['stress'] + $amount * self::stressMult($sv))));
    }

    /**
     * Zadaje obrażenia. Gdy zdrowie spadnie do zera lub niżej, ocalały ginie (kill()).
     * Zwraca true, jeśli zginął, np. żeby przerwać wyprawę.
     *
     * @param string $cause przyczyna śmierci jako fraza rzeczownikowa („rany po walce”, „głód”),
     *                      bo trafia do dziennika po dwukropku i nie wymaga odmiany
     */
    public static function damage(array &$s, int $id, int $dmg, string $cause): bool
    {
        $s['survivors'][$id]['hp'] -= $dmg;
        if ($s['survivors'][$id]['hp'] <= 0) {
            self::kill($s, $id, $cause);

            return true;
        }

        return false;
    }

    /**
     * Jedyne miejsce, w którym ktoś umiera. Martwy nie umiera drugi raz (zabezpieczenie przed
     * podwójnym liczeniem zgonów). Czyści stan: nie żyje, nie jest na wyprawie, zero HP,
     * zadanie 'rest', brak infekcji. Zwiększa dzisiejszy licznik zgonów i dopisuje wpis do dziennika.
     */
    public static function kill(array &$s, int $id, string $cause): void
    {
        if (!$s['survivors'][$id]['alive']) {
            return;
        }
        $s['survivors'][$id]['alive'] = false;
        $s['survivors'][$id]['away'] = false;
        $s['survivors'][$id]['hp'] = 0;
        $s['survivors'][$id]['task'] = 'rest';
        $s['survivors'][$id]['infected_in'] = null;
        $s['today']['deaths'] = ($s['today']['deaths'] ?? 0) + 1;
        self::log($s, 'system', 'death', $s['survivors'][$id]['name'] . ': ' . $cause);
    }

    /** Zmienia stosunek frakcji do gracza o $delta, w granicach -100..100. Tylko ta funkcja powinna go zapisywać. */
    public static function shiftRelation(array &$s, string $faction, int $delta): void
    {
        $cur = $s['relations']['player'][$faction] ?? 0;
        $s['relations']['player'][$faction] = max(-100, min(100, $cur + $delta));
    }

    /** Zmienia „człowieczeństwo” gracza (statystyka moralna) o $delta, w granicach 0..100. */
    public static function shiftHumanity(array &$s, int $delta): void
    {
        $s['humanity'] = max(0, min(100, $s['humanity'] + $delta));
    }

    /** Strażnicy: osoby w osadzie na zadaniu 'guard' z więcej niż 30 HP (ciężko ranny nie broni). */
    public static function guards(array $s): array
    {
        return array_filter(self::present($s), fn (array $sv) => $sv['task'] === 'guard' && $sv['hp'] > 30);
    }

    /**
     * Przybliżona siła obronna osady, bez losowości: 6 za poziom palisady, 4 za poziom wieży
     * i (walka + 1) * 3 za każdego strażnika. Służy też do podglądu w UI, a siła atakującego
     * jest losowana osobno.
     */
    public static function defense(array $s): float
    {
        $power = self::building($s, 'palisade') * 6 + self::building($s, 'watchtower') * 4;
        foreach (self::guards($s) as $g) {
            $power += (self::effSkill($g, 'combat') + 1) * 3;
        }

        return (float) $power;
    }
}
