<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id']) || $_SESSION['uloga'] === 'gost') {
    header('Location: login.php');
    exit;
}

$korisnik_id = (int)$_SESSION['korisnik_id'];

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$event_id = (int)$_GET['id'];
$error = '';
$success = '';

// Provera vlasništva i dohvat događaja
$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
$stmt->execute([$event_id, $korisnik_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die("Događaj nije pronađen ili nemate dozvolu za izmenu.");
}

/* -------------------- DELETE akције (GET) -------------------- */
// Brisanje zvanice
if (isset($_GET['delete_guest'])) {
    $guestId = (int)$_GET['delete_guest'];
    $del = $pdo->prepare("DELETE FROM zvanice WHERE id = ? AND dogadjaj_id = ?");
    $del->execute([$guestId, $event_id]);
    header("Location: edit_event.php?id={$event_id}&msg=guest_deleted");
    exit;
}
// Brisanje želje
if (isset($_GET['delete_gift'])) {
    $giftId = (int)$_GET['delete_gift'];
    $del = $pdo->prepare("DELETE FROM lista_zelja WHERE id = ? AND dogadjaj_id = ?");
    $del->execute([$giftId, $event_id]);
    header("Location: edit_event.php?id={$event_id}&msg=gift_deleted");
    exit;
}

/* -------------------- SUBMIT (POST) -------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naslov = trim($_POST['naslov'] ?? '');
    $opis   = trim($_POST['opis'] ?? '');
    $datum  = $_POST['datum'] ?? '';
    $slika  = $_POST['slika'] ?? 'img1.jpg';

    if ($naslov === '' || $datum === '') {
        $error = "Naslov i datum su obavezni.";
    } else {
        // 1) Izmena događaja
        $up = $pdo->prepare("UPDATE dogadjaji 
                             SET naslov=?, opis=?, datum_vreme=?, slika=?, azuriran=NOW()
                             WHERE id=? AND korisnik_id=?");
        $up->execute([$naslov, $opis, $datum, $slika, $event_id, $korisnik_id]);

        // 2) Izmena postojećih zvanica
        if (!empty($_POST['zvanice']) && is_array($_POST['zvanice'])) {
            foreach ($_POST['zvanice'] as $z) {
                if (!isset($z['id'])) continue;
                $z_id    = (int)$z['id'];
                $z_ime   = trim($z['ime'] ?? '');
                $z_email = trim($z['email'] ?? '');
                if ($z_ime !== '' && $z_email !== '') {
                    $upd = $pdo->prepare("UPDATE zvanice 
                                          SET ime = ?, email = ?, azuriran = NOW()
                                          WHERE id = ? AND dogadjaj_id = ?");
                    $upd->execute([$z_ime, $z_email, $z_id, $event_id]);
                }
            }
        }

        // 3) Dodavanje nove zvanice
        if (!empty($_POST['nova_zvanica_ime']) && !empty($_POST['nova_zvanica_email'])) {
            $n_ime   = trim($_POST['nova_zvanica_ime']);
            $n_email = trim($_POST['nova_zvanica_email']);
            $ins = $pdo->prepare("INSERT INTO zvanice (dogadjaj_id, ime, email) VALUES (?, ?, ?)");
            $ins->execute([$event_id, $n_ime, $n_email]);
        }

        // 4) Izmena postojećih želja
        if (!empty($_POST['zelje']) && is_array($_POST['zelje'])) {
            foreach ($_POST['zelje'] as $g) {
                if (!isset($g['id'])) continue;
                $g_id   = (int)$g['id'];
                $naziv  = trim($g['naziv'] ?? '');
                $link   = trim($g['link'] ?? '');
                if ($naziv !== '') {
                    $upd = $pdo->prepare("UPDATE lista_zelja 
                                          SET naziv_poklona = ?, link = ?, azuriran = NOW()
                                          WHERE id = ? AND dogadjaj_id = ?");
                    $upd->execute([$naziv, $link, $g_id, $event_id]);
                }
            }
        }

        // 5) Dodavanje nove želje
        if (!empty($_POST['nova_zelja_naziv'])) {
            $nnaziv = trim($_POST['nova_zelja_naziv']);
            $nlink  = trim($_POST['nova_zelja_link'] ?? '');
            if ($nnaziv !== '') {
                $ins = $pdo->prepare("INSERT INTO lista_zelja (naziv_poklona, link, dogadjaj_id, korisnik_id, status, kreiran) 
                                      VALUES (?, ?, ?, ?, 'nije prihvaćen', NOW())");
                $ins->execute([$nnaziv, $nlink, $event_id, $korisnik_id]);
            }
        }

        $success = "Izmene su sačuvane.";
        // Osveži događaj
        $stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
        $stmt->execute([$event_id, $korisnik_id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/* -------------------- Dohvati zvanice i želje za prikaz -------------------- */
$zstmt = $pdo->prepare("SELECT * FROM zvanice WHERE dogadjaj_id = ? ORDER BY kreiran ASC");
$zstmt->execute([$event_id]);
$zvanice = $zstmt->fetchAll(PDO::FETCH_ASSOC);

$gstmt = $pdo->prepare("SELECT * FROM lista_zelja WHERE dogadjaj_id = ? ORDER BY kreiran ASC");
$gstmt->execute([$event_id]);
$zelje = $gstmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'guest_deleted') $success = "Zvanica je obrisana.";
    if ($_GET['msg'] === 'gift_deleted')  $success = "Poklon je obrisan.";
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Izmeni događaj</title>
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
            max-width: 1000px;
            margin: 60px auto;
            box-shadow: 0 0 30px rgba(0,0,0,0.3);
        }
        .image-option { display: inline-block; margin: 5px; text-align: center; }
        .image-option input[type="radio"] { display: none; }
        .image-option img {
            width: 100px; height: 80px; object-fit: cover;
            border: 3px solid transparent; border-radius: 10px; cursor: pointer; transition: .3s;
        }
        .image-option input[type="radio"]:checked + img { border-color: #0d6efd; transform: scale(1.05); }
        .mini-actions a { margin-right: 6px; }
        .section-title { margin-top: 24px; }
    </style>
</head>
<body>
<div class="form-box">
    <h2 class="mb-4 text-center">Izmeni događaj</h2>

    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

    <form method="post">
        <!-- Osnovni podaci -->
        <div class="mb-3">
            <label class="form-label">Naslov</label>
            <input type="text" name="naslov" class="form-control" value="<?= htmlspecialchars($event['naslov']) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Opis</label>
            <textarea name="opis" class="form-control" rows="3"><?= htmlspecialchars($event['opis']) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Datum i vreme</label>
            <input type="datetime-local" name="datum" class="form-control"
                   value="<?= date('Y-m-d\TH:i', strtotime($event['datum_vreme'])) ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label d-block">Odaberite sliku:</label>
            <?php
            $slike = ['image1.jpg','image2.jpg','image3.jpg','image4.jpg','image5.jpg'];
            foreach ($slike as $img):
                $checked = ($event['slika'] === $img) ? 'checked' : '';
            ?>
                <label class="image-option">
                    <input type="radio" name="slika" value="<?= $img ?>" <?= $checked ?>>
                    <img src="img/events/<?= $img ?>" alt="<?= $img ?>">
                </label>
            <?php endforeach; ?>
        </div>

        <hr>
        <!-- ZVANICE -->
        <h4 class="section-title">Zvanice</h4>

        <?php if (empty($zvanice)): ?>
            <p class="text-muted">Još uvek nema zvanica za ovaj događaj.</p>
        <?php else: ?>
            <?php foreach ($zvanice as $i => $z): ?>
                <div class="row g-2 align-items-end mb-2">
                    <div class="col-md-5">
                        <label class="form-label">Ime</label>
                        <input type="text" name="zvanice[<?= $i ?>][ime]" class="form-control"
                               value="<?= htmlspecialchars($z['ime']) ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Email</label>
                        <input type="email" name="zvanice[<?= $i ?>][email]" class="form-control"
                               value="<?= htmlspecialchars($z['email']) ?>" required>
                    </div>
                    <div class="col-md-2 mini-actions">
                        <input type="hidden" name="zvanice[<?= $i ?>][id]" value="<?= (int)$z['id'] ?>">
                        <a class="btn btn-outline-danger w-100"
                           href="edit_event.php?id=<?= $event_id ?>&delete_guest=<?= (int)$z['id'] ?>"
                           onclick="return confirm('Obrisati ovu zvanicu?');">Obriši</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Nova zvanica -->
        <div class="row g-2 align-items-end mt-3 mb-4">
            <div class="col-md-5">
                <label class="form-label">Novo ime zvanice</label>
                <input type="text" name="nova_zvanica_ime" class="form-control" placeholder="Ime">
            </div>
            <div class="col-md-5">
                <label class="form-label">Novi email zvanice</label>
                <input type="email" name="nova_zvanica_email" class="form-control" placeholder="email@primer.com">
            </div>
        </div>

        <hr>
        <!-- LISTA ŽELJA -->
        <h4 class="section-title">Lista želja (pokloni)</h4>

        <?php if (empty($zelje)): ?>
            <p class="text-muted">Nema unetih poklona.</p>
        <?php else: ?>
            <?php foreach ($zelje as $j => $gift): ?>
                <div class="row g-2 align-items-end mb-2">
                    <div class="col-md-5">
                        <label class="form-label">Naziv poklona</label>
                        <input type="text" name="zelje[<?= $j ?>][naziv]" class="form-control"
                               value="<?= htmlspecialchars($gift['naziv_poklona']) ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Link</label>
                        <input type="url" name="zelje[<?= $j ?>][link]" class="form-control"
                               value="<?= htmlspecialchars($gift['link']) ?>">
                    </div>
                    <div class="col-md-2 mini-actions">
                        <input type="hidden" name="zelje[<?= $j ?>][id]" value="<?= (int)$gift['id'] ?>">
                        <a class="btn btn-outline-danger w-100"
                           href="edit_event.php?id=<?= $event_id ?>&delete_gift=<?= (int)$gift['id'] ?>"
                           onclick="return confirm('Obrisati ovaj poklon?');">Obriši</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Nova želja -->
        <div class="row g-2 align-items-end mt-3">
            <div class="col-md-5">
                <label class="form-label">Naziv novog poklona</label>
                <input type="text" name="nova_zelja_naziv" class="form-control" placeholder="npr. Set čaša">
            </div>
            <div class="col-md-5">
                <label class="form-label">Link (opciono)</label>
                <input type="url" name="nova_zelja_link" class="form-control" placeholder="https://...">
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Sačuvaj izmene</button>
            <a href="event_details.php?id=<?= $event_id ?>" class="btn btn-outline-info">Nazad na detalje</a>
            <a href="index.php" class="btn btn-secondary">Početna</a>
        </div>
    </form>
</div>
</body>
</html>
