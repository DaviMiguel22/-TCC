<?php
// assets/header.php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}
$nomeUsuarioLogado = $_SESSION['usuario_nome'] ?? null;
$tituloPagina = $pageTitle ?? 'Apoio Pet - Amor que Transforma';
$paginaAtual = $_GET['pagina'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tituloPagina) ?></title>
    
    <!-- Link para o CSS unificado -->
    <link rel="stylesheet" href="data/css/style.css">
</head>
<body>

<header class="main-header">
    <div class="header-container">
        <!-- LOGO OFICIAL APOIO PET -->
        <a href="index.php?pagina=home" class="brand-logo">
            <span class="logo-icon">🐶</span>
            <span class="logo-text">APOIO <b>PET</b><small>Amor que transforma vidas ❤️</small></span>
        </a>

        <!-- NAVEGAÇÃO PRINCIPAL -->
        <nav class="main-nav" id="mainNav">
            <ul class="nav-list">
                <li>
                    <a href="index.php?pagina=home" class="nav-link <?= ($paginaAtual === 'home') ? 'active' : '' ?>">Início</a>
                </li>
                <li>
                    <a href="index.php?pagina=animais" class="nav-link <?= ($paginaAtual === 'animais') ? 'active' : '' ?>">Animais para Adoção</a>
                </li>
                <li>
                    <a href="index.php?pagina=home#historia" class="nav-link">História da Mel</a>
                </li>
                <li>
                    <a href="index.php?pagina=home#saude" class="nav-link">Saúde & Cuidados</a>
                </li>
            </ul>
        </nav>

        <!-- AÇÕES / STATUS DO USUÁRIO -->
        <div class="header-actions">
            <?php if (!empty($nomeUsuarioLogado)): ?>
                <span class="user-badge">
                    <span>👤</span> Olá, <strong><?= htmlspecialchars(explode(' ', $nomeUsuarioLogado)[0]) ?></strong>
                </span>
                <a href="index.php?pagina=login&acao=logout" class="btn btn-sm btn-danger" title="Sair da Conta">Sair</a>
            <?php else: ?>
                <a href="index.php?pagina=login" class="btn btn-sm btn-secondary">Entrar</a>
                <a href="index.php?pagina=cadastro" class="btn btn-sm btn-primary">Criar Conta</a>
            <?php endif; ?>

            <!-- Botão Menu Mobile -->
            <button class="mobile-toggle" id="mobileToggle" aria-label="Abrir Menu">☰</button>
        </div>
    </div>
</header>

<?php if (!empty($flash)): ?>
    <div class="alerts-container">
        <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>">
            <span><?= $flash['texto'] ?? '' ?></span>
            <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer; font-size:16px;">&times;</button>
        </div>
    </div>
<?php endif; ?>

<script>
    // Menu responsivo mobile
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('mobileToggle');
        const nav = document.getElementById('mainNav');
        if (toggle && nav) {
            toggle.addEventListener('click', () => {
                if (nav.style.display === 'block') {
                    nav.style.display = 'none';
                } else {
                    nav.style.display = 'block';
                }
            });
        }
    });
</script>