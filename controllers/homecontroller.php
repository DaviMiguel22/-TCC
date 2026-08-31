<?php
// controllers/homecontroller.php
require_once __DIR__ . '/../models/Animal.php';

class HomeController {
    private $animalModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->animalModel = new Animal();
    }

    /**
     * Página Inicial com Destaque, Vitrine de Pets, Linha do Tempo e Estatísticas
     */
    public function index() {
        $petDestaque = $this->animalModel->buscarDestaque();
        $todosPets = $this->animalModel->listarTodos();
        
        // Pega outros pets para exibir na vitrine da Home
        $outrosPets = array_filter($todosPets, function($p) {
            return $p['id'] != 1; // Exclui a Mel que já é o destaque principal
        });
        $outrosPets = array_slice(array_values($outrosPets), 0, 4);

        $estatisticas = $this->animalModel->obterEstatisticas();
        
        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null,
            'email' => $_SESSION['usuario_email'] ?? null
        ];

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/home.php';
    }

    /**
     * Catálogo completo de animais com busca e filtros
     */
    public function animais() {
        $busca = trim($_GET['busca'] ?? '');
        $pets = $this->animalModel->listarTodos($busca);

        $usuarioLogado = [
            'id' => $_SESSION['usuario_id'] ?? null,
            'nome' => $_SESSION['usuario_nome'] ?? null
        ];

        $flash = $_SESSION['flash_msg'] ?? null;
        unset($_SESSION['flash_msg']);

        require_once __DIR__ . '/../views/animais.php';
    }

    /**
     * Processa a solicitação de adoção
     */
    public function adotar() {
        if (empty($_SESSION['usuario_id'])) {
            $_SESSION['flash_msg'] = [
                'tipo' => 'warning',
                'texto' => 'Por favor, faça login ou crie sua conta para registrar uma solicitação de adoção!'
            ];
            header('Location: index.php?pagina=login');
            exit;
        }

        $idUsuario = $_SESSION['usuario_id'];
        $idAnimal = (int)($_POST['id_animal'] ?? $_GET['id_animal'] ?? 1);

        $sucesso = $this->animalModel->solicitarAdocao($idUsuario, $idAnimal);

        if ($sucesso) {
            $_SESSION['flash_msg'] = [
                'tipo' => 'success',
                'texto' => '🎉 Parabéns! Sua solicitação de adoção foi registrada com sucesso. Nossa equipe entrará em contato em breve.'
            ];
        } else {
            $_SESSION['flash_msg'] = [
                'tipo' => 'error',
                'texto' => 'Não foi possível registrar a solicitação. Tente novamente mais tarde.'
            ];
        }

        $origem = $_GET['origem'] ?? 'home';
        if ($origem === 'animais') {
            header('Location: index.php?pagina=animais');
        } else {
            header('Location: index.php?pagina=home#adocao');
        }
        exit;
    }
}