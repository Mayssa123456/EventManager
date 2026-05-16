<?php
session_start();

include "config.php";

// Vérification connexion
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit;
}

// Vérification admin
if($_SESSION['user']['role'] !== 'admin'){
    die("Accès refusé");
}

// Ajout utilisateur
if(isset($_POST['submit'])){

    $name     = htmlspecialchars(trim($_POST['name']));
    $email    = htmlspecialchars(trim($_POST['email']));
    $password = $_POST['password'];
    $role     = $_POST['role'];

    // Vérifier email existant
    $check = $conn->prepare("
    SELECT id FROM users WHERE email=?
    ");

    $check->execute([$email]);

    if($check->rowCount() > 0){

        $error = "Cet email existe déjà.";

    } else {

        // Utilisation classe OOP
        $userClass->addUser(
            $name,
            $email,
            $password,
            $role
        );

        header("Location: admin.php");
        exit;
    }
}
?>

<link rel="stylesheet" href="style.css">

<style>

.center-page{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    padding:40px 20px;
    background:var(--bg);
}

.form-box{
    width:100%;
    max-width:520px;
    background:var(--card-bg);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:34px;
    box-shadow:0 10px 40px rgba(0,0,0,0.35);
}

.form-title{
    font-size:28px;
    font-weight:800;
    margin-bottom:8px;
    text-align:center;
}

.form-subtitle{
    text-align:center;
    color:var(--muted);
    font-size:14px;
    margin-bottom:28px;
}

.form-group{
    margin-bottom:18px;
}

.form-label{
    display:block;
    margin-bottom:8px;
    font-size:13px;
    font-weight:600;
}

.form-control{
    width:100%;
}

.btn-full{
    width:100%;
    justify-content:center;
}

.alert-error{
    background:rgba(239,68,68,0.1);
    border:1px solid rgba(239,68,68,0.25);
    color:#fca5a5;
    padding:12px 14px;
    border-radius:10px;
    margin-bottom:20px;
    font-size:13px;
}

.back-link{
    display:flex;
    align-items:center;
    gap:6px;
    margin-bottom:24px;
    color:var(--muted);
    text-decoration:none;
    font-size:13px;
}

.back-link:hover{
    color:white;
}

</style>

<div class="center-page">

<div class="form-box">

<a href="admin.php" class="back-link">
← Retour admin
</a>

<h1 class="form-title">
➕ Ajouter utilisateur
</h1>

<p class="form-subtitle">
Créer un nouveau compte utilisateur ou administrateur.
</p>

<?php if(isset($error)): ?>
<div class="alert-error">
<?= $error ?>
</div>
<?php endif; ?>

<form method="POST">

<div class="form-group">

<label class="form-label">
Nom complet
</label>

<input
class="form-control"
name="name"
placeholder="Entrer le nom"
required>

</div>

<div class="form-group">

<label class="form-label">
Adresse email
</label>

<input
class="form-control"
type="email"
name="email"
placeholder="Entrer l'email"
required>

</div>

<div class="form-group">

<label class="form-label">
Mot de passe
</label>

<input
class="form-control"
type="password"
name="password"
placeholder="Entrer le mot de passe"
required>

</div>

<div class="form-group">

<label class="form-label">
Rôle
</label>

<select class="form-control" name="role">

<option value="user">
Utilisateur
</option>

<option value="admin">
Administrateur
</option>

</select>

</div>

<button
class="btn btn-primary btn-full"
name="submit">

Ajouter utilisateur

</button>

</form>

</div>
</div>