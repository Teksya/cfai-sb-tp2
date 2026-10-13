<?php

declare(strict_types=1);

function config(): array
{
    static $config = null;

    if ($config === null) {
        $config = require ROOT_PATH . '/config/config.php';

        // Les tests tournent sur une base dédiée et n'envoient aucun e-mail.
        if (getenv('APP_ENV') === 'test') {
            $config = array_replace_recursive($config, require ROOT_PATH . '/config/config.test.php');
        }
    }

    return $config;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path): string
{
    return BASE_PATH . $path;
}

function price(float|string $amount): string
{
    return number_format((float) $amount, 2, ',', "\u{00A0}") . "\u{00A0}€";
}

function render(string $template, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT_PATH . "/views/{$template}.php";

    return ob_get_clean();
}

function view(string $template, array $data = []): void
{
    echo render('layout', ['title' => $data['title'], 'content' => render($template, $data)]);
}

function json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function jsonBody(): array
{
    $data = json_decode(file_get_contents('php://input'), true);

    return is_array($data) ? $data : [];
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}
