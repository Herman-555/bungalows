<?php

namespace Bungalows\models;

use PDO;

class ReservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public static function validerDates(string $arrivee, string $depart, array $errors, string $dateJour): array
    {
        $regex = '/^\d{4}-\d{2}-\d{2}$/';

        if (!preg_match($regex, $arrivee, $ma)) {
            $errors['arrivee'] = "La date d'arrivée doit être au format AAAA-MM-JJ.";
            return $errors;
        }

        $dA = \DateTimeImmutable::createFromFormat('!Y-m-d', $arrivee);
        $errA = \DateTimeImmutable::getLastErrors();
        if ($dA === false || ($errA !== false && ($errA['warning_count'] > 0 || $errA['error_count'] > 0))) {
            $errors['arrivee'] = "La date d'arrivée n'est pas une date valide.";
            return $errors;
        }

        $dJ = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
        if ($dA < $dJ) {
            $errors['arrivee'] = "La date d'arrivée ne peut pas être avant la date du jour (simulation).";
            return $errors;
        }

        if (!preg_match($regex, $depart, $md)) {
            $errors['depart'] = "La date de départ doit être au format AAAA-MM-JJ.";
            return $errors;
        }

        $dD = \DateTimeImmutable::createFromFormat('!Y-m-d', $depart);
        $errD = \DateTimeImmutable::getLastErrors();
        if ($dD === false || ($errD !== false && ($errD['warning_count'] > 0 || $errD['error_count'] > 0))) {
            $errors['depart'] = "La date de départ n'est pas une date valide.";
            return $errors;
        }

        if ($dA >= $dD) {
            $errors['depart'] = "La date de départ doit être strictement après la date d'arrivée.";
            return $errors;
        }


        return $errors;
    }

    public function validerCapacite(int $id_bungalow, int $adultes, int $enfants, array $errors): array
    {
        $stmt = $this->db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
        $stmt->bindValue(':id', $id_bungalow, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            $errors['id_bungalow'] = "Le bungalow sélectionné n'existe pas.";
            return $errors;
        }

        $capacite = (int) $row['capacite'];
        $total = $adultes + (int) ceil($enfants / 2);
        if ($total > $capacite) {
            $errors['capacite'] = "Le nombre total de personnes ({$total}) dépasse la capacité du bungalow ({$capacite} places).";
            return $errors;
        }

        if ($adultes < 1) {
            $errors['adultes'] = "Un bungalow doit être réservé par au moins un adulte.";
            return $errors;
        }

        return $errors;
    }

    public function validerDureeMaximale(string $arrivee, string $depart, array $errors, int $dureeMax = 30): array
    {
        $dA = \DateTimeImmutable::createFromFormat('!Y-m-d', $arrivee);
        $dD = \DateTimeImmutable::createFromFormat('!Y-m-d', $depart);

        if ($dA === false || $dD === false) {
            return $errors; // Dates invalides, on ne peut pas valider la durée
        }

        $interval = $dA->diff($dD);
        $errors['duree'] = "La durée du séjour ({$interval->days} jours) dépasse la durée maximale autorisée ({$dureeMax} jours).";
        if ($interval->days > $dureeMax) {
            return $errors;
        }

        return $errors;
    }
}
