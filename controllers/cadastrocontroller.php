<?php
// controllers/cadastrocontroller.php
require_once __DIR__ . '/../models/usuario.php';

class CadastroController {
    private $usuarioModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->usuarioModel = new Usuario();
    }

    /**
     * Exibe a página de cadastro de usuário
     */
    public function index() {
        if (!empty($_SESSION['usuario_id'])) {
            header('Location: index.php?pagina=home');
            exit;
        }

        $erro = $_SESSION['erro_cadastro'] ?? null;
        unset($_SESSION['erro_cadastro']);

        $dadosForm = $_SESSION['dados_form_cadastro'] ?? [];
        unset($_SESSION['dados_form_cadastro']);

        require_once __DIR__ . '/../views/cadastro.php';
    }

    /**
     * Processa a criação de nova conta
     */
    public function cadastrar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = trim($_POST['nome'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');
            $localizacao = trim($_POST['localizacao'] ?? $_POST['cidade'] ?? '');
            $senha = $_POST['senha'] ?? '';
            $confirmaSenha = $_POST['confirma-senha'] ?? $_POST['confirma_senha'] ?? '';

            // Armazena dados para repopular em caso de erro
            $_SESSION['dados_form_cadastro'] = [
                'nome' => $nome,
                'email' => $email,
                'telefone' => $telefone,
                'localizacao' => $localizacao
            ];

            if (empty($nome) || empty($email) || empty($senha)) {
                $_SESSION['erro_cadastro'] = "Por favor, preencha todos os campos obrigatórios!";
                header('Location: index.php?pagina=cadastro');
                exit;
            }

            if ($senha !== $confirmaSenha) {
                $_SESSION['erro_cadastro'] = "As senhas digitadas não coincidem!";
                header('Location: index.php?pagina=cadastro');
                exit;
            }

            if (strlen($senha) < 6) {
                $_SESSION['erro_cadastro'] = "A senha deve conter no mínimo 6 caracteres!";
                header('Location: index.php?pagina=cadastro');
                exit;
            }

            // Verifica se o e-mail já está cadastrado
            $usuarioExistente = $this->usuarioModel->buscarPorEmail($email);
            if ($usuarioExistente) {
                $_SESSION['erro_cadastro'] = "Este e-mail já está cadastrado em nosso sistema!";
                header('Location: index.php?pagina=cadastro');
                exit;
            }

            $sucesso = $this->usuarioModel->cadastrar($nome, $email, $senha, $telefone, $localizacao);

            if ($sucesso) {
                unset($_SESSION['dados_form_cadastro']);

                // Realiza o login automático do novo usuário
                $novoUsuario = $this->usuarioModel->buscarPorEmail($email);
                if ($novoUsuario) {
                    $_SESSION['usuario_id'] = $novoUsuario['id_usuario'];
                    $_SESSION['usuario_nome'] = $novoUsuario['nome'];
                    $_SESSION['usuario_email'] = $novoUsuario['email'];
                }

                $_SESSION['flash_msg'] = [
                    'tipo' => 'success',
                    'texto' => "🎉 Conta criada com sucesso! Bem-vindo(a) ao Apoio Pet, " . htmlspecialchars($nome) . "!"
                ];

                header('Location: index.php?pagina=home');
                exit;
            } else {
                $_SESSION['erro_cadastro'] = "Erro ao cadastrar usuário no banco de dados. Tente novamente!";
                header('Location: index.php?pagina=cadastro');
                exit;
            }
        }

        header('Location: index.php?pagina=cadastro');
        exit;
    }
}