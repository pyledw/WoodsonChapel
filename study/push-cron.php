<?php
/**
 * Woodson Chapel — Background Push Reminder Scheduler (runs every 60s via container entrypoint)
 * Sends true Web Push notifications for:
 *  1. Daily Study Reminders (at each subscriber's chosen local time)
 *  2. Service Time Reminders (45 minutes before Sunday 9:00 AM, Sunday 5:00 PM, Wednesday 7:00 PM Central)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/push-lib.php';

$dataDir = __DIR__ . '/data';
$dbFile = $dataDir . '/woodson_study.sqlite';
if (!is_file($dbFile) || !woodson_push_available()) {
    exit(0);
}

try {
    $pdo = new PDO('sqlite:' . $dbFile, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000;');
} catch (Throwable $e) {
    exit(0);
}

// Ensure table exists
$tbl = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='push_subscriptions'")->fetch();
if (!$tbl) {
    exit(0);
}

$subs = $pdo->query('SELECT * FROM push_subscriptions')->fetchAll();
if (!$subs) {
    exit(0);
}

// 1. Daily Study Reminders (per-device local time — skipped if user already earned XP today)
$nowUtcTs = time();
$studyDue = [];
$skipTodayIds = [];
$userProgStmt = $pdo->prepare('SELECT progress_json FROM users WHERE id = ? LIMIT 1');

foreach ($subs as $s) {
    if ((int)$s['reminder_enabled'] !== 1) continue;
    $offsetMin = (int)($s['tz_offset_min'] ?? 360); // JS getTimezoneOffset() minutes (e.g. 360 for CST)
    $localTs = $nowUtcTs - ($offsetMin * 60);
    $localDate = gmdate('Y-m-d', $localTs);
    if ((string)$s['last_study_date'] === $localDate) continue;

    $parts = explode(':', (string)($s['reminder_time'] ?: '19:00'));
    $targetMin = ((int)($parts[0] ?? 19)) * 60 + ((int)($parts[1] ?? 0));
    $curMin = ((int)gmdate('G', $localTs)) * 60 + ((int)gmdate('i', $localTs));

    if ($curMin >= $targetMin && $curMin <= $targetMin + 5) {
        $uid = (int)($s['user_id'] ?? 0);
        $alreadyStudiedToday = false;
        if ($uid > 0) {
            $userProgStmt->execute([$uid]);
            $uRow = $userProgStmt->fetch();
            if ($uRow && !empty($uRow['progress_json'])) {
                $prog = json_decode((string)$uRow['progress_json'], true);
                if (is_array($prog)) {
                    $xp = (int)($prog['xp'] ?? 0);
                    $activeDates = is_array($prog['activeDates'] ?? null) ? $prog['activeDates'] : [];
                    if ($xp > 0 && in_array($localDate, $activeDates, true)) {
                        $alreadyStudiedToday = true;
                    }
                }
            }
        }
        if ($alreadyStudiedToday) {
            $skipTodayIds[] = ['id' => (int)$s['id'], 'date' => $localDate];
        } else {
            $studyDue[] = ['row' => $s, 'date' => $localDate];
        }
    }
}

if ($skipTodayIds) {
    $skipUpd = $pdo->prepare('UPDATE push_subscriptions SET last_study_date = ? WHERE id = ?');
    foreach ($skipTodayIds as $sk) {
        $skipUpd->execute([$sk['date'], $sk['id']]);
    }
}

if ($studyDue) {
    $rows = array_map(fn($x) => $x['row'], $studyDue);
    woodson_send_push_batch(
        $pdo,
        $dataDir,
        $rows,
        'Time for Bible Basics!',
        'Take a few minutes to study Scripture and keep your daily streak alive.',
        '/study/'
    );
    $upd = $pdo->prepare('UPDATE push_subscriptions SET last_study_date = ? WHERE id = ?');
    foreach ($studyDue as $x) {
        $upd->execute([$x['date'], (int)$x['row']['id']]);
    }
}

// 2. Service Time Reminders (America/Chicago — 45 minutes before service)
$tz = new DateTimeZone('America/Chicago');
$nashNow = new DateTimeImmutable('now', $tz);
$dow = (int)$nashNow->format('w'); // 0 = Sun, 3 = Wed
$hm = $nashNow->format('H:i');
$todayStr = $nashNow->format('Y-m-d');

$serviceAlert = null;
if ($dow === 0 && $hm >= '08:15' && $hm <= '08:20') {
    $serviceAlert = ['key' => $todayStr . '_sun_am', 'title' => 'Sunday Worship in 45 Minutes', 'body' => 'Time to head to Woodson Chapel! Morning worship begins at 9:00 AM (5800 Edmondson Pike).'];
} elseif ($dow === 0 && $hm >= '16:15' && $hm <= '16:20') {
    $serviceAlert = ['key' => $todayStr . '_sun_pm', 'title' => 'Sunday Evening Service in 45 Minutes', 'body' => 'Time to head to Woodson Chapel! Sunday evening worship begins at 5:00 PM.'];
} elseif ($dow === 3 && $hm >= '18:15' && $hm <= '18:20') {
    $serviceAlert = ['key' => $todayStr . '_wed_pm', 'title' => 'Wednesday Bible Study in 45 Minutes', 'body' => 'Time to head to Woodson Chapel! Wednesday evening Bible classes begin at 7:00 PM.'];
}

if ($serviceAlert) {
    $svcDue = array_values(array_filter($subs, function ($s) use ($serviceAlert) {
        return (int)$s['service_reminders'] === 1 && (string)$s['last_service_key'] !== $serviceAlert['key'];
    }));
    if ($svcDue) {
        woodson_send_push_batch($pdo, $dataDir, $svcDue, $serviceAlert['title'], $serviceAlert['body'], '/visit.php');
        $updSvc = $pdo->prepare('UPDATE push_subscriptions SET last_service_key = ? WHERE id = ?');
        foreach ($svcDue as $s) {
            $updSvc->execute([$serviceAlert['key'], (int)$s['id']]);
        }
    }
}


// 3. Process due Admin Scheduled Push Messages
$hasSched = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='scheduled_pushes'")->fetch();
if ($hasSched) {
    $nowUtcStr = gmdate('Y-m-d H:i:s');
    $dueStmt = $pdo->prepare("SELECT * FROM scheduled_pushes WHERE sent_at = '' AND send_at <= ?");
    $dueStmt->execute([$nowUtcStr]);
    $duePushes = $dueStmt->fetchAll();

    foreach ($duePushes as $sp) {
        $gid = (int)$sp['group_id'];
        if ($gid > 0) {
            $uStmt = $pdo->prepare('SELECT user_id FROM study_group_members WHERE group_id = ?');
            $uStmt->execute([$gid]);
            $rIds = array_map(fn($r) => (int)$r['user_id'], $uStmt->fetchAll());
            $sStmt = $pdo->prepare('
                SELECT ps.*
                FROM push_subscriptions ps
                INNER JOIN study_group_members m ON m.user_id = ps.user_id
                WHERE m.group_id = ? AND COALESCE(ps.event_reminders, 1) = 1
            ');
            $sStmt->execute([$gid]);
            $targetSubs = $sStmt->fetchAll();
        } else {
            $rIds = array_map(fn($r) => (int)$r['id'], $pdo->query('SELECT id FROM users')->fetchAll());
            $targetSubs = array_values(array_filter($subs, fn($s) => !isset($s['event_reminders']) || (int)$s['event_reminders'] === 1));
        }

        // Deliver into recipients' Mailboxes
        $mIns = $pdo->prepare('INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at) VALUES (0, ?, ?, ?, ?, 0, ?)');
        $nowIso = date('c');
        foreach ($rIds as $rid) {
            $mIns->execute(['Woodson Chapel', $rid, (string)$sp['title'], (string)$sp['body'], $nowIso]);
        }

        if ($targetSubs) {
            woodson_send_push_batch($pdo, $dataDir, $targetSubs, (string)$sp['title'], (string)$sp['body'], '/study/?tab=mailbox');
        }
        $pdo->prepare('UPDATE scheduled_pushes SET sent_at = ? WHERE id = ?')->execute([$nowIso, (int)$sp['id']]);
    }
}
