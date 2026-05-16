<?php
session_start();

include "config.php";

if(!isset($_SESSION['user'])){
    echo "unauthorized";
    exit;
}

// Vérification admin
if($_SESSION['user']['role'] !== 'admin'){
    echo "access_denied";
    exit;
}

// Données formulaire
$title   = htmlspecialchars(trim($_POST['title'] ?? ''));
$desc    = htmlspecialchars(trim($_POST['desc'] ?? ''));
$date    = $_POST['date'] ?? '';
$user_id = $_SESSION['user']['id'];

$newName = "";

// Vérification champs obligatoires
if(empty($title) || empty($date)){
    echo "missing_fields";
    exit;
}

// ================= IMAGE =================
if(isset($_FILES['image']) && $_FILES['image']['error'] === 0){

    $image = $_FILES['image']['name'];
    $tmp   = $_FILES['image']['tmp_name'];

    $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));

    $allowed = ['jpg','jpeg','png','gif','webp'];

    // Vérifier extension
    if(!in_array($ext, $allowed)){
        echo "invalid_file_type";
        exit;
    }

    // Créer dossier uploads si inexistant
    $uploadDir = __DIR__ . "/uploads/";

    if(!is_dir($uploadDir)){

        if(!mkdir($uploadDir, 0755, true)){
            echo "cannot_create_uploads_folder";
            exit;
        }

    }

    // Nouveau nom image
    $newName = uniqid("event_", true) . "." . $ext;

    $destPath = $uploadDir . $newName;

    // Upload image
    if(!move_uploaded_file($tmp, $destPath)){
        echo "upload_move_failed";
        exit;
    }

}
// Si erreur upload autre que "pas de fichier"
elseif(isset($_FILES['image']) && $_FILES['image']['error'] !== 4){

    echo "file_error_code_" . $_FILES['image']['error'];
    exit;

}

// ================= INSERT EVENT =================
try {

    // Utilisation classe OOP
    $eventClass->addEvent(
        $title,
        $desc,
        $date,
        $newName,
        $user_id
    );

    echo "success";

}catch(Exception $e){

    echo "db_error: " . $e->getMessage();

}
?>