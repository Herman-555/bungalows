<?php

namespace Bungalows\models;

USE Bungalows\Base;
USE Bungalows\Dates;
USE Flight;
use PDO;
use Bungalows\Saisons;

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

    public function verifierNuitsChevauchees ($dateDepart, $dateArrivee) {
        $nuitsSaisie = Dates::nuits($dateArrivee, $dateDepart);

        if ($nuitsSaisie <= 0) {
            return ([
                'valide'  => false,
                'message' => "La date de départ doit être après la date d'arrivée.",
            ]);
        }


        $db = Base::ouvrir();
        $stmt = $db->prepare(
            'SELECT r.*, b.nom AS bungalow
           FROM reservation r
           JOIN bungalow b ON b.id = r.id_bungalow
          WHERE r.arrivee < :depart
            AND r.depart  > :arrivee
            AND r.statut = \'CONFIRMEE\'
          ORDER BY r.arrivee, r.id'
        );
        $stmt->execute([
            ':arrivee' => $dateArrivee,
            ':depart'  => $dateDepart,
        ]);

        $conflits = $stmt->fetchAll();
        if (!empty($conflits)) {
            return ([
                'valide' => false,
                'message' => 'Refus : occupé (séjour de '. $conflits[0]['nom_client'].')',
            ]);

        }

        return [
            'valide'  => true,
            'message' => 'Dates disponibles.',
            'nuits'   => $nuitsSaisie,
        ];
    }

    public function verifierFermeture(string $dateDepart, string $dateArrivee, int $idBungalow): ?array
    {
        $db = Base::ouvrir();
        $stmt = $db->prepare(
            'SELECT f.debut, f.fin, f.motif, b.nom AS bungalow
           FROM fermeture f
           JOIN bungalow b ON b.id = f.id_bungalow
          WHERE f.id_bungalow = :id_bungalow
            AND f.debut < :depart
            AND f.fin   > :arrivee
          ORDER BY f.debut, f.fin
          LIMIT 1'
        );
        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':arrivee'     => $dateArrivee,
            ':depart'      => $dateDepart,
        ]);
        $fermeture = $stmt->fetch();

        if (!$fermeture) {
            return null;
        }

        $message = sprintf(
            'Le bungalow "%s" est fermé du %s au %s',
            $fermeture['bungalow'],
            $fermeture['debut'],
            $fermeture['fin']
        );
        if (!empty($fermeture['motif'])) {
            $message .= ' (motif : ' . $fermeture['motif'] . ')';
        }
        $message .= '. Veuillez choisir d\'autres dates.';

        return ['refus' => $message];
    }

    public function calculPrixTotal(string $dateArrivee, string $dateDepart, int $idBungalow)
    {
        $nuits = Dates::nuits($dateArrivee, $dateDepart);

        $prixBase = $this->db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $prixBase->bindValue(':id', $idBungalow, PDO::PARAM_INT);
        $prixBase->execute();

        $prix = $prixBase->fetchColumn();

        $prixTotal = 0;

        for ($i = 0; $i < count($nuits); $i++) {
            $n = $nuits[$i];
            $saison = Saisons::getSaison($n);
            $prixTotal += $prix * $saison['taux'] / 100;
        }

        return $prixTotal;
    }
}
