<?php
// views/login.php
$pageTitle = "Apoio Pet - Acessar Conta";
require_once __DIR__ . '/../assets/header.php';
?>

<main>
    <div class="auth-wrapper">
        <div class="auth-card">
            
            <div class="auth-header">
                <span class="auth-logo">🐶</span>
                <h1>Acesse sua Conta</h1>
                <p>Bem-vindo(a) ao Apoio Pet. Faça login para continuar.</p>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="alert alert-error">
                    <span>⚠️ <?= htmlspecialchars($erro) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php?pagina=login&acao=autenticar" method="POST">
                
                <div class="form-group">
                    <label for="email">E-mail Cadastrado</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="seuemail@exemplo.com" required autofocus>
                </div>

                <div class="form-group">
                    <label for="senha">Senha de Acesso</label>
                    <input type="password" id="senha" name="senha" class="form-control" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="padding: 13px;">
                    Entrar na Plataforma 🐾
                </button>

            </form>

            <div class="auth-footer">
                Não tem uma conta ainda? <a href="index.php?pagina=cadastro">Criar conta gratuita</a>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>