<?php
session_start();
include "config.php";

if(!isset($_SESSION['user'])){ header("Location: login.php"); exit; }
if($_SESSION['user']['role'] === 'admin'){ header("Location: admin.php"); exit; }

$user    = $_SESSION['user'];
$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if(!$eventId){ header("Location: index.php"); exit; }

// Charger l'événement
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$eventId]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$event){ header("Location: index.php"); exit; }

// Nb de réservations actuelles pour cet event
$countStmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE event_id = ?");
$countStmt->execute([$eventId]);
$currentCount = (int)$countStmt->fetchColumn();

$maxRes   = $event['max_reservations']; // NULL = illimité
$isFull   = ($maxRes !== null) && ($currentCount >= (int)$maxRes);
$remaining = ($maxRes !== null) ? max(0, (int)$maxRes - $currentCount) : null;

// Vérifier si déjà réservé
$check = $conn->prepare("SELECT id FROM reservations WHERE user_id=? AND event_id=?");
$check->execute([$user['id'], $eventId]);
$alreadyReserved = $check->fetch();

$success = false;
$error   = "";

// Traitement POST
if(isset($_POST['confirm'])){
    if($alreadyReserved){
        $error = "Vous avez déjà réservé cet événement.";
    } elseif($isFull){
        $error = "Désolé, cet événement est complet. Plus aucune place disponible.";
    } else {
        $ins = $conn->prepare("INSERT INTO reservations (user_id, event_id) VALUES (?, ?)");
        if($ins->execute([$user['id'], $eventId])){
            $success    = true;
            $currentCount++;
            $remaining  = ($maxRes !== null) ? max(0, (int)$maxRes - $currentCount) : null;
        } else {
            $error = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Réserver — <?= htmlspecialchars($event['title']) ?></title>
  <link rel="stylesheet" href="style.css">
  <style>
    .reservation-page {
      min-height: calc(100vh - 64px);
      display: flex; align-items: flex-start; justify-content: center;
      padding: 48px 24px; gap: 32px;
    }
    /* ── Event preview ── */
    .event-preview {
      width: 340px; flex-shrink: 0;
      background: var(--card-bg); border: 1px solid var(--border);
      border-radius: var(--radius); overflow: hidden;
      position: sticky; top: 88px;
    }
    .event-preview-img { width:100%; height:200px; object-fit:cover; display:block; }
    .event-preview-placeholder {
      width:100%; height:200px;
      background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(139,92,246,0.1));
      display:flex; align-items:center; justify-content:center; font-size:56px;
    }
    .event-preview-body { padding:20px; }
    .event-preview-date {
      font-size:11px; color:var(--primary); font-weight:600;
      text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px;
    }
    .event-preview-title { font-size:17px; font-weight:700; margin:0 0 8px; line-height:1.3; }
    .event-preview-desc  { font-size:13px; color:var(--muted); line-height:1.6; }
    .event-preview-meta {
      margin-top:16px; padding-top:16px; border-top:1px solid var(--border);
      display:flex; flex-direction:column; gap:8px;
    }
    .meta-row { display:flex; align-items:center; gap:10px; font-size:13px; color:var(--muted); }
    .meta-row svg { color:var(--primary); flex-shrink:0; }

    /* ── Capacity bar ── */
    .capacity-block {
      margin-top:16px; padding-top:16px; border-top:1px solid var(--border);
    }
    .capacity-header {
      display:flex; justify-content:space-between; align-items:center;
      font-size:12px; margin-bottom:8px;
    }
    .capacity-label { color:var(--muted); font-weight:500; }
    .capacity-count { font-weight:700; }
    .capacity-bar-track {
      height:6px; background:rgba(255,255,255,0.06);
      border-radius:99px; overflow:hidden;
    }
    .capacity-bar-fill {
      height:100%; border-radius:99px;
      transition: width .6s ease;
    }
    .capacity-note {
      margin-top:6px; font-size:11px; color:var(--muted); text-align:right;
    }

    /* ── Reservation card ── */
    .reservation-card {
      flex:1; max-width:500px;
      background:var(--card-bg); border:1px solid var(--border);
      border-radius:var(--radius); overflow:hidden;
    }
    .res-card-header { padding:28px 32px 0; }
    .res-step-badge {
      display:inline-flex; align-items:center; gap:6px;
      background:rgba(99,102,241,0.12); color:#818cf8;
      border-radius:20px; padding:4px 12px;
      font-size:11px; font-weight:600;
      letter-spacing:.5px; text-transform:uppercase; margin-bottom:16px;
    }
    .res-card-title    { font-size:22px; font-weight:700; margin:0 0 6px; }
    .res-card-subtitle { font-size:13px; color:var(--muted); margin:0 0 24px; }
    .res-card-body     { padding:0 32px 28px; }

    /* ── Info attendee ── */
    .info-section {
      background:rgba(99,102,241,0.06); border:1px solid rgba(99,102,241,0.15);
      border-radius:12px; padding:16px 18px; margin-bottom:24px;
      display:flex; align-items:center; gap:14px;
    }
    .info-avatar {
      width:44px; height:44px; border-radius:50%;
      background:linear-gradient(135deg,#6366f1,#8b5cf6);
      display:flex; align-items:center; justify-content:center;
      font-size:18px; font-weight:700; color:#fff; flex-shrink:0;
    }
    .info-details { flex:1; }
    .info-name  { font-size:14px; font-weight:600; margin-bottom:2px; }
    .info-email { font-size:12px; color:var(--muted); }
    .info-check {
      width:28px; height:28px; border-radius:50%;
      background:rgba(16,185,129,0.15);
      display:flex; align-items:center; justify-content:center; color:#10b981;
    }

    /* ── Summary ── */
    .summary-box {
      border:1px solid var(--border); border-radius:12px;
      padding:16px 18px; margin-bottom:24px;
    }
    .summary-box-title {
      font-size:11px; font-weight:600; text-transform:uppercase;
      letter-spacing:.5px; color:var(--muted); margin-bottom:12px;
    }
    .summary-row {
      display:flex; justify-content:space-between;
      align-items:center; font-size:13px; margin-bottom:8px;
    }
    .summary-row:last-child { margin-bottom:0; }
    .summary-row .label { color:var(--muted); }
    .summary-row .value { font-weight:500; }
    .summary-divider { border:none; border-top:1px solid var(--border); margin:12px 0; }
    .summary-total { font-size:14px; font-weight:700; }
    .summary-free  { color:#10b981; font-weight:700; }

    /* ── Availability inline badge ── */
    .avail-badge {
      display:inline-flex; align-items:center; gap:5px;
      padding:3px 10px; border-radius:20px; font-size:11px; font-weight:600;
    }
    .avail-ok     { background:rgba(16,185,129,0.12); color:#10b981; }
    .avail-low    { background:rgba(245,158,11,0.12);  color:#f59e0b; }
    .avail-full   { background:rgba(239,68,68,0.12);   color:#f87171; }
    .avail-unlim  { background:rgba(99,102,241,0.12);  color:#818cf8; }

    /* ── Sold-out block ── */
    .soldout-box {
      background:rgba(239,68,68,0.07);
      border:1px solid rgba(239,68,68,0.25);
      border-radius:12px; padding:28px 20px;
      text-align:center; margin-bottom:24px;
    }
    .soldout-box .icon { font-size:44px; margin-bottom:12px; }
    .soldout-box h4    { font-size:16px; font-weight:700; margin-bottom:6px; }
    .soldout-box p     { font-size:13px; color:var(--muted); line-height:1.6; }

    /* ── Already reserved ── */
    .already-reserved-box {
      background:rgba(245,158,11,0.08); border:1px solid rgba(245,158,11,0.25);
      border-radius:12px; padding:20px; text-align:center; margin-bottom:24px;
    }
    .already-reserved-box .icon { font-size:36px; margin-bottom:8px; }
    .already-reserved-box h4    { font-size:15px; font-weight:700; margin-bottom:4px; }
    .already-reserved-box p     { font-size:13px; color:var(--muted); }

    /* ── Terms ── */
    .terms-check {
      display:flex; align-items:flex-start; gap:10px;
      font-size:12px; color:var(--muted); margin-bottom:24px; cursor:pointer;
    }
    .terms-check input[type="checkbox"] {
      margin-top:2px; accent-color:var(--primary);
      width:14px; height:14px; flex-shrink:0; cursor:pointer;
    }
    .terms-check a { color:var(--primary); text-decoration:none; }
    .terms-check a:hover { text-decoration:underline; }

    /* ── Alerts ── */
    .alert-error {
      background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.25);
      border-radius:10px; padding:12px 16px; color:#fca5a5;
      font-size:13px; margin-bottom:20px;
      display:flex; align-items:center; gap:8px;
    }

    /* ── Success ── */
    .success-overlay  { padding:48px 32px; text-align:center; }
    .success-icon-wrap {
      width:80px; height:80px; border-radius:50%;
      background:linear-gradient(135deg,rgba(16,185,129,.2),rgba(16,185,129,.05));
      border:2px solid rgba(16,185,129,.3);
      display:flex; align-items:center; justify-content:center;
      font-size:36px; margin:0 auto 24px;
      animation:pulse-success 2s infinite;
    }
    @keyframes pulse-success {
      0%,100%{ box-shadow:0 0 0 0 rgba(16,185,129,.2); }
      50%    { box-shadow:0 0 0 12px rgba(16,185,129,0); }
    }
    .success-title    { font-size:22px; font-weight:700; margin-bottom:8px; }
    .success-subtitle { font-size:14px; color:var(--muted); margin-bottom:32px; line-height:1.6; }
    .success-detail {
      background:rgba(16,185,129,.06); border:1px solid rgba(16,185,129,.15);
      border-radius:12px; padding:16px; margin-bottom:28px;
      font-size:13px; text-align:left;
    }
    .success-detail-row { display:flex; justify-content:space-between; padding:6px 0; }
    .success-detail-row .label { color:var(--muted); }
    .success-detail-row .value { font-weight:600; }

    @media(max-width:860px){
      .reservation-page { flex-direction:column; align-items:center; }
      .event-preview    { width:100%; max-width:500px; position:static; }
    }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="container navbar-inner">
    <a href="index.php" class="navbar-brand">
      <span class="dot"></span>Event<span>Manager</span>
    </a>
    <div class="navbar-right">
      <a href="index.php" class="btn btn-ghost btn-sm">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Retour
      </a>
      <div class="user-badge">
        <div class="avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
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

<div class="reservation-page">

  <!-- ── Left: Event preview ── -->
  <div class="event-preview">
    <?php if($event['image']): ?>
      <?php if($isFull && !$alreadyReserved): ?>
        <div style="position:relative">
          <img src="uploads/<?= htmlspecialchars($event['image']) ?>"
               alt="" class="event-preview-img" style="filter:brightness(.45)"
               onerror="this.style.display='none'">
          <div style="position:absolute;inset:0;display:flex;flex-direction:column;
                      align-items:center;justify-content:center;gap:8px">
            <span style="font-size:36px">🔒</span>
            <span style="font-size:13px;font-weight:700;color:#f87171;
                         background:rgba(239,68,68,.15);padding:4px 14px;
                         border-radius:20px;border:1px solid rgba(239,68,68,.3)">
              COMPLET
            </span>
          </div>
        </div>
      <?php else: ?>
        <img src="uploads/<?= htmlspecialchars($event['image']) ?>"
             alt="<?= htmlspecialchars($event['title']) ?>"
             class="event-preview-img"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <div class="event-preview-placeholder" style="display:none">🖼️</div>
      <?php endif; ?>
    <?php else: ?>
      <div class="event-preview-placeholder">
        <?= ($isFull && !$alreadyReserved) ? '🔒' : '📅' ?>
      </div>
    <?php endif; ?>

    <div class="event-preview-body">
      <div class="event-preview-date">
        📅 <?= $event['date'] ? date('d M Y', strtotime($event['date'])) : 'Date non définie' ?>
      </div>
      <h2 class="event-preview-title"><?= htmlspecialchars($event['title']) ?></h2>
      <p class="event-preview-desc"><?= htmlspecialchars($event['description']) ?></p>

      <div class="event-preview-meta">
        <div class="meta-row">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
          </svg>
          <?= $event['date'] ? date('d/m/Y', strtotime($event['date'])) : 'Non définie' ?>
        </div>
        <div class="meta-row">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
          </svg>
          Entrée gratuite
        </div>
        <div class="meta-row">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
          <?php if($maxRes === null): ?>
            Places illimitées
          <?php else: ?>
            <?= $currentCount ?> / <?= $maxRes ?> places prises
          <?php endif; ?>
        </div>
      </div>

      <!-- ── Capacity bar ── -->
      <?php if($maxRes !== null): ?>
      <?php
        $pct     = min(100, round(($currentCount / (int)$maxRes) * 100));
        $barColor = $pct >= 100 ? '#ef4444' : ($pct >= 75 ? '#f59e0b' : '#10b981');
      ?>
      <div class="capacity-block">
        <div class="capacity-header">
          <span class="capacity-label">Remplissage</span>
          <span class="capacity-count" style="color:<?= $barColor ?>"><?= $pct ?>%</span>
        </div>
        <div class="capacity-bar-track">
          <div class="capacity-bar-fill"
               style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
        </div>
        <div class="capacity-note">
          <?php if($isFull): ?>
            <span style="color:#f87171;font-weight:600">🔴 Complet — aucune place disponible</span>
          <?php elseif($remaining <= 5): ?>
            <span style="color:#f59e0b;font-weight:600">⚠️ Plus que <?= $remaining ?> place<?= $remaining > 1 ? 's' : '' ?> !</span>
          <?php else: ?>
            <span style="color:#10b981"><?= $remaining ?> place<?= $remaining > 1 ? 's' : '' ?> disponible<?= $remaining > 1 ? 's' : '' ?></span>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

    </div>
  </div>

  <!-- ── Right: Confirmation form ── -->
  <div class="reservation-card">

    <?php if($success): ?>
    <!-- ✅ SUCCESS -->
    <div class="success-overlay">
      <div class="success-icon-wrap">✅</div>
      <h2 class="success-title">Réservation confirmée !</h2>
      <p class="success-subtitle">
        Votre place est assurée.<br>
        Retrouvez vos réservations dans votre espace personnel.
      </p>
      <div class="success-detail">
        <div class="success-detail-row">
          <span class="label">Événement</span>
          <span class="value"><?= htmlspecialchars($event['title']) ?></span>
        </div>
        <div class="success-detail-row">
          <span class="label">Date</span>
          <span class="value"><?= $event['date'] ? date('d M Y', strtotime($event['date'])) : '—' ?></span>
        </div>
        <div class="success-detail-row">
          <span class="label">Participant</span>
          <span class="value"><?= htmlspecialchars($user['name']) ?></span>
        </div>
        <?php if($maxRes !== null): ?>
        <div class="success-detail-row">
          <span class="label">Places restantes</span>
          <span class="value" style="color:<?= $remaining == 0 ? '#f87171' : ($remaining <= 5 ? '#f59e0b' : '#10b981') ?>">
            <?= $remaining ?> / <?= $maxRes ?>
          </span>
        </div>
        <?php endif; ?>
        <div class="success-detail-row">
          <span class="label">Statut</span>
          <span class="value" style="color:#10b981">✔ Confirmé</span>
        </div>
      </div>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="mes_reservations.php" class="btn btn-primary">🎟️ Voir mes réservations</a>
        <a href="index.php" class="btn btn-ghost">← Retour</a>
      </div>
    </div>

    <?php else: ?>
    <!-- 📋 FORM -->
    <div class="res-card-header">
      <div class="res-step-badge">
        <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        Étape de confirmation
      </div>
      <h2 class="res-card-title">
        <?= $isFull ? '🔒 Événement complet' : 'Réservez votre place' ?>
      </h2>
      <p class="res-card-subtitle">
        <?php if($isFull && !$alreadyReserved): ?>
          Toutes les places ont été réservées pour cet événement.
        <?php else: ?>
          Vérifiez vos informations avant de confirmer.
        <?php endif; ?>
      </p>
    </div>

    <div class="res-card-body">

      <?php if($error): ?>
      <div class="alert-error">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <!-- ── SOLD OUT ── -->
      <?php if($isFull && !$alreadyReserved): ?>
      <div class="soldout-box">
        <div class="icon">🎫</div>
        <h4>Cet événement est complet</h4>
        <p>
          Toutes les <?= $maxRes ?> places ont été réservées.<br>
          Consultez les autres événements disponibles.
        </p>
      </div>
      <a href="index.php" class="btn btn-primary" style="width:100%;justify-content:center">
        Voir les autres événements
      </a>

      <!-- ── DEJA RESERVE ── -->
      <?php elseif($alreadyReserved): ?>
      <div class="already-reserved-box">
        <div class="icon">🎟️</div>
        <h4>Déjà réservé</h4>
        <p>Vous avez déjà une réservation pour cet événement.</p>
      </div>
      <a href="mes_reservations.php" class="btn btn-primary"
         style="width:100%;justify-content:center">
        Voir mes réservations
      </a>
      <a href="index.php" class="btn btn-ghost"
         style="width:100%;justify-content:center;margin-top:10px">
        ← Retour aux événements
      </a>

      <!-- ── FORMULAIRE NORMAL ── -->
      <?php else: ?>
      <!-- Participant -->
      <div class="info-section">
        <div class="info-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
        <div class="info-details">
          <div class="info-name"><?= htmlspecialchars($user['name']) ?></div>
          <div class="info-email"><?= htmlspecialchars($user['email']) ?></div>
        </div>
        <div class="info-check">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
          </svg>
        </div>
      </div>

      <!-- Récapitulatif -->
      <div class="summary-box">
        <div class="summary-box-title">Récapitulatif de la réservation</div>
        <div class="summary-row">
          <span class="label">Événement</span>
          <span class="value"><?= htmlspecialchars($event['title']) ?></span>
        </div>
        <div class="summary-row">
          <span class="label">Date</span>
          <span class="value">
            <?= $event['date'] ? date('d M Y', strtotime($event['date'])) : 'Non définie' ?>
          </span>
        </div>
        <div class="summary-row">
          <span class="label">Participant</span>
          <span class="value"><?= htmlspecialchars($user['name']) ?></span>
        </div>
        <div class="summary-row">
          <span class="label">Disponibilité</span>
          <span class="value">
            <?php if($maxRes === null): ?>
              <span class="avail-badge avail-unlim">∞ Illimitée</span>
            <?php elseif($remaining <= 5): ?>
              <span class="avail-badge avail-low">⚠️ <?= $remaining ?> place<?= $remaining>1?'s':'' ?> restante<?= $remaining>1?'s':'' ?></span>
            <?php else: ?>
              <span class="avail-badge avail-ok">✓ <?= $remaining ?> places dispo</span>
            <?php endif; ?>
          </span>
        </div>
        <hr class="summary-divider">
        <div class="summary-row summary-total">
          <span>Total</span>
          <span class="summary-free">Gratuit</span>
        </div>
      </div>

      <!-- Confirmation -->
      <form method="POST">
        <label class="terms-check">
          <input type="checkbox" required>
          <span>
            J'accepte les <a href="#">conditions générales</a> et je confirme vouloir
            réserver une place pour cet événement.
          </span>
        </label>
        <button type="submit" name="confirm" class="btn btn-primary"
                style="width:100%;justify-content:center;padding:14px;font-size:15px">
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
          </svg>
          Confirmer ma réservation
        </button>
      </form>

      <a href="index.php"
         style="display:block;text-align:center;margin-top:14px;
                font-size:13px;color:var(--muted);text-decoration:none">
        ← Annuler et retourner aux événements
      </a>
      <?php endif; ?>

    </div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>