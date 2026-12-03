<?php
require_once __DIR__ . '/db.php';

try {
    $storage = BillingStorage::getInstance();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $_GET['action'] ?? '';
    $body = ($method === 'POST') ? getJsonBody() : [];
    $shopKey = sanitizeSyncKey($_GET['key'] ?? ($body['key'] ?? DEFAULT_SYNC_KEY));

    if ($action === 'status' || ($method === 'GET' && $action === '')) {
        $meta = $storage->getShopMeta($shopKey);
        $auth = $_SESSION['billing_auth'] ?? null;
        $isAuthed = is_array($auth) && !empty($auth['authenticated']) && ($auth['shopKey'] ?? '') === $shopKey;

        jsonResponse([
            'ok' => true,
            'authenticated' => $isAuthed,
            'role' => $isAuthed ? ($auth['role'] ?? 'staff') : null,
            'staffName' => $isAuthed ? ($auth['staffName'] ?? 'Admin') : null,
            'shopKey' => $shopKey,
            'dbDriver' => $storage->getDriver(),
            'meta' => $meta,
        ]);
    }

    if ($method !== 'POST') {
        jsonResponse(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    if ($action === 'login') {
        $pin = trim((string)($body['pin'] ?? ''));
        if ($pin === '') {
            jsonResponse(['ok' => false, 'error' => 'PIN is required.'], 400);
        }

        $match = $storage->verifyLoginPin($shopKey, $pin);
        if (!$match) {
            jsonResponse(['ok' => false, 'error' => 'Incorrect PIN.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['billing_auth'] = [
            'authenticated' => true,
            'role' => $match['role'],
            'staffName' => $match['staffName'],
            'shopKey' => $shopKey,
            'loginAt' => gmdate('c'),
        ];

        $state = $storage->loadShopState($shopKey);

        jsonResponse([
            'ok' => true,
            'role' => $match['role'],
            'staffName' => $match['staffName'],
            'shopKey' => $shopKey,
            'dbDriver' => $storage->getDriver(),
            'revision' => (int)($state['revision'] ?? 1),
            'updatedAt' => (string)($state['updatedAt'] ?? gmdate('c')),
            'data' => $storage->publicStatePayload($state),
        ]);
    }

    if ($action === 'verify_admin') {
        $pin = trim((string)($body['pin'] ?? ''));
        $valid = ($pin !== '') && $storage->verifyAdminPin($shopKey, $pin);
        jsonResponse(['ok' => $valid]);
    }

    if ($action === 'update_password') {
        $auth = $_SESSION['billing_auth'] ?? null;
        $isAdminSession = is_array($auth) && !empty($auth['authenticated']) && ($auth['role'] ?? '') === 'admin' && ($auth['shopKey'] ?? '') === $shopKey;
        $currentPin = trim((string)($body['currentPassword'] ?? ''));

        if (!$isAdminSession && !$storage->verifyAdminPin($shopKey, $currentPin)) {
            jsonResponse(['ok' => false, 'error' => 'Admin authorization required.'], 403);
        }

        $newPass = trim((string)($body['newPassword'] ?? ''));
        if (strlen($newPass) < 4) {
            jsonResponse(['ok' => false, 'error' => 'Password must be at least 4 characters.'], 400);
        }

        $storage->updateAdminPassword($shopKey, $newPass);
        jsonResponse(['ok' => true, 'message' => 'Admin password updated successfully.']);
    }

    if ($action === 'logout') {
        $_SESSION['billing_auth'] = null;
        unset($_SESSION['billing_auth']);
        jsonResponse(['ok' => true]);
    }

    jsonResponse(['ok' => false, 'error' => 'Unknown auth action.'], 400);
} catch (Throwable $e) {
    jsonResponse(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
