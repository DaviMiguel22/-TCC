<?php
// index.php - Front Controller Principal da Aplicação M.A.V.I.

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$pagina = $_GET['pagina'] ?? 'home';
$acao   = $_GET['acao'] ?? 'index';

// Permissões aplicadas antes de carregar qualquer página ou controller.
$tipo = $_SESSION['usuario_tipo'] ?? 'visitante';
$logado = !empty($_SESSION['usuario_id']);
$restritoOng = $pagina === 'painel_ong' ||
    ($pagina === 'denunciar' && $acao === 'atualizar_status') ||
    (in_array($pagina, ['home','animais'], true) && $acao === 'editar_pet');
if ($restritoOng && (!$logado || $tipo !== 'ong')) {
    http_response_code(403);
    $_SESSION['flash_msg'] = ['tipo'=>'error','texto'=>'Área exclusiva para ONGs autenticadas.'];
    header('Location: index.php?pagina=' . ($logado ? 'home' : 'login&tipo=ong'));
    exit;
}
if ($pagina === 'doar' && (!$logado || !in_array($tipo, ['usuario', 'ong'], true))) {
    http_response_code(403);
    $_SESSION['flash_msg'] = ['tipo' => 'warning', 'texto' => 'Faça login como usuário ou ONG para cadastrar um pet para adoção.'];
    header('Location: index.php?pagina=login');
    exit;
}
if (in_array($pagina, ['home','animais'], true) && $acao === 'adotar' && (!$logado || $tipo !== 'usuario')) {
    http_response_code(403);
    $_SESSION['flash_msg'] = ['tipo'=>'error','texto'=>'Somente usuários comuns podem solicitar adoção.'];
    header('Location: index.php?pagina=' . ($logado ? 'animais' : 'login'));
    exit;
}
if ($pagina === 'painel_ong' && in_array($acao, ['salvar', 'apagar'], true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit('Método não permitido');
}

switch ($pagina) {
    case 'health':
        require __DIR__ . '/health.php';
        break;

    case 'home':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        if ($acao === 'adotar') {
            $controller->adotar();
        } elseif ($acao === 'editar_pet') {
            $controller->editarPet();
        } else {
            $controller->index();
        }
        break;

    case 'animais':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        if ($acao === 'adotar') {
            $controller->adotar();
        } elseif ($acao === 'editar_pet') {
            $controller->editarPet();
        } else {
            $controller->animais();
        }
        break;

    case 'painel_ong':
        require_once __DIR__ . '/controllers/painelongcontroller.php';
        $controller = new PainelOngController();
        if ($acao === 'salvar') $controller->salvar();
        elseif ($acao === 'apagar') $controller->apagar();
        else $controller->index();
        break;

    case 'doar':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        $controller->doar();
        break;

    case 'doacao':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        $controller->doacao();
        break;

    case 'assistente':
        require_once __DIR__ . '/controllers/homecontroller.php';
        $controller = new HomeController();
        $controller->assistente();
        break;

    case 'ongs':
        require_once __DIR__ . '/controllers/ongcontroller.php';
        $controller = new OngController();
        $controller->index();
        break;

    case 'denunciar':
        require_once __DIR__ . '/controllers/denunciacontroller.php';
        $controller = new DenunciaController();
        if ($acao === 'registrar') {
            $controller->registrar();
        } elseif ($acao === 'atualizar_status') {
            $controller->atualizarStatus();
        } else {
            $controller->index();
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