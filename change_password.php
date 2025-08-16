<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['korisnik_id'];
$poruka = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stara = $_POST['stara_lozinka'];
    $nova = $_POST['nova_lozinka'];
    $potvrda = $_POST['potvrda_lozinke'];

    // Proveri da li su sve lozinke unete
    if (empty($stara) || empty($nova) || empty($potvrda)) {
        $poruka = '<div class="alert alert-danger">Sva polja su obavezna.</div>';
    } elseif ($nova !== $potvrda) {
        $poruka = '<div class="alert alert-danger">Nova lozinka i potvrda se ne poklapaju.</div>';
    } else {
        // Dohvati trenutnu lozinku iz baze
        $stmt = $pdo->prepare("SELECT lozinka FROM korisnici WHERE id = ?");
        $stmt->execute([$userId]);
        $korisnik = $stmt->fetch();

        if ($korisnik && password_verify($stara, $korisnik['lozinka'])) {
            // Updejtuj lozinku
            $novaHash = password_hash($nova, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE korisnici SET lozinka = ? WHERE id = ?");
            $update->execute([$novaHash, $userId]);
            $poruka = '<div class="alert alert-success">Lozinka je uspešno promenjena.</div>';
        } else {
            $poruka = '<div class="alert alert-danger">Stara lozinka nije tačna.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Promena lozinke</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }
        .form-box {
            background: rgba(0, 0, 0, 0.85);
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            margin: 60px auto;
            color: white;
        }
        label {
            color: #ccc;
        }
    </style>
</head>
<body>

<div class="form-box">
    <h3 class="mb-4 text-center">Promeni lozinku</h3>

    <?php echo $poruka; ?>

    <form method="post">
        <div class="mb-3">
            <label for="stara_lozinka">Stara lozinka</label>
            <input type="password" name="stara_lozinka" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="nova_lozinka">Nova lozinka</label>
            <input type="password" name="nova_lozinka" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="potvrda_lozinke">Potvrdi novu lozinku</label>
            <input type="password" name="potvrda_lozinke" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-success">Sačuvaj novu lozinku</button>
        <a href="profile.php" class="btn btn-secondary">Nazad</a>
    </form>
</div>

</body>
</html>
