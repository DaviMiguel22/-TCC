<?php
require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function buscarPorEmail($email) {
        $sql = "SELECT * FROM usuarios WHERE email = :email";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // NOVO MÉTODOD DE CADASTRO
    public function cadastrar($nome, $email, $senha, $telefone = null, $localizacao = null) {
        // Criptografa a senha antes de salvar no banco
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (nome, email, senha, telefone, localizacao) 
                VALUES (:nome, :email, :senha, :telefone, :localizacao)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nome', $nome);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':senha', $senhaHash); // Salva o HASH, nunca a senha pura
        $stmt->bindValue(':telefone', $telefone);
        $stmt->bindValue(':localizacao', $localizacao);

        return $stmt->execute();
    }
}