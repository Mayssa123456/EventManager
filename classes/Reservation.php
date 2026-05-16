<?php

class Reservation {

    private $conn;

    // Connexion DB
    public function __construct($db){

        $this->conn = $db;

    }

    // ================= AJOUT RESERVATION =================
    public function addReservation($user_id, $event_id){

        $stmt = $this->conn->prepare("
        INSERT INTO reservations(user_id, event_id)
        VALUES(?,?)
        ");

        return $stmt->execute([
            $user_id,
            $event_id
        ]);

    }

    // ================= LISTE RESERVATIONS =================
    public function getReservations(){

        $stmt = $this->conn->query("
        SELECT
            reservations.id,
            users.name AS user_name,
            users.email,
            events.title AS event_title,
            events.date AS event_date
        FROM reservations

        JOIN users
        ON users.id = reservations.user_id

        JOIN events
        ON events.id = reservations.event_id

        ORDER BY reservations.id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    // ================= SUPPRIMER =================
    public function deleteReservation($id){

        $stmt = $this->conn->prepare("
        DELETE FROM reservations
        WHERE id=?
        ");

        return $stmt->execute([$id]);

    }

    // ================= VERIFIER EXISTENCE =================
    public function reservationExists($user_id, $event_id){

        $stmt = $this->conn->prepare("
        SELECT id
        FROM reservations
        WHERE user_id=? AND event_id=?
        ");

        $stmt->execute([
            $user_id,
            $event_id
        ]);

        return $stmt->rowCount() > 0;

    }

}
?>