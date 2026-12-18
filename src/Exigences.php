<?php

namespace Bungalows;

use DateTimeImmutable;
use Bungalows\Dates;

final class Exigences
{
    public static function getExigences(): array
    {
        return [
            [
                'datemin' => '24/12',
                'datemax' => '01/01',
                'nbnuitmin' => 5,
            ],
            [
                'datemin' => '15/07',
                'datemax' => '15/09',
                'nbnuitmin' => 3,
            ],
            [
                'datemin' => '15/12',
                'datemax' => '05/01',
                'nbnuitmin' => 3,
            ],
            [
                'datemin' => '01/01',
                'datemax' => '31/12',
                'nbnuitmin' => 1,
            ],
        ];
    }

    public static function getExigencePourDate(string $date): ?array
    {
        $exigences = self::getExigences();
        $maxExigence = null;

        foreach ($exigences as $exigence) {
            if (Saisons::isDateInRange($date, $exigence['datemin'], $exigence['datemax'])) {
                if ($maxExigence === null || $exigence['nbnuitmin'] > $maxExigence['nbnuitmin']) {
                    $maxExigence = $exigence;
                }
            }
        }

        return $maxExigence;
    }

    public static function getExigencePourIntervalle(string $arrivee, string $depart): ?array
    {
        $nuits = Dates::nuits($arrivee, $depart);
        $maxExigence = null;

        foreach ($nuits as $nuit) {
            $exigence = self::getExigencePourDate($nuit);
            if ($exigence === null) {
                continue;
            }

            if ($maxExigence === null || $exigence['nbnuitmin'] > $maxExigence['nbnuitmin']) {
                $maxExigence = $exigence;
            }
        }

        return $maxExigence;
    }
}
