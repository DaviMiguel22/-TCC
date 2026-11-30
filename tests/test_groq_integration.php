<?php
/**
 * Testes de integridade da integração Groq API (Assistente Virtual + Recomendações).
 * Execução: C:\xampp\php\php.exe tests/test_groq_integration.php
 */

require_once __DIR__ . '/../services/GroqService.php';
require_once __DIR__ . '/../models/Animal.php';

$passou = 0;
$falhou = 0;

function assertTrue($condicao, string $descricao): void {
    global $passou, $falhou;
    if ($condicao) {
        $passou++;
        echo "[PASS] {$descricao}\n";
    } else {
        $falhou++;
        echo "[FAIL] {$descricao}\n";
    }
}

$petsMock = [
    ['id' => 1, 'nome' => 'Fread', 'especie' => 'Cachorro', 'porte' => 'Médio', 'idade' => '2 anos', 'sexo' => 'Fêmea', 'status' => 'Disponivel', 'obs' => 'Dócil e brincalhona'],
    ['id' => 2, 'nome' => 'Thor', 'especie' => 'Cachorro', 'porte' => 'Grande', 'idade' => '4 anos', 'sexo' => 'Macho', 'status' => 'Disponivel', 'obs' => 'Protetor e carinhoso'],
    ['id' => 3, 'nome' => 'Mia', 'especie' => 'Gato', 'porte' => 'Pequeno', 'idade' => '1 ano', 'sexo' => 'Fêmea', 'status' => 'Disponivel', 'obs' => 'Calma, ideal para apartamento'],
    ['id' => 4, 'nome' => 'Luna', 'especie' => 'Gato', 'porte' => 'Pequeno', 'idade' => '3 anos', 'sexo' => 'Fêmea', 'status' => 'Disponivel', 'obs' => 'Muito sociável'],
];

$ongsMock = [
    ['nome_ong' => 'M.A.V.I. Matriz', 'localizacao' => 'São Paulo - SP'],
];

// 1. Teste de recomendação com Groq API simulada (valida payload, filtro de IDs alucinados e motivo_ia)
$capturaPayload = null;
$groqRecomendacaoMock = new GroqService('gsk_test_key', 'llama-3.3-70b-versatile', null, function ($url, $headers, $payload) use (&$capturaPayload) {
    $capturaPayload = ['url' => $url, 'headers' => $headers, 'payload' => $payload];
    return [
        'status' => 200,
        'body' => json_encode([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'recomendacoes' => [
                            ['id' => 3, 'motivo' => 'Mia é gata de porte pequeno, perfeita para seu perfil.'],
                            ['id' => 999, 'motivo' => 'ID inexistente deve ser ignorado'],
                            ['id' => 4, 'motivo' => 'Luna também é calma e sociável.'],
                        ]
                    ])
                ]
            ]]
        ])
    ];
});

$resRec = $groqRecomendacaoMock->recomendarPetsComIA(
    ['especie' => 'gato', 'porte' => 'Pequeno', 'sexo' => 'F', 'idade' => 'filhote'],
    $petsMock
);
assertTrue($resRec['ok'] === true && $resRec['fonte'] === 'groq', 'recomendarPetsComIA retorna ok=true e fonte=groq');
assertTrue(count($resRec['pets']) === 2, 'recomendarPetsComIA filtra IDs inexistentes e retorna exatamente 2 pets válidos');
assertTrue($resRec['pets'][0]['id'] === 3 && strpos($resRec['pets'][0]['motivo_ia'], 'Mia') !== false, 'recomendarPetsComIA preserva ordem e anexa motivo_ia');
assertTrue(($capturaPayload['payload']['response_format']['type'] ?? '') === 'json_object', 'recomendarPetsComIA envia response_format json_object');

// 2. Teste de fallback quando Groq retorna HTTP 500
$groqErroMock = new GroqService('gsk_test_key', 'llama-3.3-70b-versatile', null, function () {
    return ['status' => 500, 'body' => json_encode(['error' => ['message' => 'Internal error']])];
});
$resRecErro = $groqErroMock->recomendarPetsComIA(['especie' => 'cachorro'], $petsMock);
assertTrue($resRecErro['ok'] === false && $resRecErro['fonte'] === 'fallback', 'recomendarPetsComIA sinaliza fallback quando Groq retorna HTTP 500');

// 3. Teste de Assistente Virtual com Groq API simulada
$capturaAssistente = null;
$groqAssistenteMock = new GroqService('gsk_test_key', 'llama-3.3-70b-versatile', null, function ($url, $headers, $payload) use (&$capturaAssistente) {
    $capturaAssistente = $payload;
    return [
        'status' => 200,
        'body' => json_encode([
            'choices' => [[
                'message' => [
                    'content' => 'Temos a Fread e a Mia disponíveis para adoção! Acesse Quero Adotar para enviar sua solicitação.'
                ]
            ]]
        ])
    ];
});
$resChat = $groqAssistenteMock->responderAssistente(
    'Quais pets estão disponíveis?',
    [['role' => 'user', 'content' => 'Oi'], ['role' => 'assistant', 'content' => 'Olá!']],
    $petsMock,
    $ongsMock
);
assertTrue($resChat['ok'] === true && $resChat['fonte'] === 'groq', 'responderAssistente retorna ok=true e fonte=groq');
assertTrue(strpos($resChat['resposta'], 'Fread') !== false, 'responderAssistente retorna resposta do modelo');
assertTrue(strpos($capturaAssistente['messages'][0]['content'] ?? '', 'M.A.V.I. Matriz') !== false, 'responderAssistente injeta contexto de ONGs e pets no system prompt');
assertTrue(count($capturaAssistente['messages']) === 4, 'responderAssistente inclui system + 2 histórico + mensagem atual');

// 4. Teste de Assistente Virtual sem chave configurada e mensagem vazia
$groqSemChave = new GroqService('');
$resVazio = $groqSemChave->responderAssistente('   ');
assertTrue($resVazio['ok'] === false, 'responderAssistente rejeita mensagem vazia');
$resSemChave = $groqSemChave->responderAssistente('Como posso adotar um cachorro?', [], $petsMock, $ongsMock);
assertTrue($resSemChave['ok'] === true && $resSemChave['fonte'] === 'fallback' && $resSemChave['resposta'] !== '', 'responderAssistente oferece fallback útil sem chave configurada');

// 5. Integração Animal::recomendarPets com DB mockado + GroqService mockado
class FakeDb {
    public function select($table, $columns = '*', $filters = [], $order = null, $limit = null) {
        return [
            ['id_animal' => 10, 'nome_animal' => 'Rex', 'porte' => 'Grande', 'idade' => 3, 'status' => 'Disponivel', 'observacao' => 'Alegre', 'cachorro' => true, 'sexo' => 'M', 'foto_url' => null],
            ['id_animal' => 11, 'nome_animal' => 'Mel', 'porte' => 'Pequeno', 'idade' => 2, 'status' => 'Disponivel', 'observacao' => 'Carinhosa', 'cachorro' => true, 'sexo' => 'F', 'foto_url' => null],
        ];
    }
}
$animalModel = new Animal(new FakeDb());
$origem = null;
$groqAnimalMock = new GroqService('gsk_test_key', 'llama-3.3-70b-versatile', null, function () {
    return [
        'status' => 200,
        'body' => json_encode([
            'choices' => [[
                'message' => [
                    'content' => json_encode(['recomendacoes' => [['id' => 11, 'motivo' => 'Mel combina com sua preferência de porte pequeno.']]])
                ]
            ]]
        ])
    ];
});
$recomendados = $animalModel->recomendarPets('cachorro', 'Pequeno', 'F', 'jovem', $origem, $groqAnimalMock);
assertTrue($origem === 'groq' && count($recomendados) === 1 && $recomendados[0]['id'] === 11, 'Animal::recomendarPets usa GroqService diretamente e retorna pet recomendado');

$origemFallback = null;
$recomendadosFallback = $animalModel->recomendarPets('cachorro', 'Pequeno', 'F', 'jovem', $origemFallback, $groqErroMock);
assertTrue($origemFallback === 'fallback' && count($recomendadosFallback) === 2, 'Animal::recomendarPets aciona fallback local quando Groq falha');

echo "\nResumo: {$passou} passaram, {$falhou} falharam.\n";
exit($falhou > 0 ? 1 : 0);
