<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\models\ReservationModel;

function ouvrirBase(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 10000');
    return $db;
}

if (($argv[1] ?? '') === 'worker') {
    $chemin = $argv[2];
    $id = (int) $argv[3];
    $pret = $chemin . '.ready.' . $id;
    $autrePret = $chemin . '.ready.' . (1 - $id);
    file_put_contents($pret, 'ready');
    $limite = microtime(true) + 10;
    while (!file_exists($autrePret) && microtime(true) < $limite) {
        usleep(10000);
    }

    if (!file_exists($autrePret)) {
        fwrite(STDERR, "Le second processus n'est pas prêt.\n");
        exit(2);
    }

    $model = new ReservationModel(ouvrirBase($chemin));
    $resultat = $model->enregistrerReservation([
        'id_bungalow' => 1,
        'nom_client' => 'Client ' . $id,
        'email' => 'client' . $id . '@exemple.test',
        'arrivee' => '2027-03-10',
        'depart' => '2027-03-12',
        'adultes' => 2,
        'enfants' => 0,
    ], '2027-01-01');

    if (isset($resultat['erreurs'])) {
        echo "REFUSEE\n";
        exit(0);
    }

    echo "ACCEPTEE\n";
    exit(0);
}

$chemin = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($chemin === false) {
    fwrite(STDERR, "Impossible de créer la base temporaire.\n");
    exit(1);
}

$processus = [];
try {
    $db = ouvrirBase($chemin);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 2, 120000)");
    $db = null;

    for ($id = 0; $id < 2; $id++) {
        $descripteurs = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', $chemin, (string) $id], $descripteurs, $pipes, __DIR__);
        if (!is_resource($process)) {
            throw new RuntimeException('Impossible de lancer un processus de test.');
        }
        fclose($pipes[0]);
        $processus[] = [$process, $pipes];
    }

    $sorties = [];
    foreach ($processus as [$process, $pipes]) {
        $sortie = trim(stream_get_contents($pipes[1]));
        $erreur = trim(stream_get_contents($pipes[2]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);
        if ($code !== 0) {
            throw new RuntimeException($erreur !== '' ? $erreur : "Processus terminé avec le code $code.");
        }
        $sorties[] = $sortie;
    }

    $db = ouvrirBase($chemin);
    $nombreReservations = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
    if (count(array_filter($sorties, static fn ($sortie) => $sortie === 'ACCEPTEE')) !== 1 ||
        count(array_filter($sorties, static fn ($sortie) => $sortie === 'REFUSEE')) !== 1 ||
        $nombreReservations !== 1) {
        fwrite(STDERR, 'Échec : ' . implode(', ', $sorties) . "; réservations enregistrées : $nombreReservations\n");
        exit(1);
    }

    echo "OK : une demande acceptée, une demande refusée, une seule réservation enregistrée.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
} finally {
    @unlink($chemin . '.ready.0');
    @unlink($chemin . '.ready.1');
    @unlink($chemin . '-shm');
    @unlink($chemin . '-wal');
    @unlink($chemin);
}
