<?php
// api/central_counts.php - Fetch ALL stores' daily counts from Central Server 17 in ONE connection (READ ONLY)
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
$force = isset($_GET['force']) && $_GET['force'] === '1';

$dateStart = $date . ' 00:00:00';
$dateEnd = date('Y-m-d 00:00:00', strtotime($date . ' +1 day'));

// Short shared file cache on Server 20 (8 seconds) so simultaneous Apply Filter clicks
// from multiple users share a single Central DB query
$cacheFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pos_central_counts_' . $date . '.json';
$cacheTtlSec = 8;

if (!$force && is_file($cacheFile) && (time() - filemtime($cacheFile)) <= $cacheTtlSec) {
    $cachedJson = @file_get_contents($cacheFile);
    if ($cachedJson !== false && $cachedJson !== '') {
        echo $cachedJson;
        exit;
    }
}

$counts = [];
foreach ($links as $code => $_) {
    $counts[$code] = [
        'central_count' => 0,
        'central_alerts' => 0,
        'central_manager' => 0
    ];
}

$error = null;

try {
    // READ-ONLY queries against Central Server 17
    $centralDb = new PDO(
        "mysql:host=192.168.0.17;dbname=invcentral;charset=utf8",
        'misaccount',
        'Inv@Central@2024',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5
        ]
    );

    // 1. Grouped invoice counts for all stores in a single range scan
    $stmt = $centralDb->prepare("
        SELECT store_code, COUNT(DISTINCT invno) AS cnt
        FROM invoices
        WHERE entry_time >= ? AND entry_time < ?
        GROUP BY store_code
    ");
    $stmt->execute([$dateStart, $dateEnd]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $code = $row['store_code'];
        if (isset($counts[$code])) {
            $counts[$code]['central_count'] = (int)$row['cnt'];
        }
    }

    // 2. Grouped alert counts for all stores in a single range scan
    $stmtA = $centralDb->prepare("
        SELECT a_store_code AS store_code, COUNT(DISTINCT a_id) AS cnt
        FROM alerts
        WHERE a_entrytime >= ? AND a_entrytime < ?
        GROUP BY a_store_code
    ");
    $stmtA->execute([$dateStart, $dateEnd]);
    while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
        $code = $row['store_code'];
        if (isset($counts[$code])) {
            $counts[$code]['central_alerts'] = (int)$row['cnt'];
        }
    }

    // 3. Grouped manager handover counts for all stores in a single range scan
    try {
        $stmtM = $centralDb->prepare("
            SELECT store_code, COUNT(DISTINCT invno) AS cnt
            FROM invoices_manager
            WHERE entry_time >= ? AND entry_time < ?
            GROUP BY store_code
        ");
        $stmtM->execute([$dateStart, $dateEnd]);
        while ($row = $stmtM->fetch(PDO::FETCH_ASSOC)) {
            $code = $row['store_code'];
            if (isset($counts[$code])) {
                $counts[$code]['central_manager'] = (int)$row['cnt'];
            }
        }
    } catch (PDOException $e) {
        // invoices_manager table unavailable; defaults remain 0
    }
} catch (PDOException $e) {
    $error = 'Central DB connection failed';
}

$payload = json_encode([
    'date' => $date,
    'counts' => $counts,
    'error' => $error
]);

if ($error === null) {
    @file_put_contents($cacheFile, $payload, LOCK_EX);
}

echo $payload;
