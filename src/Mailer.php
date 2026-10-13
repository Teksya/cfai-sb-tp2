<?php

declare(strict_types=1);

namespace App;

final class Mailer
{
    public static function send(string $toEmail, string $toName, string $subject, string $template, array $data = []): void
    {
        $config = config();
        $mail = $config['mail'];
        $html = render("emails/{$template}", $data + ['appUrl' => $config['app_url']]);

        if ($mail['api_key'] === '') {
            Logger::info('Mail non envoyé à {to} (Mailjet non configuré) : {subject} — {text}', [
                'to' => $toEmail,
                'subject' => $subject,
                'text' => trim(preg_replace('/\s+/', ' ', strip_tags($html))),
            ]);
            return;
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
        }
    }
}
