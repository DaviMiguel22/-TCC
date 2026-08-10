<?php require_once "../header.php"; ?>

<link rel="stylesheet" href="../data/css/style.css">

<form action="../controllers/logincontroller.php" method="POST">

    <div class="form-group">
        <label for="login-email">E-mail</label>
        <input 
            type="email" 
            id="login-email" 
            name="email"
            required 
            placeholder="seu@email.com"
        >
    </div>

    <div class="form-group">
        <label for="login-password">Senha</label>
        <input 
            type="password" 
            id="login-password" 
            name="senha"
            required 
            placeholder="Sua senha"
        >
    </div>

    <button type="submit" class="btn">Entrar</button>

</form>