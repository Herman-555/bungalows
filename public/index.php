<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\ReservationModel;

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
Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $model = new ReservationModel($db);

    $d = demande();
    $errors = $model->validerDates($d['arrivee'], $d['depart'], [], jourDuFormulaire());
    $errors = $model->validerCapacite($d['id_bungalow'], $d['adultes'], $d['enfants'], $errors);
    $datesValides = !isset($errors['arrivee']) && !isset($errors['depart']);
    if ($datesValides) {
        $errors = $model->validerDureeMaximale($d['arrivee'], $d['depart'], $errors);
        $errors = $model->validerDureeMinimale($d['arrivee'], $d['depart'], $errors);
        $errors = $model->verifierFermeture($d['depart'], $d['arrivee'], $d['id_bungalow'], $errors);
        $errors = $model->verifierNuitsChevauchees($d['depart'], $d['arrivee'], $errors);
    }

    $montantTotal = $model->calculPrixTotal($d['arrivee'], $d['depart'],intval($d['id_bungalow']));
    $montantFinal = $model->calculPrixFinal($d['arrivee'], $d['depart'],intval($d['id_bungalow']));
    $montantRemise = $model->getMontantRemise($d['depart'],$d['arrivee'],$montantTotal);
    if ($errors === []) {
        page([
            'saisie' => $d,
            'resultat' => ['ok' => 'Réservation validée! montant = '.$montantTotal. '. Montant apres remise = '.$montantFinal. '
             Remise = '. $montantRemise ],
        ]);
    }

    page([
        'saisie' => $d,
        'resultat' => ['erreurs' => array_values($errors)],
    ]);
});

Flight::route ('GET /devis/@id', function ($id) {
    $db = Base::ouvrir();
    $reservationReq = $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow WHERE r.id = :id ORDER BY r.arrivee, r.id');
    $reservationReq->bindValue(':id', $id, PDO::PARAM_INT);
    $reservationReq->execute();

    $reservation = $reservationReq->fetch() ?? null;

    if ($reservation != null) {
        $model = new ReservationModel($db);
        $dateArrivee = $reservation['arrivee'];
        $dateDepart = $reservation['depart'];
        $idBungalow = $reservation['id_bungalow'];
        $montant = $model->calculPrixTotal($dateArrivee, $dateDepart, $idBungalow);
        $montant2 = $model->calculPrixFinal($dateArrivee, $dateDepart, $idBungalow);
        Flight::json (['netCalcul' => $montant, 'apresRemiseLongueDuree' => $montant2],200);
    }

    Flight::json ([],404);
});

Flight::route('POST /annuler/@id', function ($id) {
    $db = Base::ouvrir();
    $model = new ReservationModel($db);
    $resultat = $model->annuler((int) $id, jourDuFormulaire());

    if (isset($resultat['erreur'])) {
        page(['message' => ['type' => 'erreur', 'texte' => $resultat['erreur']]]);
        return;
    }

    $texte = sprintf(
        "Annulation enregistrée : pénalité %d %% (%s Ar), remboursement %s Ar, reste dû %s Ar.",
        $resultat['pourcentage'],
        number_format($resultat['penalite'], 0, ',', ' '),
        number_format($resultat['remboursement'], 0, ',', ' '),
        number_format($resultat['resteDu'], 0, ',', ' ')
    );
    page(['message' => ['type' => 'ok', 'texte' => $texte]]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::set('flight.log_errors', true);
Flight::map('error', function (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString();
});



Flight::start();
