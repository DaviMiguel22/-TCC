<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'M.A.V.I. – Missão de Amparo e Vida Inocente';
$bodyClass = $bodyClass ?? 'site-page';
$paginaAtual = $_GET['pagina'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="application-name" content="M.A.V.I. – Missão de Amparo e Vida Inocente">
    <meta name="theme-color" content="#d9651e">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/jpeg" href="assets/img/logo-mavi.jpg">

    <link rel="stylesheet" href="data/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
                <?php if (!empty($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'ong'): ?>
                    <li><a href="index.php?pagina=painel_ong" class="nav-link <?= $paginaAtual === 'painel_ong' ? 'active' : '' ?>"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Gerenciar Pets</a></li>
                    <li><a href="index.php?pagina=doar" class="nav-link <?= $paginaAtual === 'doar' ? 'active' : '' ?>"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Doar Pet</a></li>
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
            <?php if (isset($_SESSION['usuario_id'])): ?>
                <span class="user-badge nav-user" title="Usuário conectado">
                    <i class="fa-solid fa-user-circle" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Minha conta') ?></span>
                </span>
                <a href="index.php?pagina=login&acao=logout" class="btn btn-sm btn-outline-danger">Sair</a>
            <?php else: ?>
                <a href="index.php?pagina=login" class="btn btn-sm btn-outline">Entrar</a>
                <a href="index.php?pagina=cadastro" class="btn btn-sm btn-primary">Criar Conta</a>
            <?php endif; ?>

            <?php if (!empty($headerShowFavorite)): ?>
                <button class="favorite" id="favoriteBtn" type="button" aria-label="Favoritar" onclick="toggleFavorito()">♡</button>
            <?php endif; ?>
        </div>
    </div>
</header>
<script>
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
