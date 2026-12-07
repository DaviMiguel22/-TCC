<?php
/**
 * Serviço centralizado de envio de e-mails do M.A.V.I.
 * Suporta Brevo API (HTTPS), Resend API (HTTPS), SMTP (STARTTLS/SSL) e mail() nativo do PHP.
 */
require_once __DIR__ . '/../config/database.php';

class MailService {
    private static $httpPoster = null;

    public static function setHttpPosterForTest(?callable $poster): void {
        self::$httpPoster = $poster;
    }

    public static function env(string $key, string $default = ''): string {
        Database::getConnection();
        $val = getenv($key);
        if ($val !== false && trim((string)$val) !== '') {
            return trim((string)$val);
        }
        if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
            return trim((string)$_ENV[$key]);
        }
        if (isset($_SERVER[$key]) && trim((string)$_SERVER[$key]) !== '') {
            return trim((string)$_SERVER[$key]);
        }
        return $default;
    }

    public static function configurado(): bool {
        if (self::env('BREVO_API_KEY') !== '') {
            return true;
        }
        if (self::env('RESEND_API_KEY') !== '') {
            return true;
        }
        if (self::env('SMTP_HOST') !== '' && self::env('SMTP_USER') !== '' && self::env('SMTP_PASS') !== '') {
            return true;
        }
        return self::env('MAIL_USE_PHP_MAIL') === '1';
    }

    public static function enviar(string $para, string $assunto, string $corpoHtml, string $corpoTexto = '', ?string $replyTo = null): bool {
        $para = trim($para);
        if ($para === '' || !filter_var($para, FILTER_VALIDATE_EMAIL)) {
            error_log('MailService: destinatário inválido.');
            return false;
        }

        if ($corpoTexto === '') {
            $corpoTexto = trim(preg_replace('/\s+/', ' ', strip_tags($corpoHtml)));
        }

        $brevoKey = self::env('BREVO_API_KEY');
        if ($brevoKey !== '') {
            if (self::enviarBrevo($brevoKey, $para, $assunto, $corpoHtml, $corpoTexto, $replyTo)) {
                return true;
            }
        }

        $resendKey = self::env('RESEND_API_KEY');
        if ($resendKey !== '') {
            $from = self::env('MAIL_FROM', 'M.A.V.I. <onboarding@resend.dev>');
            $payload = [
                'from' => $from,
                'to' => [$para],
                'subject' => $assunto,
                'html' => $corpoHtml,
                'text' => $corpoTexto,
            ];
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $payload['reply_to'] = $replyTo;
            }

            $res = self::postJson(
                'https://api.resend.com/emails',
                ['Authorization: Bearer ' . $resendKey, 'Content-Type: application/json'],
                $payload
            );
            if ($res['ok'] && $res['code'] >= 200 && $res['code'] < 300) {
                return true;
            }
            error_log('Resend e-mail falhou: HTTP ' . (int)$res['code'] . ' ' . $res['body']);
            $smtpHostAlt = self::env('SMTP_HOST');
            if ($smtpHostAlt === '' || strtolower($smtpHostAlt) === 'smtp.resend.com') {
                return false;
            }
        }

        $smtpHost = self::env('SMTP_HOST');
        $smtpUser = self::env('SMTP_USER');
        $smtpPass = self::env('SMTP_PASS');
        if ($smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '') {
            return self::enviarSmtp(
                $smtpHost,
                (int)self::env('SMTP_PORT', '587'),
                $smtpUser,
                $smtpPass,
                $para,
                $assunto,
                $corpoHtml,
                $replyTo
            );
        }

        if (self::env('MAIL_USE_PHP_MAIL') === '1') {
            $fromEmail = self::env('MAIL_FROM', 'no-reply@mavi.local');
            $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nFrom: M.A.V.I. <{$fromEmail}>\r\n";
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $headers .= "Reply-To: {$replyTo}\r\n";
            }
            return @mail($para, '=?UTF-8?B?' . base64_encode($assunto) . '?=', $corpoHtml, $headers);
        }

        error_log('MailService: envio ignorado — configure BREVO_API_KEY, RESEND_API_KEY ou SMTP_* no .env.');
        return false;
    }

    private static function enviarBrevo(string $apiKey, string $para, string $assunto, string $corpoHtml, string $corpoTexto, ?string $replyTo = null): bool {
        $remetenteRaw = self::env('MAIL_FROM');
        if ($remetenteRaw === '') {
            $remetenteRaw = self::env('SMTP_USER');
        }
        $remetente = self::parsearRemetente($remetenteRaw, self::env('BREVO_SENDER_NAME', 'M.A.V.I.'));
        if (!filter_var($remetente['email'], FILTER_VALIDATE_EMAIL)) {
            error_log('MailService Brevo: defina MAIL_FROM com um e-mail remetente válido verificado na Brevo.');
            return false;
        }

        $payload = [
            'sender' => ['name' => $remetente['name'], 'email' => $remetente['email']],
            'to' => [['email' => $para]],
            'subject' => $assunto,
            'htmlContent' => $corpoHtml,
            'textContent' => $corpoTexto,
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $payload['replyTo'] = ['email' => $replyTo];
        }

        $res = self::postJson(
            'https://api.brevo.com/v3/smtp/email',
            [
                'api-key: ' . $apiKey,
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            $payload
        );

        if ($res['ok'] && $res['code'] >= 200 && $res['code'] < 300) {
            return true;
        }
        error_log('Brevo e-mail falhou: HTTP ' . (int)$res['code'] . ' ' . $res['body']);
        return false;
    }

    private static function parsearRemetente(string $raw, string $defaultName = 'M.A.V.I.'): array {
        $raw = trim($raw);
        if (preg_match('/^(.*?)<([^>]+)>$/', $raw, $m)) {
            $nome = trim($m[1], " \t\n\r\0\x0B\"'");
            return ['name' => $nome !== '' ? $nome : $defaultName, 'email' => trim($m[2])];
        }
        return ['name' => $defaultName, 'email' => $raw];
    }

    private static function postJson(string $url, array $headers, array $payload): array {
        if (self::$httpPoster !== null) {
            return call_user_func(self::$httpPoster, $url, $headers, $payload);
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return ['ok' => false, 'code' => 0, 'body' => ''];
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => $json,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['ok' => $res !== false, 'code' => $code, 'body' => (string)$res];
        }

        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers),
                    'content' => $json,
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

        return ['ok' => false, 'code' => 0, 'body' => ''];
    }

    private static function enviarSmtp(string $host, int $port, string $user, string $pass, string $to, string $subject, string $html, ?string $replyTo = null): bool {
        $scheme = $port === 465 ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client($scheme . $host . ':' . $port, $errno, $errstr, 12);
        if (!$fp) {
            error_log("SMTP conexão falhou: {$errstr} ({$errno})");
            return false;
        }

        $ler = static function () use ($fp): string {
            $resp = '';
            while (($linha = fgets($fp, 515)) !== false) {
                $resp .= $linha;
                if (isset($linha[3]) && $linha[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };
        $cmd = static function (string $comando, array $esperados) use ($fp, $ler): bool {
            fwrite($fp, $comando . "\r\n");
            $resp = $ler();
            $codigo = (int)substr($resp, 0, 3);
            return in_array($codigo, $esperados, true);
        };

        $saudacao = $ler();
        if ((int)substr($saudacao, 0, 3) !== 220 || !$cmd('EHLO localhost', [250])) {
            fclose($fp);
            return false;
        }

        if ($port !== 465) {
            if (!$cmd('STARTTLS', [220]) || !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) || !$cmd('EHLO localhost', [250])) {
                fclose($fp);
                return false;
            }
        }

        if (!$cmd('AUTH LOGIN', [334]) || !$cmd(base64_encode($user), [334]) || !$cmd(base64_encode($pass), [235])) {
            fclose($fp);
            error_log('SMTP autenticação falhou.');
            return false;
        }

        $fromEmail = self::env('MAIL_FROM', $user);
        if (preg_match('/<([^>]+)>/', $fromEmail, $m)) {
            $fromEmail = $m[1];
        }

        if (!$cmd("MAIL FROM:<{$fromEmail}>", [250]) || !$cmd("RCPT TO:<{$to}>", [250, 251]) || !$cmd('DATA', [354])) {
            fclose($fp);
            return false;
        }

        $headers = "From: M.A.V.I. <{$fromEmail}>\r\n"
            . "To: <{$to}>\r\n"
            . "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers .= "Reply-To: <{$replyTo}>\r\n";
        }
        $headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n";

        $mensagem = $headers . str_replace("\n.", "\n..", $html) . "\r\n.";
        $ok = $cmd($mensagem, [250]);
        $cmd('QUIT', [221]);
        fclose($fp);
        return $ok;
    }
}
