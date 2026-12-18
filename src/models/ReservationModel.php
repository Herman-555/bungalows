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
}


