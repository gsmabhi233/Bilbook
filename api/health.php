<?php
require_once __DIR__ . '/db.php';

try {
    $storage = BillingStorage::getInstance();
    $shopKey = sanitizeSyncKey($_GET['key'] ?? DEFAULT_SYNC_KEY);
    $meta = $storage->getShopMeta($shopKey);

    jsonResponse([
        'ok' => true,
        'status' => 'healthy',
        'app' => APP_NAME,
        'phpVersion' => PHP_VERSION,
        'dbDriver' => $storage->getDriver(),
        'shopKey' => $shopKey,
        'revision' => $meta['revision'],
        'serverTime' => gmdate('c'),
    ]);
} catch (Throwable $e) {
    jsonResponse([
        'ok' => false,
        'status' => 'error',
        'error' => $e->getMessage(),
    ], 500);
}
