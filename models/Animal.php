<?php
// models/Animal.php
require_once __DIR__ . '/../config/database.php';

class Animal {
    private $pdo;

    // Catálogo padrão de animais da plataforma Apoio Pet
    private static $petsPadrao = [
        [
            'id' => 1,
            'nome' => 'Mel',
            'status' => 'Adotada',
            'imagem' => 'assets/img/mel-recuperada.jpg',
            'porte' => 'Médio',
            'idade' => '2 anos',
            'sexo' => 'Fêmea',
            'especie' => 'Cachorro',
            'obs' => 'História de superação incrível. Encontrou um lar com muito amor!',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ],
        [
            'id' => 2,
            'nome' => 'Pablo',
            'status' => 'Disponivel',
            'imagem' => 'https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=500',
            'porte' => 'Pequeno',
            'idade' => '2 anos',
            'sexo' => 'Macho',
            'especie' => 'Cachorro',
            'obs' => 'Muito brincalhão, adora correr no parque e se dá bem com crianças.',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ],
        [
            'id' => 3,
            'nome' => 'Nina',
            'status' => 'Disponivel',
            'imagem' => 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=500',
            'porte' => 'Médio',
            'idade' => '1 ano',
            'sexo' => 'Fêmea',
            'especie' => 'Cachorro',
            'obs' => 'Dócil, carinhosa, vacinada e pronta para encher sua casa de alegria.',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ],
        [
            'id' => 4,
            'nome' => 'Roberto',
            'status' => 'Disponivel',
            'imagem' => 'https://images.unsplash.com/photo-1517849845537-4d257902454a?w=500',
            'porte' => 'Pequeno',
            'idade' => '3 anos',
            'sexo' => 'Macho',
            'especie' => 'Cachorro',
            'obs' => 'Calmo e silencioso, ideal para apartamentos ou companhia tranquila.',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ],
        [
            'id' => 5,
            'nome' => 'Bella',
            'status' => 'indisponivel',
            'imagem' => 'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=500',
            'porte' => 'Grande',
            'idade' => '2 anos',
            'sexo' => 'Fêmea',
            'especie' => 'Cachorro',
            'obs' => 'Processo de adoção responsável em andamento com família voluntária.',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ],
        [
            'id' => 6,
            'nome' => 'Luna',
            'status' => 'Disponivel',
            'imagem' => 'https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?w=500',
            'porte' => 'Médio',
            'idade' => '6 meses',
            'sexo' => 'Fêmea',
            'especie' => 'Cachorro',
            'obs' => 'Filhote enérgica, curiosa e muito afetuosa. Adora brincar com bolinhas.',
            'vacinada' => true,
            'castrada' => false,
            'vermifugada' => true
        ],
        [
            'id' => 7,
            'nome' => 'Luke',
            'status' => 'indisponivel',
            'imagem' => 'https://images.unsplash.com/photo-1561037404-61cd46aa615b?w=500',
            'porte' => 'Médio',
            'idade' => '5 anos',
            'sexo' => 'Macho',
            'especie' => 'Cachorro',
            'obs' => 'Encontrou seu lar definitivo e vive feliz com seus novos tutores.',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ],
        [
            'id' => 8,
            'nome' => 'Bob',
            'status' => 'Disponivel',
            'imagem' => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=500',
            'porte' => 'Pequeno',
            'idade' => '2 anos',
            'sexo' => 'Macho',
            'especie' => 'Cachorro',
            'obs' => 'Esperto, obediente e adora passeios matinais.',
            'vacinada' => true,
            'castrada' => true,
            'vermifugada' => true
        ]
    ];

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    /**
     * Retorna a lista de animais da plataforma com suporte a filtro de busca.
     */
    public function listarTodos($busca = '') {
        $pets = self::$petsPadrao;

        // Se houver registros na tabela doar_animal / perfil_animal, carrega do banco
        try {
            $stmt = $this->pdo->query("SELECT * FROM doar_animal");
            $doados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($doados)) {
                foreach ($doados as $d) {
                    $pets[] = [
                        'id' => $d['id_animal'],
                        'nome' => $d['nome_animal'],
                        'status' => $d['status'] ?? 'Disponivel',
                        'imagem' => 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=500',
                        'porte' => $d['porte'],
                        'idade' => $d['idade'] . ' anos',
                        'sexo' => ($d['sexo'] === 'M' || $d['sexo'] === 'Macho') ? 'Macho' : 'Fêmea',
                        'especie' => $d['tipo_animal'] ?? 'Cachorro',
                        'obs' => $d['observacao'],
                        'vacinada' => true,
                        'castrada' => true,
                        'vermifugada' => true
                    ];
                }
            }
        } catch (Exception $e) {
            // Em caso de tabela vazia ou erro, mantém o catálogo padrão
        }

        if (!empty($busca)) {
            $termo = mb_strtolower(trim($busca));
            $pets = array_filter($pets, function($p) use ($termo) {
                $dados = mb_strtolower($p['nome'] . ' ' . $p['porte'] . ' ' . $p['sexo'] . ' ' . $p['obs'] . ' ' . $p['status']);
                return str_contains($dados, $termo);
            });
        }

        return array_values($pets);
    }

    /**
     * Retorna os dados completos do animal em destaque (Mel).
     */
    public function buscarDestaque() {
        return [
            'id' => 1,
            'nome' => 'Mel',
            'status' => 'Disponível para adoção',
            'subtitulo' => 'Fêmea • 2 anos • Porte médio',
            'sexo' => 'Fêmea',
            'idade' => '2 anos',
            'porte' => 'Médio',
            'data_resgate' => '12/03/2024',
            'local_resgate' => 'São Paulo - SP',
            'historia' => 'Mel foi encontrada sozinha e muito assustada. Quando chegou ao projeto Apoio Pet, apresentava sinais de desnutrição e estava bastante debilitada. Com cuidados veterinários adequados, alimentação balanceada e muito carinho da equipe e voluntários, ela recuperou totalmente sua saúde e a confiança no ser humano.',
            'badges' => ['🛡️ Vacinada', '🔗 Vermifugada', '⚕️ Castrada', '🐾 Microchipada'],
            'saude' => [
                'Vacinação completa em dia (V10 e Antirrábica)',
                'Vermifugação e controle de parasitas realizado',
                'Castração realizada com sucesso',
                'Acompanhamento veterinário periódico'
            ],
            'timeline' => [
                [
                    'icone' => '🐾',
                    'titulo' => 'Resgate',
                    'descricao' => 'Mel foi resgatada das ruas e recebeu os primeiros socorros.'
                ],
                [
                    'icone' => '❤️',
                    'titulo' => 'Recuperação',
                    'descricao' => 'Tratamento intensivo, exames, vacinas e muito afeto.'
                ],
                [
                    'icone' => '🏠',
                    'titulo' => 'Pronta para o Lar',
                    'descricao' => 'Totalmente saudável, sociável e à espera de uma família.'
                ]
            ],
            'fotos' => [
                'resgate' => 'assets/img/mel-resgate.jpg',
                'recuperada' => 'assets/img/mel-recuperada.jpg',
                'adotada' => 'assets/img/mel-adotada.jpg',
                'galeria' => 'assets/img/mel-galeria.jpg'
            ],
            'depoimento' => [
                'texto' => 'A Mel transformou a rotina do nosso abrigo. Sua alegria de viver e carinho diário são contagiantes!',
                'autor' => 'Equipe de Voluntários Apoio Pet'
            ]
        ];
    }

    /**
     * Retorna os dados de um animal pelo seu ID.
     */
    public function buscarPorId($id) {
        $todos = $this->listarTodos();
        foreach ($todos as $pet) {
            if ($pet['id'] == $id) {
                return $pet;
            }
        }
        return null;
    }

    /**
     * Registra uma solicitação de adoção no banco de dados.
     */
    public function solicitarAdocao($idUsuario, $idAnimal) {
        try {
            $sql = "INSERT INTO adocoes (id_usuario, id_animais, status, data_solicitacao) 
                    VALUES (:id_usuario, :id_animal, 1, CURDATE())";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
            $stmt->bindValue(':id_animal', $idAnimal, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            // Caso os campos na tabela tenham pequenas variações de schema
            try {
                $sqlFallback = "INSERT INTO adocoes (id_usuario, id_animal, status, data_solicitacao) 
                                VALUES (:id_usuario, :id_animal, 1, CURDATE())";
                $stmtFallback = $this->pdo->prepare($sqlFallback);
                $stmtFallback->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
                $stmtFallback->bindValue(':id_animal', $idAnimal, PDO::PARAM_INT);
                return $stmtFallback->execute();
            } catch (PDOException $e2) {
                return false;
            }
        }
    }

    /**
     * Retorna estatísticas gerais da plataforma para exibição na Home.
     */
    public function obterEstatisticas() {
        $totalResgatados = 120;
        $totalAdotados = 86;
        $totalDisponiveis = 34;
        $familiasApoiadas = 98;

        try {
            $stmtAdocoes = $this->pdo->query("SELECT COUNT(*) FROM adocoes");
            $countAdocoes = $stmtAdocoes->fetchColumn();
            if ($countAdocoes > 0) {
                $totalAdotados += (int)$countAdocoes;
            }
        } catch (Exception $e) {}

        return [
            'resgatados' => $totalResgatados,
            'adotados' => $totalAdotados,
            'disponiveis' => $totalDisponiveis,
            'familias' => $familiasApoiadas
        ];
    }
}

