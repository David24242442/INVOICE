<?php
// api/bulk_cache.php - Return ALL stores' cached counts + sync status from Server 20 in ONE query
error_reporting(0);
ini_set('display_errors', 0);
require_once __DIR__ . '/../connection.php';
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
require_once __DIR__ . '/../sync/links.php';

header('Content-Type: application/json');

$date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])
    ? $_GET['date']
    : date('Y-m-d');

$stores = [];
$missing = [];

// Fetch cached rows for the requested date from local Server 20 DB (Inv_dashboard)
$rowsByStore = [];
$latestAgeSec = null;
try {
    // Try including last_sync_time column; fall back gracefully if column not yet added
    try {
        $stmt = $bdd->prepare("
            SELECT store_code, invoice_count, central_count, store_alerts, central_alerts,
                   count_manager, central_manager, last_entry_time, last_alert_time,
                   last_manager_time, last_sync_time,
                   TIMESTAMPDIFF(SECOND, fetched_at, NOW()) AS age_sec
            FROM invoice_cache
            WHERE invoice_date = ?
        ");
        $stmt->execute([$date]);
    } catch (PDOException $e) {
        $stmt = $bdd->prepare("
            SELECT store_code, invoice_count, central_count, store_alerts, central_alerts,
                   count_manager, central_manager, last_entry_time, last_alert_time,
                   last_manager_time, NULL AS last_sync_time,
                   TIMESTAMPDIFF(SECOND, fetched_at, NOW()) AS age_sec
            FROM invoice_cache
            WHERE invoice_date = ?
        ");
        $stmt->execute([$date]);
    }

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $rowsByStore[$row['store_code']] = $row;
        if (isset($row['age_sec']) && $row['age_sec'] !== null) {
            $age = (int)$row['age_sec'];
            if ($latestAgeSec === null || $age < $latestAgeSec) {
                $latestAgeSec = $age;
            }
        }
    }
} catch (PDOException $e) {
    // Return empty cache on local DB error
}

$targetTs = strtotime($date);

foreach ($links as $code => $_) {
    if (!isset($rowsByStore[$code])) {
        $missing[] = $code;
        continue;
    }

    $row = $rowsByStore[$code];
    $lastSync = !empty($row['last_sync_time']) ? $row['last_sync_time'] : $row['last_entry_time'];
    $count = (int)$row['invoice_count'];

    $isBehind = true;
    $daysBehind = 999;
    $isAhead = false;

    if ($lastSync) {
        $syncDate = substr($lastSync, 0, 10);
        $diffTime = abs($targetTs - strtotime($syncDate));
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

    if ($count > 0) {
        $isBehind = false;
        $daysBehind = 0;
    }

    $stores[$code] = [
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
    ];
}

echo json_encode([
    'date' => $date,
    'stores' => $stores,
    'missing' => $missing,
    'age_sec' => $latestAgeSec
]);
