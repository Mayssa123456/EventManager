<?php
session_start();
include "config.php";

if($_SESSION['user']['role'] !== 'admin'){
    die("Accès refusé");
}

$id = $_GET['id'];

if($id == $_SESSION['user']['id']){
    die("Impossible de supprimer votre compte");
}

$stmt = $conn->prepare("DELETE FROM users WHERE id=?");
$stmt->execute([$id]);

header("Location: admin.php");
?>