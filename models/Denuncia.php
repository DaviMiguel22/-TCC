<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/MailService.php';

class Denuncia {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Única fonte de verdade para as opções de maus-tratos (donos abusivos vs animais abandonados).
     */
    public static function opcoesPorTipo(): array {
        return [
            'dono_abusivo' => [
                'agressao_fisica' => 'Agressão física, espancamento ou violência direta',
                'privacao_alimento' => 'Privação de água ou alimento (desnutrição visível)',
                'acorrentado_espaco' => 'Animal preso em corrente curta, espaço minúsculo ou sem abrigo',
                'sem_atendimento' => 'Ferimentos graves ou doença sem atendimento veterinário',
                'ambiente_insalubre' => 'Ambiente insalubre, acúmulo extremo de sujeira ou fezes',
                'exploracao_rinha' => 'Exploração abusiva, casa trancada ou suspeita de rinha',
            ],
            'animal_abandonado' => [
                'abandonado_via_publica' => 'Animal recém-abandonado em via pública, praça ou terreno',
                'filhotes_abandonados' => 'Ninhada de filhotes desamparada na rua',
                'ferido_atropelado' => 'Animal ferido, atropelado ou em risco no trânsito',
                'idoso_debilitado' => 'Animal idoso, muito magro ou debilitado sem tutor',
                'desorientado_perdido' => 'Animal perdido ou desorientado com sinais de fome e medo',
                'local_fechado_caixa' => 'Animal deixado em caixa, saco ou local fechado',
            ],
        ];
    }

    public static function rotuloTipo(string $tipo): string {
        return $tipo === 'animal_abandonado' ? 'Animal Abandonado na Rua' : 'Dono / Tutor Abusivo';
    }

    public function registrar(array $dados): array {
        $tipo = ($dados['tipo_denuncia'] ?? '') === 'animal_abandonado' ? 'animal_abandonado' : 'dono_abusivo';
        $opcoesValidas = self::opcoesPorTipo()[$tipo];
        $situacoesSelecionadas = [];
        foreach ((array)($dados['situacoes'] ?? []) as $chave) {
            $chave = (string)$chave;
            if (isset($opcoesValidas[$chave])) {
                $situacoesSelecionadas[] = $opcoesValidas[$chave];
            }
        }

        $urgenciasValidas = ['baixa', 'media', 'alta', 'emergencia'];
        $urgencia = in_array($dados['urgencia'] ?? '', $urgenciasValidas, true) ? $dados['urgencia'] : 'alta';

        $lat = is_numeric($dados['latitude'] ?? null) ? round((float)$dados['latitude'], 7) : null;
        $lng = is_numeric($dados['longitude'] ?? null) ? round((float)$dados['longitude'], 7) : null;
        $anonima = !empty($dados['anonima']);

        $payload = [
            'tipo_denuncia' => $tipo,
            'id_ong' => !empty($dados['id_ong']) ? (int)$dados['id_ong'] : null,
            'id_usuario' => !empty($dados['id_usuario']) ? (int)$dados['id_usuario'] : null,
            'situacoes' => $situacoesSelecionadas,
            'urgencia' => $urgencia,
            'especie_animal' => mb_substr(trim((string)($dados['especie_animal'] ?? 'Não informado')), 0, 60, 'UTF-8'),
            'quantidade_animais' => max(1, min(99, (int)($dados['quantidade_animais'] ?? 1))),
            'descricao' => mb_substr(trim((string)($dados['descricao'] ?? '')), 0, 2000, 'UTF-8'),
            'endereco' => mb_substr(trim((string)($dados['endereco'] ?? '')), 0, 255, 'UTF-8'),
            'ponto_referencia' => mb_substr(trim((string)($dados['ponto_referencia'] ?? '')), 0, 255, 'UTF-8'),
            'cidade_uf' => mb_substr(trim((string)($dados['cidade_uf'] ?? '')), 0, 100, 'UTF-8'),
            'latitude' => $lat,
            'longitude' => $lng,
            'contato_denunciante' => $anonima ? null : mb_substr(trim((string)($dados['contato_denunciante'] ?? '')), 0, 120, 'UTF-8'),
            'anonima' => $anonima,
            'status' => 'pendente',
        ];

        try {
            $rows = $this->db->insert('denuncias_maus_tratos', $payload);
            $id = (int)($rows[0]['id_denuncia'] ?? 0);
            return ['ok' => $id > 0 || !empty($rows), 'id' => $id, 'payload' => $payload, 'erro' => null];
        } catch (Throwable $e) {
            error_log('Erro ao registrar denúncia: ' . $e->getMessage());
            return ['ok' => false, 'id' => null, 'payload' => $payload, 'erro' => $e->getMessage()];
        }
    }

    public function listarParaOng(?int $idOng = null): array {
        try {
            $rows = $this->db->select('denuncias_maus_tratos', '*', [], 'criado_em.desc', 50);
            if (!is_array($rows)) {
                return [];
            }
            if ($idOng === null || $idOng <= 0) {
                return $rows;
            }
            // Prioriza denúncias direcionadas à ONG logada ou sem ONG específica, mantendo visibilidade da rede
            $direcionadas = [];
            $outras = [];
            foreach ($rows as $row) {
                $rowOng = isset($row['id_ong']) ? (int)$row['id_ong'] : 0;
                $row['direcionada_ong_atual'] = ($rowOng === $idOng || $rowOng === 0);
                if ($row['direcionada_ong_atual']) {
                    $direcionadas[] = $row;
                } else {
                    $outras[] = $row;
                }
            }
            return array_merge($direcionadas, $outras);
        } catch (Throwable $e) {
            error_log('Aviso ao listar denúncias: ' . $e->getMessage());
            return [];
        }
    }

    public function atualizarStatus(int $idDenuncia, string $novoStatus): bool {
        if ($idDenuncia <= 0 || !in_array($novoStatus, ['pendente', 'em_analise', 'resolvida'], true)) {
            return false;
        }
        try {
            $rows = $this->db->update('denuncias_maus_tratos', ['status' => $novoStatus], ['id_denuncia' => 'eq.' . $idDenuncia]);
            return is_array($rows) && count($rows) >= 1;
        } catch (Throwable $e) {
            error_log('Erro ao atualizar status da denúncia: ' . $e->getMessage());
            return false;
        }
    }

    public function notificarOngPorEmail(array $denuncia, ?array $ong): bool {
        $emailDestino = trim((string)($ong['email'] ?? ''));
        $dominiosSeed = ['@apoiopet.org', '@amigopet.org', '@maosquecuidam.org.br', '@amigosdobemrio.org.br', '@verdeamazonia.org.br', '@patinhasdosul.org.br', '@luzdonordeste.org.br'];
        $ehSeed = false;
        foreach ($dominiosSeed as $dom) {
            if ($emailDestino !== '' && str_ends_with(strtolower($emailDestino), $dom)) {
                $ehSeed = true;
                break;
            }
        }
        if ($emailDestino === '' || $ehSeed) {
            $envOng = MailService::env('MAIL_ONG_RESPONSAVEL');
            if ($envOng !== '') {
                $emailDestino = $envOng;
            } elseif ($ehSeed) {
                $emailDestino = MailService::env('MAIL_FROM');
            }
        }
        if ($emailDestino === '') {
            $emailDestino = MailService::env('MAIL_FROM');
        }
        if ($emailDestino === '' || !filter_var($emailDestino, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $tipoLabel = self::rotuloTipo((string)($denuncia['tipo_denuncia'] ?? 'dono_abusivo'));
        $urgenciaLabel = strtoupper((string)($denuncia['urgencia'] ?? 'alta'));
        $nomeOng = htmlspecialchars((string)($ong['nome_ong'] ?? 'Equipe de Proteção'), ENT_QUOTES, 'UTF-8');
        $endereco = htmlspecialchars((string)($denuncia['endereco'] ?? ''), ENT_QUOTES, 'UTF-8');
        $cidadeUf = htmlspecialchars((string)($denuncia['cidade_uf'] ?? ''), ENT_QUOTES, 'UTF-8');
        $referencia = htmlspecialchars((string)($denuncia['ponto_referencia'] ?? 'Não informado'), ENT_QUOTES, 'UTF-8');
        $especie = htmlspecialchars((string)($denuncia['especie_animal'] ?? 'Não informado'), ENT_QUOTES, 'UTF-8');
        $qtd = (int)($denuncia['quantidade_animais'] ?? 1);
        $descricaoHtml = nl2br(htmlspecialchars((string)($denuncia['descricao'] ?? ''), ENT_QUOTES, 'UTF-8'));

        $situacoesHtml = '';
        foreach ((array)($denuncia['situacoes'] ?? []) as $sit) {
            $situacoesHtml .= '<li>' . htmlspecialchars((string)$sit, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        if ($situacoesHtml === '') {
            $situacoesHtml = '<li>Ocorrência descrita no relato abaixo</li>';
        }

        $hasCoords = is_numeric($denuncia['latitude'] ?? null) && is_numeric($denuncia['longitude'] ?? null);
        $mapsQuery = $hasCoords
            ? ($denuncia['latitude'] . ',' . $denuncia['longitude'])
            : rawurlencode(trim(($denuncia['endereco'] ?? '') . ' ' . ($denuncia['cidade_uf'] ?? '')));
        $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapsQuery;

        $contato = !empty($denuncia['anonima'])
            ? 'Denúncia Anônima'
            : htmlspecialchars((string)(($denuncia['contato_denunciante'] ?? '') !== '' ? $denuncia['contato_denunciante'] : 'Não informado'), ENT_QUOTES, 'UTF-8');

        $assunto = "M.A.V.I. [DENÚNCIA - {$urgenciaLabel}] {$tipoLabel} em {$denuncia['cidade_uf']}";
        $corpoHtml = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:580px;margin:0 auto;padding:24px;background:#fdfaf6;border:1px solid #ebdcd0;border-radius:16px;color:#342820;">'
            . '<h2 style="color:#b92a24;margin-top:0;">🚨 Nova Denúncia de Maus-Tratos / Abandono</h2>'
            . '<p style="font-size:15px;">Olá, <strong>' . $nomeOng . '</strong>. Uma nova ocorrência foi registrada na plataforma M.A.V.I.</p>'
            . '<div style="background:#ffffff;border:1px solid #ebdcd0;border-radius:12px;padding:14px 16px;margin:14px 0;">'
            . '<p style="margin:4px 0;"><strong>Categoria:</strong> ' . htmlspecialchars($tipoLabel, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p style="margin:4px 0;"><strong>Urgência:</strong> ' . htmlspecialchars($urgenciaLabel, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p style="margin:4px 0;"><strong>Animais:</strong> ' . $qtd . ' (' . $especie . ')</p>'
            . '<p style="margin:4px 0;"><strong>Contato do denunciante:</strong> ' . $contato . '</p>'
            . '</div>'
            . '<div style="background:#fff3e8;border:1px solid #f4cfb3;border-radius:12px;padding:14px 16px;margin:14px 0;">'
            . '<strong style="color:#b84e12;display:block;margin-bottom:6px;">📍 Localização da Ocorrência</strong>'
            . '<p style="margin:4px 0;"><strong>Endereço:</strong> ' . $endereco . ' — ' . $cidadeUf . '</p>'
            . '<p style="margin:4px 0;"><strong>Referência:</strong> ' . $referencia . '</p>'
            . ($hasCoords ? '<p style="margin:4px 0;"><strong>Coordenadas:</strong> ' . $denuncia['latitude'] . ', ' . $denuncia['longitude'] . '</p>' : '')
            . '<p style="margin:10px 0 0;"><a href="' . htmlspecialchars($mapsUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#d9651e;color:#ffffff;padding:8px 14px;border-radius:999px;text-decoration:none;font-weight:700;font-size:13px;">Abrir localização no Google Maps ↗</a></p>'
            . '</div>'
            . '<p style="margin:12px 0 4px;"><strong>Situações relatadas:</strong></p>'
            . '<ul style="margin-top:4px;padding-left:20px;">' . $situacoesHtml . '</ul>'
            . '<p style="margin:12px 0 4px;"><strong>Relato detalhado:</strong></p>'
            . '<p style="background:#ffffff;border:1px solid #ebdcd0;border-radius:10px;padding:12px;margin-top:4px;line-height:1.55;">' . $descricaoHtml . '</p>'
            . '</div>';

        return MailService::enviar($emailDestino, $assunto, $corpoHtml);
    }
}
