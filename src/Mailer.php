<?php

declare(strict_types=1);

namespace App;

final class Mailer
{
    public static function send(string $toEmail, string $toName, string $subject, string $template, array $data = []): void
    {
        $config = require ROOT_PATH . '/config/config.php';
        $mail = $config['mail'];
        $html = render("emails/{$template}", $data + ['appUrl' => $config['app_url']]);

        if ($mail['api_key'] === '') {
            $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
            error_log("Mail non envoyé à {$toEmail} (Mailjet non configuré) : {$subject} — {$text}");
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
            error_log("Échec d'envoi Mailjet à {$toEmail} (HTTP {$status}) : " . ($response ?: curl_error($curl)));
        }
    }
}
