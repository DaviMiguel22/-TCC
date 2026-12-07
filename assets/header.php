<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

$pageTitle = $pageTitle ?? 'M.A.V.I. – Missão de Amparo e Vida Inocente';
$pageDescription = $pageDescription ?? 'Plataforma dedicada a resgatar, cuidar e conectar cães e gatos a lares amorosos, apoiar ONGs parceiras e combater maus-tratos.';
$pageImage = $pageImage ?? 'assets/img/logo-mavi.jpg';
$bodyClass = $bodyClass ?? 'site-page';
$paginaAtual = $_GET['pagina'] ?? 'home';

$ogScheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') ? 'https' : 'http';
$ogHost = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
if ($ogHost === '') {
    $ogHost = 'localhost';
}
$ogBasePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
if ($ogBasePath === '.') {
    $ogBasePath = '';
}
$ogOriginUrl = $ogScheme . '://' . $ogHost . $ogBasePath;
$ogImageUrl = preg_match('~^https?://~i', (string)$pageImage)
    ? (string)$pageImage
    : $ogOriginUrl . '/' . ltrim((string)$pageImage, '/');
$ogCurrentUrl = $ogScheme . '://' . $ogHost . ((string)($_SERVER['REQUEST_URI'] ?? ($ogBasePath . '/index.php')));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="application-name" content="M.A.V.I. – Missão de Amparo e Vida Inocente">
    <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta name="theme-color" content="#d9651e">

    <!-- Open Graph / Compartilhamento de Link -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="M.A.V.I. – Missão de Amparo e Vida Inocente">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($ogCurrentUrl) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($ogImageUrl) ?>">
    <meta property="og:image:secure_url" content="<?= htmlspecialchars($ogImageUrl) ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="764">
    <meta property="og:image:height" content="764">
    <meta property="og:image:alt" content="Logo oficial da M.A.V.I. – Missão de Amparo e Vida Inocente">

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($pageDescription) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImageUrl) ?>">

    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/jpeg" href="assets/img/logo-mavi.jpg">

    <link rel="stylesheet" href="data/css/style.css?v=<?= @filemtime(__DIR__ . '/../data/css/style.css') ?: '1' ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function() {
            try {
                var salvo = localStorage.getItem('mavi_theme');
                var prefereEscuro = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var tema = salvo ? salvo : (prefereEscuro ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', tema);
            } catch (e) {}
        })();
    </script>
</head>
<body class="<?= htmlspecialchars($bodyClass) ?>">

<header class="main-header">
    <div class="header-container">
        <a href="index.php?pagina=home" class="logo-brand" aria-label="M.A.V.I. - Início">
            <span class="brand-mark"><img src="assets/img/logo-mavi.jpg" alt="Logo M.A.V.I."></span>
            <span class="brand-copy">
                <strong class="brand-name">M.A.V.I.</strong>
                <small>Missão de Amparo e Vida Inocente</small>
            </span>
        </a>

        <button class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Alternar navegação" type="button" onclick="toggleMobileNav()">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>

        <nav class="nav-menu" id="navMenu" aria-label="Navegação principal">
            <ul class="nav-links">
                <li><a href="index.php?pagina=home" class="nav-link <?= $paginaAtual === 'home' ? 'active' : '' ?>"><i class="fa-solid fa-house" aria-hidden="true"></i> Início</a></li>
                <li><a href="index.php?pagina=ongs" class="nav-link <?= $paginaAtual === 'ongs' ? 'active' : '' ?>"><i class="fa-solid fa-building-ngo" aria-hidden="true"></i> ONGs</a></li>
                <li><a href="index.php?pagina=animais" class="nav-link <?= $paginaAtual === 'animais' ? 'active' : '' ?>"><i class="fa-solid fa-paw" aria-hidden="true"></i> Quero Adotar</a></li>
                <li><a href="index.php?pagina=doacao" class="nav-link <?= $paginaAtual === 'doacao' ? 'active' : '' ?>"><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i> Como Ajudar</a></li>
                <li><a href="index.php?pagina=denunciar" class="nav-link <?= $paginaAtual === 'denunciar' ? 'active' : '' ?>"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Denunciar</a></li>
                <?php if (!empty($_SESSION['usuario_id'])): ?>
                    <?php if (($_SESSION['usuario_tipo'] ?? '') === 'ong'): ?>
                        <li><a href="index.php?pagina=painel_ong" class="nav-link <?= $paginaAtual === 'painel_ong' ? 'active' : '' ?>"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Gerenciar Pets</a></li>
                        <li><a href="index.php?pagina=doar" class="nav-link <?= $paginaAtual === 'doar' ? 'active' : '' ?>"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Cadastrar Pet</a></li>
                    <?php else: ?>
                        <li><a href="index.php?pagina=doar" class="nav-link <?= $paginaAtual === 'doar' ? 'active' : '' ?>"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Doar Pet</a></li>
                    <?php endif; ?>
                <?php endif; ?>
                <li>
                    <a href="index.php?pagina=ongs#mapa-ongs" class="nav-link map-shortcut-btn">
                        <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                        <span>Mapa</span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="header-actions">
            <?php if (isset($_SESSION['usuario_id'])):
                $nomeCompletoHeader = trim((string)($_SESSION['usuario_nome'] ?? 'Minha conta'));
                $nomeLimpoHeader = preg_replace('/\s+/', ' ', $nomeCompletoHeader);
                $tipoHeader = (string)($_SESSION['usuario_tipo'] ?? 'usuario');
                $partesNomeHeader = explode(' ', $nomeLimpoHeader);
                $encurtarTexto = static function (string $texto, int $limite): string {
                    if (function_exists('mb_strlen') && function_exists('mb_strimwidth')) {
                        return mb_strlen($texto, 'UTF-8') > $limite
                            ? mb_strimwidth($texto, 0, $limite, '...', 'UTF-8')
                            : $texto;
                    }
                    return strlen($texto) > $limite ? substr($texto, 0, $limite - 3) . '...' : $texto;
                };
                if ($tipoHeader === 'ong') {
                    if (count($partesNomeHeader) >= 2) {
                        $duasPalavras = $partesNomeHeader[0] . ' ' . $partesNomeHeader[1];
                        $nomeExibicaoHeader = $encurtarTexto($duasPalavras, 16);
                    } else {
                        $nomeExibicaoHeader = $encurtarTexto($nomeLimpoHeader, 16);
                    }
                } else {
                    $primeiroNomeHeader = $partesNomeHeader[0] !== '' ? $partesNomeHeader[0] : 'Conta';
                    $nomeExibicaoHeader = $encurtarTexto($primeiroNomeHeader, 14);
                }
            ?>
                <span class="user-badge nav-user" title="<?= htmlspecialchars($nomeCompletoHeader !== '' ? $nomeCompletoHeader : 'Usuário conectado') ?>">
                    <i class="fa-solid fa-user-circle" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($nomeExibicaoHeader) ?></span>
                </span>
                <a href="index.php?pagina=login&acao=logout" class="btn btn-sm btn-outline-danger">Sair</a>
            <?php else: ?>
                <a href="index.php?pagina=login" class="btn btn-sm btn-outline">Entrar</a>
                <a href="index.php?pagina=cadastro" class="btn btn-sm btn-primary">Criar Conta</a>
            <?php endif; ?>

            <button class="theme-toggle-btn" id="themeToggleBtn" type="button" aria-label="Alternar tema claro/escuro" title="Alternar tema claro/escuro" onclick="toggleMaviTheme()">
                <i class="fa-solid fa-moon" id="themeToggleIcon" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</header>
<?php if (class_exists('Database') && !Database::isConfigured()): ?>
    <aside class="demo-mode-banner">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i> <strong>Modo Demonstração:</strong> O Supabase ainda não foi configurado no arquivo <code>.env</code>. Navegação ativa com dados de exemplo.
    </aside>
<?php endif; ?>
<script>
function toggleMaviTheme() {
    const htmlEl = document.documentElement;
    const atual = htmlEl.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const novo = atual === 'dark' ? 'light' : 'dark';
    htmlEl.setAttribute('data-theme', novo);
    try {
        localStorage.setItem('mavi_theme', novo);
    } catch (e) {}
    atualizarIconeTema(novo);
}

function atualizarIconeTema(tema) {
    const icon = document.getElementById('themeToggleIcon');
    const btn = document.getElementById('themeToggleBtn');
    if (!icon) return;
    if (tema === 'dark') {
        icon.className = 'fa-solid fa-sun';
        if (btn) btn.setAttribute('title', 'Mudar para tema claro');
    } else {
        icon.className = 'fa-solid fa-moon';
        if (btn) btn.setAttribute('title', 'Mudar para tema escuro');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const temaAtual = document.documentElement.getAttribute('data-theme') || 'light';
    atualizarIconeTema(temaAtual);
});

if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
        if (!localStorage.getItem('mavi_theme')) {
            const novo = e.matches ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', novo);
            atualizarIconeTema(novo);
        }
    });
}

function toggleMobileNav() {
    const nav = document.getElementById('navMenu');
    if (nav) {
        nav.classList.toggle('open');
        const icon = document.querySelector('#mobileNavToggle i');
        if (icon) {
            if (nav.classList.contains('open')) {
                icon.className = 'fa-solid fa-xmark';
            } else {
                icon.className = 'fa-solid fa-bars';
            }
        }
    }
}
</script>
