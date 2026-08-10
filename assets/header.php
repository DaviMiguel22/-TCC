<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Meu Site'; ?></title>
    
    <!-- Link para o CSS do Header (e o global se tiver) -->
    <link rel="stylesheet" href="assets/css/header.css">
</head>
<body>

<header class="main-header">
    <div class="header-container">
        
        <!-- LOGO -->
        <a href="index.php" class="brand-logo">
            <span class="logo-icon">⚡</span>
            <span class="logo-text">Sua<strong>Marca</strong></span>
        </a>

        <!-- MENU DE NAVEGAÇÃO -->
        <nav class="main-nav" id="main-nav">
            <ul class="nav-list">
                <li><a href="index.php" class="nav-link">Início</a></li>
                <li><a href="sobre.php" class="nav-link">Sobre</a></li>
                <li><a href="servicos.php" class="nav-link">Serviços</a></li>
                <li><a href="contato.php" class="nav-link">Contato</a></li>
            </ul>
        </nav>

        <!-- ÁREA DE AÇÕES / USUÁRIO -->
        <div class="header-actions">
            <!-- Exemplo de botão de Login/Conta -->
            <a href="login.php" class="btn-secondary">Entrar</a>
            <a href="cadastro.php" class="btn-primary">Criar Conta</a>

            <!-- Botão Hambúrguer para Mobile -->
            <button class="mobile-toggle" id="mobile-toggle" aria-label="Abrir Menu">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </button>
        </div>

    </div>
</header>

<!-- JavaScript simples para abrir/fechar o menu mobile -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleBtn = document.getElementById('mobile-toggle');
        const navMenu = document.getElementById('main-nav');

        toggleBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            toggleBtn.classList.toggle('active');
        });
    });
</script>