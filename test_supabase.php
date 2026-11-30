<?php
/**
 * Diagnóstico local da integração Supabase.
 * Por segurança, só funciona em localhost. Remova este arquivo após configurar.
 */
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit("Acesso negado. Este diagnóstico só pode ser executado em localhost.\n");
}

require_once __DIR__ . '/config/database.php';

$token = 'healthcheck-' . bin2hex(random_bytes(12));
$db = null;
$inserted = false;

try {
    $db = Database::getConnection();

    // 1. Leitura simples confirma URL, chave e acesso à Data API.
    $animals = $db->select('doar_animal', 'id_animal,nome_animal,status', [], 'id_animal.asc', 3);
    echo "[OK] Conexão e leitura do Supabase.\n";
    echo "Registros de animais lidos: " . count($animals) . "\n";

    // 2. Teste de gravação em tabela técnica, sem tocar nos dados dos usuários.
    $created = $db->insert('connection_test', ['token' => $token]);
    $inserted = !empty($created);
    if (!$inserted) {
        throw new SupabaseException('O Supabase não confirmou a gravação do teste.');
    }
    echo "[OK] Inserção de teste.\n";

    // 3. Confirma que o registro realmente pode ser consultado.
    $found = $db->select('connection_test', 'id,token', ['token' => 'eq.' . $token], null, 1);
    if (empty($found)) {
        throw new SupabaseException('O teste foi inserido, mas não pôde ser lido de volta.');
    }
    echo "[OK] Leitura do registro gravado.\n";

    // 4. Limpa o registro temporário criado por este diagnóstico.
    $db->delete('connection_test', ['token' => 'eq.' . $token]);
    $left = $db->select('connection_test', 'id', ['token' => 'eq.' . $token], null, 1);
    if (!empty($left)) {
        throw new SupabaseException('O registro de teste foi criado, mas não foi removido.');
    }
    $inserted = false;
    echo "[OK] Exclusão do registro temporário.\n";
    echo "\nRESULTADO: conexão, leitura, gravação e exclusão funcionando.\n";
} catch (Throwable $e) {
    if ($inserted && $db !== null) {
        try {
            $db->delete('connection_test', ['token' => 'eq.' . $token]);
        } catch (Throwable $cleanupError) {
            error_log('Falha ao limpar teste Supabase: ' . $cleanupError->getMessage());
        }
    }

    http_response_code(500);
    echo "\n[ERRO] " . $e->getMessage() . "\n";
    echo "\nConfira SUPABASE_URL, SUPABASE_SERVICE_ROLE_KEY, o script database/supabase.sql,";
    echo "\na Data API e se o PHP tem a extensão cURL habilitada.\n";
}
