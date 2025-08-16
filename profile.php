<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['korisnik_id'];

// Dohvatanje podataka o korisniku
$stmt = $pdo->prepare("SELECT email, uloga, kreiran, slika, nickname, biografija FROM korisnici WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Dohvatanje događaja korisnika sa slikama
$stmt = $pdo->prepare("SELECT id, naslov, slika FROM dogadjaji WHERE korisnik_id = ?");
$stmt->execute([$userId]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Profil korisnika</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
            color: white;
        }
        .profile-box {
            background: rgba(0, 0, 0, 0.75);
            padding: 30px;
            border-radius: 20px;
            max-width: 1000px;
            margin: 60px auto;
            box-shadow: 0 0 30px rgba(0,0,0,0.8);
        }
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fff;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="profile-box text-center">
        <img src="img/<?= htmlspecialchars($user['slika']) ?>" class="avatar" alt="Profilna slika">
        <h4><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></h4>
        <h5><strong>Status:</strong> <?= htmlspecialchars($user['uloga']) ?></h5>
        <h5><strong>Nadimak:</strong> <?= htmlspecialchars($user['nickname']) ?: 'Nije unet' ?></h5>
        <p><strong>Biografija:</strong> <?= nl2br(htmlspecialchars($user['biografija'])) ?: 'Nema biografije.' ?></p>
        <p><strong>Nalog kreiran:</strong> <?= date('d.m.Y', strtotime($user['kreiran'])) ?></p>

        <a href="index.php" class="btn btn-light mt-2">Nazad</a>
        <a href="edit_profile.php" class="btn btn-primary mt-2">Izmeni Profil</a>
        <a href="change_password.php" class="btn btn-warning mt-2">Promeni lozinku</a>

        <hr class="text-white">
        <h4 class="mb-4 text-start">Moji Događaji</h4>

        <div class="row">
            <?php if ($events): ?>
                <?php foreach ($events as $event): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <?php
                                $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
                                $putanja = 'img/events/' . $slika;
                                if (!file_exists($putanja)) {
                                    $putanja = 'img/events/img1.jpg';
                                }
                            ?>
                            <img src="<?= htmlspecialchars($putanja) ?>" class="card-img-top" alt="Event Image" style="height: 200px; object-fit: cover;">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($event['naslov']) ?></h5>
                                <a href="event_details.php?id=<?= $event['id'] ?>" class="btn btn-outline-primary btn-sm">Pregledaj</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-white">Nemate kreiranih događaja.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>


