<?php
// register.php
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $lozinka = $_POST['lozinka'];
    $potvrda = $_POST['potvrda'];

    if (empty($email) || empty($lozinka) || empty($potvrda)) {
        $error = 'Sva polja su obavezna.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email adresa nije validna.';
    } elseif ($lozinka !== $potvrda) {
        $error = 'Lozinke se ne poklapaju.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM korisnici WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = 'Korisnik sa ovom email adresom već postoji.';
        } else {
            $hash = password_hash($lozinka, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO korisnici (email, lozinka, uloga) VALUES (?, ?, 'registrovan')");
            $stmt->execute([$email, $hash]);
            header('Location: login.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Registracija</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .form-box {
            background: rgba(255,255,255,0.9);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0,0,0,0.3);
            max-width: 400px;
            width: 100%;
        }
    </style>
</head>
<body>
<div class="form-box">
    <h2 class="mb-4 text-center">Registracija</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
    <form method="post">
        <div class="mb-3">
            <label for="email" class="form-label">Email:</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="mb-3">
            <label for="lozinka" class="form-label">Lozinka:</label>
            <input type="password" class="form-control" id="lozinka" name="lozinka" required>
        </div>
        <div class="mb-3">
            <label for="potvrda" class="form-label">Potvrdite lozinku:</label>
            <input type="password" class="form-control" id="potvrda" name="potvrda" required>
        </div>
        <button type="submit" class="btn btn-success w-100">Registrujte se</button>
        <div class="text-center mt-3">
            <a href="login.php">Već imate nalog? Prijavite se!</a>
        </div>
    </form>
</div>
</body>
</html>

