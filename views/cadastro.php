<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apoio Pet - Criar Conta</title>
    
</head>
<body>

    <div class="container">
        <div class="header">
            <h1>🐾 Apoio Pet</h1>
            <p>Junte-se à nossa comunidade e ajude a transformar vidas pet.</p>
        </div>

        <form action="#" method="POST">
            <div class="form-group">
                <label for="tipo">Como você quer ajudar/participar?</label>
                <select id="tipo" name="tipo" required>
                    <option value="" disabled selected>Selecione um perfil...</option>
                    <option value="tutor">Tutor de Pet</option>
                    <option value="voluntario">Voluntário / Protetor Independente</option>
                    <option value="ong">ONG / Associação</option>
                    <option value="veterinario">Veterinário / Clínica Partner</option>
                </select>
            </div>

            <div class="form-group">
                <label for="nome">Nome Completo / Razão Social</label>
                <input type="text" id="nome" name="nome" placeholder="Digite seu nome" required>
            </div>

            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" placeholder="seuemail@exemplo.com" required>
            </div>

            <div class="row">
                <div class="form-group">
                    <label for="telefone">Telefone / WhatsApp</label>
                    <input type="tel" id="telefone" name="telefone" placeholder="(00) 00000-0000" required>
                </div>
                <div class="form-group">
                    <label for="cidade">Cidade/UF</label>
                    <input type="text" id="cidade" name="cidade" placeholder="Ex: São Paulo/SP" required>
                </div>
            </div>

            <div class="row">
                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label for="confirma-senha">Confirmar Senha</label>
                    <input type="password" id="confirma-senha" name="confirma-senha" placeholder="••••••••" required>
                </div>
            </div>

            <div class="terms">
                <input type="checkbox" id="termos" required>
                <label for="termos">Li e aceito os <a href="#">Termos de Uso</a> e a <a href="#">Política de Privacidade</a>.</label>
            </div>

            <button type="submit" class="btn-submit">Criar minha conta</button>
        </form>

        <div class="footer-link">
            Já possui uma conta? <a href="login.php">Faça login</a>
        </div>
    </div>

</body>
</html>