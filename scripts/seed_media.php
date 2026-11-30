<?php
/**
 * Automação de seed de mídia para a tabela `doar_animal`.
 *
 * 1. Lê todos os arquivos em `assets/seed_media/`.
 * 2. Faz upload para o bucket Supabase configurado.
 * 3. Insere cada animal com um array JSON de URLs na coluna `midias`.
 */

require_once __DIR__ . '/../config/database.php'; // Carrega Database e SupabaseClient

// Instancia o cliente Supabase (já carrega .env)
$client = Database::getConnection();

// Carrega URL e chave de serviço a partir do .env (necessários para upload)
$supabaseUrl = rtrim((string)getenv('SUPABASE_URL'), '/');
$serviceKey = (string)getenv('SUPABASE_SERVICE_ROLE_KEY');
if ($supabaseUrl === '' || $serviceKey === '') {
    fwrite(STDERR, "ERRO: Variáveis SUPABASE_URL ou SUPABASE_SERVICE_ROLE_KEY não configuradas no .env\n");
    exit(1);
}

$bucket   = 'animais';
$mediaDir = __DIR__ . '/../assets/seed_media';

/**
 * Faz upload de um arquivo para o bucket Supabase.
 */
function uploadToSupabase(string $filePath, string $fileName, string $bucket, string $supabaseUrl, string $serviceKey): string {
    $url = rtrim($supabaseUrl, '/') . "/storage/v1/object/" . $bucket . '/' . rawurlencode($fileName);
    $fp = fopen($filePath, 'r');
    if ($fp === false) {
        throw new Exception("Não foi possível abrir o arquivo $filePath");
    }
    $size = filesize($filePath);
    $headers = [
        'apikey: ' . $serviceKey,
        'Content-Type: ' . mime_content_type($filePath),
        'Cache-Control: max-age=3600',
    ];
    if (strpos($serviceKey, 'sb_secret_') !== 0) {
        $headers[] = 'Authorization: Bearer ' . $serviceKey;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_INFILE => $fp,
        CURLOPT_INFILESIZE => $size,
        CURLOPT_UPLOAD => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);
    if ($response === false) {
        throw new Exception("cURL error uploading $fileName: $err");
    }
    if ($status >= 300) {
        throw new Exception("Erro HTTP $status ao fazer upload de $fileName: $response");
    }
    // URL pública (bucket deve estar configurado como público)
    return rtrim($supabaseUrl, '/') . "/storage/v1/object/public/{$bucket}/" . rawurlencode($fileName);
}

try {
    if (!is_dir($mediaDir)) {
        throw new Exception("Diretório de mídia não encontrado: $mediaDir");
    }
    $files = glob($mediaDir . '/*.{jpg,png,webp,mp4,webm}', GLOB_BRACE);
    if (empty($files)) {
        throw new Exception('Nenhum arquivo de mídia encontrado no diretório.');
    }
    // Agrupar arquivos por nome de animal (prefixo antes do primeiro '_')
    $animals = [];
    foreach ($files as $path) {
        $base = basename($path);
        $parts = explode('_', $base, 2);
        $animalName = (count($parts) >= 2) ? ucfirst(strtolower($parts[0])) : 'Desconhecido';
        $animals[$animalName][] = $path;
    }
    foreach ($animals as $name => $paths) {
        $mediaUrls = [];
        foreach ($paths as $p) {
            $fileName = basename($p);
            $url = uploadToSupabase($p, $fileName, $bucket, $supabaseUrl, $serviceKey);
            $mediaUrls[] = $url;
            echo "Uploaded $fileName -> $url\n";
        }
        $payload = [
            'nome' => $name,
            'descricao' => "Animal $name inserido via script automatizado",
            'idade' => rand(1, 5),
            'midias' => $mediaUrls,
        ];
        $result = $client->request('POST', 'doar_animal', [], $payload);
        echo "Inserted animal $name, response: $result\n";
    }
    echo "Processo concluído com sucesso.\n";
} catch (Exception $e) {
    fwrite(STDERR, "ERRO: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
?>