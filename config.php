<?php
try {
$conn = new PDO("mysql:host=localhost;dbname=event_db","root","");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(Exception $e){
die("Erreur DB");
}
require_once "classes/Database.php";
require_once "classes/Event.php";
require_once "classes/User.php";
require_once "classes/Reservation.php";


$db = new Database();

$conn = $db->connect();

$eventClass = new Event($conn);

$userClass = new User($conn);

$reservationClass = new Reservation($conn);
?>