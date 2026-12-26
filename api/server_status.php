<?php
// api/server_status.php - Parallel non-blocking TCP connectivity check with short shared cache
error_reporting(0);
ini_set('display_errors', 0);
require_once __DIR__ . '/../connection.php';
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
require_once __DIR__ . '/../sync/links.php';

header('Content-Type: application/json');

$fresh = isset($_GET['fresh']) && $_GET['fresh'] === '1';
$cacheTtlSec = 20; // Share status checks across concurrent users for 20s

// Determine which stores to check
$storesToCheck = [];
if (isset($_GET['stores']) && $_GET['stores'] !== 'all') {
    $requestedStores = array_filter(array_map('trim', explode(',', $_GET['stores'])));
    foreach ($requestedStores as $code) {
        if (isset($links[$code])) {
            $storesToCheck[$code] = $links[$code];
        }
    }
} else {
    $storesToCheck = $links;
}

if (empty($storesToCheck)) {
    echo json_encode([]);
    exit;
}

// 1. Return recent cached status from Server 20 if not forcing a fresh probe
if (!$fresh) {
    try {
        $stmt = $bdd->query("
            SELECT store_code, is_online, latency_ms,
                   TIMESTAMPDIFF(SECOND, checked_at, NOW()) AS age_sec
            FROM server_status_cache
        ");
        $cached = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['age_sec'] !== null && (int)$row['age_sec'] <= $cacheTtlSec) {
                $cached[$row['store_code']] = [
                    'online' => (bool)$row['is_online'],
                    'latency_ms' => $row['latency_ms'] !== null ? (int)$row['latency_ms'] : null
                ];
            }
        }
        // Only use cache if every requested store has a fresh entry
        $allFresh = true;
        $results = [];
        foreach ($storesToCheck as $code => $_) {
            if (!isset($cached[$code])) {
                $allFresh = false;
                break;
            }
            $results[$code] = $cached[$code];
        }
        if ($allFresh && !empty($results)) {
            echo json_encode($results);
            exit;
        }
    } catch (PDOException $e) {
        // Fall through to live probe
    }
}

// 2. Parallel non-blocking TCP probe to port 3306 for all target stores simultaneously
$timeoutSec = 1.5; // LAN stores respond in milliseconds; 1.5s avoids stalling on offline stores
$results = [];
$sockets = [];
$startTimes = [];

foreach ($storesToCheck as $code => $data) {
    $ip = $data[0];
    $results[$code] = ['online' => false, 'latency_ms' => null];

    $errno = 0;
    $errstr = '';
    $startTimes[$code] = microtime(true);
    $sock = @stream_socket_client(
        "tcp://{$ip}:3306",
        $errno,
        $errstr,
        0,
        STREAM_CLIENT_ASYNC_CONNECT | STREAM_CLIENT_CONNECT
    );
    if ($sock) {
        stream_set_blocking($sock, false);
        $sockets[$code] = $sock;
    }
}

$deadline = microtime(true) + $timeoutSec;
while (!empty($sockets)) {
    $remaining = $deadline - microtime(true);
    if ($remaining <= 0) {
        break;
    }

    $read = null;
    $write = array_values($sockets);
    $except = array_values($sockets);

    $sec = (int)floor($remaining);
    $usec = (int)(($remaining - $sec) * 1000000);

    $ready = @stream_select($read, $write, $except, $sec, $usec);
    if ($ready === false || $ready === 0) {
        break;
    }

    foreach ($write as $sock) {
        $code = array_search($sock, $sockets, true);
        if ($code === false) {
            continue;
        }
        // Verify socket actually connected (not refused) via stream_socket_get_name
        $peer = @stream_socket_get_name($sock, true);
        if ($peer !== false) {
            $results[$code]['online'] = true;
            $results[$code]['latency_ms'] = (int)round((microtime(true) - $startTimes[$code]) * 1000);
        }
        @fclose($sock);
        unset($sockets[$code]);
    }

    foreach ($except as $sock) {
        $code = array_search($sock, $sockets, true);
        if ($code !== false) {
            @fclose($sock);
            unset($sockets[$code]);
        }
    }
}

// Close any timed-out sockets
foreach ($sockets as $sock) {
    @fclose($sock);
}

// 3. Batch-update local Server 20 cache in a single SQL statement
try {
    $placeholders = [];
    $params = [];
    foreach ($results as $code => $info) {
        $placeholders[] = "(?, ?, ?, NOW())";
        $params[] = $code;
        $params[] = $info['online'] ? 1 : 0;
        $params[] = $info['latency_ms'];
    }
    if (!empty($placeholders)) {
        $sql = "
            INSERT INTO server_status_cache (store_code, is_online, latency_ms, checked_at)
            VALUES " . implode(', ', $placeholders) . "
            ON DUPLICATE KEY UPDATE
                is_online = VALUES(is_online),
                latency_ms = VALUES(latency_ms),
                checked_at = VALUES(checked_at)
        ";
        $stmt = $bdd->prepare($sql);
        $stmt->execute($params);
    }
} catch (PDOException $e) {
    // Ignore local cache write errors
}

echo json_encode($results);
