<?php

namespace Bungalows\models;

USE Bungalows\Base;
USE Bungalows\Dates;
USE Flight;
class ReservationModel
{


    public function verifierNuitsChevauchees ($dateDepart, $dateArrivee) {
        $nuitsSaisie = Dates::nuits($dateArrivee, $dateDepart);

        if ($nuitsSaisie <= 0) {
            Flight::json([
                'valide'  => false,
                'message' => "La date de départ doit être après la date d'arrivée.",
            ], 400);
            return;
        }


        $db = Base::ouvrir();
        $stmt = $db->prepare(
            'SELECT r.*, b.nom AS bungalow
           FROM reservation r
           JOIN bungalow b ON b.id = r.id_bungalow
          WHERE r.arrivee < :depart
            AND r.depart  > :arrivee
          ORDER BY r.arrivee, r.id'
        );
        $stmt->execute([
            ':arrivee' => $dateArrivee,
            ':depart'  => $dateDepart,
        ]);

        $conflits = $stmt->fetchAll();
        if (!empty($conflits)) {
            Flight::json([
                'valide' => false,
                'message' => 'Refus : occupé (séjour de '. $conflits[0]['nom_client'].')',
            ], 409);
            return;
        }

        Flight::json([
            'valide'  => true,
            'message' => 'Dates disponibles.',
            'nuits'   => $nuitsSaisie,
        ]);
    }


}