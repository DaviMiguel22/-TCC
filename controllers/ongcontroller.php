<?php
// controllers/ongcontroller.php
require_once __DIR__ . '/../models/Ong.php';

class OngController {
    private $ongModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->ongModel = new Ong();
    }

    /**
     * Exibe somente as ONGs cadastradas no banco e que possuem coordenadas.
     */
    public function index() {
        $ongs = $this->ongModel->listarAtivas();
        require_once __DIR__ . '/../views/ongs.php';
    }
}
