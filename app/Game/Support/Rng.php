<?php

declare(strict_types=1);

namespace App\Game\Support;

/**
 * Deterministyczny generator liczb losowych (xorshift32) z możliwością zapisu stanu.
 *
 * Cały stan generatora to jedna liczba całkowita, którą zapisujemy razem ze stanem gry.
 * Dzięki temu ten sam seed zawsze daje tę samą grę, a po wczytaniu zapisu losowania
 * toczą się dalej dokładnie tak, jak przed zapisem (nie da się „przerzucić kości”).
 *
 * Generator nie nadaje się do kryptografii. Do gry w zupełności wystarcza.
 */
final class Rng
{
    /** 32 jedynki w zapisie binarnym. Służy do obcinania wyników do 32 bitów (PHP liczy na 64). */
    private const MASK = 0xFFFFFFFF;

    /**
     * Konstruktor jest prywatny: obiekt tworzymy wyłącznie przez seeded() lub restore(),
     * dzięki czemu stan zawsze jest poprawnie zainicjowany.
     *
     * @param int $state bieżący stan generatora (32-bitowa liczba różna od zera)
     */
    private function __construct(private int $state)
    {
    }

    /**
     * Tworzy generator dla nowej gry na podstawie dowolnej liczby (seeda).
     *
     * Seed jest „mieszany”, żeby bliskie wartości (np. 1 i 2) dawały zupełnie różne sekwencje.
     * Na końcu wykonujemy kilka pustych losowań („rozgrzewka”), bo pierwsze wyniki dla
     * bliskich seedów są do siebie podobne.
     *
     * @param int $seed dowolna liczba całkowita (np. czas albo wybór gracza)
     */
    public static function seeded(int $seed): self
    {
        // Maska 31-bitowa gwarantuje, że iloczyn mieści się w int64 (bez przejścia na float).
        $state = ((($seed ^ 0xA5A5A5A5) & 0x7FFFFFFF) * 2654435761) & self::MASK;

        // Stan zero zablokowałby generator (same zera), więc zamieniamy go na stałą niezerową.
        $rng = new self($state === 0 ? 0x9E3779B9 : $state);
        for ($i = 0; $i < 8; $i++) {
            $rng->nextInt32();
        }

        return $rng;
    }

    /**
     * Odtwarza generator z zapisanego stanu, np. po wczytaniu gry z bazy.
     *
     * Nie ma rozgrzewki: zapisany stan jest już „po miksowaniu”, więc ma zostać
     * dokładnie taki, jaki był w chwili zapisu.
     *
     * @param int $state wartość zwrócona wcześniej przez state()
     */
    public static function restore(int $state): self
    {
        return new self($state === 0 ? 0x9E3779B9 : $state & self::MASK);
    }

    /**
     * Zwraca bieżący stan generatora. Tę liczbę zapisujemy razem z grą
     * i podajemy do restore(), żeby wznowić losowanie w tym samym miejscu.
     */
    public function state(): int
    {
        return $this->state;
    }

    /**
     * Serce generatora: jeden krok algorytmu xorshift32.
     *
     * Trzy razy przesuwamy bity (w lewo o 13, w prawo o 17, w lewo o 5) i łączymy je
     * z poprzednim stanem operacją XOR. Przy przesunięciach w lewo obcinamy wynik maską
     * do 32 bitów. Zestaw stałych 13, 17, 5 daje maksymalny okres (ok. 4,29 mld liczb).
     *
     * @return int liczba całkowita z przedziału od 0 do 4294967295
     */
    public function nextInt32(): int
    {
        $x = $this->state;
        $x ^= ($x << 13) & self::MASK;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & self::MASK;

        return $this->state = $x & self::MASK;
    }

    /**
     * Losuje liczbę rzeczywistą z przedziału [0, 1), czyli od 0 włącznie do 1 wyłącznie.
     * Na tej metodzie opierają się wszystkie pozostałe.
     */
    public function float(): float
    {
        return $this->nextInt32() / 4294967296.0;
    }

    /**
     * Losuje liczbę całkowitą z przedziału domkniętego [min, max] (obie granice są możliwe).
     *
     * Gdy przedział jest błędny lub jednoelementarny ($max <= $min), zwraca $min
     * i nie zużywa losowania, więc taka pomyłka nie psuje dalszej sekwencji.
     *
     * @param int $min dolna granica (włącznie)
     * @param int $max górna granica (włącznie)
     */
    public function int(int $min, int $max): int
    {
        if ($max <= $min) {
            return $min;
        }

        return $min + (int) floor($this->float() * ($max - $min + 1));
    }

    /**
     * Rzut z zadanym prawdopodobieństwem sukcesu: chance(0.3) zwraca true w około 30% przypadków.
     * Wartość 0.0 nigdy nie trafia, a 1.0 zawsze.
     *
     * @param float $p prawdopodobieństwo od 0.0 do 1.0
     */
    public function chance(float $p): bool
    {
        return $this->float() < $p;
    }

    /**
     * Wybiera jeden losowy element tablicy. Każdy element ma równe szanse.
     *
     * Najpierw przenumerowujemy klucze od zera, żeby wylosowany indeks zawsze
     * trafiał w istniejący element, także gdy oryginalne klucze mają dziury.
     * Przed wywołaniem tablica nie może być pusta.
     *
     * @param array<int|string,mixed> $items niepusta tablica elementów
     */
    public function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[$this->int(0, count($items) - 1)];
    }

    /**
     * Losowanie ważone (jak ruletka): element z większą wagą wypada częściej.
     * Dla ['food' => 5, 'medicine' => 1] jedzenie wypada średnio pięć razy częściej.
     *
     * Wagi nie muszą sumować się do 100. Waga ujemna jest traktowana jak zero,
     * a waga zero oznacza, że klucz nigdy nie zostanie wybrany. Gdy wszystkie wagi
     * są zerowe, zwracamy pierwszy klucz zamiast zgłaszać błąd.
     *
     * @param  array<string,int|float> $weights klucz => waga
     * @return string|int wylosowany klucz (nie wartość)
     */
    public function weighted(array $weights): string|int
    {
        $total = 0.0;
        foreach ($weights as $w) {
            $total += max(0.0, (float) $w);
        }
        if ($total <= 0.0) {
            return array_key_first($weights);
        }

        // Losujemy punkt na odcinku od 0 do sumy wag i odejmujemy kolejne wagi,
        // aż punkt „wpadnie” w przedział któregoś klucza.
        $roll = $this->float() * $total;
        foreach ($weights as $key => $w) {
            $roll -= max(0.0, (float) $w);
            if ($roll < 0) {
                return $key;
            }
        }

        // Zabezpieczenie na wypadek błędów zaokrągleń zmiennoprzecinkowych.
        return array_key_last($weights);
    }

    /**
     * Tasuje elementy algorytmem Fishera–Yatesa: idziemy od końca i zamieniamy każdy element
     * z losowym spośród tych na lewo od niego (łącznie z nim samym).
     *
     * Używamy własnej metody zamiast wbudowanego shuffle(), bo ten korzysta z globalnego
     * generatora PHP i zniszczyłby determinizm. Oryginalna tablica nie jest zmieniana,
     * a wynik to nowa lista z kluczami od zera.
     *
     * @param  array<int|string,mixed> $items elementy do przetasowania
     * @return array<int,mixed> nowa, przetasowana lista
     */
    public function shuffle(array $items): array
    {
        $items = array_values($items);
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $this->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }
}
