<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id']) || $_SESSION['uloga'] === 'gost') {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naslov = trim($_POST['naslov']);
    $opis = trim($_POST['opis']);
    $datum = $_POST['datum'];
    $slika = $_POST['slika'] ?? 'img1.jpg';

    $pokloni = $_POST['poklon_naziv'] ?? [];
    $linkovi = $_POST['poklon_link'] ?? [];
    $zvanice_emails = array_filter(array_map('trim', explode("\n", $_POST['zvanice_emails'] ?? '')));

    if (empty($naslov) || empty($datum)) {
        $error = "Naslov i datum su obavezni.";
    } else {
        // 1. Kreiranje događaja
        $stmt = $pdo->prepare("INSERT INTO dogadjaji (korisnik_id, naslov, opis, datum_vreme, slika) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['korisnik_id'],
            $naslov,
            $opis,
            $datum,
            $slika
        ]);
        $dogadjaj_id = $pdo->lastInsertId();

        // 2. Ubacivanje poklona u listu želja
        $stmtGift = $pdo->prepare("INSERT INTO lista_zelja (naziv_poklona, link, dogadjaj_id, korisnik_id) VALUES (?, ?, ?, ?)");
        foreach ($pokloni as $i => $naziv) {
            $naziv = trim($naziv);
            $link = trim($linkovi[$i] ?? '');
            if (!empty($naziv)) {
                $stmtGift->execute([$naziv, $link, $dogadjaj_id, $_SESSION['korisnik_id']]);
            }
        }

        // 3. Ubacivanje zvanica
        $stmtGuest = $pdo->prepare("INSERT INTO zvanice (dogadjaj_id, email) VALUES (?, ?)");
        foreach ($zvanice_emails as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $stmtGuest->execute([$dogadjaj_id, $email]);
            }
        }

        $success = "Događaj uspešno kreiran sa listom želja i zvanicama!";
    }
}
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Kreiraj događaj</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }
        .form-box {
            background: rgba(255,255,255,0.95);
            padding: 30px;
            border-radius: 15px;
            max-width: 900px;
            margin: 60px auto;
            box-shadow: 0 0 30px rgba(0,0,0,0.3);
        }
        .image-option {
            display: inline-block;
            margin: 5px;
            text-align: center;
        }
        .image-option input[type="radio"] {
            display: none;
        }
        .image-option img {
            width: 100px;
            height: 80px;
            object-fit: cover;
            border: 3px solid transparent;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
        }
        .image-option input[type="radio"]:checked + img {
            border-color: #0d6efd;
            transform: scale(1.05);
        }
    </style>
</head>
<body>

<div class="form-box">
    <h2 class="mb-4 text-center">Kreiraj događaj</h2>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label for="naslov" class="form-label">Naslov</label>
            <input type="text" name="naslov" class="form-control" required>
        </div>

        <div class="mb-3">
            <label for="opis" class="form-label">Opis</label>
            <textarea name="opis" class="form-control" rows="3"></textarea>
        </div>

        <div class="mb-3">
            <label for="datum" class="form-label">Datum i vreme</label>
            <input type="datetime-local" name="datum" class="form-control" required>
        </div>

        <div class="mb-4">
            <label class="form-label d-block">Odaberite sliku:</label>
            <div>
                <?php
                $slike = ['image1.jpg', 'image2.jpg', 'image3.jpg', 'image4.jpg', 'image5.jpg'];
                foreach ($slike as $index => $img): ?>
                    <label class="image-option">
                        <input type="radio" name="slika" value="<?= $img ?>" <?= $index === 0 ? 'checked' : '' ?>>
                        <img src="img/events/<?= $img ?>" alt="slika<?= $index + 1 ?>">
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <hr>
        <h4>Lista želja</h4>
        <div id="gift-container">
            <div class="row mb-2">
                <div class="col-md-5">
                    <input type="text" name="poklon_naziv[]" class="form-control" placeholder="Naziv poklona">
                </div>
                <div class="col-md-5">
                    <input type="url" name="poklon_link[]" class="form-control" placeholder="Link do proizvoda (opciono)">
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm mb-3" onclick="addGift()">+ Dodaj još</button>

        <hr>
        <h4>Zvanice</h4>
        <div class="mb-3">
            <label for="zvanice_emails" class="form-label">Email adrese zvanica (jedna po redu):</label>
            <textarea name="zvanice_emails" class="form-control" rows="5" placeholder="primer1@email.com&#10;primer2@email.com"></textarea>
        </div>

        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Sačuvaj događaj</button>
            <a href="index.php" class="btn btn-secondary">Nazad</a>
        </div>
    </form>
</div>

<script>
function addGift() {
    const container = document.getElementById('gift-container');
    const div = document.createElement('div');
    div.className = 'row mb-2';
    div.innerHTML = `
        <div class="col-md-5">
            <input type="text" name="poklon_naziv[]" class="form-control" placeholder="Naziv poklona">
        </div>
        <div class="col-md-5">
            <input type="url" name="poklon_link[]" class="form-control" placeholder="Link do proizvoda (opciono)">
        </div>
    `;
    container.appendChild(div);
}
</script>

</body>
</html>
