<?php
/**
 * Woodson Chapel — True Web Push (VAPID / RFC 8030) Helper
 * Uses minishlink/web-push installed in /opt/woodson-vendor.
 */
declare(strict_types=1);

$vendorAutoload = '/opt/woodson-vendor/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
}

function woodson_push_available(): bool {
    return class_exists(\Minishlink\WebPush\WebPush::class)
        && class_exists(\Minishlink\WebPush\VAPID::class);
}

function woodson_get_vapid_keys(string $dataDir): ?array {
    if (!woodson_push_available()) {
        return null;
    }
    $file = rtrim($dataDir, '/') . '/vapid.json';
    if (is_file($file)) {
        $raw = json_decode((string)@file_get_contents($file), true);
        if (is_array($raw) && !empty($raw['publicKey']) && !empty($raw['privateKey'])) {
            return $raw;
        }
    }
    try {
        $keys = \Minishlink\WebPush\VAPID::createVapidKeys();
        @file_put_contents($file, json_encode($keys, JSON_PRETTY_PRINT), LOCK_EX);
        @chmod($file, 0600);
        return $keys;
    } catch (Throwable $e) {
        return null;
    }
}

function woodson_send_push_batch(PDO $pdo, string $dataDir, array $subRows, string $title, string $body, string $url = '/study/', array $extra = []): array {
    if (!woodson_push_available()) {
        return ['sent' => 0, 'failed' => count($subRows), 'error' => 'WebPush library not installed.'];
    }
    $keys = woodson_get_vapid_keys($dataDir);
    if (!$keys) {
        return ['sent' => 0, 'failed' => count($subRows), 'error' => 'Could not initialize VAPID keys.'];
    }

    $auth = [
        'VAPID' => [
            'subject' => 'mailto:office@woodsonchapel.com',
            'publicKey' => $keys['publicKey'],
            'privateKey' => $keys['privateKey'],
        ],
    ];

    // High urgency + 24h TTL ensures FCM (Android) and APNs (iOS) wake devices immediately
    $defaultOptions = [
        'TTL' => 86400,
        'urgency' => 'high',
    ];

    $webPush = new \Minishlink\WebPush\WebPush($auth, $defaultOptions, 5, [
        'connect_timeout' => 3,
        'timeout' => 5,
    ]);
    $basePayloadData = array_merge([
        'title' => $title,
        'body' => $body,
        'url' => $url,
        'icon' => '/assets/img/pwa-192.png',
        'badge' => '/assets/img/logo-white.png',
    ], $extra);

    $queued = 0;
    foreach ($subRows as $row) {
        if (empty($row['endpoint']) || empty($row['p256dh']) || empty($row['auth'])) {
            continue;
        }
        try {
            $perRowPayload = $basePayloadData;
            if (!array_key_exists('allowWhenOpen', $perRowPayload)) {
                $perRowPayload['allowWhenOpen'] = !empty($row['push_when_open']);
            }
            $payload = json_encode($perRowPayload, JSON_UNESCAPED_UNICODE);
            $subscription = \Minishlink\WebPush\Subscription::create([
                'endpoint' => (string)$row['endpoint'],
                'publicKey' => (string)$row['p256dh'],
                'authToken' => (string)$row['auth'],
            ]);
            $webPush->queueNotification($subscription, $payload);
            $queued++;
        } catch (Throwable $e) {
            // Skip malformed subscription without blocking remaining recipients
        }
    }

    if ($queued === 0) {
        return ['sent' => 0, 'failed' => 0];
    }

    $sent = 0;
    $failed = 0;
    $delStmt = $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint = ?');

    foreach ($webPush->flush() as $report) {
        if ($report->isSuccess()) {
            $sent++;
        } else {
            $failed++;
            if ($report->isSubscriptionExpired()) {
                $delStmt->execute([$report->getEndpoint()]);
            }
        }
    }

    return ['sent' => $sent, 'failed' => $failed];
}
