<?php

class User {

    private $conn;

    public function __construct($db){

        $this->conn = $db;

    }
    // Ajouter user
    public function addUser($name,$email,$password,$role){

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $this->conn->prepare("
    INSERT INTO users(name,email,password,role)
    VALUES(?,?,?,?)
    ");

    return $stmt->execute([
        $name,
        $email,
        $hash,
        $role
    ]);

}

    // Liste users
    public function getUsers(){

        $stmt = $this->conn->query("
        SELECT * FROM users ORDER BY id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    }

    // Supprimer user
    public function deleteUser($id){

        $stmt = $this->conn->prepare("
        DELETE FROM users WHERE id=?
        ");

        return $stmt->execute([$id]);

    }

}
?>