<?php

namespace Bungalows;
use DateTimeImmutable;
use Bungalows\Dates;

final class WeekEnds
{
    public static function getTauxWeekEnd(): int
    {
        return 20;
    }

    public static function isWeekEnd(string $date): bool
    {
        $jour = Dates::jourSemaine($date);
        if ($jour === null) {
            return false;
        }
        return $jour === 5 || $jour === 6;
    }
}