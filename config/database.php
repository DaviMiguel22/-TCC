<?php
/**
 * Cliente de banco para o Supabase via REST (PostgREST).
 *
 * O projeto carrega automaticamente o arquivo .env localizado na raiz
 * da aplicação (../.env). Também aceita variáveis já definidas no ambiente
 * do servidor.
 */
class Database {
    private static $instance = null;

    public static function getConnection() {
        if (self::$instance === null) {
            self::loadEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

            self::$instance = new SupabaseClient(
                rtrim((string) self::env('SUPABASE_URL'), '/'),
                (string) self::env('SUPABASE_SERVICE_ROLE_KEY')
            );
        }
        return self::$instance;
    }

    public static function isConfigured(): bool {
        return self::getConnection()->isConfigured();
    }

    private static function env($name) {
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

    /**
     * Carrega um .env simples sem depender de Composer ou biblioteca externa.
     * Variáveis já definidas no ambiente têm prioridade.
     */
    private static function loadEnv($file) {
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

            if (strpos($line, '=') === false) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if ($name === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                continue;
            }

            // Remove aspas externas, caso existam.
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Não sobrescreve uma variável que já foi definida pelo servidor.
            $existing = getenv($name);
            if ($existing === false || trim((string)$existing) === '') {
                putenv($name . '=' . $value);
                $_ENV[$name] = $value;
            }
        }
    }
}

class SupabaseException extends Exception {}

class SupabaseClient {
    private $url;
    private $key;
    private $configured = false;
    private $configError = '';

    public function __construct($url, $key) {
        $this->url = trim((string)$url);
        $this->key = trim((string)$key);

        if ($this->url === '' || $this->key === '') {
            $this->configured = false;
            $this->configError = 'Supabase não configurado. Confira TCC/.env e preencha SUPABASE_URL e SUPABASE_SERVICE_ROLE_KEY.';
            return;
        }

        if (!filter_var($this->url, FILTER_VALIDATE_URL) ||
            !in_array(strtolower((string) parse_url($this->url, PHP_URL_SCHEME)), ['https'], true) ||
            strpos($this->url, '.supabase.co') === false) {
            $this->configured = false;
            $this->configError = 'SUPABASE_URL inválida. Use a URL HTTPS do projeto, por exemplo https://SEU-PROJETO.supabase.co.';
            return;
        }

        $this->configured = true;
    }

    public function isConfigured(): bool {
        return $this->configured;
    }

    public function getConfigError(): string {
        return $this->configError;
    }

    public function request($method, $table, $query = [], $body = null) {
        if (!$this->configured) {
            if ($method === 'GET') {
                return [];
            }
            throw new SupabaseException($this->configError ?: 'Supabase não configurado.');
        }
        $url = $this->url . '/rest/v1/' . rawurlencode($table);

        if (!empty($query)) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        // As novas chaves sb_secret_* devem ser enviadas pelo header `apikey`.
        // Enviar uma sb_secret_* como Bearer pode causar `Invalid JWT`, pois ela não é um JWT.
        $headers = [
            'apikey: ' . $this->key,
            'Content-Type: application/json',
            'Accept: application/json',
            'Accept-Profile: public',
            'Content-Profile: public'
        ];

        // Compatibilidade com a antiga chave JWT service_role.
        // Para sb_secret_* NÃO adicionamos Authorization.
        if (strpos($this->key, 'sb_secret_') !== 0) {
            $headers[] = 'Authorization: Bearer ' . $this->key;
        }

        if ($method === 'POST' || $method === 'PATCH') {
            $headers[] = 'Prefer: return=representation';
        }

        $payload = $body !== null
            ? json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        if ($body !== null && $payload === false) {
            throw new SupabaseException('Não foi possível preparar os dados para envio ao Supabase.');
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20
            ]);

            if ($payload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            }

            $response = curl_exec($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($response === false) {
                throw new SupabaseException('Falha de comunicação com o Supabase: ' . $error);
            }
        } else {
            $context = stream_context_create([
                'http' => [
                    'method' => $method,
                    'header' => implode("\r\n", $headers),
                    'content' => $payload ?? '',
                    'ignore_errors' => true,
                    'timeout' => 20
                ]
            ]);

            $response = @file_get_contents($url, false, $context);
            $status = 0;

            if (isset($http_response_header[0]) &&
                preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int) $m[1];
            }

            if ($response === false) {
                throw new SupabaseException(
                    'Falha de comunicação com o Supabase usando HTTP do PHP.'
                );
            }
        }

        $decoded = json_decode($response, true);

        if ($status < 200 || $status >= 300) {
            $message = is_array($decoded)
                ? ($decoded['message'] ?? $decoded['error'] ?? $response)
                : $response;

            throw new SupabaseException("Supabase HTTP {$status}: {$message}");
        }

        return $decoded ?? [];
    }

    public function select($table, $columns = '*', $filters = [], $order = null, $limit = null) {
        $query = ['select' => $columns];

        foreach ($filters as $column => $operatorValue) {
            $query[$column] = $operatorValue;
        }

        if ($order) {
            $query['order'] = $order;
        }

        if ($limit !== null) {
            $query['limit'] = (int) $limit;
        }

        return $this->request('GET', $table, $query);
    }

    public function insert($table, array $data) {
        return $this->request('POST', $table, [], $data);
    }

    public function update($table, array $data, array $filters) {
        $query = [];

        foreach ($filters as $column => $operatorValue) {
            $query[$column] = $operatorValue;
        }

        return $this->request('PATCH', $table, $query, $data);
    }

    public function delete($table, array $filters) {
        $query = [];

        foreach ($filters as $column => $operatorValue) {
            $query[$column] = $operatorValue;
        }

        return $this->request('DELETE', $table, $query);
    }
}
