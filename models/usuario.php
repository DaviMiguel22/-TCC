<?php
// models/usuario.php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function buscarPorEmail($email) {
        try {
            $sql = "SELECT * FROM usuarios WHERE email = :email";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':email', trim($email));
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function buscarPorId($id) {
        try {
            $sql = "SELECT id_usuario, nome, email, telefone, localizacao FROM usuarios WHERE id_usuario = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function cadastrar($nome, $email, $senha, $telefone = null, $localizacao = null) {
        try {
            // Criptografa a senha antes de salvar no banco
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuarios (nome, email, senha, telefone, localizacao) 
                    VALUES (:nome, :email, :senha, :telefone, :localizacao)";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':nome', trim($nome));
            $stmt->bindValue(':email', trim($email));
            $stmt->bindValue(':senha', $senhaHash);
            $stmt->bindValue(':telefone', trim($telefone));
            $stmt->bindValue(':localizacao', trim($localizacao));

            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
}