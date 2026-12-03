<?php
require_once __DIR__ . '/../config.php';

class BillingStorage {
    private static ?BillingStorage $instance = null;
    private ?PDO $pdo = null;
    private string $activeDriver = 'json';

    private function __construct() {
        $this->initConnection();
    }

    public static function getInstance(): BillingStorage {
        if (self::$instance === null) {
            self::$instance = new BillingStorage();
        }
        return self::$instance;
    }

    public function getDriver(): string {
        return $this->activeDriver;
    }

    private function ensureDir(string $dir): void {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    private function initConnection(): void {
        $this->ensureDir(__DIR__ . '/../data');

        $preferred = strtolower(DB_DRIVER);
        $availableDrivers = class_exists('PDO') ? PDO::getAvailableDrivers() : [];

        if ($preferred === 'mysql' && in_array('mysql', $availableDrivers, true)) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                    MYSQL_HOST,
                    MYSQL_PORT,
                    MYSQL_DATABASE
                );
                $this->pdo = new PDO($dsn, MYSQL_USERNAME, MYSQL_PASSWORD, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $this->activeDriver = 'mysql';
                $this->createTables();
                return;
            } catch (Throwable $e) {
                error_log('MySQL connection failed, checking fallback: ' . $e->getMessage());
            }
        }

        if (in_array('sqlite', $availableDrivers, true)) {
            try {
                $this->ensureDir(dirname(SQLITE_PATH));
                $this->pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                $this->pdo->exec('PRAGMA journal_mode = WAL;');
                $this->pdo->exec('PRAGMA synchronous = NORMAL;');
                $this->activeDriver = 'sqlite';
                $this->createTables();
                return;
            } catch (Throwable $e) {
                error_log('SQLite connection failed, falling back to JSON store: ' . $e->getMessage());
            }
        }

        $this->ensureDir(JSON_STORAGE_DIR);
        $this->activeDriver = 'json';
    }

    private function createTables(): void {
        if (!$this->pdo) {
            return;
        }

        $isMysql = ($this->activeDriver === 'mysql');
        $textLong = $isMysql ? 'LONGTEXT' : 'TEXT';
        $strKey = $isMysql ? 'VARCHAR(80)' : 'TEXT';
        $strMed = $isMysql ? 'VARCHAR(255)' : 'TEXT';
        $strShort = $isMysql ? 'VARCHAR(120)' : 'TEXT';
        $intCol = $isMysql ? 'INT' : 'INTEGER';
        $bigIntCol = $isMysql ? 'BIGINT' : 'INTEGER';
        $floatCol = $isMysql ? 'DOUBLE' : 'REAL';
        $boolCol = $isMysql ? 'TINYINT(1)' : 'INTEGER';
        $engine = $isMysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $statements = [
            "CREATE TABLE IF NOT EXISTS shops (
                sync_key $strKey NOT NULL PRIMARY KEY,
                admin_password_hash $strMed NOT NULL,
                settings_json $textLong NOT NULL,
                categories_json $textLong NOT NULL,
                deleted_items_json $textLong NOT NULL,
                revision $intCol NOT NULL DEFAULT 1,
                updated_at $strShort NOT NULL
            )$engine",

            "CREATE TABLE IF NOT EXISTS inventory_items (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                name $strMed NOT NULL DEFAULT '',
                barcode $strShort NOT NULL DEFAULT '',
                category $strShort NOT NULL DEFAULT 'General',
                supplier $strMed NOT NULL DEFAULT 'None',
                brand $strShort NOT NULL DEFAULT '',
                unit $strShort NOT NULL DEFAULT 'pcs',
                warranty $strShort NOT NULL DEFAULT '',
                purchase_price $floatCol NOT NULL DEFAULT 0,
                price $floatCol NOT NULL DEFAULT 0,
                reseller_price $floatCol NOT NULL DEFAULT 0,
                stock $floatCol NOT NULL DEFAULT 0,
                image $textLong NULL,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS customers (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                name $strMed NOT NULL DEFAULT '',
                phone $strShort NOT NULL DEFAULT '--',
                dob $strShort NOT NULL DEFAULT '',
                anniversary $strShort NOT NULL DEFAULT '',
                type $strShort NOT NULL DEFAULT 'Customer',
                spent $floatCol NOT NULL DEFAULT 0,
                due $floatCol NOT NULL DEFAULT 0,
                points $floatCol NOT NULL DEFAULT 0,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS suppliers (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                name $strMed NOT NULL DEFAULT '',
                company $strMed NOT NULL DEFAULT '',
                phone $strShort NOT NULL DEFAULT '',
                wa $strShort NOT NULL DEFAULT '',
                email $strMed NOT NULL DEFAULT '',
                tax $strShort NOT NULL DEFAULT '',
                address $textLong NULL,
                state $strShort NOT NULL DEFAULT '',
                total_bought $floatCol NOT NULL DEFAULT 0,
                total_paid $floatCol NOT NULL DEFAULT 0,
                opening_balance $floatCol NOT NULL DEFAULT 0,
                due $floatCol NOT NULL DEFAULT 0,
                terms $strShort NOT NULL DEFAULT 'Cash',
                notes $textLong NULL,
                history_json $textLong NULL,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS sales (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                timestamp_ms $bigIntCol NOT NULL DEFAULT 0,
                date_str $strShort NOT NULL DEFAULT '',
                cust $strMed NOT NULL DEFAULT 'Walk-in',
                cust_id $strKey NULL,
                phone $strShort NOT NULL DEFAULT '--',
                total $floatCol NOT NULL DEFAULT 0,
                tax $floatCol NOT NULL DEFAULT 0,
                due $floatCol NOT NULL DEFAULT 0,
                advance_paid $floatCol NULL,
                pay_mode $strShort NOT NULL DEFAULT 'Cash',
                split_cash $floatCol NOT NULL DEFAULT 0,
                split_upi $floatCol NOT NULL DEFAULT 0,
                cashier $strShort NOT NULL DEFAULT 'Admin',
                returned $boolCol NOT NULL DEFAULT 0,
                is_job_card $boolCol NOT NULL DEFAULT 0,
                is_reseller_order $boolCol NOT NULL DEFAULT 0,
                order_status $strShort NOT NULL DEFAULT 'Pending',
                items_json $textLong NOT NULL,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS expenses (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                cat $strShort NOT NULL DEFAULT 'Other',
                date_str $strShort NOT NULL DEFAULT '',
                description $textLong NULL,
                amt $floatCol NOT NULL DEFAULT 0,
                receipt $textLong NULL,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS quotations (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                date_str $strShort NOT NULL DEFAULT '',
                cust $strMed NOT NULL DEFAULT 'Walk-in',
                phone $strShort NOT NULL DEFAULT '--',
                tax $floatCol NOT NULL DEFAULT 0,
                total $floatCol NOT NULL DEFAULT 0,
                items_json $textLong NOT NULL,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS credit_notes (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                date_str $strShort NOT NULL DEFAULT '',
                sale_id $strKey NOT NULL DEFAULT '',
                cust $strMed NOT NULL DEFAULT '',
                cust_id $strKey NULL,
                phone $strShort NOT NULL DEFAULT '--',
                total_refund $floatCol NOT NULL DEFAULT 0,
                reason $strMed NOT NULL DEFAULT '',
                settlement_mode $strShort NOT NULL DEFAULT '',
                cashier $strShort NOT NULL DEFAULT 'Admin',
                items_json $textLong NOT NULL,
                extra_json $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS held_bills (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                payload_json $textLong NOT NULL,
                PRIMARY KEY (shop_key, id)
            )$engine",

            "CREATE TABLE IF NOT EXISTS coupons (
                shop_key $strKey NOT NULL,
                code $strKey NOT NULL,
                type $strShort NOT NULL DEFAULT 'flat',
                val $floatCol NOT NULL DEFAULT 0,
                min_order $floatCol NOT NULL DEFAULT 0,
                max_disc $floatCol NOT NULL DEFAULT 0,
                active $boolCol NOT NULL DEFAULT 1,
                times_used $intCol NOT NULL DEFAULT 0,
                PRIMARY KEY (shop_key, code)
            )$engine",

            "CREATE TABLE IF NOT EXISTS audit_logs (
                shop_key $strKey NOT NULL,
                id $strKey NOT NULL,
                timestamp_str $strShort NOT NULL DEFAULT '',
                date_str $strShort NOT NULL DEFAULT '',
                time_str $strShort NOT NULL DEFAULT '',
                staff $strShort NOT NULL DEFAULT 'Admin',
                action $strShort NOT NULL DEFAULT '',
                details $textLong NULL,
                PRIMARY KEY (shop_key, id)
            )$engine"
        ];

        foreach ($statements as $sql) {
            $this->pdo->exec($sql);
        }
    }

    private function jsonFilePath(string $shopKey): string {
        return JSON_STORAGE_DIR . '/' . sanitizeSyncKey($shopKey) . '.json';
    }

    private function createDefaultShopRecord(string $shopKey): array {
        $now = gmdate('c');
        return [
            'sync_key' => $shopKey,
            'admin_password_hash' => password_hash(DEFAULT_ADMIN_PIN, PASSWORD_DEFAULT),
            'settings' => getDefaultShopSettings(),
            'inventory' => [],
            'sales' => [],
            'expenses' => [],
            'customers' => [
                ['id' => 1, 'name' => 'Walk-in', 'phone' => '--', 'spent' => 0, 'due' => 0, 'points' => 0]
            ],
            'suppliers' => [],
            'quotations' => [],
            'categories' => ['General'],
            'deletedItems' => [],
            'creditNotes' => [],
            'auditLogs' => [],
            'heldBills' => [],
            'coupons' => getDefaultCoupons(),
            'revision' => 1,
            'updatedAt' => $now,
        ];
    }

    public function ensureShop(string $shopKey): array {
        $shopKey = sanitizeSyncKey($shopKey);

        if ($this->activeDriver === 'json') {
            $path = $this->jsonFilePath($shopKey);
            if (!file_exists($path)) {
                $record = $this->createDefaultShopRecord($shopKey);
                file_put_contents($path, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
                return $record;
            }
            $data = json_decode((string)file_get_contents($path), true);
            if (!is_array($data)) {
                $data = $this->createDefaultShopRecord($shopKey);
            }
            return $data;
        }

        $stmt = $this->pdo->prepare('SELECT * FROM shops WHERE sync_key = ?');
        $stmt->execute([$shopKey]);
        $row = $stmt->fetch();
        if ($row) {
            return $this->loadShopState($shopKey);
        }

        $defaults = $this->createDefaultShopRecord($shopKey);
        $this->pdo->beginTransaction();
        try {
            $insShop = $this->pdo->prepare(
                'INSERT INTO shops (sync_key, admin_password_hash, settings_json, categories_json, deleted_items_json, revision, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insShop->execute([
                $shopKey,
                $defaults['admin_password_hash'],
                json_encode($defaults['settings'], JSON_UNESCAPED_UNICODE),
                json_encode($defaults['categories'], JSON_UNESCAPED_UNICODE),
                json_encode($defaults['deletedItems'], JSON_UNESCAPED_UNICODE),
                1,
                $defaults['updatedAt']
            ]);

            $this->writeShopCollections($shopKey, $defaults);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->loadShopState($shopKey);
    }

    public function getShopMeta(string $shopKey): array {
        $shopKey = sanitizeSyncKey($shopKey);
        $state = $this->ensureShop($shopKey);
        return [
            'revision' => (int)($state['revision'] ?? 1),
            'updatedAt' => (string)($state['updatedAt'] ?? gmdate('c')),
            'shopName' => $state['settings']['name'] ?? 'Billing Hub',
            'city' => $state['settings']['city'] ?? 'Kurebhar',
        ];
    }

    public function loadShopState(string $shopKey): array {
        $shopKey = sanitizeSyncKey($shopKey);

        if ($this->activeDriver === 'json') {
            return $this->ensureShop($shopKey);
        }

        $stmt = $this->pdo->prepare('SELECT * FROM shops WHERE sync_key = ?');
        $stmt->execute([$shopKey]);
        $shop = $stmt->fetch();
        if (!$shop) {
            return $this->ensureShop($shopKey);
        }

        $settings = json_decode((string)$shop['settings_json'], true);
        if (!is_array($settings)) {
            $settings = getDefaultShopSettings();
        }
        $categories = json_decode((string)$shop['categories_json'], true);
        if (!is_array($categories) || count($categories) === 0) {
            $categories = ['General'];
        }
        $deletedItems = json_decode((string)$shop['deleted_items_json'], true);
        if (!is_array($deletedItems)) {
            $deletedItems = [];
        }

        // Inventory
        $invStmt = $this->pdo->prepare('SELECT * FROM inventory_items WHERE shop_key = ?');
        $invStmt->execute([$shopKey]);
        $inventory = [];
        foreach ($invStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $item = array_merge($extra, [
                'id' => $this->normalizeId($r['id']),
                'name' => $r['name'],
                'barcode' => $r['barcode'],
                'category' => $r['category'],
                'supplier' => $r['supplier'],
                'brand' => $r['brand'],
                'unit' => $r['unit'],
                'warranty' => $r['warranty'],
                'purchasePrice' => (float)$r['purchase_price'],
                'price' => (float)$r['price'],
                'resellerPrice' => (float)$r['reseller_price'],
                'stock' => (float)$r['stock'],
                'image' => $r['image'] ?? '',
            ]);
            $inventory[] = $item;
        }

        // Customers
        $custStmt = $this->pdo->prepare('SELECT * FROM customers WHERE shop_key = ?');
        $custStmt->execute([$shopKey]);
        $customers = [];
        foreach ($custStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $c = array_merge($extra, [
                'id' => $this->normalizeId($r['id']),
                'name' => $r['name'],
                'phone' => $r['phone'],
                'dob' => $r['dob'],
                'anniversary' => $r['anniversary'],
                'type' => $r['type'],
                'spent' => (float)$r['spent'],
                'due' => (float)$r['due'],
                'points' => (float)$r['points'],
            ]);
            $customers[] = $c;
        }

        // Suppliers
        $supStmt = $this->pdo->prepare('SELECT * FROM suppliers WHERE shop_key = ?');
        $supStmt->execute([$shopKey]);
        $suppliers = [];
        foreach ($supStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $history = json_decode((string)($r['history_json'] ?? '[]'), true);
            if (!is_array($history)) $history = [];
            $suppliers[] = array_merge($extra, [
                'id' => $this->normalizeId($r['id']),
                'name' => $r['name'],
                'company' => $r['company'],
                'phone' => $r['phone'],
                'wa' => $r['wa'],
                'email' => $r['email'],
                'tax' => $r['tax'],
                'address' => $r['address'] ?? '',
                'state' => $r['state'],
                'totalBought' => (float)$r['total_bought'],
                'totalPaid' => (float)$r['total_paid'],
                'openingBalance' => (float)$r['opening_balance'],
                'due' => (float)$r['due'],
                'terms' => $r['terms'],
                'notes' => $r['notes'] ?? '',
                'history' => $history,
            ]);
        }

        // Sales
        $salesStmt = $this->pdo->prepare('SELECT * FROM sales WHERE shop_key = ? ORDER BY timestamp_ms ASC');
        $salesStmt->execute([$shopKey]);
        $sales = [];
        foreach ($salesStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $items = json_decode((string)$r['items_json'], true);
            if (!is_array($items)) $items = [];
            $sale = array_merge($extra, [
                'id' => (string)$r['id'],
                'timestamp' => (int)$r['timestamp_ms'],
                'date' => $r['date_str'],
                'cust' => $r['cust'],
                'custId' => $r['cust_id'] !== null && $r['cust_id'] !== '' ? $this->normalizeId($r['cust_id']) : null,
                'phone' => $r['phone'],
                'total' => (float)$r['total'],
                'tax' => (float)$r['tax'],
                'due' => (float)$r['due'],
                'payMode' => $r['pay_mode'],
                'splitCash' => (float)$r['split_cash'],
                'splitUpi' => (float)$r['split_upi'],
                'cashier' => $r['cashier'],
                'returned' => ((int)$r['returned']) === 1,
                'isJobCard' => ((int)$r['is_job_card']) === 1,
                'isResellerOrder' => ((int)$r['is_reseller_order']) === 1,
                'orderStatus' => $r['order_status'],
                'items' => $items,
            ]);
            if ($r['advance_paid'] !== null) {
                $sale['advancePaid'] = (float)$r['advance_paid'];
            }
            $sales[] = $sale;
        }

        // Expenses
        $expStmt = $this->pdo->prepare('SELECT * FROM expenses WHERE shop_key = ?');
        $expStmt->execute([$shopKey]);
        $expenses = [];
        foreach ($expStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $expenses[] = array_merge($extra, [
                'id' => $this->normalizeId($r['id']),
                'cat' => $r['cat'],
                'date' => $r['date_str'],
                'desc' => $r['description'] ?? '',
                'amt' => (float)$r['amt'],
                'receipt' => $r['receipt'] ?? '',
            ]);
        }

        // Quotations
        $qStmt = $this->pdo->prepare('SELECT * FROM quotations WHERE shop_key = ?');
        $qStmt->execute([$shopKey]);
        $quotations = [];
        foreach ($qStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $items = json_decode((string)$r['items_json'], true);
            if (!is_array($items)) $items = [];
            $quotations[] = array_merge($extra, [
                'id' => (string)$r['id'],
                'date' => $r['date_str'],
                'cust' => $r['cust'],
                'phone' => $r['phone'],
                'tax' => (float)$r['tax'],
                'total' => (float)$r['total'],
                'items' => $items,
            ]);
        }

        // Credit Notes
        $cnStmt = $this->pdo->prepare('SELECT * FROM credit_notes WHERE shop_key = ?');
        $cnStmt->execute([$shopKey]);
        $creditNotes = [];
        foreach ($cnStmt->fetchAll() as $r) {
            $extra = json_decode((string)($r['extra_json'] ?? '{}'), true);
            if (!is_array($extra)) $extra = [];
            $items = json_decode((string)$r['items_json'], true);
            if (!is_array($items)) $items = [];
            $creditNotes[] = array_merge($extra, [
                'id' => (string)$r['id'],
                'date' => $r['date_str'],
                'saleId' => (string)$r['sale_id'],
                'cust' => $r['cust'],
                'custId' => $r['cust_id'] !== null && $r['cust_id'] !== '' ? $this->normalizeId($r['cust_id']) : null,
                'phone' => $r['phone'],
                'totalRefund' => (float)$r['total_refund'],
                'reason' => $r['reason'],
                'settlementMode' => $r['settlement_mode'],
                'cashier' => $r['cashier'],
                'items' => $items,
            ]);
        }

        // Held Bills
        $hbStmt = $this->pdo->prepare('SELECT * FROM held_bills WHERE shop_key = ?');
        $hbStmt->execute([$shopKey]);
        $heldBills = [];
        foreach ($hbStmt->fetchAll() as $r) {
            $hb = json_decode((string)$r['payload_json'], true);
            if (is_array($hb)) {
                $heldBills[] = $hb;
            }
        }

        // Coupons
        $cpStmt = $this->pdo->prepare('SELECT * FROM coupons WHERE shop_key = ?');
        $cpStmt->execute([$shopKey]);
        $coupons = [];
        foreach ($cpStmt->fetchAll() as $r) {
            $coupons[] = [
                'code' => $r['code'],
                'type' => $r['type'],
                'val' => (float)$r['val'],
                'minOrder' => (float)$r['min_order'],
                'maxDisc' => (float)$r['max_disc'],
                'active' => ((int)$r['active']) === 1,
                'timesUsed' => (int)$r['times_used'],
            ];
        }

        // Audit Logs
        $alStmt = $this->pdo->prepare('SELECT * FROM audit_logs WHERE shop_key = ?');
        $alStmt->execute([$shopKey]);
        $auditLogs = [];
        foreach ($alStmt->fetchAll() as $r) {
            $auditLogs[] = [
                'id' => $r['id'],
                'timestamp' => $r['timestamp_str'],
                'dateStr' => $r['date_str'],
                'timeStr' => $r['time_str'],
                'staff' => $r['staff'],
                'action' => $r['action'],
                'details' => $r['details'] ?? '',
            ];
        }

        return [
            'sync_key' => $shopKey,
            'admin_password_hash' => $shop['admin_password_hash'],
            'settings' => $settings,
            'inventory' => $inventory,
            'sales' => $sales,
            'expenses' => $expenses,
            'customers' => $customers,
            'suppliers' => $suppliers,
            'quotations' => $quotations,
            'categories' => $categories,
            'deletedItems' => $deletedItems,
            'creditNotes' => $creditNotes,
            'auditLogs' => $auditLogs,
            'heldBills' => $heldBills,
            'coupons' => $coupons,
            'revision' => (int)$shop['revision'],
            'updatedAt' => (string)$shop['updated_at'],
        ];
    }

    public function saveShopState(string $shopKey, array $payload, ?int $clientRevision = null, bool $forceOverwrite = false): array {
        $shopKey = sanitizeSyncKey($shopKey);
        $current = $this->ensureShop($shopKey);
        $serverRevision = (int)($current['revision'] ?? 1);
        $now = gmdate('c');

        $shouldMerge = (!$forceOverwrite && $clientRevision !== null && $clientRevision > 0 && $clientRevision < $serverRevision);

        $incomingDeleted = array_map('strval', is_array($payload['deletedItems'] ?? null) ? $payload['deletedItems'] : []);
        $serverDeleted = array_map('strval', is_array($current['deletedItems'] ?? null) ? $current['deletedItems'] : []);
        $deletedItems = array_values(array_unique(array_merge($serverDeleted, $incomingDeleted)));

        if ($forceOverwrite) {
            $deletedItems = array_values(array_unique($incomingDeleted));
        }

        $deletedMap = array_flip($deletedItems);

        $filterDeleted = static function (array $items, string $idField = 'id') use ($deletedMap): array {
            $out = [];
            foreach ($items as $item) {
                if (!is_array($item)) continue;
                $id = (string)($item[$idField] ?? '');
                if ($id !== '' && isset($deletedMap[$id])) {
                    continue;
                }
                $out[] = $item;
            }
            return $out;
        };

        $mergeByKey = static function (array $baseArr, array $incomingArr, string $keyField = 'id') use ($deletedMap): array {
            $indexed = [];
            $order = [];
            foreach ($baseArr as $item) {
                if (!is_array($item)) continue;
                $k = (string)($item[$keyField] ?? '');
                if ($k === '' || isset($deletedMap[$k])) continue;
                $indexed[$k] = $item;
                $order[] = $k;
            }
            foreach ($incomingArr as $item) {
                if (!is_array($item)) continue;
                $k = (string)($item[$keyField] ?? '');
                if ($k === '' || isset($deletedMap[$k])) continue;
                if (!isset($indexed[$k])) {
                    $order[] = $k;
                }
                $indexed[$k] = $item;
            }
            $result = [];
            foreach ($order as $k) {
                if (isset($indexed[$k])) {
                    $result[] = $indexed[$k];
                }
            }
            return $result;
        };

        $incomingSettings = is_array($payload['settings'] ?? null) ? $payload['settings'] : [];
        $mergedSettings = array_merge($current['settings'] ?? getDefaultShopSettings(), $incomingSettings);

        $incomingCategories = is_array($payload['categories'] ?? null) ? $payload['categories'] : [];
        if ($shouldMerge) {
            $mergedCategories = array_values(array_unique(array_merge($current['categories'] ?? ['General'], $incomingCategories)));
        } else {
            $mergedCategories = count($incomingCategories) > 0 ? array_values(array_unique($incomingCategories)) : ($current['categories'] ?? ['General']);
        }
        if (!in_array('General', $mergedCategories, true)) {
            array_unshift($mergedCategories, 'General');
        }

        $pickList = function (string $field, string $keyField = 'id') use ($payload, $current, $shouldMerge, $mergeByKey, $filterDeleted): array {
            $incoming = is_array($payload[$field] ?? null) ? $payload[$field] : null;
            if ($incoming === null) {
                return $filterDeleted($current[$field] ?? [], $keyField);
            }
            if ($shouldMerge) {
                return $mergeByKey($current[$field] ?? [], $incoming, $keyField);
            }
            return $filterDeleted($incoming, $keyField);
        };

        $newState = [
            'sync_key' => $shopKey,
            'admin_password_hash' => $current['admin_password_hash'],
            'settings' => $mergedSettings,
            'categories' => $mergedCategories,
            'deletedItems' => $deletedItems,
            'inventory' => $pickList('inventory', 'id'),
            'customers' => $pickList('customers', 'id'),
            'suppliers' => $pickList('suppliers', 'id'),
            'sales' => $pickList('sales', 'id'),
            'expenses' => $pickList('expenses', 'id'),
            'quotations' => $pickList('quotations', 'id'),
            'creditNotes' => $pickList('creditNotes', 'id'),
            'auditLogs' => $pickList('auditLogs', 'id'),
            'heldBills' => $pickList('heldBills', 'id'),
            'coupons' => $pickList('coupons', 'code'),
            'revision' => $serverRevision + 1,
            'updatedAt' => $now,
        ];

        // Allow updating admin password hash if provided during backup restore
        if ($forceOverwrite && isset($payload['pass']) && is_string($payload['pass']) && trim($payload['pass']) !== '') {
            $newState['admin_password_hash'] = password_hash(trim($payload['pass']), PASSWORD_DEFAULT);
        }

        // Ensure Walk-in customer exists
        $hasWalkIn = false;
        foreach ($newState['customers'] as $cust) {
            if ((string)($cust['id'] ?? '') === '1') {
                $hasWalkIn = true;
                break;
            }
        }
        if (!$hasWalkIn && !isset($deletedMap['1'])) {
            array_unshift($newState['customers'], ['id' => 1, 'name' => 'Walk-in', 'phone' => '--', 'spent' => 0, 'due' => 0, 'points' => 0]);
        }

        if ($this->activeDriver === 'json') {
            file_put_contents(
                $this->jsonFilePath($shopKey),
                json_encode($newState, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                LOCK_EX
            );
            return $newState;
        }

        $this->pdo->beginTransaction();
        try {
            $updShop = $this->pdo->prepare(
                'UPDATE shops SET admin_password_hash = ?, settings_json = ?, categories_json = ?, deleted_items_json = ?, revision = ?, updated_at = ? WHERE sync_key = ?'
            );
            $updShop->execute([
                $newState['admin_password_hash'],
                json_encode($newState['settings'], JSON_UNESCAPED_UNICODE),
                json_encode($newState['categories'], JSON_UNESCAPED_UNICODE),
                json_encode($newState['deletedItems'], JSON_UNESCAPED_UNICODE),
                $newState['revision'],
                $newState['updatedAt'],
                $shopKey
            ]);

            $this->clearShopCollections($shopKey);
            $this->writeShopCollections($shopKey, $newState);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $newState;
    }

    private function clearShopCollections(string $shopKey): void {
        $tables = [
            'inventory_items',
            'customers',
            'suppliers',
            'sales',
            'expenses',
            'quotations',
            'credit_notes',
            'held_bills',
            'coupons',
            'audit_logs',
        ];
        foreach ($tables as $t) {
            $stmt = $this->pdo->prepare("DELETE FROM $t WHERE shop_key = ?");
            $stmt->execute([$shopKey]);
        }
    }

    private function writeShopCollections(string $shopKey, array $state): void {
        // Inventory
        $invStmt = $this->pdo->prepare(
            'INSERT INTO inventory_items (shop_key, id, name, barcode, category, supplier, brand, unit, warranty, purchase_price, price, reseller_price, stock, image, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['inventory'] as $item) {
            if (!is_array($item)) continue;
            $id = (string)($item['id'] ?? uniqid('inv_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','name','barcode','category','supplier','brand','unit','warranty','purchasePrice','price','resellerPrice','stock','image'];
            $extra = array_diff_key($item, array_flip($known));
            $invStmt->execute([
                $shopKey,
                $id,
                (string)($item['name'] ?? ''),
                (string)($item['barcode'] ?? ''),
                (string)($item['category'] ?? 'General'),
                (string)($item['supplier'] ?? 'None'),
                (string)($item['brand'] ?? ''),
                (string)($item['unit'] ?? 'pcs'),
                (string)($item['warranty'] ?? ''),
                (float)($item['purchasePrice'] ?? 0),
                (float)($item['price'] ?? 0),
                (float)($item['resellerPrice'] ?? ($item['price'] ?? 0)),
                (float)($item['stock'] ?? 0),
                (string)($item['image'] ?? ''),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Customers
        $custStmt = $this->pdo->prepare(
            'INSERT INTO customers (shop_key, id, name, phone, dob, anniversary, type, spent, due, points, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['customers'] as $c) {
            if (!is_array($c)) continue;
            $id = (string)($c['id'] ?? uniqid('cust_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','name','phone','dob','anniversary','type','spent','due','points'];
            $extra = array_diff_key($c, array_flip($known));
            $custStmt->execute([
                $shopKey,
                $id,
                (string)($c['name'] ?? ''),
                (string)($c['phone'] ?? '--'),
                (string)($c['dob'] ?? ''),
                (string)($c['anniversary'] ?? ''),
                (string)($c['type'] ?? 'Customer'),
                (float)($c['spent'] ?? 0),
                (float)($c['due'] ?? 0),
                (float)($c['points'] ?? 0),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Suppliers
        $supStmt = $this->pdo->prepare(
            'INSERT INTO suppliers (shop_key, id, name, company, phone, wa, email, tax, address, state, total_bought, total_paid, opening_balance, due, terms, notes, history_json, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['suppliers'] as $s) {
            if (!is_array($s)) continue;
            $id = (string)($s['id'] ?? uniqid('sup_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','name','company','phone','wa','email','tax','address','state','totalBought','totalPaid','openingBalance','due','terms','notes','history'];
            $extra = array_diff_key($s, array_flip($known));
            $supStmt->execute([
                $shopKey,
                $id,
                (string)($s['name'] ?? ''),
                (string)($s['company'] ?? ''),
                (string)($s['phone'] ?? ''),
                (string)($s['wa'] ?? ''),
                (string)($s['email'] ?? ''),
                (string)($s['tax'] ?? ''),
                (string)($s['address'] ?? ''),
                (string)($s['state'] ?? ''),
                (float)($s['totalBought'] ?? 0),
                (float)($s['totalPaid'] ?? 0),
                (float)($s['openingBalance'] ?? 0),
                (float)($s['due'] ?? 0),
                (string)($s['terms'] ?? 'Cash'),
                (string)($s['notes'] ?? ''),
                json_encode($s['history'] ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Sales
        $salesStmt = $this->pdo->prepare(
            'INSERT INTO sales (shop_key, id, timestamp_ms, date_str, cust, cust_id, phone, total, tax, due, advance_paid, pay_mode, split_cash, split_upi, cashier, returned, is_job_card, is_reseller_order, order_status, items_json, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['sales'] as $s) {
            if (!is_array($s)) continue;
            $id = (string)($s['id'] ?? uniqid('sale_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','timestamp','date','cust','custId','phone','total','tax','due','advancePaid','payMode','splitCash','splitUpi','cashier','returned','isJobCard','isResellerOrder','orderStatus','items'];
            $extra = array_diff_key($s, array_flip($known));
            $salesStmt->execute([
                $shopKey,
                $id,
                (int)($s['timestamp'] ?? 0),
                (string)($s['date'] ?? ''),
                (string)($s['cust'] ?? 'Walk-in'),
                isset($s['custId']) && $s['custId'] !== null ? (string)$s['custId'] : null,
                (string)($s['phone'] ?? '--'),
                (float)($s['total'] ?? 0),
                (float)($s['tax'] ?? 0),
                (float)($s['due'] ?? 0),
                array_key_exists('advancePaid', $s) && $s['advancePaid'] !== null ? (float)$s['advancePaid'] : null,
                (string)($s['payMode'] ?? 'Cash'),
                (float)($s['splitCash'] ?? 0),
                (float)($s['splitUpi'] ?? 0),
                (string)($s['cashier'] ?? 'Admin'),
                !empty($s['returned']) ? 1 : 0,
                !empty($s['isJobCard']) ? 1 : 0,
                !empty($s['isResellerOrder']) ? 1 : 0,
                (string)($s['orderStatus'] ?? 'Pending'),
                json_encode($s['items'] ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Expenses
        $expStmt = $this->pdo->prepare(
            'INSERT INTO expenses (shop_key, id, cat, date_str, description, amt, receipt, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['expenses'] as $e) {
            if (!is_array($e)) continue;
            $id = (string)($e['id'] ?? uniqid('exp_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','cat','date','desc','amt','receipt'];
            $extra = array_diff_key($e, array_flip($known));
            $expStmt->execute([
                $shopKey,
                $id,
                (string)($e['cat'] ?? 'Other'),
                (string)($e['date'] ?? ''),
                (string)($e['desc'] ?? ''),
                (float)($e['amt'] ?? 0),
                (string)($e['receipt'] ?? ''),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Quotations
        $qStmt = $this->pdo->prepare(
            'INSERT INTO quotations (shop_key, id, date_str, cust, phone, tax, total, items_json, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['quotations'] as $q) {
            if (!is_array($q)) continue;
            $id = (string)($q['id'] ?? uniqid('qt_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','date','cust','phone','tax','total','items'];
            $extra = array_diff_key($q, array_flip($known));
            $qStmt->execute([
                $shopKey,
                $id,
                (string)($q['date'] ?? ''),
                (string)($q['cust'] ?? 'Walk-in'),
                (string)($q['phone'] ?? '--'),
                (float)($q['tax'] ?? 0),
                (float)($q['total'] ?? 0),
                json_encode($q['items'] ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Credit Notes
        $cnStmt = $this->pdo->prepare(
            'INSERT INTO credit_notes (shop_key, id, date_str, sale_id, cust, cust_id, phone, total_refund, reason, settlement_mode, cashier, items_json, extra_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['creditNotes'] as $cn) {
            if (!is_array($cn)) continue;
            $id = (string)($cn['id'] ?? uniqid('cn_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $known = ['id','date','saleId','cust','custId','phone','totalRefund','reason','settlementMode','cashier','items'];
            $extra = array_diff_key($cn, array_flip($known));
            $cnStmt->execute([
                $shopKey,
                $id,
                (string)($cn['date'] ?? ''),
                (string)($cn['saleId'] ?? ''),
                (string)($cn['cust'] ?? ''),
                isset($cn['custId']) && $cn['custId'] !== null ? (string)$cn['custId'] : null,
                (string)($cn['phone'] ?? '--'),
                (float)($cn['totalRefund'] ?? 0),
                (string)($cn['reason'] ?? ''),
                (string)($cn['settlementMode'] ?? ''),
                (string)($cn['cashier'] ?? 'Admin'),
                json_encode($cn['items'] ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($extra, JSON_UNESCAPED_UNICODE),
            ]);
        }

        // Held Bills
        $hbStmt = $this->pdo->prepare('INSERT INTO held_bills (shop_key, id, payload_json) VALUES (?, ?, ?)');
        $seen = [];
        foreach ($state['heldBills'] as $hb) {
            if (!is_array($hb)) continue;
            $id = (string)($hb['id'] ?? uniqid('hb_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $hbStmt->execute([$shopKey, $id, json_encode($hb, JSON_UNESCAPED_UNICODE)]);
        }

        // Coupons
        $cpStmt = $this->pdo->prepare(
            'INSERT INTO coupons (shop_key, code, type, val, min_order, max_disc, active, times_used) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seen = [];
        foreach ($state['coupons'] as $cp) {
            if (!is_array($cp)) continue;
            $code = strtoupper(trim((string)($cp['code'] ?? '')));
            if ($code === '' || isset($seen[$code])) continue;
            $seen[$code] = true;
            $cpStmt->execute([
                $shopKey,
                $code,
                (string)($cp['type'] ?? 'flat'),
                (float)($cp['val'] ?? 0),
                (float)($cp['minOrder'] ?? 0),
                (float)($cp['maxDisc'] ?? 0),
                !empty($cp['active']) ? 1 : 0,
                (int)($cp['timesUsed'] ?? 0),
            ]);
        }

        // Audit Logs (keep most recent 600)
        $alStmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (shop_key, id, timestamp_str, date_str, time_str, staff, action, details) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $logs = array_slice($state['auditLogs'], 0, 600);
        $seen = [];
        foreach ($logs as $al) {
            if (!is_array($al)) continue;
            $id = (string)($al['id'] ?? uniqid('log_', true));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $alStmt->execute([
                $shopKey,
                $id,
                (string)($al['timestamp'] ?? ''),
                (string)($al['dateStr'] ?? ''),
                (string)($al['timeStr'] ?? ''),
                (string)($al['staff'] ?? 'Admin'),
                (string)($al['action'] ?? ''),
                (string)($al['details'] ?? ''),
            ]);
        }
    }

    public function verifyAdminPin(string $shopKey, string $pin): bool {
        $shopKey = sanitizeSyncKey($shopKey);
        $state = $this->ensureShop($shopKey);
        $hash = (string)($state['admin_password_hash'] ?? '');
        if ($hash !== '' && password_verify($pin, $hash)) {
            return true;
        }
        return false;
    }

    public function verifyLoginPin(string $shopKey, string $pin): ?array {
        $shopKey = sanitizeSyncKey($shopKey);
        $pin = trim($pin);
        if ($pin === '') {
            return null;
        }

        $state = $this->ensureShop($shopKey);
        $hash = (string)($state['admin_password_hash'] ?? '');
        if ($hash !== '' && password_verify($pin, $hash)) {
            return ['role' => 'admin', 'staffName' => 'Admin'];
        }

        $staffList = $state['settings']['staffList'] ?? [];
        if (is_array($staffList)) {
            foreach ($staffList as $staff) {
                if (isset($staff['pin']) && hash_equals((string)$staff['pin'], $pin)) {
                    return [
                        'role' => 'staff',
                        'staffName' => (string)($staff['name'] ?? 'Staff'),
                    ];
                }
            }
        }

        return null;
    }

    public function updateAdminPassword(string $shopKey, string $newPassword): bool {
        $shopKey = sanitizeSyncKey($shopKey);
        $this->ensureShop($shopKey);
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        if ($this->activeDriver === 'json') {
            $state = $this->ensureShop($shopKey);
            $state['admin_password_hash'] = $newHash;
            $state['revision'] = ((int)($state['revision'] ?? 1)) + 1;
            $state['updatedAt'] = gmdate('c');
            file_put_contents(
                $this->jsonFilePath($shopKey),
                json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                LOCK_EX
            );
            return true;
        }

        $stmt = $this->pdo->prepare('UPDATE shops SET admin_password_hash = ?, revision = revision + 1, updated_at = ? WHERE sync_key = ?');
        return $stmt->execute([$newHash, gmdate('c'), $shopKey]);
    }

    public function publicStatePayload(array $state): array {
        return [
            'settings' => $state['settings'] ?? getDefaultShopSettings(),
            'inventory' => $state['inventory'] ?? [],
            'sales' => $state['sales'] ?? [],
            'expenses' => $state['expenses'] ?? [],
            'customers' => $state['customers'] ?? [],
            'suppliers' => $state['suppliers'] ?? [],
            'quotations' => $state['quotations'] ?? [],
            'categories' => $state['categories'] ?? ['General'],
            'deletedItems' => $state['deletedItems'] ?? [],
            'creditNotes' => $state['creditNotes'] ?? [],
            'auditLogs' => $state['auditLogs'] ?? [],
            'heldBills' => $state['heldBills'] ?? [],
            'coupons' => $state['coupons'] ?? getDefaultCoupons(),
        ];
    }

    private function normalizeId($id) {
        $str = (string)$id;
        if (ctype_digit($str) && strlen($str) <= 12) {
            return (int)$str;
        }
        return $str;
    }
}
