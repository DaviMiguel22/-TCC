<?php
// controllers/logincontroller.php
require_once __DIR__ . '/../models/usuario.php';

class LoginController {
    private $usuarioModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->usuarioModel = new Usuario();
    }

    /**
     * Exibe o formulário de login
     */
    public function index() {
        // Se o usuário já estiver logado, redireciona para a Home
        if (!empty($_SESSION['usuario_id'])) {
            header('Location: index.php?pagina=home');
            exit;
        }

        $erro = $_SESSION['erro_login'] ?? null;
        unset($_SESSION['erro_login']);

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/login.php';
    }

    /**
     * Processa a autenticação de login
     */
    public function autenticar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $senha = trim($_POST['senha'] ?? '');

            if (empty($email) || empty($senha)) {
                $_SESSION['erro_login'] = "Preencha todos os campos para continuar!";
                header('Location: index.php?pagina=login');
                exit;
            }

            $usuario = $this->usuarioModel->buscarPorEmail($email);

            // Verifica se o usuário existe e valida o hash da senha
            if ($usuario && password_verify($senha, $usuario['senha'])) {
                $_SESSION['usuario_id'] = $usuario['id_usuario'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_email'] = $usuario['email'];

                $_SESSION['flash_msg'] = [
                    'tipo' => 'success',
                    'texto' => "Bem-vindo(a) de volta, " . htmlspecialchars($usuario['nome']) . "! 🐾"
                ];

                header('Location: index.php?pagina=home');
                exit;
            } else {
                $_SESSION['erro_login'] = "E-mail ou senha incorretos!";
                header('Location: index.php?pagina=login');
                exit;
            }
        }

        header('Location: index.php?pagina=login');
        exit;
    }

    /**
     * Encerra a sessão do usuário
     */
    public function logout() {
        $_SESSION = [];
        if (session_id()) {
            session_destroy();
        }

        session_start();
        $_SESSION['flash_msg'] = [
            'tipo' => 'info',
            'texto' => 'Você saiu da sua conta com sucesso. Até breve!'
        ];

        header('Location: index.php?pagina=home');
        exit;
    }
}