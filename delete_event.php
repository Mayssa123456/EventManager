<?php
session_start();
include "config.php";

if(!isset($_SESSION['user'])){
    http_response_code(403);
    echo "unauthorized";
    exit;
}

$id = intval($_GET['id']);
if($id <= 0){ echo "invalid"; exit; }

// Get image filename first to delete the file
$stmt = $conn->prepare("SELECT image FROM events WHERE id=?");
$stmt->execute([$id]);
$event = $stmt->fetch();

if($event && $event['image']){
    $imagePath = "uploads/" . $event['image'];
    if(file_exists($imagePath)){
        unlink($imagePath);
    }
}

$stmt = $conn->prepare("DELETE FROM events WHERE id=?");
$stmt->execute([$id]);

echo "success";
?>