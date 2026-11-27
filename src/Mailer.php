<?php

declare(strict_types=1);

namespace App;

use App\Models\Setting;
use RuntimeException;

final class Mailer
{
    // Le SMTP réglé dans le panel passe avant Mailjet ; sans l'un ni l'autre, le mail va dans le journal.
    public static function transport(): string
    {
        if ((Setting::get('smtp_host') ?? '') !== '') {
            return 'smtp';
        }

        return config()['mail']['api_key'] === '' ? 'log' : 'mailjet';
    }

    public static function send(string $toEmail, string $toName, string $subject, string $template, array $data = []): bool
    {
        $config = config();
        $mail = $config['mail'];
        $html = render("emails/{$template}", $data + ['appUrl' => $config['app_url']]);
        $transport = self::transport();

        if ($transport === 'smtp') {
            // Les fonctions de socket signalent un échec par un avertissement PHP : il devient une exception, journalisée ci-dessous.
            set_error_handler(fn (int $level, string $message) => throw new RuntimeException($message));

            try {
                self::sendSmtp($toEmail, $toName, $subject, $html);
            } catch (RuntimeException $exception) {
                Logger::error("Échec d'envoi SMTP à {to} : {error}", ['to' => $toEmail, 'error' => $exception->getMessage()]);
                return false;
            } finally {
                restore_error_handler();
            }

            return true;
        }

        if ($transport === 'log') {
            Logger::info('Mail non envoyé à {to} (aucun envoi configuré) : {subject} — {text}', [
                'to' => $toEmail,
                'subject' => $subject,
                'text' => trim(preg_replace('/\s+/', ' ', strip_tags($html))),
            ]);
            return false;
        }

        $curl = curl_init('https://api.mailjet.com/v3.1/send');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_USERPWD => "{$mail['api_key']}:{$mail['api_secret']}",
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'Messages' => [[
                    'From' => ['Email' => $mail['from_email'], 'Name' => $mail['from_name']],
                    'To' => [['Email' => $toEmail, 'Name' => $toName]],
                    'Subject' => $subject,
                    'HTMLPart' => $html,
                ]],
            ], JSON_THROW_ON_ERROR),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            // WAMP n'a pas de bundle de certificats configuré : on utilise celui de Windows.
            CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA,
        ]);

        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($response === false || $status >= 400) {
            Logger::error("Échec d'envoi Mailjet à {to} (HTTP {status}) : {response}", [
                'to' => $toEmail,
                'status' => $status,
                'response' => $response ?: curl_error($curl),
            ]);
            return false;
        }

        return true;
    }

    // Client SMTP minimal (AUTH LOGIN, SSL implicite ou STARTTLS) pour ne pas ajouter de librairie.
    private static function sendSmtp(string $toEmail, string $toName, string $subject, string $html): void
    {
        $encryption = Setting::get('smtp_encryption') ?? 'ssl';
        $from = Setting::get('smtp_username') ?? '';

        // Les adresses vont telles quelles dans les commandes SMTP : un retour à la ligne y injecterait une commande.
        if (filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Adresse du destinataire ou de l\'expéditeur invalide.');
        }

        $address = ($encryption === 'ssl' ? 'ssl' : 'tcp') . '://' . Setting::get('smtp_host') . ':' . (int) Setting::get('smtp_port');
        $socket = stream_socket_client($address, $errorCode, $errorMessage, 10);

        if ($socket === false) {
            throw new RuntimeException("Connexion à {$address} impossible : {$errorMessage}");
        }

        stream_set_timeout($socket, 10);

        $command = function (?string $line, int $expected) use ($socket): void {
            if ($line !== null) {
                fwrite($socket, "{$line}\r\n");
            }

            $response = '';

            while (($row = fgets($socket, 515)) !== false) {
                $response .= $row;

                // Une réponse sur plusieurs lignes se termine par « 250 » suivi d'un espace, et non d'un tiret.
                if (($row[3] ?? ' ') === ' ') {
                    break;
                }
            }

            if ((int) substr($response, 0, 3) !== $expected) {
                throw new RuntimeException(trim($response) ?: 'Le serveur SMTP ne répond pas.');
            }
        };

        $hostname = parse_url(config()['app_url'], PHP_URL_HOST) ?: 'localhost';
        $command(null, 220);
        $command("EHLO {$hostname}", 250);

        if ($encryption === 'tls') {
            $command('STARTTLS', 220);

            if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new RuntimeException('Échec du chiffrement STARTTLS.');
            }

            $command("EHLO {$hostname}", 250);
        }

        $command('AUTH LOGIN', 334);
        $command(base64_encode($from), 334);
        $command(base64_encode(Setting::get('smtp_password') ?? ''), 235);
        $command("MAIL FROM:<{$from}>", 250);
        $command("RCPT TO:<{$toEmail}>", 250);
        $command('DATA', 354);

        $fromName = config()['mail']['from_name'];
        $headers = [
            'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <{$from}>",
            'To: =?UTF-8?B?' . base64_encode($toName) . "?= <{$toEmail}>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@'), 1) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        // Corps en base64 : aucune ligne ne peut commencer par « . » et couper le message.
        $command(implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html)) . '.', 250);
        $command('QUIT', 221);
        fclose($socket);
    }
}
