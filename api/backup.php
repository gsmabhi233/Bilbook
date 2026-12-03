<?php
require_once __DIR__ . '/db.php';

try {
    $storage = BillingStorage::getInstance();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $shopKey = sanitizeSyncKey($_GET['key'] ?? DEFAULT_SYNC_KEY);

    $auth = $_SESSION['billing_auth'] ?? null;
    $isAdmin = is_array($auth)
        && !empty($auth['authenticated'])
        && ($auth['role'] ?? '') === 'admin'
        && ($auth['shopKey'] ?? '') === $shopKey;

    if (!$isAdmin) {
        jsonResponse(['ok' => false, 'error' => 'Admin authentication required.'], 403);
    }

    if ($method === 'GET') {
        $state = $storage->loadShopState($shopKey);
        $export = $storage->publicStatePayload($state);
        $export['syncKey'] = $shopKey;
        $export['exportedAt'] = gmdate('c');

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="BillingHub_Backup_' . $shopKey . '_' . date('Y-m-d') . '.json"');
        echo json_encode($export, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    if ($method === 'POST') {
        $body = getJsonBody();
        $payload = is_array($body['data'] ?? null) ? $body['data'] : $body;
        $saved = $storage->saveShopState($shopKey, $payload, null, true);

        jsonResponse([
            'ok' => true,
            'revision' => (int)($saved['revision'] ?? 1),
            'updatedAt' => (string)($saved['updatedAt'] ?? gmdate('c')),
            'data' => $storage->publicStatePayload($saved),
        ]);
    }

    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => 'Backup failed: ' . $e->getMessage()], 500);
}
