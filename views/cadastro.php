<?php
// views/cadastro.php
$pageTitle = "Apoio Pet - Criar Conta";
require_once __DIR__ . '/../assets/header.php';
?>

<main>
    <div class="auth-wrapper" style="max-width: 600px;">
        <div class="auth-card">
            
            <div class="auth-header">
                <span class="auth-logo">🐾</span>
                <h1>Criar Minha Conta</h1>
                <p>Junte-se à comunidade Apoio Pet e ajude a transformar vidas.</p>
            </div>

            <?php if (!empty($erro)): ?>
                <div class="alert alert-error">
                    <span>⚠️ <?= htmlspecialchars($erro) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php?pagina=cadastro&acao=cadastrar" method="POST">
                
                <div class="form-group">
                    <label for="nome">Nome Completo / Razão Social *</label>
                    <input type="text" id="nome" name="nome" class="form-control" placeholder="Digite seu nome completo" value="<?= htmlspecialchars($dadosForm['nome'] ?? '') ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="email">E-mail Principal *</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="seuemail@exemplo.com" value="<?= htmlspecialchars($dadosForm['email'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="telefone">Telefone / WhatsApp</label>
                        <input type="tel" id="telefone" name="telefone" class="form-control" placeholder="(11) 99999-9999" value="<?= htmlspecialchars($dadosForm['telefone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="localizacao">Cidade / UF</label>
                        <input type="text" id="localizacao" name="localizacao" class="form-control" placeholder="Ex: São Paulo / SP" value="<?= htmlspecialchars($dadosForm['localizacao'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="senha">Senha de Acesso *</label>
                        <input type="password" id="senha" name="senha" class="form-control" placeholder="Mínimo 6 caracteres" required>
                    </div>
                    <div class="form-group">
                        <label for="confirma-senha">Confirmar Senha *</label>
                        <input type="password" id="confirma-senha" name="confirma-senha" class="form-control" placeholder="Repita a senha" required>
                    </div>
                </div>

                <div class="terms-group">
                    <input type="checkbox" id="termos" required checked>
                    <label for="termos">
                        Concordo com os <a href="#">Termos de Uso</a> e <a href="#">Política de Proteção Animal</a> da plataforma.
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="padding: 13px;">
                    Finalizar Cadastro e Entrar 🐾
                </button>

            </form>

            <div class="auth-footer">
                Já possui uma conta cadastrada? <a href="index.php?pagina=login">Fazer Login</a>
            </div>

        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../assets/footer.php'; ?>