<?php
include "config.php";

$date = $_GET['date'];

$stmt = $conn->prepare("SELECT * FROM events WHERE date=?");
$stmt->execute([$date]);

foreach($stmt as $row){
    echo "<div>".$row['title']."</div>";
}
?>