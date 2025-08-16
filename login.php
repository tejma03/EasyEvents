<?php
// login.php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = trim($_POST['email'] ?? '');
    $lozinka = $_POST['lozinka'] ?? '';

    if ($email === '' || $lozinka === '') {
        $error = 'Sva polja su obavezna.';
    } else {
        // 1) Provera ADMIN-a
        $stmt = $pdo->prepare("SELECT id, email, lozinka FROM administratori WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($lozinka, $admin['lozinka'])) {
            $_SESSION['admin_id']    = (int)$admin['id'];
            $_SESSION['korisnik_id'] = null;
            $_SESSION['email']       = $admin['email'];
            $_SESSION['uloga']       = 'administrator';
            header('Location: index_admin.php');
            exit;
        }

        // 2) Provera KORISNIKA
        $stmt = $pdo->prepare("SELECT id, email, lozinka, uloga, status FROM korisnici WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $korisnik = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($korisnik && password_verify($lozinka, $korisnik['lozinka'])) {

            $status = strtolower($korisnik['status']);

            if ($status === 'blokiran') {
                $error = 'Vaš nalog je blokiran. Kontaktirajte administratora.';
            } elseif ($status === 'na cekanju') {
                $error = 'Vaš nalog čeka odobrenje administratora. Pokušajte kasnije.';
            } else {
                // status = odobren → dozvoljena prijava
                $_SESSION['korisnik_id'] = (int)$korisnik['id'];
                $_SESSION['email']       = $korisnik['email'];
                $_SESSION['uloga']       = $korisnik['uloga'];

                if (strtolower($korisnik['uloga']) === 'administrator') {
                    header('Location: index_admin.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        } else {
            $error = 'Pogrešan email ili lozinka.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Prijava</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            display: flex; align-items: center; justify-content: center;
            height: 100vh; margin: 0;
        }
        .form-box {
            background: rgba(255,255,255,0.9);
            padding: 30px; border-radius: 15px;
            box-shadow: 0 0 30px rgba(0,0,0,0.3);
            max-width: 400px; width: 100%;
        }
    </style>
</head>
<body>
<div class="form-box">
    <h2 class="mb-4 text-center">Prijava</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" novalidate>
        <div class="mb-3">
            <label for="email" class="form-label">Email:</label>
            <input type="email" class="form-control" id="email" name="email" required autofocus>
        </div>
        <div class="mb-3">
            <label for="lozinka" class="form-label">Lozinka:</label>
            <input type="password" class="form-control" id="lozinka" name="lozinka" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Prijavite se</button>
        <div class="text-center mt-3">
            <a href="register.php">Nemate nalog? Registrujte se!</a>
        </div>
    </form>
</div>
</body>
</html>
