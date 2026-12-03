<?php
require_once __DIR__ . '/db.php';

function isAuthorizedForShop(string $shopKey): bool {
    $auth = $_SESSION['billing_auth'] ?? null;
    return is_array($auth)
        && !empty($auth['authenticated'])
        && ($auth['shopKey'] ?? '') === $shopKey;
}

try {
    $storage = BillingStorage::getInstance();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $_GET['action'] ?? '';
    $body = ($method === 'POST') ? getJsonBody() : [];
    $shopKey = sanitizeSyncKey($_GET['key'] ?? ($body['key'] ?? DEFAULT_SYNC_KEY));

    if ($method === 'GET') {
        if ($action === 'version') {
            $meta = $storage->getShopMeta($shopKey);
            jsonResponse([
                'ok' => true,
                'key' => $shopKey,
                'revision' => $meta['revision'],
                'updatedAt' => $meta['updatedAt'],
                'shopName' => $meta['shopName'],
                'city' => $meta['city'],
                'dbDriver' => $storage->getDriver(),
            ]);
        }

        if (!isAuthorizedForShop($shopKey)) {
            jsonResponse([
                'ok' => false,
                'error' => 'Authentication required.',
                'authenticated' => false,
            ], 401);
        }

        $state = $storage->loadShopState($shopKey);
        jsonResponse([
            'ok' => true,
            'key' => $shopKey,
            'revision' => (int)($state['revision'] ?? 1),
            'updatedAt' => (string)($state['updatedAt'] ?? gmdate('c')),
            'dbDriver' => $storage->getDriver(),
            'data' => $storage->publicStatePayload($state),
        ]);
    }

    if ($method === 'POST') {
        if (!isAuthorizedForShop($shopKey)) {
            jsonResponse([
                'ok' => false,
                'error' => 'Authentication required.',
                'authenticated' => false,
            ], 401);
        }

        $payload = is_array($body['data'] ?? null) ? $body['data'] : $body;
        $clientRevision = isset($body['clientRevision']) ? (int)$body['clientRevision'] : null;
        $forceOverwrite = !empty($body['forceOverwrite']);

        $newState = $storage->saveShopState($shopKey, $payload, $clientRevision, $forceOverwrite);

        jsonResponse([
            'ok' => true,
            'key' => $shopKey,
            'revision' => (int)($newState['revision'] ?? 1),
            'updatedAt' => (string)($newState['updatedAt'] ?? gmdate('c')),
            'dbDriver' => $storage->getDriver(),
            'data' => $storage->publicStatePayload($newState),
        ]);
    }

    jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => 'Sync failed: ' . $e->getMessage()], 500);
}
