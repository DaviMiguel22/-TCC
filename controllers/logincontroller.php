<?php
session_start();
require_once __DIR__ . '/../models/usuario.php';

class LoginController {
    
    public function autenticar() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $senha = trim($_POST['senha'] ?? '');

            if (empty($email) || empty($senha)) {
                $_SESSION['erro_login'] = "Preencha todos os campos!";
                header('Location: index.php?pagina=login');
                exit;
            }

            $usuarioModel = new Usuario();
            $usuario = $usuarioModel->buscarPorEmail($email);

            // Verifica o usuário e se a senha criptografada confere
            if ($usuario && password_verify($senha, $usuario['senha'])) {
                $_SESSION['usuario_id'] = $usuario['id_usuario']; // Campo id_usuario corrigido
                $_SESSION['usuario_nome'] = $usuario['nome'];

                header('Location: index.php?pagina=animais');
                exit;
            } else {
                $_SESSION['erro_login'] = "E-mail ou senha incorretos!";
                header('Location: index.php?pagina=login');
                exit;
            }
        }
    }
}