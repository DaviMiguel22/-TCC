<?php
/** Armazenamento persistente das imagens e vídeos no Supabase Storage. */
require_once __DIR__ . '/../config/database.php';

class FotoAnimal {
    public static function salvar(int $id, array $arquivo): bool {
        $midia = self::enviarArquivo($id, $arquivo);
        if (!$midia) {
            return false;
        }
        return self::vincularMidiasNoBanco($id, [$midia]);
    }

    /**
     * Salva múltiplas fotos e/ou vídeos enviados via input[multiple].
     */
    public static function salvarVarias(int $id, array $arquivos): array {
        $salvas = [];
        if (empty($arquivos['name']) || !is_array($arquivos['name'])) {
            if (!empty($arquivos['tmp_name'])) {
                $unica = self::enviarArquivo($id, $arquivos);
                if ($unica) {
                    $salvas[] = $unica;
                }
            }
        } else {
            $total = count($arquivos['name']);
            for ($i = 0; $i < $total; $i++) {
                if (($arquivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $item = [
                    'name' => $arquivos['name'][$i] ?? '',
                    'type' => $arquivos['type'][$i] ?? '',
                    'tmp_name' => $arquivos['tmp_name'][$i] ?? '',
                    'error' => $arquivos['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $arquivos['size'][$i] ?? 0,
                ];
                $midia = self::enviarArquivo($id, $item);
                if ($midia) {
                    $salvas[] = $midia;
                }
            }
        }

        if (!empty($salvas)) {
            self::vincularMidiasNoBanco($id, $salvas);
        }

        return $salvas;
    }

    private static function enviarArquivo(int $id, array $arquivo): ?array {
        $maxBytes = 20 * 1024 * 1024; // até 20 MB para suportar vídeos curtos
        if ($id <= 0 || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
            ($arquivo['size'] ?? 0) > $maxBytes || !is_uploaded_file($arquivo['tmp_name'])) {
            return null;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        $mapa = [
            'image/jpeg' => ['ext' => 'jpg', 'tipo' => 'image'],
            'image/png' => ['ext' => 'png', 'tipo' => 'image'],
            'image/webp' => ['ext' => 'webp', 'tipo' => 'image'],
            'video/mp4' => ['ext' => 'mp4', 'tipo' => 'video'],
            'video/webm' => ['ext' => 'webm', 'tipo' => 'video'],
        ];
        if (!isset($mapa[$mime])) {
            return null;
        }

        $info = $mapa[$mime];
        if ($info['tipo'] === 'image' && !@getimagesize($arquivo['tmp_name'])) {
            return null;
        }

        $url = self::config('SUPABASE_URL');
        $key = self::config('SUPABASE_SERVICE_ROLE_KEY');
        if (!$url || !$key) {
            return null;
        }

        $path = 'animais/' . $id . '/' . bin2hex(random_bytes(16)) . '.' . $info['ext'];
        $endpoint = rtrim($url, '/') . '/storage/v1/object/animais/' . $path;
        $bytes = file_get_contents($arquivo['tmp_name']);
        if ($bytes === false) {
            return null;
        }

        $headers = ['apikey: ' . $key, 'Content-Type: ' . $mime, 'Content-Length: ' . strlen($bytes)];
        if (strpos($key, 'sb_secret_') !== 0) {
            $headers[] = 'Authorization: Bearer ' . $key;
        }

        $status = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => $bytes,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30
            ]);
            $response = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($response === false) {
                error_log('Storage: ' . curl_error($ch));
            }
            curl_close($ch);
        } elseif (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $bytes,
                    'timeout' => 30,
                    'ignore_errors' => true
                ]
            ]);
            $response = @file_get_contents($endpoint, false, $ctx);
            foreach (($http_response_header ?? []) as $line) {
                if (preg_match('~^HTTP/\S+\s+(\d+)~', $line, $m)) {
                    $status = (int)$m[1];
                }
            }
        }

        if ($status < 200 || $status >= 300) {
            error_log('Upload Supabase Storage falhou: HTTP ' . $status);
            return null;
        }

        return [
            'tipo' => $info['tipo'],
            'url' => rtrim($url, '/') . '/storage/v1/object/public/animais/' . $path
        ];
    }

    private static function vincularMidiasNoBanco(int $id, array $novasMidias): bool {
        $primeiraImagem = null;
        foreach ($novasMidias as $m) {
            if (($m['tipo'] ?? '') === 'image') {
                $primeiraImagem = $m['url'];
                break;
            }
        }

        try {
            $db = Database::getConnection();
            $payload = ['midias' => $novasMidias];
            if ($primeiraImagem !== null) {
                $payload['foto_url'] = $primeiraImagem;
            }

            try {
                $atualizados = $db->update('doar_animal', $payload, ['id_animal' => 'eq.' . $id]);
                return is_array($atualizados) && count($atualizados) >= 1;
            } catch (Throwable $e) {
                // Fallback caso a coluna 'midias' ainda não tenha sido migrada no Supabase
                if ($primeiraImagem !== null) {
                    $atualizados = $db->update('doar_animal', ['foto_url' => $primeiraImagem], ['id_animal' => 'eq.' . $id]);
                    return is_array($atualizados) && count($atualizados) >= 1;
                }
                return false;
            }
        } catch (Throwable $e) {
            error_log('Mídia enviada, mas não associada ao animal: ' . $e->getMessage());
            return false;
        }
    }

    private static function config(string $name): string {
        Database::getConnection();
        return trim((string)(getenv($name) ?: ($_ENV[$name] ?? '')));
    }
}
