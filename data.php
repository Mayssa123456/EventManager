<?php
include "config.php";

$stmt = $conn->query("SELECT date, COUNT(*) as total FROM events GROUP BY date");

$data = [];
foreach($stmt as $row){
    $data[] = $row;
}

echo json_encode($data);
?>