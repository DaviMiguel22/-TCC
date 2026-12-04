<?php
/**
 * Serviço centralizado de envio de e-mails do M.A.V.I.
 * Suporta Resend API (HTTPS), SMTP (STARTTLS/SSL) e mail() nativo do PHP.
 */
require_once __DIR__ . '/../config/database.php';

class MailService {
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

        $resendKey = self::env('RESEND_API_KEY');
        if ($resendKey !== '' && function_exists('curl_init')) {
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

            $ch = curl_init('https://api.resend.com/emails');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $resendKey,
                    'Content-Type: application/json'
                ],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res !== false && $code >= 200 && $code < 300) {
                return true;
            }
            error_log('Resend e-mail falhou: HTTP ' . $code . ' ' . (is_string($res) ? $res : ''));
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

        error_log('MailService: envio ignorado — configure RESEND_API_KEY ou SMTP_* no .env.');
        return false;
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
