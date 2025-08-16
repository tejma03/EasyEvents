<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>EasyEvent - Dobrodošli</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap CSS -->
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

        .welcome-box {
            background: rgba(0, 0, 0, 0.6);
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            color: white;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 0 30px rgba(0,0,0,0.5);
        }

        .welcome-box h1 {
            font-size: 2.2rem;
            margin-bottom: 20px;
        }

        .welcome-box p {
            font-size: 1.1rem;
            margin-bottom: 30px;
        }

        .welcome-box .btn {
            width: 100%;
            margin-bottom: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="welcome-box">
    <h1>EasyEvent</h1>
    <p>Organizujte svoj savršen događaj! Rezervišite vašu proslavu, venčanje, rođendan ili korporativni događaj sa lakoćom.</p>

    <a href="login.php" class="btn btn-primary">Prijavite se</a>
    <a href="register.php" class="btn btn-success">Registrujte se</a>
    <a href="index.php" class="btn btn-light">Nastavi kao gost</a>
</div>

</body>
</html>
