<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id']) || $_SESSION['uloga'] === 'gost') {
    header("Location: login.php");
    exit;
}

$korisnik_id = $_SESSION['korisnik_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$event_id = intval($_GET['id']);

// Provera da li događaj pripada korisniku
$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
$stmt->execute([$event_id, $korisnik_id]);
$event = $stmt->fetch();

if (!$event) {
    // Događaj ne postoji ili ne pripada korisniku
    header("Location: index.php");
    exit;
}

// Prvo obriši povezane zvanice i poklone
$pdo->prepare("DELETE FROM zvanice WHERE dogadjaj_id = ?")->execute([$event_id]);
$pdo->prepare("DELETE FROM lista_zelja WHERE dogadjaj_id = ?")->execute([$event_id]);

// Zatim obriši sam događaj
$pdo->prepare("DELETE FROM dogadjaji WHERE id = ?")->execute([$event_id]);

header("Location: index.php");
exit;
?>
