<?php
// controllers/logincontroller.php
require_once __DIR__ . '/../models/usuario.php';
require_once __DIR__ . '/../models/Ong.php';

class LoginController {
    private $usuarioModel;
    private $ongModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->usuarioModel = new Usuario();
        $this->ongModel = new Ong();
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

        $tipo = $_GET['tipo'] ?? 'usuario';

        require_once __DIR__ . '/../views/login.php';
    }

    /**
     * Processa a autenticação de login
     */
    public function autenticar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $senha = trim($_POST['senha'] ?? '');
            $tipoConta = trim($_POST['tipo_conta'] ?? 'usuario');

            if (empty($email) || empty($senha)) {
                $_SESSION['erro_login'] = "Preencha todos os campos para continuar!";
                header('Location: index.php?pagina=login' . ($tipoConta === 'ong' ? '&tipo=ong' : ''));
                exit;
            }

            // 1. Se informou tipo 'ong', verifica se o e-mail pertence a uma ONG
            if ($tipoConta === 'ong') {
                $ong = $this->ongModel->buscarPorEmail($email);
                if ($ong && $this->validarSenhaOng($ong, $senha)) {
                    $this->iniciarSessaoOng($ong);
                    header('Location: index.php?pagina=home');
                    exit;
                }

                // Verifica se é um usuário comum tentando entrar pelo acesso ONG
                $usuarioVerif = $this->usuarioModel->buscarPorEmail($email);
                if ($usuarioVerif && $this->validarSenhaUsuario($usuarioVerif, $senha)) {
                    $_SESSION['erro_login'] = "⚠️ Esta conta é de um Adotante, não de uma ONG. Use a aba \"Adotante\" para fazer login.";
                    header('Location: index.php?pagina=login&tipo=ong');
                    exit;
                }

                $_SESSION['erro_login'] = "E-mail ou senha incorretos!";
                header('Location: index.php?pagina=login&tipo=ong');
                exit;
            }

            // 2. Tenta autenticar como usuário padrão
            $usuario = $this->usuarioModel->buscarPorEmail($email);
            if ($usuario && $this->validarSenhaUsuario($usuario, $senha)) {
                $this->iniciarSessaoUsuario($usuario);
                header('Location: index.php?pagina=home');
                exit;
            }

            // Verifica se é uma ONG tentando entrar pelo acesso de Adotante
            $ongVerif = $this->ongModel->buscarPorEmail($email);
            if ($ongVerif && $this->validarSenhaOng($ongVerif, $senha)) {
                $_SESSION['erro_login'] = "⚠️ Esta conta é de uma ONG / Abrigo. Use a aba \"ONG / Abrigo\" para fazer login.";
                header('Location: index.php?pagina=login');
                exit;
            }

            $_SESSION['erro_login'] = "E-mail ou senha incorretos!";
            header('Location: index.php?pagina=login');
            exit;
        }

        header('Location: index.php?pagina=login');
        exit;
    }

    private function validarSenhaUsuario($usuario, $senha) {
        if (password_verify($senha, $usuario['senha'])) {
            return true;
        }
        if (hash_equals((string)$usuario['senha'], (string)$senha)) {
            // Atualiza para hash moderno no banco
            $novoHash = password_hash($senha, PASSWORD_DEFAULT);
            $this->usuarioModel->atualizarSenha($usuario['id_usuario'], $novoHash);
            return true;
        }
        return false;
    }

    private function validarSenhaOng($ong, $senha) {
        if (password_verify($senha, $ong['senha_ong'])) {
            return true;
        }
        if (hash_equals((string)$ong['senha_ong'], (string)$senha)) {
            // Atualiza para hash moderno no banco
            $novoHash = password_hash($senha, PASSWORD_DEFAULT);
            $this->ongModel->atualizarSenha($ong['id_ong'], $novoHash);
            return true;
        }
        return false;
    }

    private function iniciarSessaoUsuario($usuario) {
        session_regenerate_id(true);
        unset($_SESSION['ong_id'], $_SESSION['ong_nome']);
        $_SESSION['usuario_id'] = $usuario['id_usuario'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_tipo'] = 'usuario';

        $_SESSION['flash_msg'] = [
            'tipo' => 'success',
            'texto' => "Bem-vindo(a) de volta, " . htmlspecialchars($usuario['nome']) . "! 🐾"
        ];
    }

    private function iniciarSessaoOng($ong) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $ong['id_ong'];
        $_SESSION['ong_id'] = $ong['id_ong'];
        $_SESSION['usuario_nome'] = $ong['nome_ong'];
        $_SESSION['ong_nome'] = $ong['nome_ong'];
        $_SESSION['usuario_email'] = $ong['email'];
        $_SESSION['usuario_tipo'] = 'ong';

        $_SESSION['flash_msg'] = [
            'tipo' => 'success',
            'texto' => "Bem-vinda de volta, " . htmlspecialchars($ong['nome_ong']) . "! 🏛️🐾"
        ];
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