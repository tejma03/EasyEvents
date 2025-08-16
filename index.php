<?php
session_start();
require_once 'db.php';

// Ako nije ulogovan, tretiraj kao gosta
if (!isset($_SESSION['korisnik_id'])) {
    $_SESSION['uloga'] = 'gost';
    $_SESSION['email'] = 'Gost korisnik';
}

$uloga         = $_SESSION['uloga'] ?? 'gost';
$korisnik_id   = $_SESSION['korisnik_id'] ?? null;
$ime_korisnika = $_SESSION['email'] ?? 'Korisnik';

// Svi događaji (isključi blokirane)
$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE status <> 'blokiran' ORDER BY datum_vreme DESC");
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Događaji gde je korisnik pozvan (isključi blokirane)
$pozvaniEvents = [];
if ($korisnik_id) {
    $stmt = $pdo->prepare("
        SELECT d.*
        FROM dogadjaji d
        JOIN zvanice z ON d.id = z.dogadjaj_id
        JOIN korisnici k ON z.email = k.email
        WHERE k.id = ? AND d.status <> 'blokiran'
        ORDER BY d.datum_vreme DESC
    ");
    $stmt->execute([$korisnik_id]);
    $pozvaniEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$title = "EasyEvent.com";
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($title) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar { background: rgba(0, 0, 0, 0.9); min-height: 100vh; }
        .sidebar h3 { color: #00d9ff; }
        .sidebar a { font-weight: 500; padding: 5px 0; display: block; color: #ccc; transition: .2s; }
        .sidebar a:hover { color: #fff; text-decoration: none; }
        .main-content h1 { color: #fff; }
        .material-icons { vertical-align: middle; }

        /* Slider */
        #slider-wrapper { overflow-x: hidden; white-space: nowrap; scroll-behavior: smooth; padding-bottom: 10px; }
        #event-slider { display: flex; gap: 16px; animation: slide-left 60s linear infinite; }
        @keyframes slide-left { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        .card-slider { min-width: 240px; max-width: 240px; border-radius: 10px; }
        .card-img-top { height: 120px; object-fit: cover; }
        .card-body { font-size: 14px; }

        /* Pending (na čekanju) izgled */
        .card-pending { background: #4b4b4b !important; color: #eaeaea !important; }
        .card-pending .card-img-top { opacity: .5; }
        .badge-pending { background: #ffc107; color: #1a1a1a; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-2 sidebar text-white p-4">
            <h3 class="mb-4">EasyEvent.com</h3>
            <p class="mb-4">
                <small>Prijavljen kao:<br><b><?= htmlspecialchars($ime_korisnika) ?></b></small>
            </p>
            <ul class="nav flex-column">
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="index.php">
                        <span class="material-icons me-2">home</span><span>Home</span>
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="my_events.php">
                        <span class="material-icons me-2">event</span><span>My Events</span>
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="reviews.php">
                        <span class="material-icons me-2">star</span><span>Reviews</span>
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="calendar.php">
                        <span class="material-icons me-2">calendar_month</span><span>Calendar</span>
                    </a>
                </li>
                <?php if ($uloga !== 'gost'): ?>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="profile.php">
                        <span class="material-icons me-2">person</span><span>Profile</span>
                    </a>
                </li>
                <li class="nav-item mt-4">
                    <a class="nav-link text-white d-flex align-items-center" href="logout.php">
                        <span class="material-icons me-2">logout</span><span>Logout</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Main content -->
        <main class="col-md-10 main-content p-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="text-white">Dobrodošli na <?= htmlspecialchars($title) ?></h1>
                <div class="d-flex gap-2">
                    <?php if ($uloga === 'gost'): ?>
                        <a href="register.php" class="btn btn-outline-light d-flex align-items-center">
                            <span class="material-icons me-2">person_add</span> Registrujte se
                        </a>
                    <?php else: ?>
                        <a href="create_event.php" class="btn btn-success d-flex align-items-center">
                            <span class="material-icons me-2">add</span> Kreiraj događaj
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pozvani događaji -->
            <?php if ($pozvaniEvents): ?>
                <h2 class="text-white">Događaji na koje ste pozvani</h2>
                <div class="row mb-5">
                    <?php foreach ($pozvaniEvents as $event): ?>
                        <?php
                            $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
                            $img   = 'img/events/' . htmlspecialchars($slika);
                            $isPending = ($event['status'] === 'na cekanju');
                        ?>
                        <div class="col-md-4 mb-4">
                            <div class="card <?= $isPending ? 'card-pending' : 'bg-dark text-white' ?>">
                                <img src="<?= $img ?>" class="card-img-top" style="height: 150px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($event['naslov']) ?></h5>
                                    <p><?= htmlspecialchars($event['opis']) ?></p>
                                    <p><small><?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?></small></p>
                                    <?php if ($isPending): ?>
                                        <span class="badge badge-pending">Čeka se odobrenje</span>
                                    <?php endif; ?>
                                    <a href="event_details.php?id=<?= (int)$event['id'] ?>" class="btn btn-outline-light btn-sm mt-2">Pregledaj</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Svi događaji (slider) -->
            <h2 class="text-white mt-5 mb-3">Svi Događaji</h2>
            <div id="slider-wrapper">
                <div class="d-flex" id="event-slider">
                    <?php
                    // Za "infinite" efekat — ponavljamo više puta
                    $loops = 8; // koliko puta da se lista duplira
                    for ($i = 0; $i < $loops; $i++):
                        foreach ($events as $event):
                            $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
                            $img   = 'img/events/' . htmlspecialchars($slika);
                            $isPending = ($event['status'] === 'na cekanju');
                    ?>
                        <div class="card <?= $isPending ? 'card-pending' : 'bg-dark text-white' ?> card-slider">
                            <img src="<?= $img ?>" class="card-img-top">
                            <div class="card-body">
                                <h6 class="card-title"><?= htmlspecialchars($event['naslov']) ?></h6>
                                <p class="card-text"><?= htmlspecialchars($event['opis']) ?></p>
                                <small>
                                    <span class="material-icons" style="font-size: 16px;">event</span>
                                    <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?>
                                </small>
                                <?php if ($isPending): ?>
                                    <div class="mt-2"><span class="badge badge-pending">Čeka se odobrenje</span></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php
                        endforeach;
                    endfor;
                    ?>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
