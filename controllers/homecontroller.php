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
            return $p['id'] != 1; // Exclui o Fred que já é o destaque principal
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

        $ongsLista = $this->doacaoModel->listarOngs();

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
        $ongsLista = $this->doacaoModel->listarOngs();

        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'email' => $_SESSION['usuario_email'] ?? null,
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
        if (Animal::ehAdotado((string)($animal['status'] ?? ''))) {
            $_SESSION['flash_msg'] = [
                'tipo' => 'info',
                'texto' => "🏠 {$animal['nome']} já foi adotado(a) e não aceita mais solicitações de adoção."
            ];
            $origem = $_GET['origem'] ?? 'home';
            header('Location: index.php?pagina=' . ($origem === 'animais' ? 'animais' : 'home#outros-pets'));
            exit;
        }
        $avisoSmsSolicitado = ($_POST['aviso_sms'] ?? '') === '1';
        $avisoEmailSolicitado = ($_POST['aviso_email'] ?? '') === '1';
        $avisoSolicitado = $avisoSmsSolicitado || $avisoEmailSolicitado;
        $avisoSalvo = null;
        if ($avisoSolicitado) {
            require_once __DIR__ . '/../models/AvisoDisponibilidade.php';
            $celularAviso = trim((string)($_POST['celular_aviso'] ?? ''));
            $emailAviso = trim((string)($_POST['email_aviso'] ?? ''));
            if ($avisoEmailSolicitado && $emailAviso === '') {
                $emailAviso = trim((string)($_SESSION['usuario_email'] ?? ''));
            }
            $avisoSalvo = (new AvisoDisponibilidade())->inscrever(
                $idUsuario,
                $idAnimal,
                $celularAviso,
                $emailAviso,
                $avisoSmsSolicitado,
                $avisoEmailSolicitado
            );
        }
        $mensagemDigitada = trim((string)($_POST['mensagem'] ?? ''));
        $usouMensagemPadrao = ($mensagemDigitada === '');
        $mensagemEquipe = $usouMensagemPadrao
            ? "Olá equipe da ONG! Tenho interesse em adotar {$animal['nome']} pela plataforma M.A.V.I. e gostaria de receber orientações sobre os próximos passos da adoção responsável."
            : $mensagemDigitada;

        $sucesso = $this->animalModel->solicitarAdocao($idUsuario, $idAnimal, $mensagemEquipe);
        $emailOngOk = false;
        if ($sucesso) {
            $emailOngOk = $this->notificarOngAdocao($animal, $mensagemEquipe, $usouMensagemPadrao);
        }

        if ($avisoSolicitado && !$avisoSalvo) {
            $_SESSION['flash_msg'] = [
                'tipo' => 'warning',
                'texto' => 'Não foi possível registrar o aviso de disponibilidade. Confira o celular/e-mail informado e a configuração do banco.'
            ];
        } elseif ($sucesso) {
            $textoConfirmacao = '🎉 Parabéns! Sua solicitação de adoção foi registrada com sucesso no banco de dados.';
            if ($emailOngOk) {
                $textoConfirmacao .= ' A ONG responsável foi notificada por e-mail com a sua mensagem.';
            } else {
                $textoConfirmacao .= ' Entraremos em contato em breve!';
            }
            if ($avisoSolicitado && $avisoSalvo) {
                $canais = [];
                if ($avisoSmsSolicitado) $canais[] = 'SMS';
                if ($avisoEmailSolicitado) $canais[] = 'E-mail';
                $textoConfirmacao .= ' Você também será notificado(a) via ' . implode(' e ', $canais) . ' caso o pet fique disponível.';
            }
            $_SESSION['flash_msg'] = [
                'tipo' => 'success',
                'texto' => $textoConfirmacao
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
            $raca = trim((string)($_POST['raca_animal'] ?? ''));
            $observacao = trim($_POST['observacao'] ?? '');

            if (empty($nome)) {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'error',
                    'texto' => 'O nome do animal é obrigatório!'
                ];
                header('Location: index.php?pagina=doar');
                exit;
            }

            // Valida foto de perfil e mídias adicionais separadamente para nunca sobrescrever a foto de perfil
            $fotoPerfil = $_FILES['foto_perfil'] ?? ($_FILES['foto_animal'] ?? null);
            $midiasExtras = $_FILES['midias_extras'] ?? ($_FILES['midias_animal'] ?? null);

            require_once __DIR__ . '/../models/FotoAnimal.php';
            $temFotoPerfil = $fotoPerfil && ($fotoPerfil['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $temMidiasExtras = FotoAnimal::temArquivosEnviados($midiasExtras);

            if ($temFotoPerfil) {
                if ($fotoPerfil['error'] !== UPLOAD_ERR_OK || $fotoPerfil['size'] > 20 * 1024 * 1024 ||
                    !is_uploaded_file($fotoPerfil['tmp_name'])) {
                    $_SESSION['flash_msg'] = ['tipo'=>'error','texto'=>'Falha no envio da foto de perfil (limite: 20 MB).'];
                    header('Location: index.php?pagina=doar'); exit;
                }
                $fotoMime = (new finfo(FILEINFO_MIME_TYPE))->file($fotoPerfil['tmp_name']);
                if (!in_array($fotoMime, ['image/jpeg','image/png','image/webp'], true)) {
                    $_SESSION['flash_msg'] = ['tipo'=>'error','texto'=>'A foto de perfil deve ser uma imagem JPG, PNG ou WebP válida.'];
                    header('Location: index.php?pagina=doar'); exit;
                }
            }

            $idOngLogada = !empty($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
            $novoId = $this->animalModel->cadastrarParaDoacao($nome, $porte, $idade, $sexo, $cachorro, $observacao, 'Disponivel', $idOngLogada, $raca);
            if ($novoId && ($temFotoPerfil || $temMidiasExtras)) {
                $resultadoMidia = FotoAnimal::salvarPerfilEMidias(
                    (int)$novoId,
                    $temFotoPerfil ? $fotoPerfil : null,
                    $temMidiasExtras ? $midiasExtras : null
                );
                if (($temFotoPerfil && !$resultadoMidia['perfil_ok']) || ($temMidiasExtras && empty($resultadoMidia['extras']))) {
                    $_SESSION['flash_msg']=['tipo'=>'warning','texto'=>'Animal cadastrado, mas nem todas as mídias puderam ser salvas.'];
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
            'email' => $_SESSION['usuario_email'] ?? null,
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
            $idAnimal = (int)($_POST['id_animal'] ?? 0);
            $nome = trim($_POST['nome_animal'] ?? '');
            $porte = trim($_POST['porte'] ?? 'Médio');
            $idade = (int)($_POST['idade'] ?? 1);
            $sexo = trim($_POST['sexo'] ?? 'F');
            $cachorro = (int)($_POST['cachorro'] ?? 1);
            $status = trim($_POST['status'] ?? 'Disponivel');
            $raca = isset($_POST['raca_animal']) ? trim((string)$_POST['raca_animal']) : null;
            $observacao = trim($_POST['observacao'] ?? '');

            if ($idAnimal <= 0 || empty($nome)) {
                $_SESSION['flash_msg'] = [
                    'tipo' => 'error',
                    'texto' => 'Dados inválidos para edição do animal!'
                ];
            } else {
                $anterior = $this->animalModel->buscarPorId($idAnimal);
                $sucesso = $this->animalModel->atualizarAnimal($idAnimal, $nome, $porte, $idade, $sexo, $cachorro, $status, $observacao, null, $raca);
                if ($sucesso) {
                    if ($status === 'Disponivel' && strcasecmp((string)($anterior['status'] ?? ''), 'Disponivel') !== 0) {
                        require_once __DIR__ . '/../models/AvisoDisponibilidade.php';
                        (new AvisoDisponibilidade())->notificar($idAnimal, $nome);
                    }
                    $_SESSION['flash_msg'] = [
                        'tipo' => 'success',
                        'texto' => "✏️ Informações de {$nome} atualizadas com sucesso!"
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

    /**
     * Dispara um e-mail para a ONG responsável pelo animal quando uma adoção é solicitada.
     */
    private function notificarOngAdocao(array $animal, string $mensagemEquipe, bool $usouMensagemPadrao): bool {
        require_once __DIR__ . '/../models/Ong.php';
        require_once __DIR__ . '/../services/MailService.php';

        $ongModel = new Ong();
        $ongResponsavel = null;
        $idOng = !empty($animal['id_ong']) ? (int)$animal['id_ong'] : (int)($_POST['id_ong_destino'] ?? 0);

        if ($idOng > 0) {
            $ongResponsavel = $ongModel->buscarPorId($idOng);
        }
        if (!$ongResponsavel) {
            $ongResponsavel = $ongModel->buscarPorId(1);
        }
        if (!$ongResponsavel) {
            $ativas = $ongModel->listarAtivas();
            $ongResponsavel = $ativas[0] ?? null;
        }

        $emailDestino = trim((string)($ongResponsavel['email'] ?? ''));
        if ($emailDestino === '') {
            $emailDestino = MailService::env('MAIL_ONG_RESPONSAVEL');
        }
        if ($emailDestino === '') {
            $emailDestino = MailService::env('MAIL_FROM');
        }
        if ($emailDestino === '' || !filter_var($emailDestino, FILTER_VALIDATE_EMAIL)) {
            error_log('notificarOngAdocao: nenhum e-mail de ONG responsável encontrado.');
            return false;
        }

        $nomeOng = htmlspecialchars((string)($ongResponsavel['nome_ong'] ?? 'Equipe da ONG'), ENT_QUOTES, 'UTF-8');
        $nomePet = htmlspecialchars((string)($animal['nome'] ?? 'Pet'), ENT_QUOTES, 'UTF-8');
        $adotanteNome = htmlspecialchars((string)($_SESSION['usuario_nome'] ?? 'Adotante'), ENT_QUOTES, 'UTF-8');
        $adotanteEmailRaw = trim((string)($_SESSION['usuario_email'] ?? ''));
        $adotanteEmail = htmlspecialchars($adotanteEmailRaw !== '' ? $adotanteEmailRaw : 'Não informado', ENT_QUOTES, 'UTF-8');
        $msgHtml = nl2br(htmlspecialchars($mensagemEquipe, ENT_QUOTES, 'UTF-8'));
        $etiquetaMsg = $usouMensagemPadrao ? 'Mensagem padrão do adotante:' : 'Mensagem enviada pelo adotante:';

        $assunto = "M.A.V.I. — Nova solicitação de adoção para {$animal['nome']}";
        $corpoHtml = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#fdfaf6;border:1px solid #ebdcd0;border-radius:16px;color:#342820;">'
            . '<h2 style="color:#d9651e;margin-top:0;">🐾 Nova Solicitação de Adoção</h2>'
            . '<p style="font-size:15px;line-height:1.6;">Olá, <strong>' . $nomeOng . '</strong>! Um usuário confirmou interesse em adotar um animal sob sua responsabilidade.</p>'
            . '<div style="background:#ffffff;border:1px solid #ebdcd0;border-radius:12px;padding:14px 16px;margin:14px 0;">'
            . '<p style="margin:4px 0;"><strong>Animal:</strong> ' . $nomePet . ' (' . htmlspecialchars((string)($animal['especie'] ?? ''), ENT_QUOTES, 'UTF-8') . ' • ' . htmlspecialchars((string)($animal['porte'] ?? ''), ENT_QUOTES, 'UTF-8') . ' • ' . htmlspecialchars((string)($animal['sexo'] ?? ''), ENT_QUOTES, 'UTF-8') . ')</p>'
            . '<p style="margin:4px 0;"><strong>Adotante:</strong> ' . $adotanteNome . '</p>'
            . '<p style="margin:4px 0;"><strong>E-mail do adotante:</strong> ' . $adotanteEmail . '</p>'
            . '</div>'
            . '<div style="background:#fff3e8;border-left:4px solid #d9651e;border-radius:0 10px 10px 0;padding:12px 16px;margin:14px 0;">'
            . '<strong style="display:block;color:#b84e12;margin-bottom:6px;">' . $etiquetaMsg . '</strong>'
            . '<p style="margin:0;font-size:14px;line-height:1.55;">' . $msgHtml . '</p>'
            . '</div>'
            . '<small style="color:#948275;">Notificação automática enviada pelo sistema M.A.V.I.</small>'
            . '</div>';

        return MailService::enviar(
            $emailDestino,
            $assunto,
            $corpoHtml,
            '',
            $adotanteEmailRaw !== '' ? $adotanteEmailRaw : null
        );
    }
}