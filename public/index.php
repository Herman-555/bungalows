<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation



function devis(): void
{
    $dateArrivee = Flight::request()->data->arrivee;
    $dateDepart  = Flight::request()->data->depart;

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
            'valide'    => false,
            'message'   => 'Ces dates chevauchent une réservation existante.',
            'nuits'     => $nuitsSaisie,
            'conflits'  => $conflits,
        ], 409);
        return;
    }

    Flight::json([
        'valide'  => true,
        'message' => 'Dates disponibles.',
        'nuits'   => $nuitsSaisie,
    ]);
}


Flight::route ('POST /devis', fn () => devis());



Flight::start();
