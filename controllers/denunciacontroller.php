<?php
// controllers/denunciacontroller.php
require_once __DIR__ . '/../models/Denuncia.php';
require_once __DIR__ . '/../models/Ong.php';

class DenunciaController {
    private $denunciaModel;
    private $ongModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->denunciaModel = new Denuncia();
        $this->ongModel = new Ong();
    }

    public function index() {
        if (empty($_SESSION['csrf_denuncia'])) {
            $_SESSION['csrf_denuncia'] = bin2hex(random_bytes(32));
        }

        $ongs = $this->ongModel->listarAtivas();
        $opcoes = Denuncia::opcoesPorTipo();
        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);
        $dadosForm = $_SESSION['dados_form_denuncia'] ?? [];
        unset($_SESSION['dados_form_denuncia']);

        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'email' => $_SESSION['usuario_email'] ?? null,
            'tipo' => $_SESSION['usuario_tipo'] ?? 'visitante'
        ];

        require_once __DIR__ . '/../views/denunciar.php';
    }

    public function registrar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }

        if (!hash_equals($_SESSION['csrf_denuncia'] ?? '', $_POST['csrf_denuncia'] ?? '')) {
            $_SESSION['flash_msg'] = ['tipo' => 'error', 'texto' => 'Sessão expirada. Atualize a página e tente novamente.'];
            header('Location: index.php?pagina=denunciar');
            exit;
        }

        $tipo = ($_POST['tipo_denuncia'] ?? '') === 'animal_abandonado' ? 'animal_abandonado' : 'dono_abusivo';
        $endereco = trim((string)($_POST['endereco'] ?? ''));
        $cidadeUf = trim((string)($_POST['cidade_uf'] ?? ''));
        $descricao = trim((string)($_POST['descricao'] ?? ''));
        $situacoes = (array)($_POST['situacoes'] ?? []);
        $lat = trim((string)($_POST['latitude'] ?? ''));
        $lng = trim((string)($_POST['longitude'] ?? ''));

        if ($endereco === '' || $cidadeUf === '' || ($descricao === '' && empty($situacoes))) {
            $_SESSION['dados_form_denuncia'] = $_POST;
            $_SESSION['flash_msg'] = [
                'tipo' => 'error',
                'texto' => 'Preencha o endereço, a cidade/UF e selecione ao menos uma situação ou descreva a ocorrência para que as ONGs possam localizar o caso.'
            ];
            header('Location: index.php?pagina=denunciar');
            exit;
        }

        $ongs = $this->ongModel->listarAtivas();
        $idOng = (int)($_POST['id_ong'] ?? 0);
        $ongDestino = $idOng > 0 ? $this->encontrarOng($ongs, $idOng) : null;
        if (!$ongDestino && is_numeric($lat) && is_numeric($lng)) {
            $ongDestino = $this->ongMaisProxima($ongs, (float)$lat, (float)$lng);
        }
        if (!$ongDestino && !empty($ongs)) {
            $ongDestino = $ongs[0];
        }

        $dados = [
            'tipo_denuncia' => $tipo,
            'id_ong' => $ongDestino['id_ong'] ?? null,
            'id_usuario' => $_SESSION['usuario_id'] ?? null,
            'situacoes' => $situacoes,
            'urgencia' => $_POST['urgencia'] ?? 'alta',
            'especie_animal' => $_POST['especie_animal'] ?? 'Cachorro',
            'quantidade_animais' => $_POST['quantidade_animais'] ?? 1,
            'descricao' => $descricao !== '' ? $descricao : 'Situações selecionadas no formulário de denúncia.',
            'endereco' => $endereco,
            'ponto_referencia' => trim((string)($_POST['ponto_referencia'] ?? '')),
            'cidade_uf' => $cidadeUf,
            'latitude' => is_numeric($lat) ? (float)$lat : null,
            'longitude' => is_numeric($lng) ? (float)$lng : null,
            'contato_denunciante' => trim((string)($_POST['contato_denunciante'] ?? '')),
            'anonima' => !empty($_POST['anonima']),
        ];

        $resultado = $this->denunciaModel->registrar($dados);
        $emailEnviado = $this->denunciaModel->notificarOngPorEmail($resultado['payload'], $ongDestino);

        $nomeOng = $ongDestino['nome_ong'] ?? 'ONG parceira';
        if ($resultado['ok']) {
            $msg = "🚨 Denúncia #{$resultado['id']} registrada com sucesso e encaminhada para {$nomeOng} com a localização informada.";
            if ($emailEnviado) {
                $msg .= ' A equipe responsável também foi notificada por e-mail.';
            }
            $_SESSION['flash_msg'] = ['tipo' => 'success', 'texto' => $msg];
        } elseif ($emailEnviado) {
            $_SESSION['flash_msg'] = [
                'tipo' => 'warning',
                'texto' => "🚨 Sua denúncia foi enviada por e-mail para {$nomeOng} com a localização, mas o histórico no banco aguarda a execução do script SQL de migração."
            ];
        } else {
            $_SESSION['dados_form_denuncia'] = $_POST;
            $_SESSION['flash_msg'] = [
                'tipo' => 'error',
                'texto' => 'Não foi possível salvar a denúncia no banco (execute database/migracao_recursos_v2.sql no Supabase) ou enviar e-mail. Em caso de risco imediato, ligue para 190.'
            ];
        }

        header('Location: index.php?pagina=denunciar');
        exit;
    }

    public function atualizarStatus() {
        if (empty($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'ong') {
            http_response_code(403);
            exit('Acesso exclusivo para ONGs.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método não permitido.');
        }
        if (!hash_equals($_SESSION['csrf_ong'] ?? '', $_POST['csrf_ong'] ?? '')) {
            http_response_code(403);
            exit('Sessão expirada.');
        }

        $idDenuncia = (int)($_POST['id_denuncia'] ?? 0);
        $status = trim((string)($_POST['status'] ?? ''));
        $ok = $this->denunciaModel->atualizarStatus($idDenuncia, $status);

        $_SESSION['flash_msg'] = $ok
            ? ['tipo' => 'success', 'texto' => "Status da denúncia #{$idDenuncia} atualizado."]
            : ['tipo' => 'error', 'texto' => 'Não foi possível atualizar o status da denúncia.'];

        header('Location: index.php?pagina=painel_ong#denuncias-recebidas');
        exit;
    }

    private function encontrarOng(array $ongs, int $idOng): ?array {
        foreach ($ongs as $ong) {
            if ((int)($ong['id_ong'] ?? 0) === $idOng) {
                return $ong;
            }
        }
        return null;
    }

    private function ongMaisProxima(array $ongs, float $lat, float $lng): ?array {
        $melhor = null;
        $menorDist = INF;
        foreach ($ongs as $ong) {
            if (!is_numeric($ong['latitude'] ?? null) || !is_numeric($ong['longitude'] ?? null)) {
                continue;
            }
            $dLat = deg2rad((float)$ong['latitude'] - $lat);
            $dLng = deg2rad((float)$ong['longitude'] - $lng);
            $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad((float)$ong['latitude'])) * sin($dLng / 2) ** 2;
            $dist = 6371 * 2 * asin(min(1.0, sqrt($a)));
            if ($dist < $menorDist) {
                $menorDist = $dist;
                $melhor = $ong;
            }
        }
        return $melhor;
    }
}
