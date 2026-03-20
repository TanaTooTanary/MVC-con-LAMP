<?php

declare(strict_types=1);

require __DIR__ . '/../api/db.php';
require __DIR__ . '/../api/helpers.php';

$shortCode = trim((string) ($_GET['c'] ?? ''));
if ($shortCode === '') {
    http_response_code(400);
    echo 'Codigo de URL corto requerido';
    exit;
}

try {
    $pdo = db();

    $findStmt = $pdo->prepare('SELECT id, original_url FROM urls WHERE short_code = :short_code LIMIT 1');
    $findStmt->execute(['short_code' => $shortCode]);
    $url = $findStmt->fetch();

    if (!$url) {
        http_response_code(404);
        echo 'URL no encontrada';
        exit;
    }

    $urlId = (int) $url['id'];
    $destination = $url['original_url'];

    $ip = normalize_ip();
    $country = country_from_ip($ip);

    $pdo->beginTransaction();

    $insertAccessStmt = $pdo->prepare(
        'INSERT INTO accesses (url_id, ip, country, accessed_at) VALUES (:url_id, :ip, :country, NOW())'
    );
    $insertAccessStmt->execute([
        'url_id' => $urlId,
        'ip' => $ip !== '' ? $ip : 'Unknown',
        'country' => $country,
    ]);

    $clickStmt = $pdo->prepare('UPDATE urls SET clicks = clicks + 1 WHERE id = :id');
    $clickStmt->execute(['id' => $urlId]);

    $pdo->commit();

    header('Location: ' . $destination, true, 302);
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo 'Error interno del servidor';
}
