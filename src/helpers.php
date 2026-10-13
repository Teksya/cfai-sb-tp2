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
    unset($_SESSION['flash']);
}

function json(array $data, int $status = 200): never
{
    if (isFormRequest()) {
        formResponse($data);
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function isFormRequest(): bool
{
    return str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/x-www-form-urlencoded');
}

function requestBody(): array
{
    if (isFormRequest()) {
        return $_POST;
    }

    $data = json_decode(file_get_contents('php://input'), true);

    return is_array($data) ? $data : [];
}

// Formulaire envoyé sans JavaScript : on renvoie vers une page (303) au lieu de répondre en JSON,
// et le message d'erreur ou de succès est gardé en session pour cette page.
function formResponse(array $data): never
{
    http_response_code(303);

    if (isset($data['redirect'])) {
        redirect($data['redirect']);
    }

    $form = substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE_PATH . '/api'));
    $_SESSION['flash'] = ['form' => $form] + array_intersect_key($data, ['error' => true, 'message' => true]);
    $back = substr((string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH), strlen(BASE_PATH));

    // Seul un chemin interne simple est repris du Referer, pour ne jamais rediriger hors du site.
    redirect(preg_match('#^(/[\w-]+)+$#', $back) ? $back : '/');
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function flash(string $form): array
{
    $flash = $_SESSION['flash'] ?? [];

    return ($flash['form'] ?? null) === $form ? $flash : [];
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}
