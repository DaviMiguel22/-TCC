<?php
require_once __DIR__ . '/../assets/header.php';
?>

<form action="index.php?pagina=login&acao=autenticar" method="POST">
    <div class="form-group">
        <label for="login-email">E-mail</label>
        <input type="email" id="login-email" name="email"required placeholder="seu@email.com">
    </div>
    
    <div class="form-group">
        <label for="login-password">Senha</label>
        <input type="password" id="login-password" name="senha" required placeholder="Sua senha">
    </div>

    <button type="submit" class="btn">Entrar</button>

</form>