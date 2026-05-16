<?php
session_start();
include "config.php";

// 🔒 Non connecté → login
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// 🔒 Admins → dashboard admin
if($_SESSION['user']['role'] === 'admin'){
    header("Location: admin.php");
    exit;
}

$user = $_SESSION['user'];

// Récupérer les réservations de l'utilisateur avec détails événement
$stmt = $conn->prepare("
    SELECT reservations.id AS res_id,
           events.id        AS event_id,
           events.title,
           events.description,
           events.date,
           events.image
    FROM reservations
    JOIN events ON events.id = reservations.event_id
    WHERE reservations.user_id = ?
    ORDER BY events.date DESC
");
$stmt->execute([$user['id']]);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalRes       = count($reservations);
$upcomingRes    = 0;
$pastRes        = 0;
$today          = date('Y-m-d');
foreach($reservations as $r){
    if($r['date'] && $r['date'] >= $today) $upcomingRes++;
    elseif($r['date'])                      $pastRes++;
}

// Annulation
if(isset($_POST['annuler']) && isset($_POST['res_id'])){
    $del = $conn->prepare("DELETE FROM reservations WHERE id = ? AND user_id = ?");
    $del->execute([(int)$_POST['res_id'], $user['id']]);
    header("Location: mes_reservations.php?cancelled=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mes réservations — EventManager</title>
  <link rel="stylesheet" href="style.css">
  <style>
    /* ─── Reservation cards ─── */
    .res-card {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
      display: flex;
      gap: 0;
      transition: border-color 0.2s, transform 0.2s;
    }
    .res-card:hover {
      border-color: rgba(99,102,241,0.35);
      transform: translateY(-2px);
    }
    .res-card-thumb {
      width: 120px;
      flex-shrink: 0;
      background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(139,92,246,0.08));
      display: flex; align-items: center; justify-content: center;
      font-size: 36px;
      overflow: hidden;
    }
    .res-card-thumb img {
      width: 100%; height: 100%; object-fit: cover;
    }
    .res-card-body {
      flex: 1;
      padding: 16px 20px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 8px;
    }
    .res-card-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
    .res-card-title { font-size: 15px; font-weight: 700; margin: 0 0 4px; }
    .res-card-desc { font-size: 12px; color: var(--muted); line-height: 1.5; margin: 0; }
    .res-card-footer {
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 8px;
    }
    .res-meta {
      display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
    }
    .res-meta-item {
      display: flex; align-items: center; gap: 6px;
      font-size: 12px; color: var(--muted);
    }
    .res-meta-item svg { color: var(--primary); }

    /* Status badges */
    .badge-upcoming {
      background: rgba(99,102,241,0.12); color: #818cf8;
      padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600;
    }
    .badge-today {
      background: rgba(16,185,129,0.15); color: #10b981;
      padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600;
      animation: pulse-today 2s infinite;
    }
    @keyframes pulse-today {
      0%,100% { box-shadow: 0 0 0 0 rgba(16,185,129,0.2); }
      50%      { box-shadow: 0 0 0 6px rgba(16,185,129,0); }
    }
    .badge-past {
      background: rgba(100,116,139,0.12); color: #64748b;
      padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600;
    }

    /* Res number chip */
    .res-number {
      font-size: 10px; color: var(--muted);
      background: rgba(255,255,255,0.04);
      border: 1px solid var(--border);
      border-radius: 6px; padding: 2px 8px;
      font-family: monospace; white-space: nowrap;
    }

    /* Confirm dialog */
    .confirm-overlay {
      display: none;
      position: fixed; inset: 0; z-index: 9999;
      background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);
      align-items: center; justify-content: center;
    }
    .confirm-overlay.active { display: flex; }
    .confirm-box {
      background: var(--card-bg);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 32px; max-width: 380px; width: 90%;
      text-align: center;
    }
    .confirm-icon {
      font-size: 40px; margin-bottom: 16px;
    }
    .confirm-title { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
    .confirm-subtitle { font-size: 13px; color: var(--muted); margin-bottom: 24px; }
    .confirm-actions { display: flex; gap: 12px; justify-content: center; }

    /* Empty state */
    .empty-reservations {
      grid-column: 1/-1;
      text-align: center;
      padding: 80px 24px;
    }
    .empty-reservations .icon { font-size: 64px; margin-bottom: 16px; }
    .empty-reservations h3 { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
    .empty-reservations p { font-size: 14px; color: var(--muted); margin-bottom: 24px; }

    /* Toast */
    .toast {
      position: fixed; bottom: 24px; right: 24px; z-index: 9999;
      background: var(--card-bg); border: 1px solid rgba(16,185,129,0.3);
      border-radius: 10px; padding: 12px 18px;
      display: flex; align-items: center; gap: 10px;
      font-size: 13px; font-weight: 500;
      box-shadow: 0 8px 24px rgba(0,0,0,0.3);
      animation: slide-in 0.3s ease, fade-out 0.4s ease 2.5s forwards;
    }
    @keyframes slide-in { from { transform: translateX(100px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    @keyframes fade-out  { from { opacity: 1; } to { opacity: 0; pointer-events: none; } }

    /* Reservation list layout */
    .res-list { display: flex; flex-direction: column; gap: 14px; }

    /* Tabs */
    .tabs {
      display: flex; gap: 4px; margin-bottom: 24px;
      background: rgba(255,255,255,0.03);
      border: 1px solid var(--border);
      border-radius: 10px; padding: 4px; width: fit-content;
    }
    .tab-btn {
      padding: 7px 18px; border-radius: 7px; border: none;
      background: transparent; cursor: pointer;
      font-size: 13px; font-weight: 500; color: var(--muted);
      transition: all 0.15s;
    }
    .tab-btn.active {
      background: var(--primary); color: #fff;
    }
    .tab-btn:hover:not(.active) { color: var(--text); }
  </style>
</head>
<body>

<!-- Toast annulation -->
<?php if(isset($_GET['cancelled'])): ?>
<div class="toast" id="toast">
  <span style="color:#10b981">✓</span>
  Réservation annulée avec succès.
</div>
<script>setTimeout(() => { const t = document.getElementById('toast'); if(t) t.remove(); }, 3000);</script>
<?php endif; ?>

<!-- Confirm overlay -->
<div class="confirm-overlay" id="confirmOverlay">
  <div class="confirm-box">
    <div class="confirm-icon">🗑️</div>
    <h3 class="confirm-title">Annuler la réservation ?</h3>
    <p class="confirm-subtitle">Cette action est irréversible. Votre place sera libérée.</p>
    <div class="confirm-actions">
      <button class="btn btn-ghost" onclick="closeConfirm()">Garder</button>
      <form method="POST" id="cancelForm">
        <input type="hidden" name="res_id" id="cancelResId">
        <button type="submit" name="annuler" class="btn"
                style="background:rgba(239,68,68,0.15);color:#f87171;border:1px solid rgba(239,68,68,0.3)">
          Annuler la réservation
        </button>
      </form>
    </div>
  </div>
</div>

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
      <a href="index.php" class="sidebar-item">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
        </svg>
        Événements
      </a>
      <a href="mes_reservations.php" class="sidebar-item active">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M5 13l4 4L19 7"/>
        </svg>
        Mes réservations
      </a>
    </div>

    <div class="sidebar-section" style="margin-top:16px">
      <div class="sidebar-label">Résumé</div>
      <div style="padding:12px;background:rgba(99,102,241,0.08);border-radius:10px;margin-top:6px;">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
          <span style="color:var(--muted)">Total</span>
          <span style="font-weight:600"><?= $totalRes ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
          <span style="color:var(--muted)">À venir</span>
          <span style="font-weight:600;color:#818cf8"><?= $upcomingRes ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;">
          <span style="color:var(--muted)">Passés</span>
          <span style="font-weight:600;color:var(--muted)"><?= $pastRes ?></span>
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
        <h1 class="page-title">Mes réservations</h1>
        <p class="page-subtitle">Gérez vos réservations d'événements.</p>
      </div>
      <a href="index.php" class="btn btn-primary">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Parcourir les événements
      </a>
    </div>

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">🎟️</div>
        <div>
          <div class="stat-value"><?= $totalRes ?></div>
          <div class="stat-label">Total réservations</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(99,102,241,0.15)">🚀</div>
        <div>
          <div class="stat-value"><?= $upcomingRes ?></div>
          <div class="stat-label">À venir</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(100,116,139,0.15)">📂</div>
        <div>
          <div class="stat-value"><?= $pastRes ?></div>
          <div class="stat-label">Passés</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,0.15)">👤</div>
        <div>
          <div class="stat-value" style="font-size:16px"><?= htmlspecialchars($user['name']) ?></div>
          <div class="stat-label">Participant</div>
        </div>
      </div>
    </div>

    <?php if(empty($reservations)): ?>
    <!-- Empty state -->
    <div style="background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius);padding:80px 24px;text-align:center">
      <div style="font-size:64px;margin-bottom:16px">🎟️</div>
      <h3 style="font-size:18px;font-weight:700;margin-bottom:8px">Aucune réservation</h3>
      <p style="font-size:14px;color:var(--muted);margin-bottom:24px">
        Vous n'avez encore réservé aucun événement.<br>Explorez les événements disponibles !
      </p>
      <a href="index.php" class="btn btn-primary">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
        </svg>
        Voir les événements
      </a>
    </div>

    <?php else: ?>

    <!-- Tabs filter -->
    <div class="tabs">
      <button class="tab-btn active" onclick="filterTab('all', this)">Tous (<?= $totalRes ?>)</button>
      <button class="tab-btn" onclick="filterTab('upcoming', this)">À venir (<?= $upcomingRes ?>)</button>
      <button class="tab-btn" onclick="filterTab('past', this)">Passés (<?= $pastRes ?>)</button>
    </div>

    <!-- Reservations list -->
    <div class="res-list" id="resList">
      <?php foreach($reservations as $r):
        $isToday    = $r['date'] === $today;
        $isUpcoming = $r['date'] && $r['date'] > $today;
        $isPast     = !$r['date'] || $r['date'] < $today;
        $tabClass   = $isToday ? 'upcoming' : ($isUpcoming ? 'upcoming' : 'past');
      ?>
      <div class="res-card" data-tab="<?= $tabClass ?>">

        <!-- Thumb -->
        <div class="res-card-thumb">
          <?php if($r['image']): ?>
            <img src="uploads/<?= htmlspecialchars($r['image']) ?>"
                 alt="<?= htmlspecialchars($r['title']) ?>"
                 onerror="this.style.display='none';this.parentElement.innerHTML='📅'">
          <?php else: ?>
            📅
          <?php endif; ?>
        </div>

        <!-- Body -->
        <div class="res-card-body">
          <div class="res-card-top">
            <div>
              <h3 class="res-card-title"><?= htmlspecialchars($r['title']) ?></h3>
              <p class="res-card-desc">
                <?= $r['description']
                    ? htmlspecialchars(mb_substr($r['description'], 0, 90)) . (mb_strlen($r['description']) > 90 ? '…' : '')
                    : 'Aucune description.' ?>
              </p>
            </div>
            <span class="res-number">#<?= str_pad($r['res_id'], 4, '0', STR_PAD_LEFT) ?></span>
          </div>

          <div class="res-card-footer">
            <div class="res-meta">
              <!-- Date -->
              <div class="res-meta-item">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <?= $r['date'] ? date('d M Y', strtotime($r['date'])) : 'Date non définie' ?>
              </div>
              <!-- Status -->
              <?php if($isToday): ?>
                <span class="badge-today">🔴 Aujourd'hui</span>
              <?php elseif($isUpcoming): ?>
                <span class="badge-upcoming">🚀 À venir</span>
              <?php else: ?>
                <span class="badge-past">📂 Terminé</span>
              <?php endif; ?>
            </div>

            <!-- Actions -->
            <div style="display:flex;gap:8px;align-items:center">
              <a href="reserver.php?id=<?= $r['event_id'] ?>"
                 class="btn btn-ghost btn-sm" style="font-size:12px">
                👁 Voir
              </a>
              <?php if($isUpcoming || $isToday): ?>
              <button class="btn btn-sm"
                      style="background:rgba(239,68,68,0.1);color:#f87171;
                             border:1px solid rgba(239,68,68,0.2);font-size:12px"
                      onclick="askCancel(<?= $r['res_id'] ?>)">
                Annuler
              </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php endif; ?>

  </main>
</div>

<script>
function askCancel(resId){
  document.getElementById('cancelResId').value = resId;
  document.getElementById('confirmOverlay').classList.add('active');
}
function closeConfirm(){
  document.getElementById('confirmOverlay').classList.remove('active');
}
// Close on backdrop click
document.getElementById('confirmOverlay').addEventListener('click', function(e){
  if(e.target === this) closeConfirm();
});

function filterTab(tab, btn){
  // Update active tab
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  // Filter cards
  document.querySelectorAll('#resList .res-card').forEach(card => {
    if(tab === 'all' || card.dataset.tab === tab){
      card.style.display = '';
    } else {
      card.style.display = 'none';
    }
  });
}
</script>

</body>
</html>