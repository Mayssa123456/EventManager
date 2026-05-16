<?php

class Event {

    private $conn;

    public function __construct($db){

        $this->conn = $db;

    }

    // Ajouter événement
    public function addEvent($title,$description,$date,$image,$user_id){

        $stmt = $this->conn->prepare("
        INSERT INTO events(title,description,date,image,user_id)
        VALUES(?,?,?,?,?)
        ");

        return $stmt->execute([
            $title,
            $description,
            $date,
            $image,
            $user_id
        ]);

    }

    // Afficher événements
    public function getEvents(){

        $stmt = $this->conn->query("
        SELECT * FROM events ORDER BY id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    // Supprimer
    public function deleteEvent($id){

        $stmt = $this->conn->prepare("
        DELETE FROM events WHERE id=?
        ");

        return $stmt->execute([$id]);

    }

}
?>