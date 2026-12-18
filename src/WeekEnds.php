<?php

namespace Bungalows;
use DateTimeImmutable;

final class WeekEnds
{
    private static function getTauxWeekEnd(): int
    {
        return 20;
    }

    public static function isWeekEnd(string $date): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($dt === false) {
            return false;
        }
        $jour = (int) $dt->format('N');
        return $jour === 5 || $jour === 6 || $jour === 7;
    }
}