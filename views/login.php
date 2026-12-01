<?php
// views/login.php
$pageTitle = "M.A.V.I. – Acessar Conta";
require_once __DIR__ . '/../assets/header.php';
?>

<main class="standard-page">
    <div class="auth-wrapper">
        <div class="auth-card">
            
            <div class="auth-header">
                <span class="auth-logo" id="authLogo"><?= ($tipo === 'ong') ? '🏛️' : '🐶' ?></span>
                <h1 id="authTitle"><?= ($tipo === 'ong') ? 'Portal da ONG' : 'Acesse sua Conta' ?></h1>
                <p id="authSubtitle"><?= ($tipo === 'ong') ? 'Acesse como instituição parceira para gerenciar animais e doações.' : 'Bem-vindo(a) ao M.A.V.I.. Faça login para continuar navegando e adotando com responsabilidade.' ?></p>
            </div>

            <!-- SELETOR DE PERFIL: USUÁRIO OU ONG -->
            <div class="auth-type-switch" role="tablist">
                <button type="button" class="auth-type-btn <?= ($tipo !== 'ong') ? 'active' : '' ?>" id="btnTabUsuario" role="tab" onclick="alternarTipoLogin('usuario')">
                    👤 Adotante / Usuário
                </button>
                <button type="button" class="auth-type-btn <?= ($tipo === 'ong') ? 'active' : '' ?>" id="btnTabOng" role="tab" onclick="alternarTipoLogin('ong')">
                    🏛️ ONG / Abrigo
                </button>
            </div>

            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['tipo'] ?? 'info') ?>" role="status">
                    <span><?= htmlspecialchars($flash['texto'] ?? '') ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($erro)): ?>
                <div class="alert alert-error">
                    <span>⚠️ <?= htmlspecialchars($erro) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php?pagina=login&acao=autenticar" method="POST" id="formLogin">
                <input type="hidden" name="tipo_conta" id="tipoContaInput" value="<?= htmlspecialchars($tipo) ?>">
                
                <div class="form-group">
                    <label for="email" id="labelEmail"><?= ($tipo === 'ong') ? 'E-mail Oficial da ONG' : 'E-mail Cadastrado' ?></label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="<?= ($tipo === 'ong') ? 'contato@ongexemplo.org' : 'seuemail@exemplo.com' ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="senha">Senha de Acesso</label>
                    <input type="password" id="senha" name="senha" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" id="btnSubmit">
                    <?= ($tipo === 'ong') ? 'Entrar no Portal da ONG 🏛️' : 'Entrar na Plataforma 🐾' ?>
                </button>

            </form>

            <div class="auth-footer">
                <span id="footerText"><?= ($tipo === 'ong') ? 'Sua ONG ainda não é cadastrada?' : 'Não tem uma conta ainda?' ?></span>
                <a href="index.php?pagina=cadastro<?= ($tipo === 'ong') ? '&tipo=ong' : '' ?>" id="footerLink">
                    <?= ($tipo === 'ong') ? 'Cadastrar ONG parceira' : 'Criar conta gratuita' ?>
                </a>
            </div>

        </div>
    </div>
</main>

<script>
function alternarTipoLogin(tipo) {
    const inputTipo = document.getElementById('tipoContaInput');
    const btnUsuario = document.getElementById('btnTabUsuario');
    const btnOng = document.getElementById('btnTabOng');
    const authLogo = document.getElementById('authLogo');
    const authTitle = document.getElementById('authTitle');
    const authSubtitle = document.getElementById('authSubtitle');
    const labelEmail = document.getElementById('labelEmail');
    const inputEmail = document.getElementById('email');
    const btnSubmit = document.getElementById('btnSubmit');
    const footerText = document.getElementById('footerText');
    const footerLink = document.getElementById('footerLink');

    inputTipo.value = tipo;

    if (tipo === 'ong') {
        btnUsuario.classList.remove('active');
        btnOng.classList.add('active');
        authLogo.innerText = '🏛️';
        authTitle.innerText = 'Portal da ONG';
        authSubtitle.innerText = 'Acesse como instituição parceira para gerenciar animais e doações.';
        labelEmail.innerText = 'E-mail Oficial da ONG';
        inputEmail.placeholder = 'contato@ongexemplo.org';
        btnSubmit.innerText = 'Entrar no Portal da ONG 🏛️';
        footerText.innerText = 'Sua ONG ainda não é cadastrada? ';
        footerLink.innerText = 'Cadastrar ONG parceira';
        footerLink.href = 'index.php?pagina=cadastro&tipo=ong';
    } else {
        btnOng.classList.remove('active');
        btnUsuario.classList.add('active');
        authLogo.innerText = '🐶';
        authTitle.innerText = 'Acesse sua Conta';
        authSubtitle.innerText = 'Bem-vindo(a) ao M.A.V.I.. Faça login para continuar navegando e adotando com responsabilidade.';
        labelEmail.innerText = 'E-mail Cadastrado';
        inputEmail.placeholder = 'seuemail@exemplo.com';
        btnSubmit.innerText = 'Entrar na Plataforma 🐾';
        footerText.innerText = 'Não tem uma conta ainda? ';
        footerLink.innerText = 'Criar conta gratuita';
        footerLink.href = 'index.php?pagina=cadastro';
    }
}
</script>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>
