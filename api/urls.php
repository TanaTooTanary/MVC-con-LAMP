<?php

declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

send_cors_headers();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $pdo = db();

        $urlStmt = $pdo->query('SELECT id, original_url, short_code, short_url, clicks, created_at FROM urls ORDER BY created_at DESC');
        $urls = $urlStmt->fetchAll();

        $accessStmt = $pdo->query('SELECT url_id, ip, country, accessed_at FROM accesses ORDER BY accessed_at DESC');
        $allAccesses = $accessStmt->fetchAll();

        $accessMap = [];
        foreach ($allAccesses as $entry) {
            $urlId = (int) $entry['url_id'];
            $accessMap[$urlId] ??= [];
            $accessMap[$urlId][] = [
                'ip' => $entry['ip'],
                'country' => $entry['country'],
                'accessedAt' => $entry['accessed_at'],
            ];
        }

        $response = [];
        foreach ($urls as $url) {
            $urlId = (int) $url['id'];
            $response[] = [
                'id' => $urlId,
                'originalUrl' => $url['original_url'],
                'shortCode' => $url['short_code'],
                'shortUrl' => $url['short_url'],
                'clicks' => (int) $url['clicks'],
                'createdAt' => $url['created_at'],
                'accesses' => $accessMap[$urlId] ?? [],
            ];
        }

        send_json($response);
    }

    if ($method === 'POST') {
        $payload = read_json_body();
        $originalUrl = trim((string) ($payload['originalUrl'] ?? ''));

        if ($originalUrl === '') {
            send_error('URL requerida', 400);
        }

        if (!filter_var($originalUrl, FILTER_VALIDATE_URL)) {
            send_error('URL invalida', 400);
        }

        $pdo = db();

        $shortCode = '';
        $existsStmt = $pdo->prepare('SELECT 1 FROM urls WHERE short_code = :short_code LIMIT 1');
        do {
            $shortCode = generate_short_code(7);
            $existsStmt->execute(['short_code' => $shortCode]);
            $exists = (bool) $existsStmt->fetchColumn();
        } while ($exists);

        $shortUrl = detect_public_base_url() . '/r.php?c=' . urlencode($shortCode);

        $insertStmt = $pdo->prepare(
            'INSERT INTO urls (original_url, short_code, short_url, clicks, created_at) VALUES (:original_url, :short_code, :short_url, 0, NOW())'
        );
        $insertStmt->execute([
            'original_url' => $originalUrl,
            'short_code' => $shortCode,
            'short_url' => $shortUrl,
        ]);

        $id = (int) $pdo->lastInsertId();

        send_json([
            'id' => $id,
            'originalUrl' => $originalUrl,
            'shortCode' => $shortCode,
            'shortUrl' => $shortUrl,
            'clicks' => 0,
            'createdAt' => date('Y-m-d H:i:s'),
            'accesses' => [],
        ], 201);
    }

    send_error('Metodo no permitido', 405);
} catch (Throwable $e) {
    send_error('Error interno del servidor', 500);
}
