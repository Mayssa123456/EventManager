<?php
session_start();
include "config.php";

// 🔒 Non connecté → login
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// 🔒 Admin → redirigé vers son dashboard
if($_SESSION['user']['role'] === 'admin'){
    header("Location: admin.php");
    exit;
}

$user = $_SESSION['user'];

// Stats (lecture seule)
$totalEvents    = $conn->query("SELECT COUNT(*) FROM events")->fetchColumn();
$todayEvents    = $conn->query("SELECT COUNT(*) FROM events WHERE date = CURDATE()")->fetchColumn();
$upcomingEvents = $conn->query("SELECT COUNT(*) FROM events WHERE date > CURDATE()")->fetchColumn();

// Réservations de l'utilisateur connecté
$stmtRes = $conn->prepare("SELECT event_id FROM reservations WHERE user_id = ?");
$stmtRes->execute([$user['id']]);
$reservedIds = $stmtRes->fetchAll(PDO::FETCH_COLUMN);

// Événements
$result = $conn->query("SELECT * FROM events ORDER BY date DESC");
$events = $result->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Événements — EventManager</title>
  <link rel="stylesheet" href="style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

<div class="dashboard">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-section">
      <div class="sidebar-label">Navigation</div>
      <a href="index.php" class="sidebar-item active">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
        </svg>
        Événements
      </a>
      <a href="mes_reservations.php" class="sidebar-item">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M5 13l4 4L19 7"/>
        </svg>
        Mes réservations
      </a>
    </div>

    <div class="sidebar-section" style="margin-top:16px">
      <div class="sidebar-label">Statistiques</div>
      <div style="padding:12px;background:rgba(99,102,241,0.08);border-radius:10px;margin-top:6px;">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
          <span style="color:var(--muted)">Total</span>
          <span style="font-weight:600"><?= $totalEvents ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
          <span style="color:var(--muted)">Aujourd'hui</span>
          <span style="font-weight:600"><?= $todayEvents ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;">
          <span style="color:var(--muted)">À venir</span>
          <span style="font-weight:600"><?= $upcomingEvents ?></span>
        </div>
      </div>
    </div>

    <div class="sidebar-section" style="margin-top:16px">
      <div class="sidebar-label">Compte</div>
      <a href="logout.php" class="sidebar-item" style="color:var(--danger)">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
        </svg>
        Déconnexion
      </a>
    </div>
  </aside>

  <!-- Main content -->
  <main class="main-content">

    <div class="page-header">
      <div>
        <h1 class="page-title">Événements disponibles</h1>
        <p class="page-subtitle">Consultez et réservez les événements.</p>
      </div>
    </div>

    <!-- Stats cards -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">📅</div>
        <div>
          <div class="stat-value"><?= $totalEvents ?></div>
          <div class="stat-label">Total événements</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,0.15)">✅</div>
        <div>
          <div class="stat-value"><?= $todayEvents ?></div>
          <div class="stat-label">Aujourd'hui</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(245,158,11,0.15)">🚀</div>
        <div>
          <div class="stat-value"><?= $upcomingEvents ?></div>
          <div class="stat-label">À venir</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">🎟️</div>
        <div>
          <div class="stat-value"><?= count($reservedIds) ?></div>
          <div class="stat-label">Mes réservations</div>
        </div>
      </div>
    </div>

    <!-- Toolbar -->
    <div class="events-toolbar">
      <div style="position:relative;flex:1;max-width:300px">
        <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted)"
             width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input type="text" id="searchInput" class="form-control"
               placeholder="Rechercher un événement..." style="padding-left:36px">
      </div>
      <input type="date" id="filterDate" class="form-control" style="width:auto">
      <button onclick="clearFilter()" class="btn btn-ghost btn-sm">Réinitialiser</button>
    </div>

    <!-- Events grid -->
    <div class="events-grid" id="events">
      <?php if(empty($events)): ?>
        <div class="empty-state" style="grid-column:1/-1">
          <div class="icon">📭</div>
          <h3>Aucun événement</h3>
          <p>Aucun événement disponible pour le moment.</p>
        </div>
      <?php else: ?>
        <?php foreach($events as $row): ?>
        <?php $isReserved = in_array($row['id'], $reservedIds); ?>
        <div class="card"
             data-title="<?= htmlspecialchars(strtolower($row['title'])) ?>"
             style="cursor:default">

          <?php if($row['image']): ?>
            <img src="uploads/<?= htmlspecialchars($row['image']) ?>"
                 alt="<?= htmlspecialchars($row['title']) ?>"
                 class="card-image"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
            <div class="card-image-placeholder" style="display:none">🖼️</div>
          <?php else: ?>
            <div class="card-image-placeholder">📅</div>
          <?php endif; ?>

          <div class="card-body">
            <div class="card-date">
              <?= $row['date'] ? date('d M Y', strtotime($row['date'])) : 'Date non définie' ?>
            </div>
            <h3 class="card-title"><?= htmlspecialchars($row['title']) ?></h3>
            <p class="card-desc"><?= htmlspecialchars($row['description']) ?></p>
          </div>

          <div class="card-footer">
            <?php if($isReserved): ?>
              <span class="badge" style="background:rgba(16,185,129,0.15);color:#10b981;">✅ Réservé</span>
              <a href="mes_reservations.php" class="btn btn-ghost btn-sm" style="font-size:12px">
                Voir ma réservation
              </a>
            <?php else: ?>
              <span class="badge badge-blue">Événement</span>
              <a href="reserver.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm">
                🎟️ Réserver
              </a>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Chart -->
    <div class="chart-section">
      <div class="chart-title">📊 Événements par date</div>
      <div class="chart-wrapper">
        <canvas id="chart"></canvas>
      </div>
    </div>

  </main>
</div>

<script src="script.js"></script>
<script>
// Search & filter (pas de modal/delete pour les users)
document.getElementById('searchInput').addEventListener('input', filterEvents);
document.getElementById('filterDate').addEventListener('change', filterEvents);

function filterEvents(){
  const q = document.getElementById('searchInput').value.toLowerCase();
  const d = document.getElementById('filterDate').value;
  document.querySelectorAll('#events .card').forEach(card => {
    const title = card.dataset.title || '';
    const matchQ = !q || title.includes(q);
    const matchD = !d || card.dataset.date === d;
    card.style.display = (matchQ && matchD) ? '' : 'none';
  });
}

function clearFilter(){
  document.getElementById('searchInput').value = '';
  document.getElementById('filterDate').value = '';
  document.querySelectorAll('#events .card').forEach(c => c.style.display = '');
}
</script>
</body>
</html>