<?php
session_start();
include "config.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php"); exit;
}

$id = intval($_GET['id'] ?? 0);
if($id <= 0){ header("Location: index.php"); exit; }

$stmt = $conn->prepare("
    SELECT e.*, u.name AS creator_name
    FROM events e
    LEFT JOIN users u ON e.user_id = u.id
    WHERE e.id = ?
");
$stmt->execute([$id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$event){ header("Location: index.php"); exit; }

$user    = $_SESSION['user'];
$baseUrl = rtrim(dirname($_SERVER['PHP_SELF']), '/');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($event['title']) ?> — EventManager</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .detail-hero {
      width: 100%; height: 320px; object-fit: cover;
      border-radius: var(--radius); display: block;
    }
    .detail-hero-placeholder {
      width: 100%; height: 320px;
      background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
      border-radius: var(--radius);
      display: flex; align-items: center; justify-content: center;
      font-size: 64px; color: var(--muted);
    }
    .detail-body {
      max-width: 760px; margin: 0 auto;
      padding: 32px 24px 60px;
      position: relative; z-index: 1;
    }
    .detail-meta {
      display: flex; align-items: center; gap: 12px;
      flex-wrap: wrap; margin: 20px 0 12px;
    }
    .detail-title {
      font-family: 'Syne', sans-serif;
      font-size: 36px; font-weight: 800;
      line-height: 1.2; margin-bottom: 20px;
    }
    .detail-divider {
      height: 1px; background: var(--border); margin: 24px 0;
    }
    .detail-description {
      font-size: 16px; line-height: 1.85;
      color: #cbd5e1; white-space: pre-line;
    }
    .info-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 16px; margin: 28px 0;
    }
    .info-item {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 16px;
    }
    .info-item-label {
      font-size: 11px; text-transform: uppercase;
      letter-spacing: 0.08em; color: var(--muted);
      margin-bottom: 6px; font-weight: 600;
    }
    .info-item-value {
      font-family: 'Syne', sans-serif;
      font-size: 17px; font-weight: 700;
    }
    .back-btn {
      display: inline-flex; align-items: center; gap: 8px;
      color: var(--muted); text-decoration: none;
      font-size: 14px; transition: color 0.2s; margin-bottom: 20px;
    }
    .back-btn:hover { color: var(--text); }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="container navbar-inner">
    <a href="index.php" class="navbar-brand">
      <span class="dot"></span>
      Event<span>Manager</span>
    </a>
    <div class="navbar-right">
      <div class="user-badge">
        <div class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
        <?= htmlspecialchars($user['name']) ?>
      </div>
      <a href="logout.php" class="btn btn-ghost btn-sm">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
        </svg>
        Déconnexion
      </a>
    </div>
  </div>
</nav>

<div class="detail-body">

  <a href="index.php" class="back-btn">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
    </svg>
    Retour au dashboard
  </a>

  <!-- Image -->
  <?php if($event['image']): ?>
    <img
      src="uploads/<?= htmlspecialchars($event['image']) ?>"
      alt="<?= htmlspecialchars($event['title']) ?>"
      class="detail-hero"
      onerror="this.style.display='none';document.getElementById('ph').style.display='flex'">
    <div id="ph" class="detail-hero-placeholder" style="display:none">📅</div>
  <?php else: ?>
    <div class="detail-hero-placeholder">📅</div>
  <?php endif; ?>

  <!-- Badges -->
  <div class="detail-meta">
    <span class="badge badge-blue">Événement</span>
    <?php
      $dateObj = $event['date'] ? new DateTime($event['date']) : null;
      $now     = new DateTime();
      if($dateObj){
        if($dateObj->format('Y-m-d') === $now->format('Y-m-d')){
          echo '<span class="badge badge-green">Aujourd\'hui</span>';
        } elseif($dateObj > $now){
          echo '<span class="badge badge-yellow">À venir</span>';
        } else {
          echo '<span class="badge" style="background:rgba(100,116,139,0.15);color:var(--muted)">Passé</span>';
        }
      }
    ?>
  </div>

  <!-- Titre -->
  <h1 class="detail-title"><?= htmlspecialchars($event['title']) ?></h1>

  <!-- Info grid -->
  <div class="info-grid">
    <div class="info-item">
      <div class="info-item-label">📅 Date</div>
      <div class="info-item-value">
        <?= $event['date'] ? date('d M Y', strtotime($event['date'])) : '—' ?>
      </div>
    </div>
    <div class="info-item">
      <div class="info-item-label">🗓️ Jour</div>
      <div class="info-item-value">
        <?php
          $jours = [
            'Sunday'   => 'Dimanche', 'Monday' => 'Lundi',
            'Tuesday'  => 'Mardi',  'Wednesday' => 'Mercredi',
            'Thursday' => 'Jeudi',  'Friday'    => 'Vendredi',
            'Saturday' => 'Samedi'
          ];
          echo $event['date'] ? $jours[date('l', strtotime($event['date']))] : '—';
        ?>
      </div>
    </div>
    <div class="info-item">
      <div class="info-item-label">⏳ Dans</div>
      <div class="info-item-value">
        <?php
          if($dateObj){
            $diff = $now->diff($dateObj);
            if($dateObj->format('Y-m-d') === $now->format('Y-m-d')) echo "Aujourd'hui";
            elseif($dateObj > $now) echo $diff->days . ' jours';
            else echo 'Passé';
          } else echo '—';
        ?>
      </div>
    </div>
    <div class="info-item">
      <div class="info-item-label">🔖 Créé par</div>
      <div class="info-item-value" style="font-size:15px">
        <?= htmlspecialchars($event['creator_name'] ?? 'Inconnu') ?>
      </div>
    </div>
  </div>

  <div class="detail-divider"></div>

  <!-- Description -->
  <div class="info-item-label" style="margin-bottom:12px">📝 Description</div>
  <div class="detail-description">
    <?php if($event['description']): ?>
      <?= nl2br(htmlspecialchars($event['description'])) ?>
    <?php else: ?>
      <span style="color:var(--muted);font-style:italic">Aucune description fournie.</span>
    <?php endif; ?>
  </div>

  <div class="detail-divider"></div>

  <!-- Actions -->
  <div style="display:flex; gap:12px; margin-top:8px">
    <a href="index.php" class="btn btn-ghost">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
      </svg>
      Retour
    </a>
    <button class="btn btn-danger" onclick="confirmDelete(<?= $event['id'] ?>)">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
      </svg>
      Supprimer cet événement
    </button>
  </div>

</div>

<script>
function confirmDelete(id){
  if(!confirm('Supprimer cet événement définitivement ?')) return;
  fetch('delete_event.php?id=' + id)
    .then(r => r.text())
    .then(res => {
      if(res.trim() === 'success'){
        window.location.href = 'index.php';
      }
    });
}
</script>
</body>
</html>