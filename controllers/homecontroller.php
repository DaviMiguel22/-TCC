<?php
// controllers/homecontroller.php
require_once __DIR__ . '/../models/Animal.php';
require_once __DIR__ . '/../models/Doacao.php';

class HomeController {
    private $animalModel;
    private $doacaoModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->animalModel = new Animal();
        $this->doacaoModel = new Doacao();
    }

    /**
     * Página Inicial com Destaque, Vitrine de Pets, Linha do Tempo e Estatísticas
     */
    public function index() {
        $petDestaque = $this->animalModel->buscarDestaque();
        $todosPets = $this->animalModel->listarTodos();
        
        // Pega outros pets para exibir na vitrine da Home
        $outrosPets = array_filter($todosPets, function($p) {
            return $p['id'] != 1; // Exclui a Fread que já é o destaque principal
        });
        $outrosPets = array_slice(array_values($outrosPets), 0, 4);

        $estatisticas = $this->animalModel->obterEstatisticas();

        $recomendacoes = [];
        $origemRecomendacao = null;
        $mostrarRecomendacoes = !empty($_SESSION['mostrar_recomendacoes']) && (($_SESSION['usuario_tipo'] ?? '') === 'usuario');
        if ($mostrarRecomendacoes && !empty($_SESSION['usuario_id'])) {
            require_once __DIR__ . '/../models/usuario.php';
            $usuarioModel = new Usuario();
            $perfilUsuario = $usuarioModel->buscarPorId((int)$_SESSION['usuario_id']);
            if ($perfilUsuario) {
                $recomendacoes = $this->animalModel->recomendarPets(
                    $perfilUsuario['preferencia_especie'] ?? 'qualquer',
                    $perfilUsuario['preferencia_porte'] ?? 'qualquer',
                    $perfilUsuario['preferencia_sexo'] ?? 'qualquer',
                    $perfilUsuario['preferencia_idade'] ?? 'qualquer',
                    $origemRecomendacao
                );
            }
            unset($_SESSION['mostrar_recomendacoes']);
        }
        
        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'email' => $_SESSION['usuario_email'] ?? null,
            'tipo' => $_SESSION['usuario_tipo'] ?? 'usuario'
        ];

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/home.php';
    }

    /**
     * Catálogo completo de animais com busca e filtros
     */
    public function animais() {
        $busca = trim($_GET['busca'] ?? '');
        $pets = $this->animalModel->listarTodos($busca);

        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'tipo' => $_SESSION['usuario_tipo'] ?? 'usuario'
        ];

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/animais.php';
    }

    /**
     * Processa a solicitação de adoção (tabela adocoes)
     */
    public function adotar() {
        if (empty($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'usuario') {
            $_SESSION['flash_msg'] = [
                'tipo' => 'warning',
                'texto' => 'Por favor, faça login ou crie sua conta para registrar uma solicitação de adoção!'
            ];
            header('Location: index.php?pagina=login');
            exit;
        }

        $idUsuario = (int)$_SESSION['usuario_id'];
        $idAnimal = (int)($_POST['id_animal'] ?? $_GET['id_animal'] ?? 1);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
        $animal = $this->animalModel->buscarPorId($idAnimal);
        if (!$animal) { http_response_code(404); exit('Animal não encontrado'); }
        $avisoSolicitado = ($_POST['aviso_sms'] ?? '') === '1';
        $avisoSalvo = null;
        if ($avisoSolicitado) {
            require_once __DIR__ . '/../models/AvisoDisponibilidade.php';
            $avisoSalvo = (new AvisoDisponibilidade())->inscrever($idUsuario, $idAnimal, $_POST['celular_aviso'] ?? '');
        }
        $sucesso = $this->animalModel->solicitarAdocao($idUsuario, $idAnimal);

        if ($avisoSolicitado && !$avisoSalvo) {
            $_SESSION['flash_msg'] = ['tipo'=>'warning','texto'=>'Não foi possível registrar o aviso por SMS. Confira o celular e a configuração do banco.'];
        } elseif ($sucesso) {
            $_SESSION['flash_msg'] = [
                'tipo' => 'success',
                'texto' => '🎉 Parabéns! Sua solicitação de adoção foi registrada com sucesso no banco de dados. Entraremos em contato!'
            ];
        } else {
            $_SESSION['flash_msg'] = [
                'tipo' => 'error',
                'texto' => 'Não foi possível registrar a solicitação no momento. Tente novamente mais tarde.'
            ];
        }

        $origem = $_GET['origem'] ?? 'home';
        if ($origem === 'animais') {
            header('Location: index.php?pagina=animais');
        } else {
            header('Location: index.php?pagina=home#adocao');
        }
        exit;
    }

    /**
     * Cadastro de animal para doação (tabelas doar_animal e perfil_animal)
     * Exclusivo para entidades do tipo ONG
     */
    public function doar() {
        // Apenas contas de ONG podem doar/cadastrar animais para adoção
        if (empty($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'ong') {
            $_SESSION['flash_msg'] = [
                'tipo' => 'warning',
                'texto' => '⚠️ Apenas ONGs e Abrigos parceiros podem cadastrar animais para doação. Faça login com uma conta de ONG para continuar!'
            ];
            header('Location: index.php?pagina=login&tipo=ong');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nome = trim($_POST['nome_animal'] ?? '');
            $porte = trim($_POST['porte'] ?? 'Médio');
            $idade = (int)($_POST['idade'] ?? 1);
            $sexo = trim($_POST['sexo'] ?? 'F');
            $cachorro = (int)($_POST['cachorro'] ?? 1);
            $observacao = trim($_POST['observacao'] ?? '');

            if (empty($nome)) {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'error',
                    'texto' => 'O nome do animal é obrigatório!'
                ];
                header('Location: index.php?pagina=doar');
                exit;
            }

            // Valida fotos e vídeos antes de criar o registro, evitando uploads inválidos.
            $midiasUpload = $_FILES['midias_animal'] ?? null;
            $foto = $_FILES['foto_animal'] ?? null;
            $temMultiMidias = $midiasUpload && !empty($midiasUpload['name']) && is_array($midiasUpload['name'])
                && count(array_filter($midiasUpload['name'], fn($n) => $n !== '')) > 0;
            $fotoMime = null;
            if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                if ($foto['error'] !== UPLOAD_ERR_OK || $foto['size'] > 20 * 1024 * 1024 ||
                    !is_uploaded_file($foto['tmp_name'])) {
                    $_SESSION['flash_msg'] = ['tipo'=>'error','texto'=>'Falha no envio da foto (limite: 20 MB).'];
                    header('Location: index.php?pagina=doar'); exit;
                }
                $fotoMime = (new finfo(FILEINFO_MIME_TYPE))->file($foto['tmp_name']);
                if (!in_array($fotoMime, ['image/jpeg','image/png','image/webp','video/mp4','video/webm'], true)) {
                    $_SESSION['flash_msg'] = ['tipo'=>'error','texto'=>'Escolha uma imagem JPG, PNG, WebP ou vídeo MP4/WebM válido.'];
                    header('Location: index.php?pagina=doar'); exit;
                }
            }

            $novoId = $this->animalModel->cadastrarParaDoacao($nome, $porte, $idade, $sexo, $cachorro, $observacao);
            if ($novoId && ($temMultiMidias || $fotoMime)) {
                require_once __DIR__ . '/../models/FotoAnimal.php';
                $salvou = $temMultiMidias
                    ? !empty(FotoAnimal::salvarVarias((int)$novoId, $midiasUpload))
                    : FotoAnimal::salvar((int)$novoId, $foto);
                if (!$salvou) {
                    $_SESSION['flash_msg']=['tipo'=>'warning','texto'=>'Animal cadastrado, mas não foi possível salvar as mídias.'];
                }
            }


            if ($novoId) {
                $_SESSION['flash_msg'] = $_SESSION['flash_msg'] ?? [
                    'tipo' => 'success',
                    'texto' => '🐾 Animal cadastrado para doação com sucesso! Ele já está disponível no catálogo.'
                ];
                header('Location: index.php?pagina=animais');
                exit;
            } else {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'error',
                    'texto' => 'Erro ao registrar animal no banco de dados. Tente novamente.'
                ];
                header('Location: index.php?pagina=doar');
                exit;
            }
        }

        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'tipo' => $_SESSION['usuario_tipo'] ?? 'usuario'
        ];

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/doar.php';
    }

    /**
     * Processa a edição de perfil do animal (exclusivo para ONGs)
     */
    public function editarPet() {
        if (empty($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'ong') {
            $_SESSION['flash_msg'] = [
                'tipo' => 'error',
                'texto' => 'Você precisa estar logado como ONG para editar dados de animais!'
            ];
            header('Location: index.php?pagina=home');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            header('Location: index.php?pagina=painel_ong'); exit;
            $idAnimal = (int)($_POST['id_animal'] ?? 0);
            $nome = trim($_POST['nome_animal'] ?? '');
            $porte = trim($_POST['porte'] ?? 'Médio');
            $idade = (int)($_POST['idade'] ?? 1);
            $sexo = trim($_POST['sexo'] ?? 'F');
            $cachorro = (int)($_POST['cachorro'] ?? 1);
            $status = trim($_POST['status'] ?? 'Disponivel');
            $observacao = trim($_POST['observacao'] ?? '');

            if ($idAnimal <= 0 || empty($nome)) {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'error',
                    'texto' => 'Dados inválidos para edição do animal!'
                ];
            } else {
                $sucesso = $this->animalModel->atualizarAnimal($idAnimal, $nome, $porte, $idade, $sexo, $cachorro, $status, $observacao);
                if ($sucesso) {
                    $_SESSION['flash_msg'] = [
                        'tipo' => 'success',
                        'texto' => "✏️ Informações de " . htmlspecialchars($nome) . " atualizadas com sucesso!"
                    ];
                } else {
                    $_SESSION['flash_msg'] = [
                        'tipo' => 'error',
                        'texto' => 'Erro ao atualizar dados do animal no banco de dados.'
                    ];
                }
            }
        }

        $origem = $_POST['origem'] ?? $_GET['origem'] ?? 'animais';
        if ($origem === 'home') {
            header('Location: index.php?pagina=home#outros-pets');
        } else {
            header('Location: index.php?pagina=animais');
        }
        exit;
    }

    /**
     * Doações para ONGs (tabelas doacaoes e usuarios_ongs)
     */
    public function doacao() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idOng = (int)($_POST['id_ong'] ?? 1);
            $idUsuario = !empty($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : 1;
            $nomeInput = trim($_POST['nome'] ?? '');
            $emailInput = trim($_POST['email'] ?? '');
            $nome = $nomeInput !== '' ? $nomeInput : ($_SESSION['usuario_nome'] ?? 'Anônimo');
            $email = $emailInput !== '' ? $emailInput : ($_SESSION['usuario_email'] ?? 'doador@apoiopet.org');
            $telefone = trim($_POST['telefone'] ?? '');
            $observacao = trim($_POST['observacao'] ?? '');
            if ($observacao === '') {
                $observacao = 'Doação solidária';
            }

            $sucesso = $this->doacaoModel->registrarDoacao($idUsuario, $idOng, $nome, $email, $telefone, $observacao);

            if ($sucesso) {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'success',
                    'texto' => '❤️ Muito obrigado! Sua doação/apoio foi registrado com sucesso no banco de dados.'
                ];
                header('Location: index.php?pagina=home');
                exit;
            } else {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'error',
                    'texto' => 'Erro ao processar doação no banco de dados. Tente novamente.'
                ];
                header('Location: index.php?pagina=doacao');
                exit;
            }
        }

        $ongs = $this->doacaoModel->listarOngs();
        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'email' => $_SESSION['usuario_email'] ?? null,
            'tipo' => $_SESSION['usuario_tipo'] ?? 'usuario'
        ];

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/doacao.php';
    }

    /**
     * Endpoint JSON do Assistente Virtual M.A.V.I. via Groq API
     */
    public function assistente() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'resposta' => 'Método não permitido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $raw = file_get_contents('php://input');
        $dados = json_decode($raw ?: '', true);
        if (!is_array($dados)) {
            $dados = $_POST;
        }

        $mensagem = trim((string)($dados['mensagem'] ?? ''));
        $historico = is_array($dados['historico'] ?? null) ? $dados['historico'] : [];

        require_once __DIR__ . '/../services/GroqService.php';
        $groq = new GroqService();
        $petsDisponiveis = $this->animalModel->listarTodos();
        $ongs = $this->doacaoModel->listarOngs();

        $resultado = $groq->responderAssistente($mensagem, $historico, $petsDisponiveis, $ongs);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
        exit;
    }
}