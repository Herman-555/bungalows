<?php

namespace Bungalows\models;

USE Bungalows\Base;
USE Bungalows\Dates;
USE Flight;
use PDO;
use Bungalows\Saisons;
use Bungalows\WeekEnds;
use Bungalows\Exigences;

class ReservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function validerDates(string $arrivee, string $depart, array $errors, string $dateJour): array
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
        $nombreJours = Dates::ecartJours($arrivee,$depart);

        if ($nombreJours > $dureeMax) {
            $errors['duree'] = "La durée du séjour ({$nombreJours} jours) dépasse la durée maximale autorisée ({$dureeMax} jours).";
        }

        return $errors;
    }

    public function validerDureeMinimale(string $arrivee, string $depart, array $errors): array
    {
        $dureeMin = Exigences::getExigencePourIntervalle($arrivee, $depart)['nbnuitmin'] ?? 1;
        $nombreJours = Dates::ecartJours($arrivee,$depart);

        if ($nombreJours < $dureeMin) {
            $errors['duree'] = "La durée du séjour ({$nombreJours} jours) est inférieure à la durée minimale autorisée ({$dureeMin} jours).";
        }

        return $errors;
    }

    public function verifierNuitsChevauchees ($dateDepart, $dateArrivee, array $errors = []): array {

        $stmt = $this->db->prepare(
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
            $errors['chevauchement'] = 'Refus : occupé (séjour de '. $conflits[0]['nom_client'].')';
        }

        return $errors;
    }

    public function verifierFermeture(string $dateDepart, string $dateArrivee, int $idBungalow, array $errors = []): array
    {
        // Une fermeture [debut, fin) bloque les nuits qui chevauchent le séjour [arrivee, depart).
        // Si les dates ne sont pas valides, la validation des dates fournira le message adapté.
        if (Dates::lire($dateArrivee) === null || Dates::lire($dateDepart) === null) {
            return $errors;
        }

        $stmt = $this->db->prepare(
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
            return $errors;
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

        $errors['fermeture'] = $message;
        return $errors;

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
            if(WeekEnds::isWeekend($n)) {
                $tauxSemaine = WeekEnds::getTauxWeekEnd();
                $prixTotal += $prix * $saison['taux'] * $tauxSemaine / 10000;
            } else {
                $prixTotal += $prix * $saison['taux'] / 100;
            }
        }

        return $prixTotal;
    }

    public function appliquerRemiseLongueDuree (string $dateDepart, string $dateArrivee, float $montant): float {
        $remise = $this->getMontantRemise($dateDepart, $dateArrivee, $montant);
        return $montant - $remise;
    }

    private function getRemisesAvecDurees () {
        return ([
            [
                'min' => 7,
                'remise' => 0.1,
            ],
            [
                'min' => 14,
                'remise' => 0.15,
            ]
        ]);
    }

    private function verifierRemiseLongueDuree(string $dateDepart, string $dateArrivee ): ?float
    {
        $jours = Dates::ecartJours($dateArrivee, $dateDepart);

        $remiseApplicable = null;
        foreach ($this->getRemisesAvecDurees() as $palier) {
            if ($jours >= $palier['min']) {
                $remiseApplicable = $palier['remise'];
            }
        }

        return $remiseApplicable;
    }


    public function calculPrixFinal (string $dateArrivee, string $dateDepart, int $idBungalow, string $email = '', string $dateJour = '') {
        $totalAvecSaisons = $this->calculPrixTotal($dateArrivee, $dateDepart, $idBungalow);
        return $totalAvecSaisons - $this->getMontantRemise($dateDepart, $dateArrivee, $totalAvecSaisons, $email, $dateJour);
    }

    public function compterSejoursTermines(string $email, string $dateJour): int
    {
        if (trim($email) === '' || Dates::lire($dateJour) === null) {
            return 0;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
               AND statut = 'CONFIRMEE'
               AND depart <= :date_jour"
        );
        $stmt->execute([
            ':email' => trim($email),
            ':date_jour' => $dateJour,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function sejourContientHauteSaison(string $arrivee, string $depart): bool
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return false;
        }

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if ((Saisons::getSaison($nuit)['taux'] ?? 0) === 150) {
                return true;
            }
        }

        return false;
    }

    public function getTauxRemiseFidelite(string $email, string $arrivee, string $depart, string $dateJour): ?float
    {
        if ($this->sejourContientHauteSaison($arrivee, $depart)) {
            return null;
        }

        $sejoursTermines = $this->compterSejoursTermines($email, $dateJour);
        if ($sejoursTermines >= 5) {
            return 0.08;
        }
        if ($sejoursTermines >= 2) {
            return 0.05;
        }

        return null;
    }

    public function appliquerTaxe(string $depart, string $arrivee, int $nombreAdultes): int
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return 0;
        }

        $nombreNuitsTaxees = min(7, max(0, Dates::ecartJours($arrivee, $depart)));
        return 2000 * max(0, $nombreAdultes) * $nombreNuitsTaxees;
    }

    public function appliquerAcompte(string $arrivee, string $dateJour, int $net): int
    {
        if (Dates::lire($arrivee) === null || Dates::lire($dateJour) === null) {
            return 0;
        }

        $net = max(0, $net);
        $joursAvantArrivee = Dates::ecartJours($dateJour, $arrivee);
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $acompteArrondi = ceil($net * 0.3 / 1000) * 1000;
        return min($net, $acompteArrondi);
    }

    public function getMontantRemise(string $dateDepart, string $dateArrivee, $montant, string $email = '', string $dateJour = '')
    {
        $remiseDuree = $this->verifierRemiseLongueDuree($dateDepart, $dateArrivee) ?? 0;
        $remiseFidelite = $this->getTauxRemiseFidelite($email, $dateArrivee, $dateDepart, $dateJour) ?? 0;
        $remiseApplicable = max($remiseDuree, $remiseFidelite);

        return (int) round($montant * $remiseApplicable);
    }


    public function enregistrerReservation(array $d, string $dateJour): array
    {
        $this->db->exec('BEGIN IMMEDIATE');

        try {
            $errors = $this->validerDates($d['arrivee'], $d['depart'], [], $dateJour);
            $errors = $this->validerCapacite($d['id_bungalow'], $d['adultes'], $d['enfants'], $errors);

            if (!isset($errors['arrivee']) && !isset($errors['depart'])) {
                $errors = $this->validerDureeMaximale($d['arrivee'], $d['depart'], $errors);
                $errors = $this->validerDureeMinimale($d['arrivee'], $d['depart'], $errors);
                $errors = $this->verifierFermeture($d['depart'], $d['arrivee'], $d['id_bungalow'], $errors);
                $errors = $this->verifierNuitsChevauchees($d['depart'], $d['arrivee'], $errors);
            }

            if ($errors !== []) {
                $this->db->exec('ROLLBACK');
                return ['erreurs' => array_values($errors)];
            }

            $sousTotal = $this->calculPrixTotal($d['arrivee'], $d['depart'], $d['id_bungalow']);
            $net = $this->calculPrixFinal($d['arrivee'], $d['depart'], $d['id_bungalow'], $d['email'], $dateJour);
            $taxe = $this->appliquerTaxe($d['depart'], $d['arrivee'], $d['adultes']);
            $verse = $this->appliquerAcompte($d['arrivee'], $dateJour, (int) round($net));

            $stmt = $this->db->prepare(
                "INSERT INTO reservation
                 (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $stmt->execute([
                ':id_bungalow' => $d['id_bungalow'],
                ':nom_client' => trim($d['nom_client']),
                ':email' => trim($d['email']),
                ':arrivee' => $d['arrivee'],
                ':depart' => $d['depart'],
                ':adultes' => $d['adultes'],
                ':enfants' => $d['enfants'],
                ':net' => (int) round($net),
                ':taxe' => $taxe,
                ':verse' => $verse,
                ':cree_le' => $dateJour,
            ]);

            $this->db->exec('COMMIT');
            return [
                'id' => (int) $this->db->lastInsertId(),
                'sousTotal' => (int) round($sousTotal),
                'net' => (int) round($net),
                'taxe' => $taxe,
                'verse' => $verse,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->exec('ROLLBACK');
            }
            throw $e;
        }
    }

    /** Annule logiquement une réservation et calcule la pénalité selon R13 et R14. */
    public function annuler(int $id, string $dateAnnulation): array
    {
        if (Dates::lire($dateAnnulation) === null) {
            return ['erreur' => "La date d'annulation n'est pas une date valide."];
        }

        $stmt = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($reservation === false) {
            return ['erreur' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] !== 'CONFIRMEE') {
            return ['erreur' => 'Cette réservation est déjà annulée.'];
        }
        if ($dateAnnulation >= $reservation['depart']) {
            return ['erreur' => "Impossible d'annuler à la date du départ ou après le séjour."];
        }

        $joursAvant = Dates::ecartJours($dateAnnulation, $reservation['arrivee']);
        // R14 dépend uniquement de la nuit d'arrivée.
        $hauteSaison = (Saisons::getSaison($reservation['arrivee'])['taux'] ?? 0) === 150;
        $seuils = $hauteSaison ? [28, 14, 4] : [14, 7, 2];
        $pourcentage = match (true) {
            $joursAvant >= $seuils[0] => 0,
            $joursAvant >= $seuils[1] => 30,
            $joursAvant >= $seuils[2] => 70,
            default => 100,
        };

        $penalite = intdiv(((int) $reservation['net']) * $pourcentage + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $update = $this->db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = :penalite,
                 remboursement = :remboursement, annulee_le = :annulee_le
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $update->execute([
            ':penalite' => $penalite,
            ':remboursement' => $remboursement,
            ':annulee_le' => $dateAnnulation,
            ':id' => $id,
        ]);
        if ($update->rowCount() !== 1) {
            return ['erreur' => 'Cette réservation a déjà été annulée.'];
        }

        return [
            'joursAvant' => $joursAvant,
            'hauteSaison' => $hauteSaison,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'resteDu' => $resteDu,
        ];
    }

}
