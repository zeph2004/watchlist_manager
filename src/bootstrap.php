<?php

declare(strict_types=1);

session_start();

spl_autoload_register(static function (string $className): void {
    $path = __DIR__ . '/' . str_replace('\\', '/', $className) . '.php';

    if (file_exists($path)) {
        require $path;
    }
});

function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_PRETTY_PRINT);
    exit;
}

function request_data(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '{}', true);
        return is_array($data) ? $data : [];
    }

    return $_POST;
}

function require_login(): int
{
    if (!isset($_SESSION['user_id'])) {
        json_response(['error' => 'Authentication required.'], 401);
    }

    return (int) $_SESSION['user_id'];
}

