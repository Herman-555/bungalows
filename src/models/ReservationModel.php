<?php

namespace src\models;

use PDO;

class ReservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function validerDates(string $arrivee, string $depart, array $errors): array
    {
        $regex = '/^\d{4}-\d{2}-\d{2}$/';

        if (!preg_match($regex, $arrivee, $ma)) {
            $errors['arrivee'] = "La date d'arrivée doit être au format AAAA-MM-JJ.";
            return $errors;
        }

        $dA = \DateTimeImmutable::createFromFormat('!Y-m-d', $arrivee);
        if ($dA === false) {
            $errors['arrivee'] = "La date d'arrivée n'est pas une date valide.";
            return $errors;
        }

        if (!preg_match($regex, $depart, $md)) {
            $errors['depart'] = "La date de départ doit être au format AAAA-MM-JJ.";
            return $errors;
        }

        $dD = \DateTimeImmutable::createFromFormat('!Y-m-d', $depart);
        if ($dD === false) {
            $errors['depart'] = "La date de départ n'est pas une date valide.";
            return $errors;
        }

        if ($dD < $dA) {
            $errors['depart'] = "La date de départ doit être strictement après la date d'arrivée.";
            return $errors;
        }


        return $errors;
    }
}
