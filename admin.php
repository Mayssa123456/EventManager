<?php
session_start();
include "config.php";

//  Non connecté → login
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

//  Pas admin → accès refusé
if($_SESSION['user']['role'] !== 'admin'){
    header("Location: index.php");
    exit;
}

$user = $_SESSION['user'];

// Stats
$totalEvents    = $conn->query("SELECT COUNT(*) FROM events")->fetchColumn();
$todayEvents    = $conn->query("SELECT COUNT(*) FROM events WHERE date = CURDATE()")->fetchColumn();
$upcomingEvents = $conn->query("SELECT COUNT(*) FROM events WHERE date > CURDATE()")->fetchColumn();
$totalUsers     = $conn->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalRes       = $conn->query("SELECT COUNT(*) FROM reservations")->fetchColumn();

// Events
$events = $eventClass->getEvents();
// Users
$users = $userClass->getUsers();

// Reservations avec jointures
$reservations = $conn->query("
    SELECT reservations.id, users.name AS user_name, events.title AS event_title, events.date AS event_date
    FROM reservations
    JOIN users  ON users.id  = reservations.user_id
    JOIN events ON events.id = reservations.event_id
    ORDER BY reservations.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — EventManager</title>
  <link rel="stylesheet" href="style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* Table styles */
    .data-table { width:100%; border-collapse:collapse; font-size:13px; margin-top:12px; }
    .data-table th {
      text-align:left; padding:10px 14px;
      background:rgba(99,102,241,0.08);
      color:var(--muted); font-weight:600; font-size:12px; text-transform:uppercase;
      border-bottom:1px solid var(--border);
    }
    .data-table td {
      padding:10px 14px;
      border-bottom:1px solid rgba(255,255,255,0.04);
      vertical-align:middle;
    }
    .data-table tr:hover td { background:rgba(99,102,241,0.04); }
    .section-block {
      background:var(--card-bg);
      border:1px solid var(--border);
      border-radius:var(--radius);
      padding:20px 24px;
      margin-bottom:24px;
    }
    .section-block-title {
      font-size:15px; font-weight:700; margin-bottom:4px;
      display:flex; align-items:center; gap:8px;
    }
    .badge-green { background:rgba(16,185,129,0.15); color:#10b981; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
    .badge-red   { background:rgba(239,68,68,0.15);  color:#f87171; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600; }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="container navbar-inner">
    <a href="admin.php" class="navbar-brand">
      <span class="dot"></span>
      Event<span>Manager</span>
      <span style="font-size:11px;background:rgba(99,102,241,0.2);color:#818cf8;padding:2px 8px;border-radius:20px;margin-left:8px;">ADMIN</span>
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
      <div class="sidebar-label">Administration</div>
      <a href="admin.php" class="sidebar-item active">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
        </svg>
        Dashboard
      </a>
      <button onclick="openModal()" class="sidebar-item">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Nouvel événement
      </button>
    </div>

    <div class="sidebar-section" style="margin-top:16px">
      <div class="sidebar-label">Statistiques</div>
      <div style="padding:12px;background:rgba(99,102,241,0.08);border-radius:10px;margin-top:6px;">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
          <span style="color:var(--muted)">Événements</span>
          <span style="font-weight:600"><?= $totalEvents ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
          <span style="color:var(--muted)">Utilisateurs</span>
          <span style="font-weight:600"><?= $totalUsers ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:13px;">
          <span style="color:var(--muted)">Réservations</span>
          <span style="font-weight:600"><?= $totalRes ?></span>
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
        <h1 class="page-title">Tableau de bord Admin</h1>
        <p class="page-subtitle">Gérez événements, utilisateurs et réservations.</p>
      </div>
      <button onclick="openModal()" class="btn btn-primary">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Ajouter un événement
      </button>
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
        <div class="stat-icon" style="background:rgba(239,68,68,0.15)">👥</div>
        <div>
          <div class="stat-value"><?= $totalUsers ?></div>
          <div class="stat-label">Utilisateurs</div>
        </div>
      </div>
    </div>

    <!-- ===================== EVENTS ===================== -->
    <div class="section-block">
      <div class="section-block-title">📅 Gestion des événements</div>
      <p style="font-size:12px;color:var(--muted);margin-bottom:4px;"><?= $totalEvents ?> événement(s) au total</p>

      <!-- Toolbar -->
      <div class="events-toolbar" style="margin-bottom:16px">
        <div style="position:relative;flex:1;max-width:280px">
          <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted)"
               width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
          <input type="text" id="searchInput" class="form-control"
                 placeholder="Rechercher..." style="padding-left:36px">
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
            <p>Commencez par créer votre premier événement.</p>
            <button onclick="openModal()" class="btn btn-primary">Créer un événement</button>
          </div>
        <?php else: ?>
          <?php foreach($events as $row): ?>
          <div class="card"
               data-title="<?= htmlspecialchars(strtolower($row['title'])) ?>"
               onclick="goToEvent(event, <?= $row['id'] ?>)"
               style="cursor:pointer">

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
              <a href="edit_event.php?id=<?= $row['id'] ?>" class="btn btn-ghost btn-sm"
                 onclick="event.stopPropagation()">
                ✏️ Modifier
              </a>
              <button class="btn-icon" onclick="deleteEvent(<?= $row['id'] ?>, this)"
                      title="Supprimer">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
              </button>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- ===================== USERS ===================== -->
<div class="section-block">

  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px">
    
    <div>
      <div class="section-block-title">👥 Utilisateurs inscrits</div>
      <p style="font-size:12px;color:var(--muted);margin-top:4px">
        <?= $totalUsers ?> utilisateur(s)
      </p>
    </div>

    <a href="add_user.php" class="btn btn-primary">
      <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M12 4v16m8-8H4"/>
      </svg>
      Ajouter utilisateur
    </a>

  </div>

  <table class="data-table">

    <thead>
      <tr>
        <th>#</th>
        <th>Utilisateur</th>
        <th>Email</th>
        <th>Rôle</th>
        <th>Actions</th>
      </tr>
    </thead>

    <tbody>

    <?php if(empty($users)): ?>

      <tr>
        <td colspan="5"
            style="text-align:center;color:var(--muted);padding:20px">
          Aucun utilisateur
        </td>
      </tr>

    <?php else: ?>

      <?php foreach($users as $u): ?>

      <tr>

        <td style="color:var(--muted)">
          <?= $u['id'] ?>
        </td>

        <td>
          <div style="display:flex;align-items:center;gap:10px">

            <div style="
              width:32px;
              height:32px;
              border-radius:50%;
              background:rgba(99,102,241,0.2);
              color:#818cf8;
              display:flex;
              align-items:center;
              justify-content:center;
              font-size:12px;
              font-weight:700;
            ">
              <?= strtoupper(substr($u['name'],0,1)) ?>
            </div>

            <div>
              <div style="font-weight:600">
                <?= htmlspecialchars($u['name']) ?>
              </div>

              <div style="font-size:11px;color:var(--muted)">
                ID #<?= $u['id'] ?>
              </div>
            </div>

          </div>
        </td>

        <td style="color:var(--muted)">
          <?= htmlspecialchars($u['email']) ?>
        </td>

        <td>

          <?php if($u['role'] === 'admin'): ?>

            <span class="badge-red">
              ADMIN
            </span>

          <?php else: ?>

            <span class="badge-green">
              USER
            </span>

          <?php endif; ?>

        </td>

        <td>

          <div style="display:flex;gap:8px;flex-wrap:wrap">

            <!-- EDIT -->
            <a href="edit_user.php?id=<?= $u['id'] ?>"
               class="btn btn-ghost btn-sm">

              <svg width="14" height="14" fill="none"
                   viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
              </svg>

              Modifier
            </a>

            <!-- DELETE -->
            <?php if($u['id'] != $_SESSION['user']['id']): ?>

            <a href="delete_user.php?id=<?= $u['id'] ?>"
               class="btn btn-ghost btn-sm"
               style="color:#ef4444"
               onclick="return confirm('Supprimer utilisateur ?')">

              <svg width="14" height="14" fill="none"
                   viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
              </svg>

              Supprimer
            </a>

            <?php endif; ?>

          </div>

        </td>

      </tr>

      <?php endforeach; ?>

    <?php endif; ?>

    </tbody>

  </table>

</div>

    <!-- ===================== RESERVATIONS ===================== -->
    <div class="section-block">
      <div class="section-block-title">🎟️ Réservations</div>
      <p style="font-size:12px;color:var(--muted);margin-bottom:4px;"><?= $totalRes ?> réservation(s)</p>
      <table class="data-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Utilisateur</th>
            <th>Événement</th>
            <th>Date événement</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($reservations)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px">Aucune réservation</td></tr>
          <?php else: ?>
            <?php foreach($reservations as $r): ?>
            <tr>
              <td style="color:var(--muted)"><?= $r['id'] ?></td>
              <td><?= htmlspecialchars($r['user_name']) ?></td>
              <td><?= htmlspecialchars($r['event_title']) ?></td>
              <td style="color:var(--muted)">
                <?= $r['event_date'] ? date('d M Y', strtotime($r['event_date'])) : '—' ?>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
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

<!-- Modal: Ajouter événement -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <div class="modal-header">
      <h2 class="modal-title">Nouvel événement</h2>
      <button class="btn-icon" onclick="closeModal()">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
        </svg>
      </button>
    </div>
    <div class="modal-body">
      <form id="eventForm" enctype="multipart/form-data">
        <div class="form-group">
          <label class="form-label">Titre</label>
          <input name="title" type="text" class="form-control"
                 placeholder="Nom de l'événement" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="desc" class="form-control"
                    placeholder="Décrivez votre événement..."></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Date</label>
          <input type="date" name="date" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Image (optionnel)</label>
          <input name="image" type="file" class="form-control" accept="image/*">
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Annuler</button>
      <button class="btn btn-primary" id="submitBtn" onclick="submitEvent()">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        Créer l'événement
      </button>
    </div>
  </div>
</div>

<script src="script.js"></script>
</body>
</html>