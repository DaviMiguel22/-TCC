<?php
/**
 * Serviço de integração com a Groq API (OpenAI-compatible Chat Completions).
 * Responsável pelo Assistente Virtual M.A.V.I. e pelas Recomendações de Pets com IA.
 */
class GroqService {
    private const DEFAULT_API_URL = 'https://api.groq.com/openai/v1/chat/completions';
    private const DEFAULT_MODEL = 'openai/gpt-oss-120b';

    private $apiKey;
    private $model;
    private $apiUrl;
    private $httpClient;
    private static $envCache = [];

    /**
     * @param string|null $apiKey     Chave da Groq API (opcional; lê GROQ_API_KEY do .env/ambiente se omitida)
     * @param string|null $model      Modelo Groq (opcional; padrão llama-3.3-70b-versatile)
     * @param string|null $apiUrl     Endpoint da Groq API (opcional)
     * @param callable|null $httpClient Transportador HTTP customizado para testes: fn(string $url, array $headers, array $payload): array{status:int, body:string, error?:string}
     */
    public function __construct($apiKey = null, $model = null, $apiUrl = null, $httpClient = null) {
        self::loadEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

        $this->apiKey = $apiKey !== null ? trim((string)$apiKey) : trim((string)self::env('GROQ_API_KEY'));
        $envModel = trim((string)self::env('GROQ_MODEL'));
        $this->model = $model !== null && trim((string)$model) !== ''
            ? trim((string)$model)
            : ($envModel !== '' ? $envModel : self::DEFAULT_MODEL);
        $this->apiUrl = $apiUrl !== null && trim((string)$apiUrl) !== ''
            ? trim((string)$apiUrl)
            : self::DEFAULT_API_URL;
        $this->httpClient = $httpClient;
    }

    public function isConfigured(): bool {
        return $this->apiKey !== '';
    }

    public function getModel(): string {
        return $this->model;
    }

    /**
     * Recomenda até 3 pets disponíveis usando diretamente a Groq API.
     *
     * @param array $preferencias ['especie' => string, 'porte' => string, 'sexo' => string, 'idade' => string]
     * @param array $petsDisponiveis Lista de pets normalizados disponíveis para adoção
     * @return array{ok:bool, pets:array, fonte:string, erro?:string}
     */
    public function recomendarPetsComIA(array $preferencias, array $petsDisponiveis): array {
        if (empty($petsDisponiveis)) {
            return ['ok' => true, 'pets' => [], 'fonte' => 'groq'];
        }

        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'pets' => [],
                'fonte' => 'fallback',
                'erro' => 'GROQ_API_KEY não configurada.'
            ];
        }

        $catalogoResumido = [];
        $mapaPorId = [];
        foreach (array_slice($petsDisponiveis, 0, 30) as $pet) {
            $id = (int)($pet['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $mapaPorId[$id] = $pet;
            $catalogoResumido[] = [
                'id' => $id,
                'nome' => $pet['nome'] ?? '',
                'especie' => $pet['especie'] ?? '',
                'porte' => $pet['porte'] ?? '',
                'idade' => $pet['idade'] ?? '',
                'sexo' => $pet['sexo'] ?? '',
                'obs' => mb_substr((string)($pet['obs'] ?? ''), 0, 140),
            ];
        }

        if (empty($catalogoResumido)) {
            return ['ok' => true, 'pets' => [], 'fonte' => 'groq'];
        }

        $systemPrompt = "Você é o motor de recomendação de adoção da plataforma M.A.V.I. (Missão de Amparo e Vida Inocente). "
            . "Analise as preferências do adotante e escolha até 3 pets da lista fornecida com maior compatibilidade. "
            . "Use APENAS IDs existentes na lista fornecida. "
            . "Responda exclusivamente em JSON válido no formato: "
            . "{\"recomendacoes\": [{\"id\": <int>, \"motivo\": \"<frase curta e acolhedora em português explicando por que combina>\"}]}";

        $userPrompt = json_encode([
            'preferencias_usuario' => [
                'especie' => $preferencias['especie'] ?? 'qualquer',
                'porte' => $preferencias['porte'] ?? 'qualquer',
                'sexo' => $preferencias['sexo'] ?? 'qualquer',
                'faixa_etaria' => $preferencias['idade'] ?? 'qualquer',
            ],
            'pets_disponiveis' => $catalogoResumido,
        ], JSON_UNESCAPED_UNICODE);

        $resposta = $this->chatCompletion([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ], [
            'temperature' => 0.3,
            'max_tokens' => 450,
            'response_format' => ['type' => 'json_object'],
        ]);

        if (!$resposta['ok']) {
            return [
                'ok' => false,
                'pets' => [],
                'fonte' => 'fallback',
                'erro' => $resposta['erro'] ?? 'Falha na chamada à Groq API.'
            ];
        }

        $dadosJson = json_decode($resposta['content'], true);
        if (!is_array($dadosJson) || !isset($dadosJson['recomendacoes']) || !is_array($dadosJson['recomendacoes'])) {
            return [
                'ok' => false,
                'pets' => [],
                'fonte' => 'fallback',
                'erro' => 'Resposta JSON inválida da Groq API.'
            ];
        }

        $selecionados = [];
        $idsUsados = [];
        foreach ($dadosJson['recomendacoes'] as $item) {
            if (!is_array($item) || !isset($item['id'])) {
                continue;
            }
            $id = (int)$item['id'];
            if (!isset($mapaPorId[$id]) || isset($idsUsados[$id])) {
                continue;
            }
            $idsUsados[$id] = true;
            $pet = $mapaPorId[$id];
            $pet['motivo_ia'] = trim((string)($item['motivo'] ?? 'Selecionado pela IA M.A.V.I. pelo seu perfil.'));
            $selecionados[] = $pet;
            if (count($selecionados) >= 3) {
                break;
            }
        }

        if (empty($selecionados)) {
            return [
                'ok' => false,
                'pets' => [],
                'fonte' => 'fallback',
                'erro' => 'Nenhum ID válido retornado pela Groq API.'
            ];
        }

        return [
            'ok' => true,
            'pets' => $selecionados,
            'fonte' => 'groq',
        ];
    }

    /**
     * Responde a uma mensagem no Assistente Virtual M.A.V.I. usando a Groq API.
     *
     * @param string $mensagemUsuario
     * @param array  $historico       Lista de ['role' => 'user'|'assistant', 'content' => string]
     * @param array  $petsDisponiveis Pets para contextualizar respostas sobre animais do site
     * @param array  $ongs            ONGs parceiras cadastradas
     * @return array{ok:bool, resposta:string, fonte:string, modelo:string, erro?:string}
     */
    public function responderAssistente(string $mensagemUsuario, array $historico = [], array $petsDisponiveis = [], array $ongs = []): array {
        $mensagemUsuario = trim(mb_substr($mensagemUsuario, 0, 1000));
        if ($mensagemUsuario === '') {
            return [
                'ok' => false,
                'resposta' => 'Por favor, digite uma pergunta para que eu possa ajudar você.',
                'fonte' => 'fallback',
                'modelo' => $this->model,
                'erro' => 'Mensagem vazia.'
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'ok' => true,
                'resposta' => $this->respostaFallbackSemChave($mensagemUsuario, $petsDisponiveis),
                'fonte' => 'fallback',
                'modelo' => $this->model,
                'erro' => 'GROQ_API_KEY não configurada no arquivo .env.'
            ];
        }

        $resumoPets = [];
        foreach (array_slice($petsDisponiveis, 0, 15) as $p) {
            if (stripos((string)($p['status'] ?? ''), 'dispon') === false) {
                continue;
            }
            $resumoPets[] = sprintf(
                '%s (%s, %s, %s, %s)%s',
                $p['nome'] ?? 'Pet',
                $p['especie'] ?? 'Pet',
                $p['porte'] ?? 'Médio',
                $p['idade'] ?? '',
                $p['sexo'] ?? '',
                !empty($p['obs']) ? ' - ' . mb_substr((string)$p['obs'], 0, 70) : ''
            );
        }

        $resumoOngs = [];
        foreach (array_slice($ongs, 0, 10) as $ong) {
            $nomeOng = $ong['nome_ong'] ?? $ong['nome'] ?? '';
            $loc = $ong['localizacao'] ?? '';
            if ($nomeOng !== '') {
                $resumoOngs[] = $loc !== '' ? "{$nomeOng} ({$loc})" : $nomeOng;
            }
        }

        $systemPrompt = "Você é o Assistente Virtual oficial da M.A.V.I. (Missão de Amparo e Vida Inocente), "
            . "uma plataforma brasileira dedicada ao resgate, cuidado e adoção responsável de cães e gatos.\n"
            . "Regras:\n"
            . "- Responda sempre em português do Brasil, de forma simpática, clara e objetiva (máximo 3 parágrafos curtos).\n"
            . "- Ajude visitantes a entender como adotar (acessar 'Quero Adotar', clicar em 'Conhecer' no pet e enviar solicitação de adoção), "
            . "como doar ou apoiar financeiramente/itens ('Como Ajudar'), como encontrar ONGs ('ONGs' / 'Mapa') e a escolher um pet compatível.\n"
            . "- Nunca invente pets que não estejam na lista abaixo. Se perguntarem sobre pets disponíveis, cite apenas os listados.\n"
            . "Pets disponíveis no momento: " . (!empty($resumoPets) ? implode('; ', $resumoPets) : 'Consulte a página Quero Adotar.') . "\n"
            . "ONGs parceiras: " . (!empty($resumoOngs) ? implode('; ', $resumoOngs) : 'Consulte a página ONGs.');

        $mensagens = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach (array_slice($historico, -8) as $msg) {
            if (!is_array($msg)) {
                continue;
            }
            $role = ($msg['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $content = trim(mb_substr((string)($msg['content'] ?? ''), 0, 800));
            if ($content !== '') {
                $mensagens[] = ['role' => $role, 'content' => $content];
            }
        }

        $mensagens[] = ['role' => 'user', 'content' => $mensagemUsuario];

        $resposta = $this->chatCompletion($mensagens, [
            'temperature' => 0.5,
            'max_tokens' => 450,
        ]);

        if (!$resposta['ok']) {
            return [
                'ok' => true,
                'resposta' => $this->respostaFallbackSemChave($mensagemUsuario, $petsDisponiveis),
                'fonte' => 'fallback',
                'modelo' => $this->model,
                'erro' => $resposta['erro'] ?? 'Erro ao consultar Groq API.'
            ];
        }

        return [
            'ok' => true,
            'resposta' => trim($resposta['content']),
            'fonte' => 'groq',
            'modelo' => $this->model,
        ];
    }

    /**
     * Executa uma chamada Chat Completions na Groq API.
     */
    private function chatCompletion(array $messages, array $options = []): array {
        $payload = array_merge([
            'model' => $this->model,
            'messages' => $messages,
        ], $options);

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
        ];

        $res = $this->executeHttp($this->apiUrl, $headers, $payload);

        if (!empty($res['error'])) {
            error_log('GroqService HTTP error: ' . $res['error']);
            return ['ok' => false, 'content' => '', 'erro' => $res['error']];
        }

        $status = (int)($res['status'] ?? 0);
        $body = (string)($res['body'] ?? '');
        $decoded = json_decode($body, true);

        if ($status < 200 || $status >= 300) {
            $msgErro = $decoded['error']['message'] ?? ("HTTP {$status}");
            error_log('GroqService API error: ' . $msgErro);
            return ['ok' => false, 'content' => '', 'erro' => $msgErro];
        }

        $content = $decoded['choices'][0]['message']['content'] ?? '';
        if (!is_string($content) || trim($content) === '') {
            return ['ok' => false, 'content' => '', 'erro' => 'Resposta vazia da Groq API.'];
        }

        return ['ok' => true, 'content' => $content];
    }

    private function executeHttp(string $url, array $headers, array $payload): array {
        if (is_callable($this->httpClient)) {
            return call_user_func($this->httpClient, $url, $headers, $payload);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 20,
        ]);

        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => $body === false ? '' : $body,
            'error' => $error !== '' ? $error : null,
        ];
    }

    private function respostaFallbackSemChave(string $mensagemUsuario, array $petsDisponiveis): string {
        $texto = mb_strtolower($mensagemUsuario);
        if (str_contains($texto, 'adot') || str_contains($texto, 'pet') || str_contains($texto, 'cachorro') || str_contains($texto, 'gato')) {
            $nomes = [];
            foreach (array_slice($petsDisponiveis, 0, 4) as $p) {
                if (!empty($p['nome'])) {
                    $nomes[] = $p['nome'];
                }
            }
            $lista = !empty($nomes) ? ' Alguns pets disponíveis agora: ' . implode(', ', $nomes) . '.' : '';
            return 'Para adotar na M.A.V.I., acesse a página "Quero Adotar", escolha o pet desejado e envie sua solicitação de adoção após entrar na sua conta.' . $lista;
        }
        if (str_contains($texto, 'doar') || str_contains($texto, 'ajud') || str_contains($texto, 'pix')) {
            return 'Você pode apoiar nossas ONGs parceiras acessando a página "Como Ajudar", onde é possível registrar doações e contribuições com rapidez.';
        }
        return 'Olá! Sou o Assistente Virtual M.A.V.I. Posso ajudar com dúvidas sobre adoção responsável, pets disponíveis, doações e ONGs parceiras. (Dica: configure GROQ_API_KEY no arquivo .env para respostas completas por IA.)';
    }

    private static function env(string $name): string {
        // Check static cache first (populated by loadEnv)
        if (isset(self::$envCache[$name]) && trim(self::$envCache[$name]) !== '') {
            return self::$envCache[$name];
        }
        $value = getenv($name);
        if ($value !== false && trim((string)$value) !== '') {
            return $value;
        }
        if (isset($_ENV[$name]) && trim((string)$_ENV[$name]) !== '') {
            return $_ENV[$name];
        }
        if (isset($_SERVER[$name]) && trim((string)$_SERVER[$name]) !== '') {
            return $_SERVER[$name];
        }
        return '';
    }

    private static function loadEnv(string $file): void {
        if (!is_file($file)) {
            return;
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $name = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));
            if ($value !== '' && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            if ($name !== '' && self::env($name) === '') {
                putenv("$name=$value");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
                self::$envCache[$name] = $value;
            }
        }
    }
}
