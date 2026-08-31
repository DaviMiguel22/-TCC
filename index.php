<?php
// index.php - Front Controller Principal da Aplicação Apoio Pet

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

$pagina = $_GET['pagina'] ?? 'home';
$acao   = $_GET['acao'] ?? 'index';

switch ($pagina) {
    case 'home':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        if ($acao === 'adotar') {
            $controller->adotar();
        } else {
            $controller->index();
        }
        break;

    case 'animais':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        if ($acao === 'adotar') {
            $controller->adotar();
        } else {
            $controller->animais();
        }
        break;

    case 'login':
        require_once __DIR__ . '/controllers/logincontroller.php';
        $controller = new LoginController();
        if ($acao === 'autenticar') {
            $controller->autenticar();
        } elseif ($acao === 'logout') {
            $controller->logout();
        } else {
            $controller->index();
        }
        break;

    case 'cadastro':
        require_once __DIR__ . '/controllers/cadastrocontroller.php';
        $controller = new CadastroController();
        if ($acao === 'cadastrar') {
            $controller->cadastrar();
        } else {
            $controller->index();
        }
        break;

    default:
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        $controller->index();
        break;
}