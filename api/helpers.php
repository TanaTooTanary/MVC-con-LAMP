<?php

declare(strict_types=1);

function send_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function send_error(string $message, int $status = 400): void
{
    send_json(['error' => $message], $status);
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        send_error('JSON invalido', 400);
    }

    return $decoded;
}

function send_cors_headers(): void
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function detect_public_base_url(): string
{
    $config = require __DIR__ . '/config.php';
    if (!empty($config['base_url'])) {
        return rtrim($config['base_url'], '/');
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $projectRootPath = rtrim(dirname(dirname($scriptName)), '/');

    return $scheme . '://' . $host . $projectRootPath . '/public';
}

function generate_short_code(int $length = 7): string
{
    $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $maxIndex = strlen($alphabet) - 1;
    $code = '';

    for ($i = 0; $i < $length; $i++) {
        $code .= $alphabet[random_int(0, $maxIndex)];
    }

    return $code;
}

function normalize_ip(): string
{
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';

    if (str_contains($ip, ',')) {
        $parts = explode(',', $ip);
        $ip = trim($parts[0]);
    }

    return $ip;
}

function country_from_ip(string $ip): string
{
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return 'Unknown';
    }

    // Ignore private/local ranges to avoid external lookups that will fail.
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return 'Unknown';
    }

    $config = require __DIR__ . '/config.php';
    $url = sprintf($config['ip_country_url'], rawurlencode($ip));

    $context = stream_context_create([
        'http' => [
            'timeout' => 2,
            'ignore_errors' => true,
        ],
    ]);

    $country = @file_get_contents($url, false, $context);
    if (!is_string($country)) {
        return 'Unknown';
    }

    $country = strtoupper(trim($country));
    if ($country === '' || strlen($country) > 20) {
        return 'Unknown';
    }

    return $country;
}
