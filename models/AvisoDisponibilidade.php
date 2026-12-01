<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/MailService.php';

class AvisoDisponibilidade {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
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

    private function configurado() {
        return MailService::env('TWILIO_ACCOUNT_SID') !== ''
            && MailService::env('TWILIO_AUTH_TOKEN') !== ''
            && MailService::env('TWILIO_FROM_NUMBER') !== '';
    }

    private function enviarSms($telefone, $mensagem) {
        $sid = MailService::env('TWILIO_ACCOUNT_SID');
        $token = MailService::env('TWILIO_AUTH_TOKEN');
        $origem = MailService::env('TWILIO_FROM_NUMBER');
        if (!$sid || !$token || !$origem) {
            error_log('SMS pendente: configure Twilio no .env');
            return false;
        }
        if (!function_exists('curl_init')) {
            error_log('SMS: extensão PHP curl não habilitada.');
            return false;
        }
        $ch = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(['To' => $telefone, 'From' => $origem, 'Body' => $mensagem]),
            CURLOPT_USERPWD => $sid . ':' . $token,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res === false || $code < 200 || $code >= 300) {
            error_log('Twilio SMS falhou: HTTP ' . (int)$code);
            return false;
        }
        return true;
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
