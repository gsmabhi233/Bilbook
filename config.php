<?php
/**
 * Billing Hub - Backend Configuration
 *
 * By default, this uses SQLite (stored in data/billing_hub.sqlite) so it works
 * immediately with zero database setup. To use MySQL / MariaDB (e.g. XAMPP),
 * set DB_DRIVER to 'mysql' and configure your MySQL credentials below (or via
 * environment variables).
 */

define('APP_NAME', 'Billing Hub');
define('DEFAULT_SYNC_KEY', 'lamination_hub_kurebhar');
define('DEFAULT_ADMIN_PIN', '1234');

// Database driver: 'sqlite' (zero-config) or 'mysql'
define('DB_DRIVER', getenv('BILLING_DB_DRIVER') ?: 'sqlite');

// SQLite settings
define('SQLITE_PATH', __DIR__ . '/data/billing_hub.sqlite');

// MySQL / MariaDB settings (used when DB_DRIVER === 'mysql')
define('MYSQL_HOST', getenv('BILLING_DB_HOST') ?: '127.0.0.1');
define('MYSQL_PORT', getenv('BILLING_DB_PORT') ?: '3306');
define('MYSQL_DATABASE', getenv('BILLING_DB_NAME') ?: 'billing_hub');
define('MYSQL_USERNAME', getenv('BILLING_DB_USER') ?: 'root');
define('MYSQL_PASSWORD', getenv('BILLING_DB_PASS') ?: '');

// Fallback JSON directory (used automatically if PDO drivers are unavailable)
define('JSON_STORAGE_DIR', __DIR__ . '/data/shops');

// Session settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_name('BILLING_HUB_SID');
    session_start();
}

/**
 * Sanitize shop sync key to safe alphanumeric/underscore/hyphen identifier.
 */
function sanitizeSyncKey(?string $key): string {
    $clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', trim((string)$key));
    if ($clean === '' || $clean === null) {
        return DEFAULT_SYNC_KEY;
    }
    return substr($clean, 0, 80);
}

/**
 * Emit a JSON HTTP response and terminate.
 */
function jsonResponse(array $payload, int $statusCode = 200): void {
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Parse JSON request body safely.
 */
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        jsonResponse(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
    }
    return $decoded;
}

/**
 * Default shop settings matching the frontend schema.
 */
function getDefaultShopSettings(): array {
    return [
        'name' => 'Billing Hub',
        'city' => 'Kurebhar',
        'address' => '',
        'gst' => '',
        'phone' => '',
        'email' => '',
        'instagram' => '',
        'profilePic' => '',
        'staffList' => [],
        'printerSize' => 'A4',
        'receiptLanguage' => 'EN',
        'taxRate' => 0,
        'taxMode' => 'EXCLUSIVE',
        'customTaxRates' => [],
        'upiId' => '',
        'printMethod' => 'browser',
        'darkMode' => false,
        'openingDrawerCash' => 0,
        'enableGstInvoiceNo' => true,
        'gstInvoicePrefix' => 'INV',
        'gstInvoiceFy' => 'AUTO',
        'gstInvoiceSep' => '/',
        'gstInvoiceSeq' => 1,
        'creditNoteSeq' => 1,
        'invoiceTitle' => 'TAX INVOICE',
        'invoiceTheme' => 'classic',
        'invoiceAccentColor' => '#007bff',
        'showLogo' => true,
        'showAddress' => true,
        'showGst' => true,
        'showQr' => true,
        'showStaff' => true,
        'showCustomerDue' => true,
        'showTerms' => true,
        'showFooter' => true,
        'termsAndConditions' => "1. Goods once sold will not be returned without original receipt.\n2. Warranty claims as per manufacturer policy.\n3. Custom printed/laminated items cannot be cancelled once processed.\n4. Subject to local jurisdiction only.",
        'footerGreeting' => 'Thank you for your business! Have a great day! 🙏',
        'googleReviewUrl' => '',
        'autoIncludeReviewWa' => true,
        'posShowImages' => true,
    ];
}

/**
 * Default coupon vouchers for a newly initialized shop.
 */
function getDefaultCoupons(): array {
    return [
        ['code' => 'WELCOME50', 'type' => 'flat', 'val' => 50, 'minOrder' => 250, 'maxDisc' => 50, 'active' => true, 'timesUsed' => 0],
        ['code' => 'FLAT100', 'type' => 'flat', 'val' => 100, 'minOrder' => 500, 'maxDisc' => 100, 'active' => true, 'timesUsed' => 0],
        ['code' => 'FESTIVE10', 'type' => 'percent', 'val' => 10, 'minOrder' => 200, 'maxDisc' => 100, 'active' => true, 'timesUsed' => 0],
    ];
}
