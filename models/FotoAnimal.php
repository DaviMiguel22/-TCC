<?php
/** Armazenamento persistente das imagens e vídeos no Supabase Storage. */
require_once __DIR__ . '/../config/database.php';

class FotoAnimal {
    /**
     * Atualiza apenas a foto de perfil (foto_url) do animal, preservando a galeria extra (midias).
     */
    public static function salvar(int $id, array $arquivo): bool {
        $midia = self::enviarArquivo($id, $arquivo, true);
        if (!$midia) {
            return false;
        }
        return self::atualizarFotoPerfilNoBanco($id, $midia['url']);
    }

    /**
     * Salva múltiplas fotos e/ou vídeos adicionais na galeria (midias) SEM substituir foto_url.
     */
    public static function salvarVarias(int $id, array $arquivos): array {
        $salvas = self::uploadListaArquivos($id, $arquivos);
        if (!empty($salvas)) {
            self::mesclarMidiasExtrasNoBanco($id, $salvas);
        }
        return $salvas;
    }

    /**
     * Salva opcionalmente a foto de perfil e/ou múltiplas mídias extras sem que as extras substituam o perfil.
     */
    public static function salvarPerfilEMidias(int $id, ?array $fotoPerfil = null, ?array $midiasExtras = null): array {
        $perfilSalvo = false;
        if ($fotoPerfil && ($fotoPerfil['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $perfilSalvo = self::salvar($id, $fotoPerfil);
        }

        $extrasSalvas = [];
        if ($midiasExtras && self::temArquivosEnviados($midiasExtras)) {
            $extrasSalvas = self::salvarVarias($id, $midiasExtras);
        }

        return [
            'perfil_ok' => $perfilSalvo,
            'extras' => $extrasSalvas,
        ];
    }

    public static function temArquivosEnviados(?array $arquivos): bool {
        if (!$arquivos || empty($arquivos['name'])) {
            return false;
        }
        if (is_array($arquivos['name'])) {
            foreach ($arquivos['name'] as $i => $nome) {
                if ($nome !== '' && ($arquivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    return true;
                }
            }
            return false;
        }
        return ($arquivos['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    private static function uploadListaArquivos(int $id, array $arquivos): array {
        $salvas = [];
        if (empty($arquivos['name']) || !is_array($arquivos['name'])) {
            if (!empty($arquivos['tmp_name'])) {
                $unica = self::enviarArquivo($id, $arquivos, false);
                if ($unica) {
                    $salvas[] = $unica;
                }
            }
            return $salvas;
        }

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
            $midia = self::enviarArquivo($id, $item, false);
            if ($midia) {
                $salvas[] = $midia;
            }
        }
        return $salvas;
    }

    private static function enviarArquivo(int $id, array $arquivo, bool $apenasImagem = false): ?array {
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
        if ($apenasImagem && $info['tipo'] !== 'image') {
            return null;
        }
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

    private static function atualizarFotoPerfilNoBanco(int $id, string $urlPerfil): bool {
        try {
            $db = Database::getConnection();
            $atualizados = $db->update('doar_animal', ['foto_url' => $urlPerfil], ['id_animal' => 'eq.' . $id]);
            return is_array($atualizados) && count($atualizados) >= 1;
        } catch (Throwable $e) {
            error_log('Foto de perfil enviada, mas não associada ao animal: ' . $e->getMessage());
            return false;
        }
    }

    private static function mesclarMidiasExtrasNoBanco(int $id, array $novasMidias): bool {
        try {
            $db = Database::getConnection();
            $existentes = [];
            try {
                $rows = $db->select('doar_animal', 'midias', ['id_animal' => 'eq.' . $id], null, 1);
                $raw = $rows[0]['midias'] ?? [];
                if (is_string($raw)) {
                    $raw = json_decode($raw, true);
                }
                if (is_array($raw)) {
                    $existentes = $raw;
                }
            } catch (Throwable $e) {
                $existentes = [];
            }

            $urlsVistas = [];
            $mescladas = [];
            foreach (array_merge($existentes, $novasMidias) as $item) {
                $u = is_string($item) ? trim($item) : trim((string)($item['url'] ?? ''));
                if ($u === '' || isset($urlsVistas[$u])) {
                    continue;
                }
                // Mantém somente mídias reais armazenadas
                if (strpos($u, '/storage/v1/object/') === false && strpos($u, 'assets/img/animais/') === false) {
                    continue;
                }
                $urlsVistas[$u] = true;
                $t = is_array($item) ? ($item['tipo'] ?? 'image') : 'image';
                $mescladas[] = ['tipo' => ($t === 'video' ? 'video' : 'image'), 'url' => $u];
            }

            $atualizados = $db->update('doar_animal', ['midias' => $mescladas], ['id_animal' => 'eq.' . $id]);
            return is_array($atualizados) && count($atualizados) >= 1;
        } catch (Throwable $e) {
            error_log('Mídias extras enviadas, mas não associadas ao animal: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove fotos/vídeos locais e do Supabase Storage vinculados a um animal excluído.
     */
    public static function removerArquivosDoAnimal(int $id, ?string $fotoUrl = null, $midiasRaw = null): void {
        if ($id <= 0) {
            return;
        }

        foreach (['jpg', 'png', 'webp'] as $ext) {
            $localPath = __DIR__ . '/../assets/img/animais/' . $id . '.' . $ext;
            if (is_file($localPath)) {
                @unlink($localPath);
            }
        }

        $urls = [];
        if (is_string($fotoUrl) && trim($fotoUrl) !== '') {
            $urls[] = trim($fotoUrl);
        }
        if (is_string($midiasRaw) && trim($midiasRaw) !== '') {
            $decoded = json_decode($midiasRaw, true);
            if (is_array($decoded)) {
                $midiasRaw = $decoded;
            }
        }
        if (is_array($midiasRaw)) {
            foreach ($midiasRaw as $item) {
                $u = is_string($item) ? trim($item) : trim((string)($item['url'] ?? ''));
                if ($u !== '') {
                    $urls[] = $u;
                }
            }
        }

        $baseUrl = self::config('SUPABASE_URL');
        $key = self::config('SUPABASE_SERVICE_ROLE_KEY');
        if ($baseUrl === '' || $key === '') {
            return;
        }

        $prefixo = '/storage/v1/object/public/animais/';
        $headers = ['apikey: ' . $key];
        if (strpos($key, 'sb_secret_') !== 0) {
            $headers[] = 'Authorization: Bearer ' . $key;
        }

        foreach (array_unique($urls) as $url) {
            $pos = strpos($url, $prefixo);
            if ($pos === false) {
                continue;
            }
            $objectPath = strtok(substr($url, $pos + strlen($prefixo)), '?#');
            if (!$objectPath || strpos($objectPath, 'animais/' . $id . '/') !== 0) {
                continue;
            }
            $endpoint = rtrim($baseUrl, '/') . '/storage/v1/object/animais/' . $objectPath;
            try {
                if (function_exists('curl_init')) {
                    $ch = curl_init($endpoint);
                    curl_setopt_array($ch, [
                        CURLOPT_CUSTOMREQUEST => 'DELETE',
                        CURLOPT_HTTPHEADER => $headers,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 10
                    ]);
                    curl_exec($ch);
                    curl_close($ch);
                } elseif (ini_get('allow_url_fopen')) {
                    $ctx = stream_context_create([
                        'http' => [
                            'method' => 'DELETE',
                            'header' => implode("\r\n", $headers),
                            'timeout' => 10,
                            'ignore_errors' => true
                        ]
                    ]);
                    @file_get_contents($endpoint, false, $ctx);
                }
            } catch (Throwable $e) {
                error_log('Aviso ao remover mídia do storage: ' . $e->getMessage());
            }
        }
    }

    private static function config(string $name): string {
        Database::getConnection();
        $val = getenv($name);
        if ($val !== false && trim((string)$val) !== '') {
            return trim((string)$val);
        }
        if (isset($_ENV[$name]) && trim((string)$_ENV[$name]) !== '') {
            return trim((string)$_ENV[$name]);
        }
        if (isset($_SERVER[$name]) && trim((string)$_SERVER[$name]) !== '') {
            return trim((string)$_SERVER[$name]);
        }
        return '';
    }
}
