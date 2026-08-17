<?php
session_start();

// Usa __DIR__ para não errar o caminho do banco de dados
require_once __DIR__ . '/../config/database.php'; 

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    if (!$email || empty($senha)) {
        $_SESSION['erro'] = "Preencha todos os campos corretamente.";
        // Caminho relativo à raiz do projeto (sem o ../)
        header("Location: views/login.php"); 
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, nome, email, senha FROM usuarios WHERE email = :email");
        $stmt->bindValue(":email", $email);
        $stmt->execute();
        
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            session_regenerate_id(true);
            
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];

            // Redireciona para a home/dashboard na raiz do projeto
            header("Location: views/home.php");
            exit;
        } else {
            $_SESSION['erro'] = "E-mail ou senha incorretos.";
            header("Location: views/login.php");
            exit;
        }

    } catch (PDOException $e) {
        $_SESSION['erro'] = "Erro no sistema. Tente novamente mais tarde.";
        header("Location: views/login.php");
        exit;
    }
} else {
    header("Location: views/login.php");
    exit;
}