<?php
/**
 * Suíte completa de testes automatizados do projeto M.A.V.I. (TCC).
 * Execução: C:\xampp\php\php.exe tests/test_projeto_completo.php
 */

$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/models/Animal.php';
require_once $root . '/models/Ong.php';
require_once $root . '/models/Doacao.php';
require_once $root . '/models/AvisoDisponibilidade.php';
require_once $root . '/models/Denuncia.php';
require_once $root . '/models/FotoAnimal.php';
require_once $root . '/services/MailService.php';

$passou = 0;
$falhou = 0;

function check(bool $condicao, string $descricao): void {
    global $passou, $falhou;
    if ($condicao) {
        $passou++;
        echo "[PASS] {$descricao}\n";
    } else {
        $falhou++;
        echo "[FAIL] {$descricao}\n";
    }
}

echo "=== 1. SINTAXE PHP E INTEGRIDADE DE ARQUIVOS ===\n";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$phpFiles = [];
foreach ($it as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') continue;
    $path = $file->getPathname();
    if (stripos($path, DIRECTORY_SEPARATOR . 'lixeira' . DIRECTORY_SEPARATOR) !== false) continue;
    $phpFiles[] = $path;
}
$lintErros = 0;
foreach ($phpFiles as $pf) {
    $out = [];
    $code = 0;
    exec('"' . PHP_BINARY . '" -l ' . escapeshellarg($pf) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $lintErros++;
        echo "  Lint erro em {$pf}: " . implode(' ', $out) . "\n";
    }
}
check($lintErros === 0 && count($phpFiles) >= 25, 'Todos os ' . count($phpFiles) . ' arquivos PHP passaram no php -l');

$assetsObrigatorios = [
    'data/css/style.css',
    'assets/js/geolocalizacao.js',
    'assets/aviso_disponibilidade_campos.php',
    'assets/img/logo-mavi.jpg',
    'assets/img/hero-fread.jpg',
    'assets/img/mel-galeria.jpg',
];
foreach ($assetsObrigatorios as $rel) {
    check(is_file($root . '/' . $rel), "Asset presente no disco: {$rel}");
}

echo "\n=== 2. MODELS, FALLBACKS E VALIDAÇÕES ===\n";
$animalModel = new Animal();
$destaque = $animalModel->buscarDestaque();
check(($destaque['nome'] ?? '') === 'Fred' && ($destaque['sexo'] ?? '') === 'Macho', 'Animal destaque atualizado para Fred (Macho)');

$fbPets = $animalModel->obterAnimaisFallback();
check(count($fbPets) === 8 && ($fbPets[0]['nome'] ?? '') === 'Fred' && ($fbPets[0]['status'] ?? '') === 'Adotado', 'Fallback de animais retorna 8 pets com Fred Adotado');

$refMidias = new ReflectionMethod(Animal::class, 'midiasDoAnimal');
$refMidias->setAccessible(true);
$mPerfilEExtras = $refMidias->invoke(null, 50, true, 'https://proj.supabase.co/storage/v1/object/public/animais/animais/50/capa.jpg', [
    ['tipo' => 'video', 'url' => 'https://proj.supabase.co/storage/v1/object/public/animais/animais/50/clip.mp4'],
    ['tipo' => 'image', 'url' => 'https://images.unsplash.com/photo-fake?w=500'],
]);
check(count($mPerfilEExtras) === 2 && strpos($mPerfilEExtras[0]['url'], 'capa.jpg') !== false && $mPerfilEExtras[1]['tipo'] === 'video', 'midiasDoAnimal preserva foto de perfil, mantém vídeo extra e filtra imagem genérica');

$mSistemaEExtras = $refMidias->invoke(null, 2, true, null, [
    ['tipo' => 'video', 'url' => 'https://proj.supabase.co/storage/v1/object/public/animais/animais/2/clip.mp4'],
]);
check(count($mSistemaEExtras) === 2 && strpos($mSistemaEExtras[0]['url'], 'unsplash.com') !== false && $mSistemaEExtras[1]['tipo'] === 'video', 'midiasDoAnimal preserva imagem padrão do sistema quando há apenas extras');

$mSemFoto = $refMidias->invoke(null, 3, true, null, null);
check(count($mSemFoto) === 1, 'Pet sem foto própria exibe exatamente 1 imagem do sistema');

check(Animal::formatarStatus('Adotada', 'M') === 'Adotado', 'formatarStatus corrige Adotada para Adotado em machos');
check(Animal::formatarStatus('Adotado', 'F') === 'Adotada', 'formatarStatus ajusta Adotado para Adotada em fêmeas');
check(Animal::formatarStatus('Disponivel', 'M') === 'Disponível', 'formatarStatus formata Disponível com acento');
check(Animal::formatarStatus('indisponivel', 'F') === 'Indisponível', 'formatarStatus formata Indisponível com acento');

// Fake DB para testar fallback de coluna opcional (id_ong e mensagem)
class FakeResilientDb {
    public $inserts = [];
    public function insert($table, array $data) {
        $this->inserts[] = [$table, $data];
        if (isset($data['id_ong']) || isset($data['mensagem'])) {
            throw new Exception('Column does not exist in schema cache');
        }
        if ($table === 'doar_animal') return [['id_animal' => 999]];
        return [['id_adocoes' => 888]];
    }
    public function select($t, $c = '*', $f = [], $o = null, $l = null) { return []; }
    public function update($t, $d, $f) { return []; }
    public function delete($t, $f) { return []; }
}
$fakeDb = new FakeResilientDb();
$animalFake = new Animal($fakeDb);
$idNovo = $animalFake->cadastrarParaDoacao('Rex', 'Médio', 2, 'M', 1, 'Dócil', 'Disponivel', 5, 'Labrador');
$ultimaInsertDoar = $fakeDb->inserts[count($fakeDb->inserts) - 2] ?? null;
check($idNovo === 999 && strpos((string)($ultimaInsertDoar[1]['observacao'] ?? ''), 'Raça: Labrador') !== false, 'Animal::cadastrarParaDoacao faz fallback seguro se id_ong/raca não existirem');
$refRacaParse = new ReflectionMethod(Animal::class, 'extrairRacaEObservacao');
$refRacaParse->setAccessible(true);
[$racaExt, $obsExt] = $refRacaParse->invoke(null, null, 'Raça: Labrador • Dócil');
check($racaExt === 'Labrador' && $obsExt === 'Dócil', 'Animal::extrairRacaEObservacao recupera raça e observação limpas');
$okAdocao = $animalFake->solicitarAdocao(1, 999, 'Quero adotar!');
check($okAdocao === true, 'Animal::solicitarAdocao faz fallback seguro se coluna mensagem não existir');

class FakeDeleteDb {
    public $deletes = [];
    public function select($t, $c = '*', $f = [], $o = null, $l = null) {
        if ($t === 'doar_animal' && (($f['id_animal'] ?? '') === 'eq.55')) {
            return [['id_animal' => 55, 'foto_url' => null, 'midias' => []]];
        }
        return [];
    }
    public function delete($t, $f) {
        $this->deletes[] = [$t, $f];
        return [];
    }
}
$fakeDelDb = new FakeDeleteDb();
$animalDel = new Animal($fakeDelDb);
$tabelasDel = [];
$okDel55 = $animalDel->apagarAnimal(55);
foreach ($fakeDelDb->deletes as $d) { $tabelasDel[] = $d[0]; }
check($okDel55 === true && $tabelasDel === ['adocoes', 'avisos_disponibilidade', 'perfil_animal', 'doar_animal'], 'Animal::apagarAnimal remove dependências e o registro principal em ordem segura');
check($animalDel->apagarAnimal(9999) === false && $animalDel->apagarAnimal(0) === false, 'Animal::apagarAnimal retorna false para ID inválido ou inexistente');

$ongModel = new Ong();
$doacaoModel = new Doacao();
check(count($ongModel->obterOngsFallback()) >= 2 && count($doacaoModel->obterOngsFallback()) >= 2, 'Fallbacks de Ong e Doacao íntegros');

$aviso = new AvisoDisponibilidade();
check($aviso->inscrever(1, 1, '', '', false, false) === false, 'AvisoDisponibilidade rejeita envio sem canal selecionado');
check($aviso->inscrever(1, 1, '1234', '', true, false) === false, 'AvisoDisponibilidade rejeita telefone inválido');
check($aviso->inscrever(1, 1, '', 'invalido@', false, true) === false, 'AvisoDisponibilidade rejeita e-mail inválido');

$prevSmsDev = getenv('SMSDEV_API_KEY');
putenv('SMSDEV_API_KEY=chave-teste-smsdev');
$chamadaSms = null;
$avisoSmsOk = new AvisoDisponibilidade(null, static function ($url, $fields, $headers, $userPwd) use (&$chamadaSms) {
    $chamadaSms = ['url' => $url, 'fields' => $fields];
    return ['ok' => true, 'code' => 200, 'body' => '[{"situacao":"OK","codigo":"1","id":"99","descricao":"MENSAGEM NA FILA"}]'];
});
$refEnviarSms = new ReflectionMethod(AvisoDisponibilidade::class, 'enviarSms');
$refEnviarSms->setAccessible(true);
$resSmsOk = $refEnviarSms->invoke($avisoSmsOk, '+5514998810121', 'Teste SMSDev');
check(
    $resSmsOk === true &&
    ($chamadaSms['url'] ?? '') === 'https://api.smsdev.com.br/v1/send' &&
    ($chamadaSms['fields']['key'] ?? '') === 'chave-teste-smsdev' &&
    (int)($chamadaSms['fields']['type'] ?? 0) === 9 &&
    ($chamadaSms['fields']['number'] ?? '') === '5514998810121',
    'AvisoDisponibilidade envia SMS via API SMSDev quando SMSDEV_API_KEY configurada'
);
$avisoSmsErro = new AvisoDisponibilidade(null, static function () {
    return ['ok' => true, 'code' => 200, 'body' => '[{"situacao":"ERRO","codigo":"2","descricao":"CHAVE INVALIDA"}]'];
});
check($refEnviarSms->invoke($avisoSmsErro, '+5514998810121', 'Teste') === false, 'AvisoDisponibilidade trata situacao=ERRO da SMSDev corretamente');
putenv($prevSmsDev === false ? 'SMSDEV_API_KEY' : ('SMSDEV_API_KEY=' . $prevSmsDev));

$opcoesDen = Denuncia::opcoesPorTipo();
check(count($opcoesDen['dono_abusivo']) >= 5 && count($opcoesDen['animal_abandonado']) >= 5, 'Denuncia possui múltiplas opções para dono abusivo e animal abandonado');
check(Denuncia::rotuloTipo('animal_abandonado') === 'Animal Abandonado na Rua', 'Denuncia::rotuloTipo retorna rótulo correto');

check(FotoAnimal::temArquivosEnviados(['name' => [''], 'error' => [UPLOAD_ERR_NO_FILE]]) === false, 'FotoAnimal::temArquivosEnviados detecta upload vazio');
check(FotoAnimal::temArquivosEnviados(['name' => ['v.mp4'], 'error' => [UPLOAD_ERR_OK]]) === true, 'FotoAnimal::temArquivosEnviados detecta arquivo válido');
check(MailService::enviar('email-invalido', 'Teste', '<p>Oi</p>') === false, 'MailService rejeita destinatário inválido');

$prevBrevo = getenv('BREVO_API_KEY');
$prevMailFrom = getenv('MAIL_FROM');
putenv('BREVO_API_KEY=xkeysib-teste-brevo');
putenv('MAIL_FROM=M.A.V.I. <remetente@gmail.com>');
$chamadaBrevo = null;
MailService::setHttpPosterForTest(static function ($url, $headers, $payload) use (&$chamadaBrevo) {
    $chamadaBrevo = ['url' => $url, 'headers' => $headers, 'payload' => $payload];
    return ['ok' => true, 'code' => 201, 'body' => '{"messageId":"<brevo-ok@mavi>"}'];
});
$okBrevo = MailService::enviar('adotante@exemplo.com', 'Teste Brevo', '<p>Olá</p>', '', 'ong@exemplo.com');
MailService::setHttpPosterForTest(null);
putenv($prevBrevo === false ? 'BREVO_API_KEY' : ('BREVO_API_KEY=' . $prevBrevo));
putenv($prevMailFrom === false ? 'MAIL_FROM' : ('MAIL_FROM=' . $prevMailFrom));
check(
    $okBrevo === true &&
    ($chamadaBrevo['url'] ?? '') === 'https://api.brevo.com/v3/smtp/email' &&
    in_array('api-key: xkeysib-teste-brevo', $chamadaBrevo['headers'] ?? [], true) &&
    ($chamadaBrevo['payload']['sender']['email'] ?? '') === 'remetente@gmail.com' &&
    ($chamadaBrevo['payload']['to'][0]['email'] ?? '') === 'adotante@exemplo.com' &&
    ($chamadaBrevo['payload']['replyTo']['email'] ?? '') === 'ong@exemplo.com',
    'MailService envia e-mail via Brevo API v3 quando BREVO_API_KEY está configurada'
);

require_once $root . '/controllers/homecontroller.php';
$homeCtrlRef = new HomeController();
$refResolverEmail = new ReflectionMethod(HomeController::class, 'resolverEmailOng');
$refResolverEmail->setAccessible(true);
$prevMailOng = getenv('MAIL_ONG_RESPONSAVEL');
putenv('MAIL_ONG_RESPONSAVEL=real.ong@gmail.com');
$emailResolvido = $refResolverEmail->invoke($homeCtrlRef, ['email' => 'contato@apoiopet.org']);
putenv($prevMailOng === false ? 'MAIL_ONG_RESPONSAVEL' : ('MAIL_ONG_RESPONSAVEL=' . $prevMailOng));
check($emailResolvido === 'real.ong@gmail.com', 'HomeController::resolverEmailOng substitui e-mails fictícios de exemplo por destino real');

echo "\n=== 3. SEGURANÇA, ESCAPE XSS E RENDERIZAÇÃO DE VIEWS ===\n";
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$_SESSION['usuario_id'] = 7;
$_SESSION['usuario_tipo'] = 'ong';
$_SESSION['usuario_nome'] = 'Associação Protetora de Animais do Brasil';
$_SESSION['usuario_email'] = 'contato@ongteste.org';

ob_start();
include $root . '/assets/header.php';
$headerHtml = ob_get_clean();
check(strpos($headerHtml, 'themeToggleBtn') !== false, 'Header contém botão de alternância de tema');
check(strpos($headerHtml, 'pagina=denunciar') !== false, 'Header contém link para Denunciar');
check(strpos($headerHtml, 'title="Associação Protetora de Animais do Brasil"') !== false, 'Header preserva nome completo da ONG no tooltip title');
check(strpos($headerHtml, '>Associação Pr...<') !== false, 'Header simplifica o nome longo exibido no badge');
check(strpos($headerHtml, 'Cadastrar Pet') !== false, 'Header exibe Cadastrar Pet para usuários do tipo ONG');

$_SESSION['usuario_tipo'] = 'usuario';
$_SESSION['usuario_nome'] = 'Maria Silva';
ob_start();
include $root . '/assets/header.php';
$headerUsuarioHtml = ob_get_clean();
check(strpos($headerUsuarioHtml, 'Doar Pet') !== false && strpos($headerUsuarioHtml, 'pagina=doar') !== false && strpos($headerUsuarioHtml, 'pagina=painel_ong') === false, 'Header exibe Doar Pet para usuário padrão sem exibir painel de ONG');

$_SESSION['usuario_tipo'] = 'ong';
$_SESSION['usuario_nome'] = 'Associação Protetora de Animais do Brasil';

$petDestaque = $animalModel->buscarDestaque();
$outrosPets = [['id' => 2, 'nome' => "Cão D'Água", 'status' => 'Disponivel', 'imagem' => 'assets/img/mel-galeria.jpg', 'porte' => 'Médio', 'idade' => '2 anos', 'sexo' => 'Macho', 'obs' => "Brincalhão <script>alert(1)</script>", 'id_ong' => 1]];
$estatisticas = ['resgatados' => 120, 'adotados' => 86, 'disponiveis' => 10, 'familias' => 98];
$usuarioLogado = ['id' => 7, 'nome' => 'Tester', 'email' => 'teste@mavi.org', 'tipo' => 'usuario'];
$ongsLista = $doacaoModel->obterOngsFallback();
$flash = ['tipo' => 'info', 'texto' => '<script>xss()</script>'];
ob_start();
include $root . '/views/home.php';
$homeRender = ob_get_clean();
check(strpos($homeRender, '&lt;script&gt;xss()&lt;/script&gt;') !== false, 'home.php escapa corretamente mensagens flash contra XSS');
check(strpos($homeRender, 'D\u0027\u00c1gua') !== false || strpos($homeRender, 'D\u0027Água') !== false, 'home.php usa JSON_HEX_APOS no onclick do catálogo');
check(strpos($homeRender, 'Fazer uma Doação') !== false && strpos($homeRender, 'Quero Adotar a Fread') === false, 'home.php possui botão final de Doação sem menção a Fread');

$animais = [[
    'id' => 55,
    'nome' => "Luna \"D'Água\"",
    'status' => 'Disponivel',
    'status_label' => 'Disponível',
    'imagem' => 'assets/img/mel-galeria.jpg',
    'especie' => 'Cachorro',
    'porte' => 'Médio',
    'idade' => '2 anos',
    'idade_num' => 2,
    'sexo' => 'Fêmea',
    'sexo_sigla' => 'F',
    'cachorro' => 1,
    'obs' => 'Teste exclusão',
]];
$denuncias = [];
$flash = null;
ob_start();
include $root . '/views/painel_ong.php';
$painelRender = ob_get_clean();
check(
    strpos($painelRender, 'action="index.php?pagina=painel_ong&acao=apagar"') !== false &&
    strpos($painelRender, 'name="id_animal" value="55"') !== false &&
    strpos($painelRender, 'btn-outline-danger') !== false &&
    strpos($painelRender, 'Apagar') !== false,
    'painel_ong.php renderiza opção segura para apagar perfil de animal'
);

$ongsDisponiveis = $ongModel->listarAtivas();
$ongLogadaDados = [
    'id_ong' => 7,
    'nome_ong' => 'ONG Protetora Teste',
    'email' => 'contato@ongteste.org',
    'telefone' => '14998810121',
    'localizacao' => 'Bauru - SP',
    'latitude' => -22.3145,
    'longitude' => -49.0606,
];
$ongsDisponiveis[] = $ongLogadaDados;

$_SESSION['usuario_tipo'] = 'ong';
ob_start();
include $root . '/views/doar.php';
$doarOngRender = ob_get_clean();
check(
    strpos($doarOngRender, 'Cadastrar Pet para Adoção') !== false &&
    strpos($doarOngRender, 'id="ongLogadaAutoCard"') !== false &&
    strpos($doarOngRender, 'ONG Protetora Teste') !== false &&
    strpos($doarOngRender, 'id="mapa-doar-ong"') !== false,
    'doar.php preenche dados da ONG automaticamente e exibe Cadastrar Pet para ONGs'
);

$_SESSION['usuario_tipo'] = 'usuario';
$usuarioLogado['telefone'] = '(14) 99881-0121';
ob_start();
include $root . '/views/doar.php';
$doarUsuarioRender = ob_get_clean();
check(
    strpos($doarUsuarioRender, 'Doar Pet para Adoção') !== false &&
    strpos($doarUsuarioRender, 'name="raca_animal"') !== false &&
    strpos($doarUsuarioRender, 'id="racaNaoSeiCheck"') !== false &&
    strpos($doarUsuarioRender, 'id="res-raca"') !== false &&
    strpos($doarUsuarioRender, 'name="id_ong_acolhimento"') !== false &&
    strpos($doarUsuarioRender, 'name="telefone_doador"') !== false &&
    strpos($doarUsuarioRender, 'id="mapa-doar-ong"') !== false &&
    strpos($doarUsuarioRender, 'id="geoBannerDoar"') !== false,
    'doar.php libera página para usuário padrão com mapa de ONGs, geolocalização, raça e telefone pré-preenchido'
);

$cssConteudo = (string)file_get_contents($root . '/data/css/style.css');
check(
    strpos($cssConteudo, '.denuncia-type-switch') !== false &&
    strpos($cssConteudo, 'calc(100dvh - 235px)') !== false &&
    strpos($cssConteudo, 'grid-template-columns: minmax(0, 1fr)') !== false &&
    strpos($cssConteudo, '.mapa-denuncia') !== false,
    'style.css contém regras responsivas mobile para Adoção e Denúncia sem estouro lateral'
);

echo "\n=== 4. ROTAS HTTP E CONTROLE DE ACESSO ===\n";
function httpGetNoFollow(string $url): array {
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 10]]);
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    foreach (($http_response_header ?? []) as $h) {
        if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) $status = (int)$m[1];
    }
    return ['status' => $status, 'body' => (string)$body, 'headers' => $http_response_header ?? []];
}

$baseUrl = 'http://localhost/TCC';
$apacheProbe = httpGetNoFollow("{$baseUrl}/health.php");
$localServerProc = null;
if ($apacheProbe['status'] !== 200) {
    $port = 18089;
    $cmd = '"' . PHP_BINARY . '" -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg($root);
    $nullDev = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $spec = [0 => ['pipe', 'r'], 1 => ['file', $nullDev, 'a'], 2 => ['file', $nullDev, 'a']];
    $localServerProc = @proc_open($cmd, $spec, $pipes);
    if (is_resource($localServerProc)) {
        $baseUrl = "http://127.0.0.1:{$port}";
        for ($w = 0; $w < 20; $w++) {
            usleep(150000);
            $probe = httpGetNoFollow("{$baseUrl}/health.php");
            if ($probe['status'] === 200) break;
        }
        register_shutdown_function(static function () use (&$localServerProc) {
            if (is_resource($localServerProc)) {
                @proc_terminate($localServerProc);
                @proc_close($localServerProc);
            }
        });
    }
}
$publicPages = ['home', 'animais', 'ongs', 'doacao', 'denunciar', 'login', 'cadastro'];
foreach ($publicPages as $pg) {
    $res = httpGetNoFollow("{$baseUrl}/index.php?pagina={$pg}");
    $semErroPhp = !preg_match('/(Fatal error|Parse error|Warning:|Notice:|Uncaught )/i', $res['body']);
    check($res['status'] === 200 && $semErroPhp && strlen($res['body']) > 2000, "Rota pública ?pagina={$pg} retorna HTTP 200 sem erros PHP");
}

$homeOg = httpGetNoFollow("{$baseUrl}/index.php?pagina=home");
check(strpos($homeOg['body'], 'property="og:image"') !== false && strpos($homeOg['body'], 'assets/img/logo-mavi.jpg') !== false && strpos($homeOg['body'], 'property="og:title"') !== false, 'Meta tags Open Graph configuradas com a logo da M.A.V.I.');

$animaisRes = httpGetNoFollow("{$baseUrl}/index.php?pagina=animais");
preg_match('/<article\s+class="reel-slide"\s+data-id="1".*?<\/article>/s', $animaisRes['body'], $fredSlide);
$slideFred = $fredSlide[0] ?? '';
check($slideFred !== '' && strpos($slideFred, '>Adotado<') !== false || strpos($slideFred, "Adotado\n") !== false || preg_match('/<span class="pet-card-badge[^>]*>\s*Adotado\s*<\/span>/s', $slideFred) === 1, 'Slide do Fred exibe nomenclatura correta (Adotado)');
check($slideFred !== '' && strpos($slideFred, 'Solicitar / Avisar-me') === false && strpos($slideFred, 'reel-adopt-action') === false && strpos($slideFred, 'reel-adopted-notice') !== false, 'Animal já adotado não exibe botões Adotar nem Solicitar / Avisar-me');

foreach (['denunciar', 'cadastro', 'ongs'] as $locPg) {
    $res = httpGetNoFollow("{$baseUrl}/index.php?pagina={$locPg}");
    check(strpos($res['body'], 'assets/js/geolocalizacao.js') !== false && strpos($res['body'], 'geo-permission-bar') !== false, "Página {$locPg} inclui geolocalização automática com pedido de permissão");
}

$rotasProtegidas = [
    'index.php?pagina=painel_ong',
    'index.php?pagina=painel_ong&acao=apagar',
    'index.php?pagina=doar',
    'index.php?pagina=home&acao=editar_pet',
    'index.php?pagina=denunciar&acao=atualizar_status',
    'index.php?pagina=animais&acao=adotar',
];
foreach ($rotasProtegidas as $rp) {
    $res = httpGetNoFollow("{$baseUrl}/{$rp}");
    $loc = implode("\n", $res['headers']);
    check($res['status'] === 302 && stripos($loc, 'pagina=login') !== false, "Rota protegida {$rp} redireciona visitante não autenticado para login (HTTP 302)");
}

$denGetReg = httpGetNoFollow("{$baseUrl}/index.php?pagina=denunciar&acao=registrar");
check($denGetReg['status'] === 405, 'Rota ?pagina=denunciar&acao=registrar rejeita GET com HTTP 405');

$assistGet = httpGetNoFollow("{$baseUrl}/index.php?pagina=assistente");
check($assistGet['status'] === 405, 'Endpoint ?pagina=assistente rejeita GET com HTTP 405');

$cssRes = httpGetNoFollow("{$baseUrl}/data/css/style.css");
$geoRes = httpGetNoFollow("{$baseUrl}/assets/js/geolocalizacao.js");
check($cssRes['status'] === 200 && $geoRes['status'] === 200, 'Arquivos estáticos style.css e geolocalizacao.js retornam HTTP 200');

$health1 = httpGetNoFollow("{$baseUrl}/health.php");
$health2 = httpGetNoFollow("{$baseUrl}/index.php?pagina=health");
check($health1['status'] === 200 && strpos($health1['body'], '"status":"ok"') !== false, 'Endpoint /health.php retorna HTTP 200 JSON ok');
check($health2['status'] === 200 && strpos($health2['body'], '"status":"ok"') !== false, 'Rota ?pagina=health retorna HTTP 200 JSON ok');
check(is_file($root . '/Dockerfile') && is_file($root . '/render.yaml') && is_file($root . '/.dockerignore'), 'Arquivos de deploy Render (Dockerfile, render.yaml, .dockerignore) presentes');

echo "\nResumo: {$passou} passaram, {$falhou} falharam.\n";
exit($falhou > 0 ? 1 : 0);
