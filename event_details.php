<?php
session_start();
require_once 'db.php';

$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($event_id === 0) {
    echo "Nevalidan ID događaja.";
    exit;
}

// Uloga korisnika
$uloga = $_SESSION['uloga'] ?? 'gost';
$korisnik_id = $_SESSION['korisnik_id'] ?? null;

// Dohvati događaj
$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    echo "Događaj nije pronađen.";
    exit;
}

// Dohvati listu želja
$wishStmt = $pdo->prepare("SELECT * FROM lista_zelja WHERE dogadjaj_id = ?");
$wishStmt->execute([$event_id]);
$listaZelja = $wishStmt->fetchAll();

// Dohvati zvanice
$zvaniceStmt = $pdo->prepare("SELECT * FROM zvanice WHERE dogadjaj_id = ?");
$zvaniceStmt->execute([$event_id]);
$zvanice = $zvaniceStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Detalji događaja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <h2 class="mb-4">Detalji događaja</h2>

    <div class="card mb-4">
        <div class="card-body">
            <h4><?= htmlspecialchars($event['naslov']) ?></h4>
            <p><strong>Opis:</strong> <?= nl2br(htmlspecialchars($event['opis'])) ?></p>
            <p><strong>Datum:</strong> <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?></p>
            <img src="img/events/<?= htmlspecialchars($event['slika']) ?>" alt="Slika događaja" class="img-fluid rounded" style="max-width: 300px;">
        </div>
    </div>

    <h5>Lista želja</h5>
    <?php if (count($listaZelja) > 0): ?>
        <ul class="list-group mb-4">
            <?php foreach ($listaZelja as $poklon): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?= htmlspecialchars($poklon['naziv_poklona']) ?></strong>
                        <?php if ($poklon['link']): ?>
                            <a href="<?= htmlspecialchars($poklon['link']) ?>" target="_blank">[link]</a>
                        <?php endif; ?>
                    </div>
                    <span class="badge bg-<?= $poklon['status'] === 'rezervisano' ? 'danger' : 'success' ?>">
                        <?= $poklon['status'] === 'rezervisano' ? 'Rezervisano' : 'Dostupno' ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="text-muted">Nema unetih poklona.</p>
    <?php endif; ?>

    <h5>Zvanice</h5>
    <?php if (count($zvanice) > 0): ?>
        <ul class="list-group">
            <?php foreach ($zvanice as $z): ?>
                <li class="list-group-item">
                    <?= htmlspecialchars($z['ime']) ?> (<?= htmlspecialchars($z['email']) ?>)
                    <span class="badge bg-secondary float-end">Status: <?= htmlspecialchars($z['status']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="text-muted">Nema unetih zvanica.</p>
    <?php endif; ?>

    <a href="index.php" class="btn btn-secondary mt-4">Nazad</a>
</div>
</body>
</html>
