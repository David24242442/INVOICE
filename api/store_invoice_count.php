<?php
// api/store_invoice_count.php - Get daily invoice count + sync status for a SINGLE store (READ ONLY on store/central DBs)
error_reporting(0);
ini_set('display_errors', 0);
require_once __DIR__ . '/../connection.php';
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
require_once __DIR__ . '/../sync/links.php';

header('Content-Type: application/json');

$storeCode = isset($_GET['store_code']) ? $_GET['store_code'] : '';
$date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])
    ? $_GET['date']
    : date('Y-m-d');
$useCache = isset($_GET['use_cache']) && $_GET['use_cache'] === 'true';
$skipStore = isset($_GET['skip_store']) && $_GET['skip_store'] === '1';
$skipCentral = isset($_GET['skip_central']) && $_GET['skip_central'] === '1';

if (!isset($links[$storeCode])) {
    echo json_encode(['error' => 'Invalid store']);
    exit;
}

$dateStart = $date . ' 00:00:00';
$dateEnd = date('Y-m-d 00:00:00', strtotime($date . ' +1 day'));

// Ensure local Server 20 cache columns exist at most ONCE (not on every request!)
$schemaFlag = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pos_invoice_cache_schema_v2.flag';
if (!is_file($schemaFlag)) {
    $alters = [
        "ALTER TABLE invoice_cache ADD COLUMN central_count INT DEFAULT 0 AFTER invoice_count",
        "ALTER TABLE invoice_cache ADD COLUMN store_alerts INT DEFAULT 0 AFTER central_count, ADD COLUMN central_alerts INT DEFAULT 0 AFTER store_alerts",
        "ALTER TABLE invoice_cache ADD COLUMN count_manager INT DEFAULT 0 AFTER central_alerts",
        "ALTER TABLE invoice_cache ADD COLUMN central_manager INT DEFAULT 0 AFTER count_manager",
        "ALTER TABLE invoice_cache ADD COLUMN last_alert_time DATETIME AFTER last_entry_time",
        "ALTER TABLE invoice_cache ADD COLUMN last_manager_time DATETIME AFTER last_alert_time",
        "ALTER TABLE invoice_cache ADD COLUMN last_sync_time DATETIME NULL AFTER last_manager_time"
    ];
    foreach ($alters as $ddl) {
        try {
            $bdd->exec($ddl);
        } catch (PDOException $e) {
            // Column already exists
        }
    }
    @file_put_contents($schemaFlag, '1');
}

// Helper to compute behind/ahead flags from last_sync and daily count
function computeSyncFlags($lastSync, $date, $dailyCount) {
    $isBehind = true;
    $daysBehind = 999;
    $isAhead = false;

    if ($lastSync) {
        $syncDate = substr($lastSync, 0, 10);
        $diffTime = abs(strtotime($date) - strtotime($syncDate));
        $days = (int)floor($diffTime / 86400);
        $isAhead = ($syncDate > $date);

        if ($syncDate >= $date) {
            $isBehind = false;
            $daysBehind = 0;
        } else {
            $isBehind = true;
            $daysBehind = $days;
        }
    }

    if ($dailyCount > 0) {
        $isBehind = false;
        $daysBehind = 0;
    }

    return [$isBehind, $daysBehind, $isAhead];
}

// 1. Check local Server 20 Cache first if requested
if ($useCache) {
    try {
        $stmt = $bdd->prepare("
            SELECT invoice_count, central_count, store_alerts, central_alerts,
                   count_manager, central_manager, last_entry_time, last_alert_time,
                   last_manager_time, last_sync_time
            FROM invoice_cache
            WHERE store_code = ? AND invoice_date = ?
        ");
        $stmt->execute([$storeCode, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $count = (int)$row['invoice_count'];
            $lastSync = !empty($row['last_sync_time']) ? $row['last_sync_time'] : $row['last_entry_time'];
            list($isBehind, $daysBehind, $isAhead) = computeSyncFlags($lastSync, $date, $count);

            echo json_encode([$storeCode => [
                'count' => $count,
                'central_count' => (int)$row['central_count'],
                'store_alerts' => (int)$row['store_alerts'],
                'central_alerts' => (int)$row['central_alerts'],
                'count_manager' => (int)($row['count_manager'] ?? 0),
                'central_manager' => (int)($row['central_manager'] ?? 0),
                'last_entry' => $row['last_entry_time'],
                'last_alert' => $row['last_alert_time'],
                'last_manager' => $row['last_manager_time'],
                'last_sync' => $lastSync,
                'is_behind' => $isBehind,
                'days_behind' => $daysBehind,
                'is_ahead' => $isAhead
            ]]);
            exit;
        }
    } catch (PDOException $e) {
        // Fall through to live query
    }
}

$ip = $links[$storeCode][0];
$result = [
    'count' => 0,
    'central_count' => 0,
    'store_alerts' => 0,
    'central_alerts' => 0,
    'count_manager' => 0,
    'central_manager' => 0,
    'last_entry' => null,
    'last_alert' => null,
    'last_manager' => null,
    'last_sync' => null,
    'is_behind' => true,
    'days_behind' => 999,
    'is_ahead' => false,
    'error' => null
];

// 2. Fetch fresh counts + last_sync from store in ONE connection (READ ONLY, sargable range queries)
$count = 0;
$storeAlerts = 0;
$countManager = 0;
$lastEntry = null;
$lastAlert = null;
$lastManager = null;
$lastSync = null;

if (!$skipStore) {
try {
    $storeDb = new PDO(
        "mysql:host={$ip};dbname=inv;charset=utf8",
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 3
        ]
    );

    // Daily invoice count & last entry (range query allows index use on entry_time)
    $stmt = $storeDb->prepare("
        SELECT COUNT(DISTINCT invno) AS count, MAX(entry_time) AS last_entry
        FROM invoices
        WHERE entry_time >= ? AND entry_time < ?
    ");
    $stmt->execute([$dateStart, $dateEnd]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $count = $row ? (int)$row['count'] : 0;
    $lastEntry = $row ? $row['last_entry'] : null;

    // Overall latest sync timestamp on this store (replaces separate store_sync_status.php connection!)
    $stmtMax = $storeDb->query("SELECT MAX(entry_time) AS last_sync FROM invoices");
    $rowMax = $stmtMax->fetch(PDO::FETCH_ASSOC);
    $lastSync = ($rowMax && $rowMax['last_sync']) ? $rowMax['last_sync'] : $lastEntry;

    // Store alerts
    $stmtA = $storeDb->prepare("
        SELECT COUNT(DISTINCT a_id) AS count, MAX(a_entrytime) AS last_alert
        FROM alerts
        WHERE a_entrytime >= ? AND a_entrytime < ?
    ");
    $stmtA->execute([$dateStart, $dateEnd]);
    $rowA = $stmtA->fetch(PDO::FETCH_ASSOC);
    $storeAlerts = $rowA ? (int)$rowA['count'] : 0;
    $lastAlert = $rowA ? $rowA['last_alert'] : null;

    // Manager handover count
    try {
        $stmtM = $storeDb->prepare("
            SELECT COUNT(DISTINCT invno) AS count, MAX(entry_time) AS last_manager
            FROM invoices_manager
            WHERE entry_time >= ? AND entry_time < ?
        ");
        $stmtM->execute([$dateStart, $dateEnd]);
        $rowM = $stmtM->fetch(PDO::FETCH_ASSOC);
        $countManager = $rowM ? (int)$rowM['count'] : 0;
        $lastManager = $rowM ? $rowM['last_manager'] : null;
    } catch (PDOException $e) {
        $countManager = 0;
        $lastManager = null;
    }

} catch (PDOException $e) {
    $result['error'] = 'Store connection failed';
    $countManager = 0;
}
} else {
    $result['error'] = 'Store offline';
}

// 3. Central counts: either use pre-fetched values, leave pending (when skip_central=1 without cc), or query Server 17 (READ ONLY)
$hasProvidedCentral = isset($_GET['cc']);
$centralCount = $hasProvidedCentral ? (int)$_GET['cc'] : null;
$centralAlerts = isset($_GET['ca']) ? (int)$_GET['ca'] : ($hasProvidedCentral ? 0 : null);
$centralManager = isset($_GET['cm']) ? (int)$_GET['cm'] : ($hasProvidedCentral ? 0 : null);

if (!$skipCentral) {
    $centralCount = 0;
    $centralAlerts = 0;
    $centralManager = 0;
    try {
        $centralDb = new PDO(
            "mysql:host=192.168.0.17;dbname=invcentral;charset=utf8",
            'misaccount',
            'Inv@Central@2024',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 4
            ]
        );

        $stmtC = $centralDb->prepare("
            SELECT COUNT(DISTINCT invno)
            FROM invoices
            WHERE store_code = ? AND entry_time >= ? AND entry_time < ?
        ");
        $stmtC->execute([$storeCode, $dateStart, $dateEnd]);
        $centralCount = (int)$stmtC->fetchColumn();

        $stmtCA = $centralDb->prepare("
            SELECT COUNT(DISTINCT a_id)
            FROM alerts
            WHERE a_store_code = ? AND a_entrytime >= ? AND a_entrytime < ?
        ");
        $stmtCA->execute([$storeCode, $dateStart, $dateEnd]);
        $centralAlerts = (int)$stmtCA->fetchColumn();

        try {
            $stmtCM = $centralDb->prepare("
                SELECT COUNT(DISTINCT invno)
                FROM invoices_manager
                WHERE store_code = ? AND entry_time >= ? AND entry_time < ?
            ");
            $stmtCM->execute([$storeCode, $dateStart, $dateEnd]);
            $centralManager = (int)$stmtCM->fetchColumn();
        } catch (PDOException $e) {
            $centralManager = 0;
        }
    } catch (PDOException $e) {
        $centralManager = 0;
    }
}

list($isBehind, $daysBehind, $isAhead) = computeSyncFlags($lastSync, $date, $count);

$result['count'] = $count;
$result['central_count'] = $centralCount;
$result['store_alerts'] = $storeAlerts;
$result['central_alerts'] = $centralAlerts;
$result['count_manager'] = $countManager;
$result['central_manager'] = $centralManager;
$result['last_entry'] = $lastEntry;
$result['last_alert'] = $lastAlert;
$result['last_manager'] = $lastManager;
$result['last_sync'] = $lastSync;
$result['is_behind'] = $isBehind;
$result['days_behind'] = $daysBehind;
$result['is_ahead'] = $isAhead;

// 4. Update local Server 20 cache (Inv_dashboard only — never touches store/central DBs)
try {
    if ($skipCentral && !$hasProvidedCentral) {
        // Store-only update: preserve any existing central counts in local cache
        $cacheStmt = $bdd->prepare("
            INSERT INTO invoice_cache (
                store_code, invoice_date, invoice_count,
                store_alerts, count_manager,
                last_entry_time, last_alert_time, last_manager_time, last_sync_time, fetched_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                invoice_count = VALUES(invoice_count),
                store_alerts = VALUES(store_alerts),
                count_manager = VALUES(count_manager),
                last_entry_time = VALUES(last_entry_time),
                last_alert_time = VALUES(last_alert_time),
                last_manager_time = VALUES(last_manager_time),
                last_sync_time = VALUES(last_sync_time),
                fetched_at = VALUES(fetched_at)
        ");
        $cacheStmt->execute([
            $storeCode, $date, $count,
            $storeAlerts, $countManager,
            $lastEntry, $lastAlert, $lastManager, $lastSync
        ]);
    } else {
        $cacheStmt = $bdd->prepare("
            INSERT INTO invoice_cache (
                store_code, invoice_date, invoice_count, central_count,
                store_alerts, central_alerts, count_manager, central_manager,
                last_entry_time, last_alert_time, last_manager_time, last_sync_time, fetched_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                invoice_count = VALUES(invoice_count),
                central_count = VALUES(central_count),
                store_alerts = VALUES(store_alerts),
                central_alerts = VALUES(central_alerts),
                count_manager = VALUES(count_manager),
                central_manager = VALUES(central_manager),
                last_entry_time = VALUES(last_entry_time),
                last_alert_time = VALUES(last_alert_time),
                last_manager_time = VALUES(last_manager_time),
                last_sync_time = VALUES(last_sync_time),
                fetched_at = VALUES(fetched_at)
        ");
        $cacheStmt->execute([
            $storeCode, $date, $count, (int)$centralCount,
            $storeAlerts, (int)$centralAlerts, $countManager, (int)$centralManager,
            $lastEntry, $lastAlert, $lastManager, $lastSync
        ]);
    }
} catch (PDOException $e) {}

echo json_encode([$storeCode => $result]);
