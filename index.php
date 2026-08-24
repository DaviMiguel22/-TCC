<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/usuario.php';
// index.php (na pasta raiz TCC2)

$pagina = $_GET['pagina'] ?? 'login';
$acao   = $_GET['acao'] ?? 'index';

if ($pagina === 'login') {
    require_once __DIR__ . '/controllers/logincontroller.php';
    $controller = new LoginController();

    if ($acao === 'autenticar') {
        $controller->autenticar();
    } else {
        require_once __DIR__ . '/views/login.php';
    }
}