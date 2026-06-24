<?php
/**
 * Notification Queue Worker
 * 
 * Processes queued notifications from Redis.
 * Run: php api/queue-worker.php [--daemon]
 * 
 * In production, run via Supervisor for persistent processing.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/redis.php';
require_once __DIR__ . '/../lib/mail.php';

$isDaemon = isset($argv[1]) && $argv[1] === '--daemon';
$maxRuntime = $isDaemon ? 0 : 55;
$startTime = time();

echo "Notification Queue Worker started (" . ($isDaemon ? 'daemon' : 'single') . " mode)\n";

$redis = RedisClient::getInstance();
echo "  Redis available: " . ($redis->isAvailable() ? 'YES' : 'NO (file fallback)') . "\n";

function processNotification($job) {
    $type = $job['type'] ?? '';
    echo "  Processing: $type\n";

    try {
        switch ($type) {
            case 'welcome':
                Mailer::getInstance()->sendWelcome($job['email'], $job['nombre']);
                break;
            case 'loan_received':
                Mailer::getInstance()->sendLoanReceived($job['email'], $job['nombre'], $job['solicitud_id']);
                break;
            case 'loan_status':
                Mailer::getInstance()->sendLoanStatus($job['email'], $job['nombre'], $job['solicitud_id'], $job['estado'], $job['observaciones'] ?? '');
                break;
            case 'document_request':
                Mailer::getInstance()->sendDocumentRequest($job['email'], $job['nombre'], $job['solicitud_id'], $job['observaciones'] ?? '');
                break;
            case 'password_changed':
                Mailer::getInstance()->sendPasswordChanged($job['email'], $job['nombre']);
                break;
            case 'account_locked':
                Mailer::getInstance()->sendAccountLocked($job['email'], $job['nombre']);
                break;
            default:
                echo "  Unknown job type: $type\n";
                return false;
        }
        echo "  Done: $type -> {$job['email']}\n";
        return true;
    } catch (Exception $e) {
        echo "  FAILED: $type - " . $e->getMessage() . "\n";
        return false;
    }
}

$loop = true;
while ($loop) {
    $job = $redis->queuePop('notifications');
    if ($job) {
        processNotification($job);
    } else {
        if (!$isDaemon) break;
        usleep(500000);
    }
    if (!$isDaemon && (time() - $startTime) >= $maxRuntime) break;
}

echo "Worker finished.\n";
