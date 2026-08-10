<?php

session_start();

require_once __DIR__ . '/../config/database.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../views/login.php");
    exit;
}

$email = $_POST["email"] ?? "";
$senha = $_POST["senha"] ?? "";

if (empty($email) || empty($senha)) {
    die("Preencha todos os campos.");
}

$sql = "SELECT * FROM usuarios WHERE email = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    die("E-mail ou senha incorretos.");
}

if (!password_verify($senha, $usuario["senha"])) {
    die("E-mail ou senha incorretos.");
}

$_SESSION["usuario_id"] = $usuario["id"];
$_SESSION["usuario_nome"] = $usuario["nome"];
$_SESSION["usuario_email"] = $usuario["email"];

header("Location: ../views/home.php");
exit;