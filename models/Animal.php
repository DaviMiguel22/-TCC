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
     * Remove quaisquer imagens que não sejam do animal em si.
     * Animais sem foto própria cadastrada ficam com apenas a imagem pré-definida selecionada pelo sistema.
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

        // Identifica se o animal possui uma foto real enviada/armazenada
        $temFotoPropria = is_string($fotoUrl) && trim($fotoUrl) !== '' &&
            (strpos($fotoUrl, '/storage/v1/object/') !== false || strpos($fotoUrl, 'assets/img/animais/') !== false);

        $midiasValidasProprias = [];
        if (is_string($midiasRaw) && trim($midiasRaw) !== '') {
            $decoded = json_decode($midiasRaw, true);
            if (is_array($decoded)) {
                $midiasRaw = $decoded;
            }
        }

        if (is_array($midiasRaw)) {
            foreach ($midiasRaw as $item) {
                $url = is_string($item) ? $item : ($item['url'] ?? '');
                $tipo = is_array($item) ? ($item['tipo'] ?? 'image') : 'image';
                $url = trim((string)$url);
                // Filtra para manter somente mídias reais do animal (armazenadas em storage ou pasta de animais)
                // Remove imagens genéricas de bancos de imagem (unsplash) ou ilustrações secundárias (mel-galeria, hero-fread, etc)
                $ehMidiaPropria = (strpos($url, '/storage/v1/object/') !== false || strpos($url, 'assets/img/animais/') !== false);
                if ($ehMidiaPropria) {
                    $midiasValidasProprias[] = ['tipo' => $tipo, 'url' => $url];
                }
            }
        }

        // Se o animal possui fotos/mídias próprias reais:
        if ($temFotoPropria || !empty($midiasValidasProprias)) {
            // Preserva sempre a foto de perfil (enviada ou pré-definida pelo sistema) como primeira mídia
            $fotoPerfil = $temFotoPropria ? $fotoUrl : self::imagemDoAnimal($id, $cachorro, null);
            $adicionar('image', $fotoPerfil);
            foreach ($midiasValidasProprias as $m) {
                $adicionar($m['tipo'] ?? 'image', $m['url']);
            }
            return $lista;
        }

        // Caso o animal NÃO possua foto própria, usa APENAS a única imagem pré-definida selecionada pelo sistema
        $imagemSistema = self::imagemDoAnimal($id, $cachorro, null);
        $adicionar('image', $imagemSistema);

        return $lista;
    }

    /**
     * Separa a raça e a observação limpa, aceitando coluna dedicada ou prefixo em observacao.
     */
    private static function extrairRacaEObservacao(?string $racaCol, ?string $obsCol): array {
        $obs = trim((string)$obsCol);
        $raca = mb_substr(trim((string)$racaCol), 0, 60, 'UTF-8');
        if ($raca !== '') {
            return [$raca, $obs];
        }
        if ($obs !== '' && preg_match('/^Raça:\s*([^•\n]{1,60})(?:\s*•\s*(.*))?$/us', $obs, $m)) {
            return [trim($m[1]), trim((string)($m[2] ?? ''))];
        }
        return ['', $obs];
    }

    private static function normalizarRaca(?string $raca): string {
        $limpa = mb_substr(trim((string)$raca), 0, 60, 'UTF-8');
        if ($limpa === '' || preg_match('/^(n[aã]o\s+sei|n[aã]o\s+informad[ao]|desconhecid[ao])$/iu', $limpa)) {
            return '';
        }
        return $limpa;
    }

    private function persistirDoarAnimal(string $op, array $data, ?int $id = null) {
        $tentativa = $data;
        for ($i = 0; $i < 4; $i++) {
            try {
                if ($op === 'insert') {
                    return $this->db->insert('doar_animal', $tentativa);
                }
                return $this->db->update('doar_animal', $tentativa, ['id_animal' => 'eq.' . (int)$id]);
            } catch (Exception $e) {
                if (isset($tentativa['raca'])) {
                    $racaFb = trim((string)$tentativa['raca']);
                    unset($tentativa['raca']);
                    if ($racaFb !== '' && stripos((string)($tentativa['observacao'] ?? ''), 'Raça:') !== 0) {
                        $obsAtual = trim((string)($tentativa['observacao'] ?? ''));
                        $composta = $obsAtual !== '' ? ("Raça: {$racaFb} • {$obsAtual}") : ("Raça: {$racaFb}");
                        $tentativa['observacao'] = mb_substr($composta, 0, 255, 'UTF-8');
                    }
                    continue;
                }
                if (isset($tentativa['id_ong'])) {
                    unset($tentativa['id_ong']);
                    continue;
                }
                throw $e;
            }
        }
        return [];
    }

    public static function ehAdotado(string $status): bool {
        return stripos($status, 'adotad') !== false;
    }

    public static function ehDisponivel(string $status): bool {
        return stripos($status, 'indispon') === false && stripos($status, 'dispon') !== false;
    }

    public static function formatarStatus(string $status, string $sexoSigla = 'F'): string {
        if (self::ehAdotado($status)) {
            return strtoupper(trim($sexoSigla)) === 'M' ? 'Adotado' : 'Adotada';
        }
        if (self::ehDisponivel($status)) {
            return 'Disponível';
        }
        return 'Indisponível';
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
                [1,'Fred','Médio',2,'Adotado','História linda de superação e muito amor.',true,'M'],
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
     * Retorna os animais padrão para modo offline/demonstração.
     */
    public function obterAnimaisFallback(): array {
        $iniciais = [
            [1,'Fred','Médio',2,'Adotado','História linda de superação e muito amor.',1,'M'],
            [2,'Pablo','Pequeno',2,'Disponivel','Muito brincalhão, se dá bem com crianças.',1,'M'],
            [3,'Nina','Médio',1,'Disponivel','Dócil, vacinada e cheia de carinho para dar.',1,'F'],
            [4,'Roberto','Pequeno',3,'Disponivel','Calmo e silencioso, ideal para apartamento.',1,'M'],
            [5,'Bella','Grande',2,'indisponivel','Processo de adoção responsável em andamento.',1,'F'],
            [6,'Luna','Médio',1,'Disponivel','Filhote enérgica, curiosa e muito afetuosa.',1,'F'],
            [7,'Luke','Médio',5,'indisponivel','Encontrou seu lar e vive feliz com tutores.',1,'M'],
            [8,'Bob','Pequeno',2,'Disponivel','Esperto, obediente e adora passeios.',1,'M']
        ];
        $pets = [];
        foreach ($iniciais as $p) {
            $id = $p[0];
            $statusBruto = $p[4];
            $pets[] = [
                'id' => $id,
                'nome' => $p[1],
                'status' => $statusBruto,
                'status_label' => self::formatarStatus($statusBruto, $p[7]),
                'adotado' => self::ehAdotado($statusBruto),
                'disponivel' => self::ehDisponivel($statusBruto),
                'imagem' => self::imagemDoAnimal($id, !empty($p[6])),
                'midias' => self::midiasDoAnimal($id, !empty($p[6])),
                'porte' => $p[2],
                'idade' => $p[3] . ($p[3] == 1 ? ' ano' : ' anos'),
                'idade_num' => $p[3],
                'sexo' => $p[7] === 'M' ? 'Macho' : 'Fêmea',
                'sexo_sigla' => $p[7],
                'especie' => !empty($p[6]) ? 'Cachorro' : 'Gato',
                'cachorro' => (int)$p[6],
                'raca' => '',
                'obs' => $p[5],
                'id_ong' => 1,
                'vacinada' => true,
                'castrada' => true,
                'vermifugada' => true
            ];
        }
        return $pets;
    }

    /**
     * Retorna a lista de animais diretamente da tabela doar_animal com suporte a filtros.
     */
    public function listarTodos($busca = '') {
        $pets = [];
        try {
            $registros = $this->db->select('doar_animal','*',[],'id_animal.asc');
            if (empty($registros)) {
                $pets = $this->obterAnimaisFallback();
            } else {
                foreach ($registros as $d) {
                    $id = (int)$d['id_animal'];
                    $sexoChar = strtoupper(trim($d['sexo'] ?? 'F'));
                    $idade = (int)($d['idade'] ?? 1);
                    $statusBruto = ($d['status'] ?? '') ?: 'Disponivel';
                    [$racaLimpa, $obsLimpa] = self::extrairRacaEObservacao($d['raca'] ?? null, $d['observacao'] ?? '');
                    $pets[] = [
                        'id' => $id,
                        'nome' => $d['nome_animal'],
                        'status' => $statusBruto,
                        'status_label' => self::formatarStatus($statusBruto, $sexoChar),
                        'adotado' => self::ehAdotado($statusBruto),
                        'disponivel' => self::ehDisponivel($statusBruto),
                        'imagem' => self::imagemDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null),
                        'midias' => self::midiasDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null, $d['midias'] ?? null),
                        'porte' => $d['porte'],
                        'idade' => $idade . ($idade == 1 ? ' ano' : ' anos'),
                        'idade_num' => $idade,
                        'sexo' => $sexoChar === 'M' ? 'Macho' : 'Fêmea',
                        'sexo_sigla' => $sexoChar,
                        'especie' => !empty($d['cachorro']) ? 'Cachorro' : 'Gato',
                        'cachorro' => (int)($d['cachorro'] ?? 1),
                        'raca' => $racaLimpa,
                        'obs' => $obsLimpa,
                        'id_ong' => !empty($d['id_ong']) ? (int)$d['id_ong'] : null,
                        'vacinada' => true,
                        'castrada' => true,
                        'vermifugada' => true
                    ];
                }
            }
        } catch (Exception $e) {
            error_log('Erro ao listar animais: '.$e->getMessage());
            $pets = $this->obterAnimaisFallback();
        }
        if ($busca !== '') {
            $termo = mb_strtolower(trim($busca));
            $pets = array_filter($pets, function($p) use ($termo) {
                return str_contains(mb_strtolower($p['nome'].' '.$p['porte'].' '.$p['sexo'].' '.$p['obs'].' '.($p['raca'] ?? '').' '.$p['status'].' '.$p['especie']), $termo);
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
            if (empty($registros)) {
                $todosFallback = $this->obterAnimaisFallback();
                foreach ($todosFallback as $fb) {
                    if (stripos($fb['status'], 'dispon') !== false) {
                        $registros[] = [
                            'id_animal' => $fb['id'],
                            'nome_animal' => $fb['nome'],
                            'porte' => $fb['porte'],
                            'idade' => $fb['idade_num'],
                            'sexo' => $fb['sexo_sigla'],
                            'status' => $fb['status'],
                            'cachorro' => $fb['cachorro'],
                            'observacao' => $fb['obs'],
                            'foto_url' => null,
                            'midias' => null
                        ];
                    }
                }
            }
            $petsDisponiveis = [];
            foreach ($registros as $d) {
                $id = (int)$d['id_animal'];
                $idade = (int)$d['idade'];
                $sexo = strtoupper(trim($d['sexo'] ?? 'F'));
                [$racaLimpa, $obsLimpa] = self::extrairRacaEObservacao($d['raca'] ?? null, $d['observacao'] ?? '');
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
                    'raca' => $racaLimpa,
                    'obs' => $obsLimpa,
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
            $statusBruto = ($d['status'] ?? '') ?: 'Disponivel';
            [$racaLimpa, $obsLimpa] = self::extrairRacaEObservacao($d['raca'] ?? null, $d['observacao'] ?? '');
            $out[] = [
                'id' => $id,
                'nome' => $d['nome_animal'],
                'status' => $statusBruto,
                'status_label' => self::formatarStatus($statusBruto, $sexo),
                'adotado' => self::ehAdotado($statusBruto),
                'disponivel' => self::ehDisponivel($statusBruto),
                'imagem' => self::imagemDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null),
                'midias' => self::midiasDoAnimal($id, !empty($d['cachorro']), $d['foto_url'] ?? null, $d['midias'] ?? null),
                'porte' => $d['porte'],
                'idade' => $idade . ($idade == 1 ? ' ano' : ' anos'),
                'idade_num' => $idade,
                'sexo' => $sexo === 'M' ? 'Macho' : 'Fêmea',
                'sexo_sigla' => $sexo,
                'especie' => !empty($d['cachorro']) ? 'Cachorro' : 'Gato',
                'cachorro' => (int)$d['cachorro'],
                'raca' => $racaLimpa,
                'obs' => $obsLimpa,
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
    public function cadastrarParaDoacao($nome, $porte, $idade, $sexo, $cachorro, $observacao, $status = 'Disponivel', $idOng = null, $raca = '') {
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
            if ($idOng !== null && (int)$idOng > 0) {
                $data['id_ong'] = (int)$idOng;
            }
            $racaLimpa = self::normalizarRaca($raca);
            if ($racaLimpa !== '') {
                $data['raca'] = $racaLimpa;
            }
            $rows = $this->persistirDoarAnimal('insert', $data);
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
    public function atualizarAnimal($id, $nome, $porte, $idade, $sexo, $cachorro, $status, $observacao, $idOng = null, $raca = null) {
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
            if ($idOng !== null && (int)$idOng > 0) {
                $data['id_ong'] = (int)$idOng;
            }
            if ($raca !== null) {
                $data['raca'] = self::normalizarRaca($raca);
            }
            $this->persistirDoarAnimal('update', $data, (int)$id);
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
     * Apaga um perfil de animal e seus registros/mídias vinculados (adocoes, avisos, perfil_animal, doar_animal).
     */
    public function apagarAnimal($id): bool {
        $id = (int)$id;
        if ($id <= 0) {
            return false;
        }
        try {
            $rows = $this->db->select('doar_animal', '*', ['id_animal' => 'eq.' . $id], null, 1);
            if (empty($rows) || !is_array($rows)) {
                return false;
            }

            foreach ([
                ['adocoes', ['id_animal' => 'eq.' . $id]],
                ['avisos_disponibilidade', ['animal_id' => 'eq.' . $id]],
                ['perfil_animal', ['id_animal' => 'eq.' . $id]],
            ] as $item) {
                try {
                    $this->db->delete($item[0], $item[1]);
                } catch (Throwable $e) {
                    error_log("Aviso ao limpar {$item[0]} do animal {$id}: " . $e->getMessage());
                }
            }

            $this->db->delete('doar_animal', ['id_animal' => 'eq.' . $id]);

            require_once __DIR__ . '/FotoAnimal.php';
            FotoAnimal::removerArquivosDoAnimal($id, $rows[0]['foto_url'] ?? null, $rows[0]['midias'] ?? null);
            return true;
        } catch (Throwable $e) {
            error_log('Erro em apagarAnimal: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retorna os dados completos do animal em destaque (Fred).
     */
    public function buscarDestaque() {
        return [
            'id' => 1,
            'nome' => 'Fred',
            'status' => 'Disponível para adoção',
            'subtitulo' => 'Macho • 2 anos • Porte médio',
            'sexo' => 'Macho',
            'idade' => '2 anos',
            'porte' => 'Médio',
            'data_resgate' => '12/03/2024',
            'local_resgate' => 'São Paulo - SP',
            'historia' => 'Fred foi encontrado sozinho e muito assustado. Quando chegou ao projeto M.A.V.I., apresentava sinais de desnutrição e estava bastante debilitado. Com cuidados veterinários adequados, alimentação balanceada e muito carinho da equipe e voluntários, ele recuperou totalmente sua saúde e a confiança no ser humano.',
            'badges' => ['🛡️ Vacinado', '🔗 Vermifugado', '⚕️ Castrado', '🐾 Microchipado'],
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
                    'descricao' => 'Fred foi resgatado das ruas e recebeu os primeiros socorros.'
                ],
                [
                    'icone' => '❤️',
                    'titulo' => 'Recuperação',
                    'descricao' => 'Tratamento intensivo, exames, vacinas e muito afeto.'
                ],
                [
                    'icone' => '🏠',
                    'titulo' => 'Pronto para o Lar',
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
                'texto' => 'O Fred transformou a rotina do nosso abrigo. Sua alegria de viver e carinho diário são contagiantes!',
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
     * Estrutura exata: id_usuario, id_animal, status (1), data_solicitacao e mensagem opcional.
     */
    public function solicitarAdocao($idUsuario, $idAnimal, $mensagem = '') {
        try {
            $payload = [
                'id_usuario' => (int)$idUsuario,
                'id_animal' => (int)$idAnimal,
                'status' => true,
                'data_solicitacao' => date('Y-m-d')
            ];
            $msgLimpa = trim((string)$mensagem);
            if ($msgLimpa !== '') {
                $payload['mensagem'] = mb_substr($msgLimpa, 0, 1000, 'UTF-8');
            }
            try {
                $rows = $this->db->insert('adocoes', $payload);
            } catch (Exception $e) {
                if (isset($payload['mensagem'])) {
                    unset($payload['mensagem']);
                    $rows = $this->db->insert('adocoes', $payload);
                } else {
                    throw $e;
                }
            }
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
