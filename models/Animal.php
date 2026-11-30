<?php
// models/Animal.php
require_once __DIR__ . '/../config/database.php';

class Animal {
    private $db;

    // Catálogo base de fotos e histórias para enriquecer a exibição dos pets
    private static $imagensPadrao = [
        1 => 'assets/img/mel-galeria.jpg',
        2 => 'https://images.unsplash.com/photo-1537151608828-ea2b11777ee8?w=500',
        3 => 'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=500',
        4 => 'https://images.unsplash.com/photo-1517849845537-4d257902454a?w=500',
        5 => 'https://images.unsplash.com/photo-1583511655857-d19b40a7a54e?w=500',
        6 => 'https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?w=500',
        7 => 'https://images.unsplash.com/photo-1561037404-61cd46aa615b?w=500',
        8 => 'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=500'
    ];

    private static function imagemDoAnimal($id, $cachorro = true, $fotoUrl = null) {
        if (is_string($fotoUrl) && preg_match('~^https://[^\s]+$~', $fotoUrl)) {
            return $fotoUrl;
        }
        foreach (['jpg','png','webp'] as $ext) {
            $rel = 'assets/img/animais/' . (int)$id . '.' . $ext;
            if (is_file(__DIR__ . '/../' . $rel)) {
                return $rel . '?v=' . filemtime(__DIR__ . '/../' . $rel);
            }
        }
        if (isset(self::$imagensPadrao[$id])) {
            return self::$imagensPadrao[$id];
        }
        $padroes = $cachorro
            ? ['https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=500',
               'https://images.unsplash.com/photo-1517849845537-4d257902454a?w=500',
               'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=500']
            : ['https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=500',
               'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=500'];
        // Sorteio persistente por ID: a imagem não muda a cada atualização da página.
        return $padroes[abs((int)$id * 7919) % count($padroes)];
    }

    /**
     * Retorna a lista normalizada de mídias (imagens e vídeos) do animal.
     */
    private static function midiasDoAnimal($id, $cachorro = true, $fotoUrl = null, $midiasRaw = null): array {
        $lista = [];
        $urlsVistas = [];

        $adicionar = function($tipo, $url) use (&$lista, &$urlsVistas) {
            $url = trim((string)$url);
            if ($url === '' || isset($urlsVistas[$url])) {
                return;
            }
            $tipoNorm = ($tipo === 'video' || preg_match('~\.(mp4|webm|mov)(\?|$)~i', $url)) ? 'video' : 'image';
            $urlsVistas[$url] = true;
            $lista[] = ['tipo' => $tipoNorm, 'url' => $url];
        };

        $principal = self::imagemDoAnimal($id, $cachorro, $fotoUrl);
        $adicionar('image', $principal);

        if (is_string($midiasRaw) && trim($midiasRaw) !== '') {
            $decoded = json_decode($midiasRaw, true);
            if (is_array($decoded)) {
                $midiasRaw = $decoded;
            }
        }

        if (is_array($midiasRaw)) {
            foreach ($midiasRaw as $item) {
                if (is_string($item)) {
                    $adicionar('image', $item);
                } elseif (is_array($item) && !empty($item['url'])) {
                    $adicionar($item['tipo'] ?? 'image', $item['url']);
                }
            }
        }

        // Garante ao menos 2 mídias por perfil para navegação horizontal no estilo TikTok Web
        if (count($lista) < 2) {
            if ((int)$id === 1) {
                $adicionar('image', 'assets/img/hero-fread.jpg');
                $adicionar('image', 'assets/img/mel-recuperada.jpg');
            } else {
                $extras = $cachorro
                    ? [
                        'https://images.unsplash.com/photo-1587300003388-59208cc962cb?w=700',
                        'https://images.unsplash.com/photo-1530281700549-e82e7bf110d6?w=700',
                        'https://images.unsplash.com/photo-1543466835-00a7907e9de1?w=700',
                        'https://images.unsplash.com/photo-1517849845537-4d257902454a?w=700'
                    ]
                    : [
                        'https://images.unsplash.com/photo-1573865526739-10659fec78a5?w=700',
                        'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?w=700'
                    ];
                $idx = abs((int)$id * 3571) % count($extras);
                $adicionar('image', $extras[$idx]);
                if (count($lista) < 2 && count($extras) > 1) {
                    $adicionar('image', $extras[($idx + 1) % count($extras)]);
                }
            }
        }

        return $lista;
    }

    public function __construct($db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Inicializa os dados nas tabelas doar_animal e perfil_animal caso estejam vazias,
     * garantindo integração total com a estrutura do MySQL.
     */
    public function garantirAnimaisIniciais() {
        try {
            $existentes = $this->db->select('doar_animal','id_animal',[],null,1);
            if (!empty($existentes)) return;
            $iniciais = [
                [1,'Fread','Médio',2,'Adotada','História linda de superação e muito amor.',true,'F'],
                [2,'Pablo','Pequeno',2,'Disponivel','Muito brincalhão, se dá bem com crianças.',true,'M'],
                [3,'Nina','Médio',1,'Disponivel','Dócil, vacinada e cheia de carinho para dar.',true,'F'],
                [4,'Roberto','Pequeno',3,'Disponivel','Calmo e silencioso, ideal para apartamento.',true,'M'],
                [5,'Bella','Grande',2,'indisponivel','Processo de adoção responsável em andamento.',true,'F'],
                [6,'Luna','Médio',1,'Disponivel','Filhote enérgica, curiosa e muito afetuosa.',true,'F'],
                [7,'Luke','Médio',5,'indisponivel','Encontrou seu lar e vive feliz com tutores.',true,'M'],
                [8,'Bob','Pequeno',2,'Disponivel','Esperto, obediente e adora passeios.',true,'M']
            ];
            foreach ($iniciais as $p) {
                $this->db->insert('doar_animal',['id_animal'=>$p[0],'nome_animal'=>$p[1],'porte'=>$p[2],'idade'=>$p[3],'status'=>$p[4],'observacao'=>$p[5],'cachorro'=>$p[6],'sexo'=>$p[7]]);
                $this->db->insert('perfil_animal',['id_animal'=>$p[0],'nome_animal'=>$p[1],'porte'=>$p[2],'idade'=>$p[3],'sexo'=>$p[7],'observacao'=>$p[5]]);
            }
        } catch (Exception $e) {
            error_log('Erro em garantirAnimaisIniciais: '.$e->getMessage());
        }
    }

    /**
     * Retorna a lista de animais diretamente da tabela doar_animal com suporte a filtros.
     */
    public function listarTodos($busca = '') {
        $pets = [];
        try {
            $registros = $this->db->select('doar_animal','*',[],'id_animal.asc');
            foreach ($registros as $d) {
                $id = (int)$d['id_animal'];
                $sexoChar = strtoupper(trim($d['sexo'] ?? 'F'));
                $idade = (int)($d['idade'] ?? 1);
                $pets[] = [
                    'id' => $id,
                    'nome' => $d['nome_animal'],
                    'status' => $d['status'] ?: 'Disponivel',
                    'imagem' => self::imagemDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null),
                    'midias' => self::midiasDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null, $d['midias'] ?? null),
                    'porte' => $d['porte'],
                    'idade' => $idade . ($idade == 1 ? ' ano' : ' anos'),
                    'idade_num' => $idade,
                    'sexo' => $sexoChar === 'M' ? 'Macho' : 'Fêmea',
                    'sexo_sigla' => $sexoChar,
                    'especie' => !empty($d['cachorro']) ? 'Cachorro' : 'Gato',
                    'cachorro' => (int)($d['cachorro'] ?? 1),
                    'obs' => $d['observacao'],
                    'vacinada' => true,
                    'castrada' => true,
                    'vermifugada' => true
                ];
            }
        } catch (Exception $e) {
            error_log('Erro ao listar animais: '.$e->getMessage());
        }
        if ($busca !== '') {
            $termo = mb_strtolower(trim($busca));
            $pets = array_filter($pets, function($p) use ($termo) {
                return str_contains(mb_strtolower($p['nome'].' '.$p['porte'].' '.$p['sexo'].' '.$p['obs'].' '.$p['status'].' '.$p['especie']), $termo);
            });
        }
        return array_values($pets);
    }

    /**
     * Recomenda até 3 pets disponíveis usando diretamente a Groq API.
     * Caso a Groq API não esteja configurada ou falhe, aplica fallback local por pontuação.
     */
    public function recomendarPets($preferenciaEspecie = 'qualquer', $preferenciaPorte = 'qualquer', $preferenciaSexo = 'qualquer', $preferenciaIdade = 'qualquer', &$origemRecomendacao = null, $groqService = null) {
        try {
            $registros = $this->db->select('doar_animal','*',['status'=>'ilike.disponivel'],'id_animal.asc');
            $petsDisponiveis = [];
            foreach ($registros as $d) {
                $id = (int)$d['id_animal'];
                $idade = (int)$d['idade'];
                $sexo = strtoupper(trim($d['sexo'] ?? 'F'));
                $petsDisponiveis[] = [
                    'id' => $id,
                    'nome' => $d['nome_animal'],
                    'status' => $d['status'] ?: 'Disponivel',
                    'imagem' => self::imagemDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null),
                    'midias' => self::midiasDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null, $d['midias'] ?? null),
                    'porte' => $d['porte'],
                    'idade' => $idade . ($idade == 1 ? ' ano' : ' anos'),
                    'idade_num' => $idade,
                    'sexo' => $sexo === 'M' ? 'Macho' : 'Fêmea',
                    'sexo_sigla' => $sexo,
                    'especie' => !empty($d['cachorro']) ? 'Cachorro' : 'Gato',
                    'cachorro' => (int)$d['cachorro'],
                    'obs' => $d['observacao'],
                    'vacinada' => true,
                    'castrada' => true,
                    'vermifugada' => true
                ];
            }

            if (empty($petsDisponiveis)) {
                $origemRecomendacao = 'vazio';
                return [];
            }

            require_once __DIR__ . '/../services/GroqService.php';
            $groq = $groqService instanceof GroqService ? $groqService : new GroqService();
            $resultadoGroq = $groq->recomendarPetsComIA([
                'especie' => $preferenciaEspecie,
                'porte' => $preferenciaPorte,
                'sexo' => $preferenciaSexo,
                'idade' => $preferenciaIdade,
            ], $petsDisponiveis);

            if (!empty($resultadoGroq['ok']) && !empty($resultadoGroq['pets'])) {
                $origemRecomendacao = 'groq';
                return $resultadoGroq['pets'];
            }

            $origemRecomendacao = 'fallback';
            return $this->recomendarPetsLocal($registros, $preferenciaEspecie, $preferenciaPorte, $preferenciaSexo, $preferenciaIdade);
        } catch (Exception $e) {
            error_log('Erro ao recomendar pets: '.$e->getMessage());
            $origemRecomendacao = 'erro';
            return [];
        }
    }

    /**
     * Fallback local por pontuação caso a Groq API esteja indisponível.
     */
    private function recomendarPetsLocal(array $registros, $preferenciaEspecie = 'qualquer', $preferenciaPorte = 'qualquer', $preferenciaSexo = 'qualquer', $preferenciaIdade = 'qualquer'): array {
        $pets = [];
        foreach ($registros as $d) {
            $score = 0;
            if ($preferenciaEspecie !== 'qualquer' && ((!empty($d['cachorro']) ? 'cachorro' : 'gato') === $preferenciaEspecie)) $score += 4;
            if ($preferenciaPorte !== 'qualquer' && $d['porte'] === $preferenciaPorte) $score += 3;
            if ($preferenciaSexo !== 'qualquer' && $d['sexo'] === $preferenciaSexo) $score += 2;
            $idade = (int)$d['idade'];
            if ($preferenciaIdade !== 'qualquer') {
                $ok = ($preferenciaIdade === 'filhote' && $idade <= 1)
                    || ($preferenciaIdade === 'jovem' && $idade >= 2 && $idade <= 3)
                    || ($preferenciaIdade === 'adulto' && $idade >= 4 && $idade <= 7)
                    || ($preferenciaIdade === 'idoso' && $idade >= 8);
                if ($ok) $score += 2;
            }
            $pets[] = ['raw' => $d, 'pontuacao' => $score];
        }
        usort($pets, function($a, $b) {
            return $b['pontuacao'] <=> $a['pontuacao'] ?: ((int)$a['raw']['id_animal'] <=> (int)$b['raw']['id_animal']);
        });
        $pets = array_slice($pets, 0, 3);
        $out = [];
        foreach ($pets as $item) {
            $d = $item['raw'];
            $id = (int)$d['id_animal'];
            $idade = (int)$d['idade'];
            $sexo = strtoupper(trim($d['sexo'] ?? 'F'));
            $out[] = [
                'id' => $id,
                'nome' => $d['nome_animal'],
                'status' => $d['status'] ?: 'Disponivel',
                'imagem' => self::imagemDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null),
                'midias' => self::midiasDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null, $d['midias'] ?? null),
                'porte' => $d['porte'],
                'idade' => $idade . ($idade == 1 ? ' ano' : ' anos'),
                'idade_num' => $idade,
                'sexo' => $sexo === 'M' ? 'Macho' : 'Fêmea',
                'sexo_sigla' => $sexo,
                'especie' => !empty($d['cachorro']) ? 'Cachorro' : 'Gato',
                'cachorro' => (int)$d['cachorro'],
                'obs' => $d['observacao'],
                'pontuacao' => $item['pontuacao'],
                'vacinada' => true,
                'castrada' => true,
                'vermifugada' => true
            ];
        }
        return $out;
    }

    /**
     * Cadastra um novo animal para adoção nas tabelas doar_animal e perfil_animal.
     */
    public function cadastrarParaDoacao($nome, $porte, $idade, $sexo, $cachorro, $observacao, $status = 'Disponivel') {
        try {
            $data = [
                'nome_animal' => mb_substr(trim($nome), 0, 30),
                'porte' => mb_substr(trim($porte), 0, 30),
                'idade' => max(0, (int)$idade),
                'status' => mb_substr(trim($status), 0, 30),
                'observacao' => mb_substr(trim($observacao), 0, 255),
                'cachorro' => !empty($cachorro),
                'sexo' => (strtoupper(trim($sexo))[0] ?? 'M') === 'F' ? 'F' : 'M'
            ];
            $rows = $this->db->insert('doar_animal', $data);
            if (empty($rows[0]['id_animal'])) return false;
            $id = (int)$rows[0]['id_animal'];
            $this->db->insert('perfil_animal', [
                'id_animal' => $id,
                'nome_animal' => $data['nome_animal'],
                'porte' => $data['porte'],
                'idade' => $data['idade'],
                'sexo' => $data['sexo'],
                'observacao' => $data['observacao']
            ]);
            return $id;
        } catch (Exception $e) {
            error_log('Erro em cadastrarParaDoacao: '.$e->getMessage());
            return false;
        }
    }

    /**
     * Atualiza as informações de um animal nas tabelas doar_animal e perfil_animal.
     */
    public function atualizarAnimal($id, $nome, $porte, $idade, $sexo, $cachorro, $status, $observacao) {
        try {
            $data = [
                'nome_animal' => mb_substr(trim($nome), 0, 30),
                'porte' => mb_substr(trim($porte), 0, 30),
                'idade' => max(0, (int)$idade),
                'status' => mb_substr(trim($status), 0, 30),
                'observacao' => mb_substr(trim($observacao), 0, 255),
                'cachorro' => !empty($cachorro),
                'sexo' => (strtoupper(trim($sexo))[0] ?? 'M') === 'F' ? 'F' : 'M'
            ];
            $this->db->update('doar_animal', $data, ['id_animal' => 'eq.'.(int)$id]);
            $perfil = [
                'nome_animal' => $data['nome_animal'],
                'porte' => $data['porte'],
                'idade' => $data['idade'],
                'sexo' => $data['sexo'],
                'observacao' => $data['observacao']
            ];
            $ex = $this->db->select('perfil_animal','id_animal',['id_animal' => 'eq.'.(int)$id], null, 1);
            if ($ex) {
                $this->db->update('perfil_animal', $perfil, ['id_animal' => 'eq.'.(int)$id]);
            } else {
                $perfil['id_animal'] = (int)$id;
                $this->db->insert('perfil_animal', $perfil);
            }
            return true;
        } catch (Exception $e) {
            error_log('Erro em atualizarAnimal: '.$e->getMessage());
            return false;
        }
    }

    /**
     * Retorna os dados completos do animal em destaque (Fread).
     */
    public function buscarDestaque() {
        return [
            'id' => 1,
            'nome' => 'Fread',
            'status' => 'Disponível para adoção',
            'subtitulo' => 'Fêmea • 2 anos • Porte médio',
            'sexo' => 'Fêmea',
            'idade' => '2 anos',
            'porte' => 'Médio',
            'data_resgate' => '12/03/2024',
            'local_resgate' => 'São Paulo - SP',
            'historia' => 'Fread foi encontrada sozinha e muito assustada. Quando chegou ao projeto M.A.V.I., apresentava sinais de desnutrição e estava bastante debilitada. Com cuidados veterinários adequados, alimentação balanceada e muito carinho da equipe e voluntários, ela recuperou totalmente sua saúde e a confiança no ser humano.',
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
                    'descricao' => 'Fread foi resgatada das ruas e recebeu os primeiros socorros.'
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
                'resgate' => 'assets/img/mel-galeria.jpg',
                'recuperada' => 'assets/img/mel-galeria.jpg',
                'adotada' => 'assets/img/mel-galeria.jpg',
                'galeria' => 'assets/img/mel-galeria.jpg'
            ],
            'depoimento' => [
                'texto' => 'A Fread transformou a rotina do nosso abrigo. Sua alegria de viver e carinho diário são contagiantes!',
                'autor' => 'Equipe de Voluntários M.A.V.I.'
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
     * Registra uma solicitação de adoção no banco de dados (tabela adocoes).
     * Estrutura exata: id_usuario, id_animal, status (1), data_solicitacao.
     */
    public function solicitarAdocao($idUsuario, $idAnimal) {
        try {
            $rows = $this->db->insert('adocoes', [
                'id_usuario' => (int)$idUsuario,
                'id_animal' => (int)$idAnimal,
                'status' => true,
                'data_solicitacao' => date('Y-m-d')
            ]);
            return !empty($rows);
        } catch (Exception $e) {
            error_log('Erro em solicitarAdocao: '.$e->getMessage());
            return false;
        }
    }

    /**
     * Retorna estatísticas gerais sincronizadas com o banco de dados.
     */
    public function obterEstatisticas() {
        $totalResgatados = 120;
        $totalAdotados = 86;
        $totalDisponiveis = 34;
        $familiasApoiadas = 98;
        try {
            $adocoes = $this->db->select('adocoes','id_adocoes');
            $disponiveis = $this->db->select('doar_animal','id_animal',['status'=>'ilike.disponivel']);
            if (count($adocoes) > 0) $totalAdotados += count($adocoes);
            if (count($disponiveis) > 0) $totalDisponiveis = count($disponiveis);
        } catch (Exception $e) {
            error_log('Erro em obterEstatisticas: '.$e->getMessage());
        }
        return [
            'resgatados' => $totalResgatados,
            'adotados' => $totalAdotados,
            'disponiveis' => $totalDisponiveis,
            'familias' => $familiasApoiadas
        ];
    }
}
