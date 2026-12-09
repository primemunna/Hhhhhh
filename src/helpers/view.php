<?php
// src/Helpers/view.php

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function currentBaseUrl(): string
{
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $proto . '://' . $host;
}

function setFlash(string $type, string $message): void
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie('uma_flash', json_encode(['type' => $type, 'message' => $message]), [
        'expires' => time() + 60,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
}

function getFlash(): ?array
{
    if (empty($_COOKIE['uma_flash'])) {
        return null;
    }
    $data = json_decode($_COOKIE['uma_flash'], true);
    setcookie('uma_flash', '', ['expires' => time() - 3600, 'path' => '/']);
    return is_array($data) ? $data : null;
}

function renderPage(string $viewPath, array $vars = []): void
{
    extract($vars);
    $flash = getFlash();
    ob_start();
    require __DIR__ . '/../Views/' . $viewPath . '.php';
    $content = ob_get_clean();
    if (!empty($noLayout)) {
        echo $content;
        return;
    }
    require __DIR__ . '/../Views/layout.php';
}

function formatInr($amount): string
{
    return '₹' . number_format((float)$amount, 2);
}

function formatTime($ts): string
{
    if (empty($ts)) return '—';
    return date('d M Y, h:i A', (int)$ts);
}
