<?php

declare(strict_types=1);

namespace App\Game\Support;

/**
 * Deterministyczny generator liczb losowych (xorshift32) z możliwością zapisu stanu.
 * Stan trzymamy w zapisie gry, więc każdy zapis da się odtworzyć krok w krok.
 */
final class Rng
{
    private const MASK = 0xFFFFFFFF;

    private function __construct(private int $state)
    {
    }

    public static function seeded(int $seed): self
    {
        // Maska 31-bitowa gwarantuje, że iloczyn mieści się w int64 (bez przejścia na float).
        $state = ((($seed ^ 0xA5A5A5A5) & 0x7FFFFFFF) * 2654435761) & self::MASK;
        $rng = new self($state === 0 ? 0x9E3779B9 : $state);
        for ($i = 0; $i < 8; $i++) {
            $rng->nextInt32();
        }

        return $rng;
    }

    public static function restore(int $state): self
    {
        return new self($state === 0 ? 0x9E3779B9 : $state & self::MASK);
    }

    public function state(): int
    {
        return $this->state;
    }

    public function nextInt32(): int
    {
        $x = $this->state;
        $x ^= ($x << 13) & self::MASK;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & self::MASK;

        return $this->state = $x & self::MASK;
    }

    /** Liczba z przedziału [0, 1). */
    public function float(): float
    {
        return $this->nextInt32() / 4294967296.0;
    }

    /** Liczba całkowita z przedziału [min, max] włącznie. */
    public function int(int $min, int $max): int
    {
        if ($max <= $min) {
            return $min;
        }

        return $min + (int) floor($this->float() * ($max - $min + 1));
    }

    public function chance(float $p): bool
    {
        return $this->float() < $p;
    }

    public function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[$this->int(0, count($items) - 1)];
    }

    /** @param array<string,int|float> $weights klucz => waga; zwraca klucz */
    public function weighted(array $weights): string|int
    {
        $total = 0.0;
        foreach ($weights as $w) {
            $total += max(0.0, (float) $w);
        }
        if ($total <= 0.0) {
            return array_key_first($weights);
        }
        $roll = $this->float() * $total;
        foreach ($weights as $key => $w) {
            $roll -= max(0.0, (float) $w);
            if ($roll < 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }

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
