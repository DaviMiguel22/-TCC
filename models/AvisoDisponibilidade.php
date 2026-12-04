<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/MailService.php';

class AvisoDisponibilidade {
    private $db;
    private $httpPost;

    public function __construct($db = null, ?callable $httpPost = null) {
        $this->db = $db ?? Database::getConnection();
        $this->httpPost = $httpPost;
    }

    /**
     * Inscreve o usuário para receber aviso por SMS e/ou E-mail quando o animal ficar disponível.
     */
    public function inscrever($usuario, $animal, $telefone = null, $email = null, $querSms = null, $querEmail = null) {
        $telefoneStr = trim((string)$telefone);
        $emailStr = trim((string)$email);

        if ($querSms === null) {
            $querSms = ($telefoneStr !== '');
        }
        if ($querEmail === null) {
            $querEmail = ($emailStr !== '');
        }

        $querSms = (bool)$querSms;
        $querEmail = (bool)$querEmail;

        if (!$querSms && !$querEmail) {
            return false;
        }

        $telefoneFormatado = null;
        if ($querSms) {
            $digitos = preg_replace('/\D+/', '', $telefoneStr);
            if (strlen($digitos) === 11 && $digitos[0] !== '0') {
                $digitos = '55' . $digitos;
            }
            if (!preg_match('/^55[1-9][0-9]{10}$/', $digitos)) {
                return false;
            }
            $telefoneFormatado = '+' . $digitos;
        }

        $emailFormatado = null;
        if ($querEmail) {
            if ($emailStr === '' || !filter_var($emailStr, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
            $emailFormatado = mb_substr($emailStr, 0, 120, 'UTF-8');
        }

        try {
            $existentes = $this->db->select('avisos_disponibilidade', 'id,estado', [
                'usuario_id' => 'eq.' . (int)$usuario,
                'animal_id' => 'eq.' . (int)$animal
            ], null, 1);

            $dados = [
                'telefone' => $telefoneFormatado,
                'email' => $emailFormatado,
                'notificar_sms' => $querSms,
                'notificar_email' => $querEmail,
                'estado' => 'pendente'
            ];

            if ($existentes) {
                $this->db->update('avisos_disponibilidade', $dados, ['id' => 'eq.' . (int)$existentes[0]['id']]);
            } else {
                $this->db->insert('avisos_disponibilidade', $dados + [
                    'usuario_id' => (int)$usuario,
                    'animal_id' => (int)$animal
                ]);
            }
            return true;
        } catch (Throwable $e) {
            error_log('Erro aviso disponibilidade: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Envia notificações pendentes (SMS e/ou E-mail) quando um animal volta a ficar disponível.
     */
    public function notificar($animalId, $nome) {
        $smsConfigurado = $this->configurado();
        $emailConfigurado = MailService::configurado();

        if (!$smsConfigurado && !$emailConfigurado) {
            error_log('SMS e E-mail não configurados; avisos mantidos pendentes.');
            return;
        }

        try {
            $avisos = $this->db->select('avisos_disponibilidade', '*', [
                'animal_id' => 'eq.' . (int)$animalId,
                'estado' => 'eq.pendente'
            ]);

            $nomeLimpo = $this->limitarNome($nome);
            $msgTexto = 'M.A.V.I.: ' . $nomeLimpo . ' está disponível para adoção! Acesse o site para conferir.';

            foreach ($avisos as $aviso) {
                $querSms = array_key_exists('notificar_sms', $aviso)
                    ? !empty($aviso['notificar_sms'])
                    : !empty($aviso['telefone']);
                $querEmail = !empty($aviso['notificar_email']) && !empty($aviso['email']);

                $podeSms = $querSms && !empty($aviso['telefone']) && $smsConfigurado;
                $podeEmail = $querEmail && !empty($aviso['email']) && $emailConfigurado;

                if (!$podeSms && !$podeEmail) {
                    continue;
                }

                // Reivindica antes de enviar para reduzir duplicação por requisições simultâneas.
                $this->db->update('avisos_disponibilidade', ['estado' => 'processando'], [
                    'id' => 'eq.' . (int)$aviso['id'],
                    'estado' => 'eq.pendente'
                ]);

                $smsOk = !$podeSms || $this->enviarSms($aviso['telefone'], $msgTexto);
                $emailOk = !$podeEmail || $this->enviarEmailDisponibilidade($aviso['email'], $nomeLimpo);

                $tudoOk = ($smsOk && $emailOk);
                $this->db->update('avisos_disponibilidade', ['estado' => $tudoOk ? 'enviado' : 'pendente'], [
                    'id' => 'eq.' . (int)$aviso['id']
                ]);
            }
        } catch (Throwable $e) {
            error_log('Erro ao notificar: ' . $e->getMessage());
        }
    }

    private function limitarNome($nome) {
        if (function_exists('mb_substr')) {
            return mb_substr((string)$nome, 0, 30, 'UTF-8');
        }
        return substr((string)$nome, 0, 90);
    }

    private static function smsDevKey(): string {
        $key = MailService::env('SMSDEV_API_KEY');
        if ($key !== '') {
            return $key;
        }
        return MailService::env('SMSDEV_KEY');
    }

    private function configurado() {
        if (self::smsDevKey() !== '') {
            return true;
        }
        return MailService::env('TWILIO_ACCOUNT_SID') !== ''
            && MailService::env('TWILIO_AUTH_TOKEN') !== ''
            && MailService::env('TWILIO_FROM_NUMBER') !== '';
    }

    private function enviarSms($telefone, $mensagem) {
        $smsDevKey = self::smsDevKey();
        if ($smsDevKey !== '') {
            return $this->enviarSmsDev($smsDevKey, (string)$telefone, (string)$mensagem);
        }
        return $this->enviarSmsTwilio((string)$telefone, (string)$mensagem);
    }

    private function enviarSmsDev(string $apiKey, string $telefone, string $mensagem): bool {
        $numero = preg_replace('/\D+/', '', $telefone);
        if ($numero === '') {
            return false;
        }

        $res = $this->executarHttpPost(
            'https://api.smsdev.com.br/v1/send',
            [
                'key' => $apiKey,
                'type' => 9,
                'number' => $numero,
                'msg' => $mensagem,
            ],
            ['Content-Type: application/x-www-form-urlencoded']
        );

        if (!$res['ok'] || $res['code'] < 200 || $res['code'] >= 300) {
            error_log('SMSDev SMS falhou: HTTP ' . (int)$res['code']);
            return false;
        }

        $decoded = json_decode((string)$res['body'], true);
        $item = (is_array($decoded) && isset($decoded[0]) && is_array($decoded[0])) ? $decoded[0] : $decoded;
        if (is_array($item) && strtoupper((string)($item['situacao'] ?? '')) === 'OK') {
            return true;
        }

        $detalhe = is_array($item) ? (string)($item['descricao'] ?? $res['body']) : (string)$res['body'];
        error_log('SMSDev SMS recusado: ' . $detalhe);
        return false;
    }

    private function enviarSmsTwilio(string $telefone, string $mensagem): bool {
        $sid = MailService::env('TWILIO_ACCOUNT_SID');
        $token = MailService::env('TWILIO_AUTH_TOKEN');
        $origem = MailService::env('TWILIO_FROM_NUMBER');
        if (!$sid || !$token || !$origem) {
            error_log('SMS pendente: configure SMSDEV_API_KEY ou Twilio no .env');
            return false;
        }

        $res = $this->executarHttpPost(
            'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json',
            ['To' => $telefone, 'From' => $origem, 'Body' => $mensagem],
            [],
            $sid . ':' . $token
        );

        if (!$res['ok'] || $res['code'] < 200 || $res['code'] >= 300) {
            error_log('Twilio SMS falhou: HTTP ' . (int)$res['code'] . ' ' . (string)$res['body']);
            return false;
        }
        return true;
    }

    private function executarHttpPost(string $url, array $fields, array $headers = [], ?string $userPwd = null): array {
        if ($this->httpPost !== null) {
            return call_user_func($this->httpPost, $url, $fields, $headers, $userPwd);
        }

        $body = http_build_query($fields);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $opts = [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12
            ];
            if (!empty($headers)) {
                $opts[CURLOPT_HTTPHEADER] = $headers;
            }
            if ($userPwd !== null && $userPwd !== '') {
                $opts[CURLOPT_USERPWD] = $userPwd;
            }
            curl_setopt_array($ch, $opts);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['ok' => $res !== false, 'code' => $code, 'body' => (string)$res];
        }

        if (ini_get('allow_url_fopen')) {
            if ($userPwd !== null && $userPwd !== '') {
                $headers[] = 'Authorization: Basic ' . base64_encode($userPwd);
            }
            $hasContentType = false;
            foreach ($headers as $h) {
                if (stripos($h, 'Content-Type:') === 0) {
                    $hasContentType = true;
                    break;
                }
            }
            if (!$hasContentType) {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            }
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $body,
                    'timeout' => 12,
                    'ignore_errors' => true
                ]
            ]);
            $res = @file_get_contents($url, false, $ctx);
            $code = 0;
            foreach (($http_response_header ?? []) as $line) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $line, $m)) {
                    $code = (int)$m[1];
                }
            }
            return ['ok' => $res !== false, 'code' => $code, 'body' => (string)$res];
        }

        error_log('SMS: nem cURL nem allow_url_fopen disponíveis no PHP.');
        return ['ok' => false, 'code' => 0, 'body' => ''];
    }

    private function enviarEmailDisponibilidade(string $para, string $nomePet): bool {
        $nomeEsc = htmlspecialchars($nomePet, ENT_QUOTES, 'UTF-8');
        $assunto = 'M.A.V.I. — ' . $nomePet . ' está disponível para adoção!';
        $corpoHtml = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;background:#fdfaf6;border:1px solid #ebdcd0;border-radius:16px;color:#342820;">'
            . '<h2 style="color:#d9651e;margin-top:0;">🐾 Boas notícias no M.A.V.I.!</h2>'
            . '<p style="font-size:15px;line-height:1.6;">O animal <strong>' . $nomeEsc . '</strong> acabou de ficar <strong>disponível para adoção</strong>.</p>'
            . '<p style="font-size:14px;color:#6e5d50;line-height:1.5;">Acesse a plataforma M.A.V.I. na aba <em>Quero Adotar</em> para conferir o perfil completo e confirmar seu interesse.</p>'
            . '<hr style="border:none;border-top:1px solid #ebdcd0;margin:18px 0;">'
            . '<small style="color:#948275;">Você recebeu este e-mail porque solicitou aviso de disponibilidade no projeto M.A.V.I.</small>'
            . '</div>';
        $corpoTexto = "M.A.V.I.: {$nomePet} está disponível para adoção! Acesse a plataforma para conferir.";

        return MailService::enviar($para, $assunto, $corpoHtml, $corpoTexto);
    }
}
