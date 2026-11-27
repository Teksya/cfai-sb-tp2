<?php

declare(strict_types=1);

use App\Models\User;

const TEST_HOST = '127.0.0.1:8765';
const TEST_URL = 'http://' . TEST_HOST;
const TEST_PASSWORD = 'motdepasse-test';

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionError(trim("{$message} Attendu : " . var_export($expected, true) . ', obtenu : ' . var_export($actual, true)));
    }
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new AssertionError($message);
    }
}

// Ligne du fichier de test fautif, plutôt que celle de l'assertion dans ce fichier.
function failureLocation(Throwable $exception): string
{
    foreach ([['file' => $exception->getFile(), 'line' => $exception->getLine()], ...$exception->getTrace()] as $frame) {
        if (str_ends_with($frame['file'] ?? '', 'Test.php')) {
            return basename($frame['file']) . ':' . $frame['line'];
        }
    }

    return basename($exception->getFile()) . ':' . $exception->getLine();
}

function createUser(array $overrides = []): array
{
    static $passwordHash = null;
    $passwordHash ??= password_hash(TEST_PASSWORD, User::PASSWORD_ALGORITHM);

    $id = User::create($overrides['name'] ?? 'Testeur', $overrides['email'] ?? 'testeur' . random_int(1, PHP_INT_MAX) . '@example.test', $passwordHash);
    User::markVerified($id);
    User::setTwoFactor($id, $overrides['two_factor_enabled'] ?? false);
    User::setRole($id, $overrides['role'] ?? 'user');

    return User::find($id);
}

function loggedIn(array $user): Browser
{
    $browser = new Browser();
    $response = $browser->json('/api/auth/login', ['email' => $user['email'], 'password' => TEST_PASSWORD]);
    assertSame(['redirect' => '/rentals'], $response['json'], 'Connexion de test impossible.');

    return $browser;
}

final class Browser
{
    private CurlHandle $curl;
    private string $csrf = '';

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
    }

    public function get(string $path): array
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);

        return $this->send($path, []);
    }

    public function json(string $path, array $data = []): array
    {
        $csrf = $this->csrfToken();
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, json_encode($data, JSON_THROW_ON_ERROR));

        return $this->send($path, ['Content-Type: application/json', 'Accept: application/json', "X-CSRF-Token: {$csrf}"]);
    }

    public function form(string $path, array $data = [], string $referer = ''): array
    {
        $csrf = $this->csrfToken();
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($data + ['csrf' => $csrf]));

        return $this->send($path, ['Content-Type: application/x-www-form-urlencoded', "Referer: {$referer}"]);
    }

    // Comme un navigateur : le jeton vient de la dernière page reçue, à défaut de l'accueil.
    private function csrfToken(): string
    {
        if ($this->csrf === '') {
            $this->get('/');
        }

        return $this->csrf;
    }

    private function send(string $path, array $headers): array
    {
        curl_setopt_array($this->curl, [CURLOPT_URL => TEST_URL . $path, CURLOPT_HTTPHEADER => $headers]);
        $response = (string) curl_exec($this->curl);
        $headerSize = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $body = substr($response, $headerSize);
        preg_match('/^Location: (.*)$/mi', substr($response, 0, $headerSize), $location);

        if (preg_match('/<meta name="csrf-token" content="(\w+)">/', $body, $csrf) === 1) {
            $this->csrf = $csrf[1];
        }

        return [
            'status' => curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE),
            'headers' => substr($response, 0, $headerSize),
            'location' => isset($location[1]) ? trim($location[1]) : null,
            'body' => $body,
            'json' => json_decode($body, true),
        ];
    }
}
