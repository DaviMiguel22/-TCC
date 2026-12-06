<?php
require_once __DIR__ . '/../models/Animal.php';
require_once __DIR__ . '/../models/FotoAnimal.php';
class PainelOngController {
    private $model;
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'ong') {
            http_response_code(403); exit('Acesso exclusivo para ONGs.');
        }
        $this->model = new Animal();
    }
    public function index() {
        $animais = $this->model->listarTodos();
        require_once __DIR__ . '/../models/Denuncia.php';
        $denuncias = (new Denuncia())->listarParaOng((int)($_SESSION['usuario_id'] ?? 0));
        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);
        $pageTitle = 'Gerenciar animais | M.A.V.I.';
        require __DIR__ . '/../views/painel_ong.php';
    }
    public function salvar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
        if (!hash_equals($_SESSION['csrf_ong'] ?? '', $_POST['csrf_ong'] ?? '')) {
            http_response_code(403); exit('Sessão expirada. Atualize a página.');
        }
        $id = filter_var($_POST['id_animal'] ?? null, FILTER_VALIDATE_INT);
        $nome = trim($_POST['nome_animal'] ?? '');
        $porte = $_POST['porte'] ?? '';
        $sexo = $_POST['sexo'] ?? '';
        $status = $_POST['status'] ?? '';
        $especie = $_POST['cachorro'] ?? '';
        $idade = filter_var($_POST['idade'] ?? null, FILTER_VALIDATE_INT);
        $raca = trim((string)($_POST['raca_animal'] ?? ''));
        $obs = trim($_POST['observacao'] ?? '');
        if (!$id || !$this->model->buscarPorId($id) || $nome === '' || strlen($nome)>120 ||
            $idade === false || $idade < 0 || $idade > 40 || strlen($obs)>1020 || strlen($raca)>60 ||
            !in_array($porte,['Pequeno','Médio','Grande'],true) ||
            !in_array($sexo,['F','M'],true) || !in_array($especie,['0','1'],true) ||
            !in_array($status,['Disponivel','Adotada','Adotado','indisponivel'],true)) {
            $_SESSION['flash_msg']=['tipo'=>'error','texto'=>'Confira os dados informados.'];
        } else {
            if (stripos($status, 'adotad') !== false) {
                $status = ($sexo === 'M') ? 'Adotado' : 'Adotada';
            }
            $anterior = $this->model->buscarPorId($id);
            $ok=$this->model->atualizarAnimal($id,$nome,$porte,$idade,$sexo,(int)$especie,$status,$obs,null,$raca);
            if ($ok && $status === 'Disponivel' && strcasecmp((string)($anterior['status'] ?? ''), 'Disponivel') !== 0) {
                require_once __DIR__ . '/../models/AvisoDisponibilidade.php';
                (new AvisoDisponibilidade())->notificar($id, $nome);
            }
            $foto = $_FILES['foto_animal'] ?? null;
            $extras = $_FILES['midias_extras'] ?? null;
            $temFotoPerfil = $foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $temExtras = FotoAnimal::temArquivosEnviados($extras);
            $falhaFoto = false;
            if ($ok && ($temFotoPerfil || $temExtras)) {
                $resMidia = FotoAnimal::salvarPerfilEMidias(
                    (int)$id,
                    $temFotoPerfil ? $foto : null,
                    $temExtras ? $extras : null
                );
                if (($temFotoPerfil && !$resMidia['perfil_ok']) || ($temExtras && empty($resMidia['extras']))) {
                    $falhaFoto = true;
                }
            }
            $_SESSION['flash_msg'] = [
                'tipo' => (!$ok || $falhaFoto) ? 'error' : 'success',
                'texto' => !$ok ? 'Não foi possível salvar as alterações.' :
                    ($falhaFoto ? 'Dados salvos, mas a imagem não pôde ser atualizada. Use JPG, PNG ou WebP de até 5 MB.' : 'Perfil e fotografia sincronizados com sucesso.')
            ];
        }
        header('Location: index.php?pagina=painel_ong'); exit;
    }
    public function apagar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
        if (!hash_equals($_SESSION['csrf_ong'] ?? '', $_POST['csrf_ong'] ?? '')) {
            http_response_code(403); exit('Sessão expirada. Atualize a página.');
        }
        $id = filter_var($_POST['id_animal'] ?? null, FILTER_VALIDATE_INT);
        $animal = ($id && $id > 0) ? $this->model->buscarPorId($id) : null;
        if (!$id || !$animal) {
            $_SESSION['flash_msg'] = ['tipo' => 'error', 'texto' => 'Perfil de animal não encontrado para exclusão.'];
        } else {
            $ok = $this->model->apagarAnimal((int)$id);
            $_SESSION['flash_msg'] = [
                'tipo' => $ok ? 'success' : 'error',
                'texto' => $ok
                    ? "Perfil de {$animal['nome']} apagado com sucesso."
                    : 'Não foi possível apagar o perfil do animal no banco de dados.'
            ];
        }
        header('Location: index.php?pagina=painel_ong'); exit;
    }
}
