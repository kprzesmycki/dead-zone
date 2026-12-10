<?php

declare(strict_types=1);

namespace App\Game\Exceptions;

/** Gracz próbuje zrobić coś niezgodnego z zasadami (brak surowców, zła faza gry itd.). */
final class RuleViolation extends \DomainException
{
}
