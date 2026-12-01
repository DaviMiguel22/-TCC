<?php
// controllers/cadastrocontroller.php
require_once __DIR__ . '/../models/usuario.php';
require_once __DIR__ . '/../models/Ong.php';

class CadastroController {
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
     * Exibe a página de cadastro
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

        $tipo = $_GET['tipo'] ?? ($dadosForm['tipo_conta'] ?? 'usuario');

        require_once __DIR__ . '/../views/cadastro.php';
    }

    /**
     * Processa a criação de nova conta (Usuário ou ONG)
     */
    public function cadastrar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tipoConta = trim($_POST['tipo_conta'] ?? 'usuario');

            if ($tipoConta === 'ong') {
                $this->cadastrarOng();
            } else {
                $this->cadastrarUsuario();
            }
        }

        header('Location: index.php?pagina=cadastro');
        exit;
    }

    private function cadastrarOng() {
        $nomeOng = trim($_POST['nome_ong'] ?? $_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $localizacao = trim($_POST['localizacao'] ?? $_POST['cidade'] ?? '');
        $disponibilidade = isset($_POST['disponibilidade']) ? (int)$_POST['disponibilidade'] : 1;
        $latitude = trim($_POST['latitude'] ?? '');
        $longitude = trim($_POST['longitude'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $confirmaSenha = $_POST['confirma-senha'] ?? $_POST['confirma_senha'] ?? '';

        $_SESSION['dados_form_cadastro'] = [
            'tipo_conta' => 'ong',
            'nome_ong' => $nomeOng,
            'email' => $email,
            'telefone' => $telefone,
            'localizacao' => $localizacao,
            'disponibilidade' => $disponibilidade,
            'latitude' => $latitude,
            'longitude' => $longitude
        ];

        if (empty($nomeOng) || empty($email) || empty($senha)) {
            $_SESSION['erro_cadastro'] = "Por favor, preencha todos os campos obrigatórios da ONG!";
            header('Location: index.php?pagina=cadastro&tipo=ong');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erro_cadastro'] = "Por favor, informe um e-mail válido para a ONG!";
            header('Location: index.php?pagina=cadastro&tipo=ong');
            exit;
        }

        if ($senha !== $confirmaSenha) {
            $_SESSION['erro_cadastro'] = "As senhas digitadas não coincidem!";
            header('Location: index.php?pagina=cadastro&tipo=ong');
            exit;
        }

        if (strlen($senha) < 6) {
            $_SESSION['erro_cadastro'] = "A senha deve conter no mínimo 6 caracteres!";
            header('Location: index.php?pagina=cadastro&tipo=ong');
            exit;
        }

        // Verifica se a ONG já está cadastrada
        $ongExistente = $this->ongModel->buscarPorEmail($email);
        if ($ongExistente) {
            $_SESSION['erro_cadastro'] = "Este e-mail já está cadastrado para uma ONG em nosso sistema!";
            header('Location: index.php?pagina=cadastro&tipo=ong');
            exit;
        }

        $sucesso = $this->ongModel->cadastrar($nomeOng, $email, $senha, $telefone, $localizacao, $disponibilidade, $latitude, $longitude);

        if ($sucesso) {
            unset($_SESSION['dados_form_cadastro']);
            session_regenerate_id(true);

            $novaOng = $this->ongModel->buscarPorEmail($email);
            if ($novaOng) {
                $_SESSION['usuario_id'] = $novaOng['id_ong'];
                $_SESSION['ong_id'] = $novaOng['id_ong'];
                $_SESSION['usuario_nome'] = $novaOng['nome_ong'];
                $_SESSION['ong_nome'] = $novaOng['nome_ong'];
                $_SESSION['usuario_email'] = $novaOng['email'];
                $_SESSION['usuario_tipo'] = 'ong';
            }

            $_SESSION['flash_msg'] = [
                'tipo' => 'success',
                'texto' => "🎉 ONG cadastrada com sucesso! Bem-vinda à rede M.A.V.I., {$nomeOng}! 🏛️"
            ];

            header('Location: index.php?pagina=home');
            exit;
        } else {
            $_SESSION['erro_cadastro'] = "Erro ao cadastrar ONG no banco de dados. Tente novamente!";
            header('Location: index.php?pagina=cadastro&tipo=ong');
            exit;
        }
    }

    private function cadastrarUsuario() {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');
        $localizacao = trim($_POST['localizacao'] ?? $_POST['cidade'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $confirmaSenha = $_POST['confirma-senha'] ?? $_POST['confirma_senha'] ?? '';

        // Preferências usadas pelo sistema para recomendar 3 pets disponíveis.
        $preferenciaEspecie = trim($_POST['preferencia_especie'] ?? 'qualquer');
        $preferenciaPorte = trim($_POST['preferencia_porte'] ?? 'qualquer');
        $preferenciaSexo = trim($_POST['preferencia_sexo'] ?? 'qualquer');
        $preferenciaIdade = trim($_POST['preferencia_idade'] ?? 'qualquer');

        $_SESSION['dados_form_cadastro'] = [
            'tipo_conta' => 'usuario',
            'nome' => $nome,
            'email' => $email,
            'telefone' => $telefone,
            'localizacao' => $localizacao,
            'preferencia_especie' => $preferenciaEspecie,
            'preferencia_porte' => $preferenciaPorte,
            'preferencia_sexo' => $preferenciaSexo,
            'preferencia_idade' => $preferenciaIdade
        ];

        if (empty($nome) || empty($email) || empty($senha)) {
            $_SESSION['erro_cadastro'] = "Por favor, preencha todos os campos obrigatórios!";
            header('Location: index.php?pagina=cadastro');
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['erro_cadastro'] = "Por favor, informe um e-mail válido!";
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

        $usuarioExistente = $this->usuarioModel->buscarPorEmail($email);
        if ($usuarioExistente) {
            $_SESSION['erro_cadastro'] = "Este e-mail já está cadastrado em nosso sistema!";
            header('Location: index.php?pagina=cadastro');
            exit;
        }

        $sucesso = $this->usuarioModel->cadastrar(
            $nome,
            $email,
            $senha,
            $telefone,
            $localizacao,
            $preferenciaEspecie,
            $preferenciaPorte,
            $preferenciaSexo,
            $preferenciaIdade
        );

        if ($sucesso) {
            unset($_SESSION['dados_form_cadastro']);
            session_regenerate_id(true);

            $novoUsuario = $this->usuarioModel->buscarPorEmail($email);
            if ($novoUsuario) {
                $_SESSION['usuario_id'] = $novoUsuario['id_usuario'];
                $_SESSION['usuario_nome'] = $novoUsuario['nome'];
                $_SESSION['usuario_email'] = $novoUsuario['email'];
                $_SESSION['usuario_tipo'] = 'usuario';
            }

            // Abre as recomendações automaticamente na primeira visita após o cadastro.
            $_SESSION['mostrar_recomendacoes'] = true;

            $_SESSION['flash_msg'] = [
                'tipo' => 'success',
                'texto' => "🎉 Conta criada com sucesso! Bem-vindo(a) ao M.A.V.I., {$nome}!"
            ];

            header('Location: index.php?pagina=home');
            exit;
        } else {
            $_SESSION['erro_cadastro'] = "Erro ao cadastrar usuário no banco de dados. Tente novamente!";
            header('Location: index.php?pagina=cadastro');
            exit;
        }
    }
}