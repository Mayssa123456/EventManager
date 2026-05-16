<?php
session_start();
include "config.php";

if($_SESSION['user']['role'] !== 'admin'){
    die("Accès refusé");
}

$id = $_GET['id'];

if(isset($_POST['update'])){

    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];

    $stmt = $conn->prepare("
    UPDATE users
    SET name=?, email=?, role=?
    WHERE id=?
    ");

    $stmt->execute([$name,$email,$role,$id]);

    header("Location: admin.php");
}

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$id]);

$userEdit = $stmt->fetch();
?>

<link rel="stylesheet" href="style.css">

<style>
.center-page{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    padding:40px 20px;
}

.form-box{
    width:100%;
    max-width:500px;
    background:var(--card-bg);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:32px;
    box-shadow:0 10px 40px rgba(0,0,0,0.35);
}

.form-title{
    font-size:28px;
    font-weight:800;
    margin-bottom:24px;
    text-align:center;
}

.form-group{
    margin-bottom:18px;
}

.form-control{
    width:100%;
}

.btn-full{
    width:100%;
    justify-content:center;
}
</style>

<div class="center-page">

<div class="form-box">

<h1 class="form-title">
✏️ Modifier utilisateur
</h1>

<form method="POST">

<div class="form-group">
<input class="form-control"
name="name"
value="<?= htmlspecialchars($userEdit['name']) ?>"
required>
</div>

<div class="form-group">
<input class="form-control"
name="email"
value="<?= htmlspecialchars($userEdit['email']) ?>"
required>
</div>

<div class="form-group">
<select class="form-control" name="role">

<option value="user"
<?= $userEdit['role']=='user'?'selected':'' ?>>
Utilisateur
</option>

<option value="admin"
<?= $userEdit['role']=='admin'?'selected':'' ?>>
Administrateur
</option>

</select>
</div>

<button class="btn btn-primary btn-full"
name="update">

Modifier utilisateur

</button>

</form>

</div>
</div>