<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$korisnik_id   = (int)$_SESSION['korisnik_id'];
$ime_korisnika = $_SESSION['email'] ?? '';
$uloga         = $_SESSION['uloga'] ?? 'gost';

/* Moji događaji */
$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE korisnik_id = ? ORDER BY datum_vreme DESC");
$stmt->execute([$korisnik_id]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Obaveštenja o obrisanim događajima (admin ih briše) – vezujemo po vlasnik_email upisanom pri brisanju */
$delStmt = $pdo->prepare("
    SELECT id, dogadjaj_id, naslov, razlog, administrator_id, kreiran
    FROM brisanja_dogadjaja
    WHERE vlasnik_email = ?
    ORDER BY kreiran DESC
    LIMIT 10
");
$delStmt->execute([$ime_korisnika]);
$deletedEvents = $delStmt->fetchAll(PDO::FETCH_ASSOC);

$title = "Moji događaji";
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar {
            background: rgba(0, 0, 0, 0.9);
            min-height: 100vh;
        }
        .sidebar h3 { color: #00d9ff; }
        .sidebar a {
            font-weight: 500; padding: 5px 0; display: block;
            color: #ccc; transition: 0.2s;
        }
        .sidebar a:hover { color: #fff; text-decoration: none; }
        .main-content h1 { color: #fff; }
        .card {
            border: none; border-radius: 15px; overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .card-img-top { height: 220px; object-fit: cover; }
        .card-body { background: #fff; padding: 20px; color: #000; }
        .card-title { font-size: 20px; font-weight: 600; color: #070101ff; }
        .card-text { font-size: 14px; color: #050101ff; }

        /* Kompaktna kartica obaveštenja */
        .notice-card{
            --radius:16px; --pad:12px;
            --line:#232323; --bg:#121212; --bg2:#151515; --muted:#a8a8a8; --accent:#dc3545;
            background:var(--bg); border:1px solid var(--line); border-radius:var(--radius);
            max-width: 880px; margin: 18px auto 0; overflow:hidden;
            box-shadow: 0 6px 18px rgba(0,0,0,.35);
        }
        .notice-header{
            display:flex; align-items:center; justify-content:space-between;
            padding:10px 14px; background:linear-gradient(90deg, var(--bg2), #111);
            border-bottom:1px solid var(--line);
        }
        .notice-left{display:flex; align-items:center; gap:.6rem}
        .notice-pill{
            width:24px; height:24px; border-radius:7px; background:var(--accent);
            color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center;
            font-size:14px;
        }
        .notice-title{margin:0; font-size:16px; color:#fff}
        .notice-count{color:var(--muted); font-size:12px}

        .notice-list{ padding:10px; }
        .notice-item{
            background:#141414; border:1px solid var(--line); border-left:3px solid var(--accent);
            border-radius:12px; padding:10px 12px; margin-bottom:8px;
        }
        .notice-top{
            display:flex; align-items:center; gap:8px; flex-wrap:wrap;
        }
        .notice-name{
            color:#fff; font-weight:600; font-size:14px;
            max-width: 100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
        }
        .notice-id{ color:var(--muted); font-size:12px }
        .notice-meta{ color:var(--muted); font-size:12px; margin-top:2px }

        /* Sklopivi razlog */
        .reason{
            margin-top:8px; background:#101010; border:1px solid #1f1f1f; border-radius:10px;
            padding:8px 10px; color:#ddd; font-size:13px; line-height:1.45; position:relative;
        }
        .reason[data-collapsed="true"]{
            max-height: 56px; overflow:hidden;
        }
        .reason[data-collapsed="true"]::after{
            content:""; position:absolute; left:0; right:0; bottom:0; height:28px;
            background:linear-gradient(180deg, rgba(16,16,16,0), rgba(16,16,16,1));
            pointer-events:none;
        }
        .reason-toggle{
            margin-top:6px; padding:4px 8px; font-size:12px; line-height:1;
            background:#181818; color:#e5e5e5; border:1px solid #2a2a2a; border-radius:8px;
        }
        .notice-footer{
            padding:8px 12px 12px; color:#9a9a9a; font-size:12px; border-top:1px dashed var(--line);
            text-align:center;
        }

        @media (max-width: 576px){
            .notice-card{ margin:12px auto 0; }
            .notice-item{ padding:10px }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-2 sidebar text-white p-4">
            <h3 class="mb-4">EasyEvent.com</h3>
            <p class="mb-4">
                <small>Prijavljen kao:<br>
                <b><?= htmlspecialchars($ime_korisnika) ?></b></small>
            </p>
            <ul class="nav flex-column">
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="index.php">
                        <span class="material-icons me-2">home</span> Home
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="my_events.php">
                        <span class="material-icons me-2">event_note</span> My Events
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="reviews.php">
                        <span class="material-icons me-2">star</span> Reviews
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="calendar.php">
                        <span class="material-icons me-2">calendar_month</span> Calendar
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="profile.php">
                        <span class="material-icons me-2">person</span> Profile
                    </a>
                </li>
                <li class="nav-item mt-4">
                    <a class="nav-link text-white d-flex align-items-center" href="logout.php">
                        <span class="material-icons me-2">logout</span> Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="col-md-10 main-content p-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="text-white">Moji Događaji</h1>
                <a href="create_event.php" class="btn btn-success d-flex align-items-center">
                    <span class="material-icons me-2">add</span> Kreiraj događaj
                </a>
            </div>

            <!-- Grid: Moji događaji -->
            <div class="row">
                <?php if (count($events) === 0): ?>
                    <p class="text-white">Niste još kreirali nijedan događaj.</p>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card h-100">
                                <?php
                                    $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
                                    $imgPath = "img/events/" . htmlspecialchars($slika);
                                ?>
                                <img src="<?= $imgPath ?>" class="card-img-top" alt="Event Image">
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <h5 class="card-title"><?= htmlspecialchars($event['naslov']) ?></h5>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <span class="material-icons" style="font-size:16px;">event</span>
                                            <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?>
                                        </small>
                                    </p>
                                    <div class="d-flex gap-2 mt-3">
                                        <a href="event_details.php?id=<?= (int)$event['id'] ?>" class="btn btn-outline-primary btn-sm">Pregledaj</a>
                                        <a href="edit_event.php?id=<?= (int)$event['id'] ?>" class="btn btn-outline-warning btn-sm">Izmeni</a>
                                        <a href="delete_event.php?id=<?= (int)$event['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Da li ste sigurni da želite da obrišete događaj?');">Obriši</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- OBAVEŠTENJA: obrisani događaji (admin) -->
            <div class="notice-card">
              <div class="notice-header">
                <div class="notice-left">
                  <div class="notice-pill">!</div>
                  <h4 class="notice-title">Obaveštenja o obrisanim događajima</h4>
                </div>
                <div class="notice-count">
                  <?= empty($deletedEvents) ? '0' : count($deletedEvents) ?> stavki
                </div>
              </div>

              <div class="notice-list">
                <?php if (empty($deletedEvents)): ?>
                  <div class="notice-item">
                    <div class="notice-top">
                      <div class="notice-name">Nema obrisanih događaja</div>
                    </div>
                    <div class="notice-meta">Kada administrator obriše neki vaš događaj, ovde će se pojaviti obaveštenje.</div>
                  </div>
                <?php else: ?>
                  <?php foreach ($deletedEvents as $d): ?>
                    <div class="notice-item">
                      <div class="notice-top">
                        <div class="notice-name">„<?= htmlspecialchars($d['naslov']) ?>”</div>
                        <?php if (!empty($d['dogadjaj_id'])): ?>
                          <div class="notice-id">#<?= (int)$d['dogadjaj_id'] ?></div>
                        <?php endif; ?>
                      </div>
                      <div class="notice-meta">
                        Obrisao admin ID: <?= (int)$d['administrator_id'] ?> ·
                        <?= date('d.m.Y. H:i', strtotime($d['kreiran'])) ?>
                      </div>

                      <div class="reason" data-collapsed="true" id="reason-<?= (int)$d['id'] ?>">
                        <span class="notice-id" style="display:block; margin-bottom:2px;">Razlog:</span>
                        <?= nl2br(htmlspecialchars($d['razlog'])) ?>
                      </div>
                      <button class="reason-toggle" data-target="reason-<?= (int)$d['id'] ?>">Prikaži ceo razlog</button>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>

              <div class="notice-footer">Prikazano najviše 10 poslednjih obaveštenja.</div>
            </div>

        </main>
    </div>
</div>

<script>
  // Toggle prikaz / sakrivanje razloga (kompaktno)
  document.addEventListener('click', function(e){
    if(!e.target.classList.contains('reason-toggle')) return;
    const id = e.target.getAttribute('data-target');
    const box = document.getElementById(id);
    const collapsed = box.getAttribute('data-collapsed') === 'true';
    box.setAttribute('data-collapsed', collapsed ? 'false' : 'true');
    e.target.textContent = collapsed ? 'Sakrij' : 'Prikaži ceo razlog';
  });
</script>
</body>
</html>
