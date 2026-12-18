<?php

namespace Bungalows;

use DateTimeImmutable;

final class Saisons
{
    public static function getSaisonHaute(): array
    {
        return [
            'saison' => [['15/07', '15/09'], ['15/12', '05/01']],
            'taux' => 150,
        ];
    }

    public static function getSaisonMoyenne(): array
    {
        return [
            'saison' => [['01/05', '14/07'], ['16/09', '30/11']],
            'taux' => 120,
        ];
    }

    public static function getSaisonBasse(): array
    {
        return [
            'saison' => [['06/01', '30/04'], ['01/12', '14/12']],
            'taux' => 100,
        ];
    }

    public static function isDateInRange(string $date, string $start, string $end): bool
    {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $date)
            ?: DateTimeImmutable::createFromFormat('d/m', $date);
        $s = DateTimeImmutable::createFromFormat('d/m', $start);
        $e = DateTimeImmutable::createFromFormat('d/m', $end);

        if ($d === false || $s === false || $e === false) {
            return false;
        }

        $md = $d->format('m-d');
        $startMd = $s->format('m-d');
        $endMd = $e->format('m-d');

        if ($startMd <= $endMd) {
            return $md >= $startMd && $md <= $endMd;
        }

        return $md >= $startMd || $md <= $endMd;
    }

    public static function getSaison(string $date): array
    {
        $saisons = [
            self::getSaisonHaute(),
            self::getSaisonMoyenne(),
            self::getSaisonBasse(),
        ];

        foreach ($saisons as $saison) {
            foreach ($saison['saison'] as $periode) {
                if (self::isDateInRange($date, $periode[0], $periode[1])) {
                    return $saison;
                }
            }
        }

        return [];
    }
}
