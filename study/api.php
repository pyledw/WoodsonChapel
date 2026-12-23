<?php
/**
 * Woodson Bible Basics — Standalone Auth, Progress, Leaderboard & Scripture API
 * Uses SQLite (PDO) with Argon2id/Bcrypt password hashing and secure PHP sessions.
 */
declare(strict_types=1);

require_once __DIR__ . '/push-lib.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_name('woodson_study_sid');
session_set_cookie_params([
    'lifetime' => 86400 * 30,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0755, true);
}
$dbFile = $dataDir . '/woodson_study.sqlite';

function respond(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function default_progress(): array {
    return [
        'xp' => 0,
        'answered' => 0,
        'correct' => 0,
        'streak' => 0,
        'bestStreak' => 0,
        'perfectRounds' => 0,
        'booksSorted' => 0,
        'booksStudied' => [],
        'completedUnits' => [],
        'answeredCorrectIds' => [],
        'studiedIds' => [],
        'dailyStreak' => 0,
        'bestDailyStreak' => 0,
        'streakFreezes' => 0,
        'activeDates' => [],
        'frozenDates' => [],
        'dailyDoneDate' => '',
        'dailyDoneModes' => [],
        'updatedAt' => date('c'),
    ];
}

function get_db(string $dbFile): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        $pdo = new PDO('sqlite:' . $dbFile, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $schemaVersion = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
        if ($schemaVersion >= 2) {
            return $pdo;
        }
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE COLLATE NOCASE,
                email TEXT NOT NULL DEFAULT "",
                display_name TEXT NOT NULL,
                password_hash TEXT NOT NULL,
                is_admin INTEGER NOT NULL DEFAULT 0,
                is_greeter INTEGER NOT NULL DEFAULT 0,
                progress_json TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
        $cols = array_map(fn($c) => (string)$c['name'], $pdo->query('PRAGMA table_info(users)')->fetchAll());
        if (!in_array('email', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN email TEXT NOT NULL DEFAULT ""');
        }
        if (!in_array('is_admin', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN is_admin INTEGER NOT NULL DEFAULT 0');
        }
        if (!in_array('is_greeter', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN is_greeter INTEGER NOT NULL DEFAULT 0');
        }
        if (!in_array('notif_prefs_json', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN notif_prefs_json TEXT NOT NULL DEFAULT ""');
        }
        if (!in_array('is_temp', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN is_temp INTEGER NOT NULL DEFAULT 0');
        }
        if (!in_array('visitor_id', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN visitor_id INTEGER NOT NULL DEFAULT 0');
        }
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS study_groups (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE COLLATE NOCASE,
                created_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS study_group_members (
                group_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                joined_at TEXT NOT NULL,
                PRIMARY KEY (group_id, user_id)
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS push_subscriptions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL DEFAULT 0,
                endpoint TEXT NOT NULL UNIQUE,
                p256dh TEXT NOT NULL,
                auth TEXT NOT NULL,
                reminder_enabled INTEGER NOT NULL DEFAULT 1,
                reminder_time TEXT NOT NULL DEFAULT "19:00",
                service_reminders INTEGER NOT NULL DEFAULT 1,
                event_reminders INTEGER NOT NULL DEFAULT 1,
                message_alerts INTEGER NOT NULL DEFAULT 1,
                greeter_chat_alerts INTEGER NOT NULL DEFAULT 1,
                visitor_card_alerts INTEGER NOT NULL DEFAULT 1,
                push_when_open INTEGER NOT NULL DEFAULT 0,
                tz_offset_min INTEGER NOT NULL DEFAULT 360,
                last_study_date TEXT NOT NULL DEFAULT "",
                last_service_key TEXT NOT NULL DEFAULT "",
                updated_at TEXT NOT NULL
            )
        ');
        $psCols = array_map(fn($c) => (string)$c['name'], $pdo->query('PRAGMA table_info(push_subscriptions)')->fetchAll());
        if (!in_array('message_alerts', $psCols, true)) {
            $pdo->exec('ALTER TABLE push_subscriptions ADD COLUMN message_alerts INTEGER NOT NULL DEFAULT 1');
        }
        if (!in_array('greeter_chat_alerts', $psCols, true)) {
            $pdo->exec('ALTER TABLE push_subscriptions ADD COLUMN greeter_chat_alerts INTEGER NOT NULL DEFAULT 1');
        }
        if (!in_array('visitor_card_alerts', $psCols, true)) {
            $pdo->exec('ALTER TABLE push_subscriptions ADD COLUMN visitor_card_alerts INTEGER NOT NULL DEFAULT 1');
        }
        if (!in_array('push_when_open', $psCols, true)) {
            $pdo->exec('ALTER TABLE push_subscriptions ADD COLUMN push_when_open INTEGER NOT NULL DEFAULT 0');
        }
        if (!in_array('last_chat_surface', $psCols, true)) {
            $pdo->exec("ALTER TABLE push_subscriptions ADD COLUMN last_chat_surface TEXT NOT NULL DEFAULT 'website'");
        }
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sender_id INTEGER NOT NULL DEFAULT 0,
                sender_name TEXT NOT NULL DEFAULT \'Woodson Chapel\',
                recipient_id INTEGER NOT NULL,
                subject TEXT NOT NULL DEFAULT "",
                body TEXT NOT NULL,
                is_read INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS scheduled_pushes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                group_id INTEGER NOT NULL DEFAULT 0,
                title TEXT NOT NULL,
                body TEXT NOT NULL,
                send_at TEXT NOT NULL,
                sent_at TEXT NOT NULL DEFAULT "",
                created_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS chat_typing (
                user_id INTEGER NOT NULL,
                partner_id INTEGER NOT NULL,
                updated_at INTEGER NOT NULL,
                PRIMARY KEY (user_id, partner_id)
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS church_checkins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                checkin_date TEXT NOT NULL,
                xp_awarded INTEGER NOT NULL,
                is_service INTEGER NOT NULL DEFAULT 0,
                distance_m INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS rate_limits (
                k TEXT PRIMARY KEY,
                count INTEGER NOT NULL,
                reset_at INTEGER NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS greeter_chat_reads (
                user_id INTEGER PRIMARY KEY,
                last_read_id INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS user_thread_states (
                user_id INTEGER NOT NULL,
                partner_id INTEGER NOT NULL,
                state TEXT NOT NULL DEFAULT \'active\',
                cleared_before_id INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL,
                PRIMARY KEY (user_id, partner_id)
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS visitor_group_chats (
                visitor_id INTEGER PRIMARY KEY,
                thread_id INTEGER NOT NULL UNIQUE,
                visitor_user_id INTEGER NOT NULL DEFAULT 0,
                title TEXT NOT NULL,
                created_by_user_id INTEGER NOT NULL DEFAULT 0,
                created_by_name TEXT NOT NULL DEFAULT "",
                created_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS group_chat_reads (
                thread_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                last_read_id INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL,
                PRIMARY KEY (thread_id, user_id)
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS visitors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT NOT NULL,
                last_name TEXT NOT NULL DEFAULT "",
                preferred_name TEXT NOT NULL DEFAULT "",
                spouse_partner_name TEXT NOT NULL DEFAULT "",
                children_names_ages TEXT NOT NULL DEFAULT "",
                email TEXT NOT NULL DEFAULT "",
                phone TEXT NOT NULL DEFAULT "",
                preferred_contact TEXT NOT NULL DEFAULT "",
                address_street TEXT NOT NULL DEFAULT "",
                address_city TEXT NOT NULL DEFAULT "",
                address_state TEXT NOT NULL DEFAULT "",
                address_zip TEXT NOT NULL DEFAULT "",
                age_stage TEXT NOT NULL DEFAULT "",
                guest_type TEXT NOT NULL DEFAULT "first_time",
                church_background TEXT NOT NULL DEFAULT "",
                invited_by TEXT NOT NULL DEFAULT "",
                interests_json TEXT NOT NULL DEFAULT "[]",
                prayer_requests TEXT NOT NULL DEFAULT "",
                follow_up_status TEXT NOT NULL DEFAULT "new",
                assigned_to TEXT NOT NULL DEFAULT "",
                physical_description_seating TEXT NOT NULL DEFAULT "",
                dietary_accessibility TEXT NOT NULL DEFAULT "",
                source TEXT NOT NULL DEFAULT "connection_card",
                first_visit_date TEXT NOT NULL,
                last_visit_date TEXT NOT NULL,
                visit_count INTEGER NOT NULL DEFAULT 1,
                created_by_user_id INTEGER NOT NULL DEFAULT 0,
                created_by_name TEXT NOT NULL DEFAULT "",
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS visitor_visits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_id INTEGER NOT NULL,
                visit_date TEXT NOT NULL,
                service_slot TEXT NOT NULL DEFAULT "sun_am",
                party_summary TEXT NOT NULL DEFAULT "",
                recorded_by_user_id INTEGER NOT NULL DEFAULT 0,
                recorded_by_name TEXT NOT NULL DEFAULT "",
                created_at TEXT NOT NULL,
                UNIQUE(visitor_id, visit_date)
            )
        ');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_visitor_visits_date ON visitor_visits(visit_date)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_visitor_visits_vid ON visitor_visits(visitor_id)');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS visitor_notes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_id INTEGER NOT NULL,
                parent_note_id INTEGER NOT NULL DEFAULT 0,
                visit_date TEXT NOT NULL DEFAULT "",
                category TEXT NOT NULL DEFAULT "general",
                author_id INTEGER NOT NULL DEFAULT 0,
                author_name TEXT NOT NULL DEFAULT "",
                body TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_visitor_notes_vid ON visitor_notes(visitor_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_messages_recipient_id ON messages(recipient_id, id DESC)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_messages_sender_id ON messages(sender_id, id DESC)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_push_subs_user_id ON push_subscriptions(user_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_chat_typing_partner_upd ON chat_typing(partner_id, updated_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_vgc_visitor_uid ON visitor_group_chats(visitor_user_id)');
        $pdo->exec('PRAGMA user_version = 2');
        return $pdo;
    } catch (Throwable $e) {
        respond(['ok' => false, 'error' => 'Database initialization failed.'], 500);
    }
}

function hash_password_secure(string $password): string {
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    return password_hash($password, $algo);
}

function sanitize_string_list($list, int $maxItems = 100): array {
    if (!is_array($list)) return [];
    $out = [];
    foreach ($list as $item) {
        if (is_string($item) && strlen($item) >= 1 && strlen($item) <= 40) {
            $clean = trim(preg_replace('/[^a-zA-Z0-9 _\-]/', '', $item));
            if ($clean !== '') {
                $out[] = $clean;
            }
        }
        if (count($out) >= $maxItems) break;
    }
    return array_values(array_unique($out));
}

function sanitize_progress(array $raw): array {
    $base = default_progress();
    return [
        'xp' => max(0, min(500000, (int)($raw['xp'] ?? $base['xp']))),
        'answered' => max(0, min(500000, (int)($raw['answered'] ?? $base['answered']))),
        'correct' => max(0, min(500000, (int)($raw['correct'] ?? $base['correct']))),
        'streak' => max(0, min(10000, (int)($raw['streak'] ?? $base['streak']))),
        'bestStreak' => max(0, min(10000, (int)($raw['bestStreak'] ?? $base['bestStreak']))),
        'perfectRounds' => max(0, min(10000, (int)($raw['perfectRounds'] ?? $base['perfectRounds']))),
        'booksSorted' => max(0, min(10000, (int)($raw['booksSorted'] ?? $base['booksSorted']))),
        'booksStudied' => sanitize_string_list($raw['booksStudied'] ?? [], 66),
        'completedUnits' => sanitize_string_list($raw['completedUnits'] ?? [], 500),
        'answeredCorrectIds' => sanitize_string_list($raw['answeredCorrectIds'] ?? [], 2500),
        'studiedIds' => sanitize_string_list($raw['studiedIds'] ?? [], 2500),
        'dailyStreak' => max(0, min(3650, (int)($raw['dailyStreak'] ?? 0))),
        'bestDailyStreak' => max(0, min(3650, (int)($raw['bestDailyStreak'] ?? 0))),
        'streakFreezes' => max(0, min(5, (int)($raw['streakFreezes'] ?? 0))),
        'activeDates' => sanitize_string_list($raw['activeDates'] ?? [], 60),
        'frozenDates' => sanitize_string_list($raw['frozenDates'] ?? [], 60),
        'dailyDoneDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($raw['dailyDoneDate'] ?? '')) ? (string)$raw['dailyDoneDate'] : '',
        'dailyDoneModes' => sanitize_string_list($raw['dailyDoneModes'] ?? [], 15),
        'updatedAt' => date('c'),
    ];
}

function decode_progress(?string $json): array {
    if (!$json) return default_progress();
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) return default_progress();
    return array_merge(default_progress(), $decoded);
}

function merge_progress(array $existing, array $incoming): array {
    $a = sanitize_progress($existing);
    $b = sanitize_progress($incoming);

    $dailyDate = $a['dailyDoneDate'];
    $dailyModes = $a['dailyDoneModes'];
    if ($b['dailyDoneDate'] !== '' && $b['dailyDoneDate'] > $a['dailyDoneDate']) {
        $dailyDate = $b['dailyDoneDate'];
        $dailyModes = $b['dailyDoneModes'];
    } elseif ($b['dailyDoneDate'] !== '' && $b['dailyDoneDate'] === $a['dailyDoneDate']) {
        $dailyModes = sanitize_string_list(array_merge($a['dailyDoneModes'], $b['dailyDoneModes']), 15);
    }

    return [
        'xp' => max($a['xp'], $b['xp']),
        'answered' => max($a['answered'], $b['answered']),
        'correct' => max($a['correct'], $b['correct']),
        'streak' => max($a['streak'], $b['streak']),
        'bestStreak' => max($a['bestStreak'], $b['bestStreak']),
        'perfectRounds' => max($a['perfectRounds'], $b['perfectRounds']),
        'booksSorted' => max($a['booksSorted'], $b['booksSorted']),
        'booksStudied' => sanitize_string_list(array_merge($a['booksStudied'], $b['booksStudied']), 66),
        'completedUnits' => sanitize_string_list(array_merge($a['completedUnits'], $b['completedUnits']), 500),
        'answeredCorrectIds' => sanitize_string_list(array_merge($a['answeredCorrectIds'], $b['answeredCorrectIds']), 2500),
        'studiedIds' => sanitize_string_list(array_merge($a['studiedIds'], $b['studiedIds']), 2500),
        'dailyStreak' => max($a['dailyStreak'], $b['dailyStreak']),
        'bestDailyStreak' => max($a['bestDailyStreak'], $b['bestDailyStreak']),
        'streakFreezes' => max($a['streakFreezes'], $b['streakFreezes']),
        'activeDates' => sanitize_string_list(array_merge($a['activeDates'], $b['activeDates']), 60),
        'frozenDates' => sanitize_string_list(array_merge($a['frozenDates'], $b['frozenDates']), 60),
        'dailyDoneDate' => $dailyDate,
        'dailyDoneModes' => $dailyModes,
        'updatedAt' => date('c'),
    ];
}

function default_notif_prefs(): array {
    return [
        'daily' => true,
        'time' => '19:00',
        'service' => true,
        'events' => true,
        'messages' => true,
        'greeterChat' => true,
        'visitorCards' => true,
        'pushWhenOpen' => false,
    ];
}

function sanitize_notif_prefs($raw, ?array $base = null): array {
    $b = $base ?: default_notif_prefs();
    if (!is_array($raw)) return $b;
    $time = (string)($raw['time'] ?? $b['time']);
    if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
        $time = $b['time'];
    }
    return [
        'daily' => array_key_exists('daily', $raw) ? !empty($raw['daily']) : (bool)$b['daily'],
        'time' => $time,
        'service' => array_key_exists('service', $raw) ? !empty($raw['service']) : (bool)$b['service'],
        'events' => array_key_exists('events', $raw) ? !empty($raw['events']) : (bool)$b['events'],
        'messages' => array_key_exists('messages', $raw) ? !empty($raw['messages']) : (bool)$b['messages'],
        'greeterChat' => array_key_exists('greeterChat', $raw) ? !empty($raw['greeterChat']) : (bool)$b['greeterChat'],
        'visitorCards' => array_key_exists('visitorCards', $raw) ? !empty($raw['visitorCards']) : (bool)$b['visitorCards'],
        'pushWhenOpen' => array_key_exists('pushWhenOpen', $raw) ? !empty($raw['pushWhenOpen']) : (bool)$b['pushWhenOpen'],
    ];
}

function decode_notif_prefs(?string $json): array {
    $base = default_notif_prefs();
    if (!$json) return $base;
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) return $base;
    return sanitize_notif_prefs($decoded, $base);
}

function sync_user_notif_prefs_to_subs(PDO $pdo, int $userId, array $prefs): void {
    $pdo->prepare('
        UPDATE push_subscriptions
        SET reminder_enabled = ?,
            reminder_time = ?,
            service_reminders = ?,
            event_reminders = ?,
            message_alerts = ?,
            greeter_chat_alerts = ?,
            visitor_card_alerts = ?,
            push_when_open = ?,
            updated_at = ?
        WHERE user_id = ?
    ')->execute([
        !empty($prefs['daily']) ? 1 : 0,
        (string)($prefs['time'] ?: '19:00'),
        !empty($prefs['service']) ? 1 : 0,
        !empty($prefs['events']) ? 1 : 0,
        !empty($prefs['messages']) ? 1 : 0,
        !empty($prefs['greeterChat']) ? 1 : 0,
        !empty($prefs['visitorCards']) ? 1 : 0,
        !empty($prefs['pushWhenOpen']) ? 1 : 0,
        date('c'),
        $userId,
    ]);
}

function current_user_row(PDO $pdo): ?array {
    $uid = (int)($_SESSION['study_user_id'] ?? 0);
    if ($uid <= 0) return null;
    $stmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, is_temp, visitor_id, notif_prefs_json, progress_json FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function is_admin_row(?array $row): bool {
    if ($row === null) return false;
    $u = strtolower((string)($row['username'] ?? ''));
    $e = strtolower((string)($row['email'] ?? ''));
    return $u === 'pyledw' || $u === 'pyledw@gmail.com' || $e === 'pyledw@gmail.com' || (int)($row['is_admin'] ?? 0) === 1;
}

function is_greeter_row(?array $row, ?PDO $pdo = null): bool {
    if ($row === null) return false;
    if (is_admin_row($row) || (int)($row['is_greeter'] ?? 0) === 1) {
        return true;
    }
    if ($pdo === null) {
        return false;
    }
    $uid = (int)($row['id'] ?? 0);
    if ($uid <= 0) return false;
    static $cache = [];
    if (array_key_exists($uid, $cache)) {
        return $cache[$uid];
    }
    $stmt = $pdo->prepare("
        SELECT 1
        FROM study_group_members m
        INNER JOIN study_groups g ON g.id = m.group_id
        WHERE m.user_id = ? AND lower(g.name) IN ('greeters', 'greeter')
        LIMIT 1
    ");
    $stmt->execute([$uid]);
    $cache[$uid] = (bool)$stmt->fetchColumn();
    return $cache[$uid];
}

function get_user_groups(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare('
        SELECT g.id, g.name
        FROM study_groups g
        INNER JOIN study_group_members m ON m.group_id = g.id
        WHERE m.user_id = ?
        ORDER BY g.name ASC
    ');
    $stmt->execute([$userId]);
    $out = [];
    foreach ($stmt->fetchAll() as $g) {
        $out[] = ['id' => (int)$g['id'], 'name' => (string)$g['name']];
    }
    return $out;
}

function format_user_payload(array $row, ?PDO $pdo = null): array {
    $uid = (int)$row['id'];
    $groups = $pdo ? get_user_groups($pdo, $uid) : [];
    return [
        'id' => $uid,
        'username' => (string)$row['username'],
        'name' => (string)$row['display_name'],
        'picture' => '',
        'isAdmin' => is_admin_row($row),
        'isGreeter' => is_greeter_row($row, $pdo),
        'isExplicitGreeter' => (int)($row['is_greeter'] ?? 0) === 1,
        'isTemp' => (int)($row['is_temp'] ?? 0) === 1,
        'visitorId' => (int)($row['visitor_id'] ?? 0),
        'notifPrefs' => decode_notif_prefs((string)($row['notif_prefs_json'] ?? '')),
        'groups' => $groups,
    ];
}

function client_ip(): string {
    $xff = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    if (strpos($xff, ',') !== false) $xff = trim(explode(',', $xff)[0]);
    return substr($xff, 0, 64);
}

function enforce_rate_limit(PDO $pdo, string $bucket, int $max, int $windowSec): void {
    $now = time();
    $stmt = $pdo->prepare('SELECT count, reset_at FROM rate_limits WHERE k = ? LIMIT 1');
    $stmt->execute([$bucket]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['reset_at'] <= $now) {
        $pdo->prepare('INSERT OR REPLACE INTO rate_limits (k, count, reset_at) VALUES (?, 1, ?)')
            ->execute([$bucket, $now + $windowSec]);
        return;
    }
    $count = (int)$row['count'] + 1;
    if ($count > $max) {
        respond(['ok' => false, 'error' => 'Too many requests. Please wait a moment and try again.'], 429);
    }
    $pdo->prepare('UPDATE rate_limits SET count = ? WHERE k = ?')->execute([$count, $bucket]);
}

$action = $_GET['action'] ?? '';
// Release PHP session file lock early on read-only GET endpoints so parallel requests don't queue
if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($action, [
    'me', 'messages_list', 'leaderboard', 'push_public_key', 'verse',
    'greeter_dashboard', 'visitors_list', 'visitor_get', 'greeter_chat_list', 'admin_overview'
], true)) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}
$input = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Same-origin CSRF defense-in-depth on all POST endpoints
    $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $origHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
        $reqHost = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
        if ($origHost === '' || $reqHost === '' || $origHost !== $reqHost) {
            respond(['ok' => false, 'error' => 'Cross-origin POST blocked.'], 403);
        }
    }
    $rawBody = file_get_contents('php://input');
    $parsed = json_decode($rawBody ?: '', true);
    if (is_array($parsed)) {
        $input = $parsed;
    }
}

require_once __DIR__ . '/visitors-api.php';

// --- POST ?action=register ---
if ($action === 'register') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $username = trim((string)($input['username'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $displayName = trim((string)($input['display_name'] ?? $username));
    $password = (string)($input['password'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_.\-]{3,24}$/', $username)) {
        respond(['ok' => false, 'error' => 'Username must be 3–24 characters (letters, numbers, _, ., -).'], 400);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
    }
    if (mb_strlen($displayName) < 1 || mb_strlen($displayName) > 40) {
        $displayName = $username;
    }
    if (strlen($password) < 8 || strlen($password) > 128) {
        respond(['ok' => false, 'error' => 'Password must be at least 8 characters long.'], 400);
    }

    $pdo = get_db($dbFile);
    enforce_rate_limit($pdo, 'register:' . client_ip(), 6, 900);
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR (? != "" AND lower(email) = lower(?)) LIMIT 1');
    $check->execute([$username, $email, $email]);
    if ($check->fetch()) {
        respond(['ok' => false, 'error' => 'That username or email is already registered. Please sign in instead.'], 409);
    }

    $initialProgress = isset($input['progress']) && is_array($input['progress'])
        ? sanitize_progress($input['progress'])
        : default_progress();
    $now = date('c');

    $stmt = $pdo->prepare('
        INSERT INTO users (username, email, display_name, password_hash, progress_json, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $username,
        $email,
        $displayName,
        hash_password_secure($password),
        json_encode($initialProgress, JSON_UNESCAPED_UNICODE),
        $now,
        $now,
    ]);

    $newId = (int)$pdo->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['study_user_id'] = $newId;

    respond([
        'ok' => true,
        'user' => format_user_payload(['id' => $newId, 'username' => $username, 'email' => $email, 'display_name' => $displayName, 'is_admin' => 0], $pdo),
        'progress' => $initialProgress,
    ], 201);
}

// --- POST ?action=login ---
if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $identifier = trim((string)($input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($identifier === '' || $password === '') {
        respond(['ok' => false, 'error' => 'Please enter your email/username and password.'], 400);
    }

    $pdo = get_db($dbFile);
    enforce_rate_limit($pdo, 'login:' . client_ip(), 12, 300);
    $stmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, notif_prefs_json, password_hash, progress_json FROM users WHERE username = ? OR (email != "" AND lower(email) = lower(?)) LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, (string)$row['password_hash'])) {
        respond(['ok' => false, 'error' => 'Invalid email/username or password.'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['study_user_id'] = (int)$row['id'];

    respond([
        'ok' => true,
        'user' => format_user_payload($row, $pdo),
        'progress' => decode_progress((string)$row['progress_json']),
    ]);
}

// --- POST ?action=google_login ---
if ($action === 'google_login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $clientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
    if ($clientId === '') {
        respond(['ok' => false, 'error' => 'Google Sign-In is not configured on this server.'], 503);
    }
    $credential = trim((string)($input['credential'] ?? ''));
    if ($credential === '') {
        respond(['ok' => false, 'error' => 'Missing Google credential.'], 400);
    }

    $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($credential);
    $ch = curl_init($verifyUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $info = json_decode((string)$resp, true);
    $emailVerified = ($info['email_verified'] ?? '') === 'true' || ($info['email_verified'] ?? false) === true;
    if ($httpCode !== 200 || !is_array($info) || ($info['aud'] ?? '') !== $clientId || empty($info['sub']) || !$emailVerified) {
        respond(['ok' => false, 'error' => 'Google token verification failed.'], 401);
    }

    $sub = (string)$info['sub'];
    $email = strtolower(trim((string)($info['email'] ?? '')));
    $name = trim((string)($info['name'] ?? ($email ? explode('@', $email)[0] : 'Learner')));
    $name = substr($name, 0, 40);
    $localPart = $email !== '' ? explode('@', $email)[0] : ('user_' . substr(preg_replace('/[^a-z0-9]/', '', $sub), 0, 8));
    $baseUser = substr(preg_replace('/[^a-zA-Z0-9_.\-]/', '', $localPart), 0, 24);
    if (strlen($baseUser) < 3) $baseUser = 'user_' . substr(preg_replace('/[^a-z0-9]/', '', $sub), 0, 6);
    $chosenUsername = trim((string)($input['chosen_username'] ?? ''));

    $pdo = get_db($dbFile);
    $stmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, notif_prefs_json, progress_json FROM users WHERE (email != "" AND lower(email) = lower(?)) OR lower(username) = lower(?) OR lower(username) = lower(?) LIMIT 1');
    $stmt->execute([$email, $email, $baseUser]);
    $row = $stmt->fetch();

    if ($row) {
        $existingEmail = strtolower((string)($row['email'] ?? ''));
        if ($existingEmail !== '' && $email !== '' && $existingEmail !== $email) {
            $row = false;
        } elseif ($email !== '' && $existingEmail === '') {
            $pdo->prepare('UPDATE users SET email = ?, updated_at = ? WHERE id = ?')->execute([$email, date('c'), (int)$row['id']]);
            $row['email'] = $email;
        }
    }

    if (!$row) {
        $finalUsername = $chosenUsername !== '' ? $chosenUsername : $baseUser;
        if (!preg_match('/^[a-zA-Z0-9_.\-]{3,24}$/', $finalUsername)) {
            respond(['ok' => false, 'needsUsername' => true, 'suggestedUsername' => $baseUser . rand(10, 99), 'error' => 'Please choose a valid username (3–24 characters).'], 400);
        }
        $dup = $pdo->prepare('SELECT id FROM users WHERE lower(username) = lower(?) LIMIT 1');
        $dup->execute([$finalUsername]);
        if ($dup->fetch()) {
            respond([
                'ok' => false,
                'needsUsername' => true,
                'suggestedUsername' => $baseUser . rand(10, 99),
                'error' => 'Username "' . $finalUsername . '" is already taken. Please choose a different username.',
            ], 409);
        }
        $initialProg = isset($input['progress']) && is_array($input['progress'])
            ? sanitize_progress($input['progress'])
            : default_progress();
        $now = date('c');
        $randHash = hash_password_secure(bin2hex(random_bytes(24)));
        $ins = $pdo->prepare('INSERT INTO users (username, email, display_name, password_hash, progress_json, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$finalUsername, $email, $name ?: $finalUsername, $randHash, json_encode($initialProg, JSON_UNESCAPED_UNICODE), $now, $now]);
        $newId = (int)$pdo->lastInsertId();
        $row = [
            'id' => $newId,
            'username' => $finalUsername,
            'email' => $email,
            'display_name' => $name ?: $finalUsername,
            'is_admin' => 0,
            'progress_json' => json_encode($initialProg, JSON_UNESCAPED_UNICODE),
        ];
    }

    session_regenerate_id(true);
    $_SESSION['study_user_id'] = (int)$row['id'];

    respond([
        'ok' => true,
        'user' => format_user_payload($row, $pdo),
        'progress' => decode_progress((string)$row['progress_json']),
    ]);
}

// --- POST/GET ?action=logout ---
if ($action === 'logout') {
    $logoutUid = (int)($_SESSION['study_user_id'] ?? 0);
    if ($logoutUid > 0) {
        try {
            $pdo = get_db($dbFile);
            $uStmt = $pdo->prepare('SELECT is_temp FROM users WHERE id = ? LIMIT 1');
            $uStmt->execute([$logoutUid]);
            $uRow = $uStmt->fetch();
            if ($uRow && (int)($uRow['is_temp'] ?? 0) === 1) {
                // Ensure signed-out guest accounts never continue receiving push notifications
                $pdo->prepare('DELETE FROM push_subscriptions WHERE user_id = ?')->execute([$logoutUid]);
            }
        } catch (Throwable $e) {}
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    respond(['ok' => true]);
}

// --- GET ?action=me ---
if ($action === 'me') {
    $pdo = get_db($dbFile);
    $row = current_user_row($pdo);
    if (!$row) {
        respond(['ok' => true, 'authenticated' => false]);
    }
    respond([
        'ok' => true,
        'authenticated' => true,
        'user' => format_user_payload($row, $pdo),
        'progress' => decode_progress((string)$row['progress_json']),
    ]);
}

// --- POST ?action=update_profile ---
if ($action === 'update_profile') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $row = current_user_row($pdo);
    if (!$row) {
        respond(['ok' => false, 'error' => 'Sign in to update your profile.'], 401);
    }
    $uid = (int)$row['id'];
    $displayName = (string)$row['display_name'];
    if (array_key_exists('display_name', $input)) {
        $candidate = trim((string)$input['display_name']);
        $candidate = trim(preg_replace('/\s+/', ' ', $candidate));
        if (strlen($candidate) < 1 || strlen($candidate) > 40) {
            respond(['ok' => false, 'error' => 'Display name must be between 1 and 40 characters.'], 400);
        }
        $displayName = $candidate;
    }

    $currentPrefs = decode_notif_prefs((string)($row['notif_prefs_json'] ?? ''));
    $hasPrefsUpdate = isset($input['notif_prefs']) && is_array($input['notif_prefs']);
    $newPrefs = $hasPrefsUpdate ? sanitize_notif_prefs($input['notif_prefs'], $currentPrefs) : $currentPrefs;
    $prefsJson = json_encode($newPrefs, JSON_UNESCAPED_UNICODE);

    $now = date('c');
    $stmt = $pdo->prepare('UPDATE users SET display_name = ?, notif_prefs_json = ?, updated_at = ? WHERE id = ?');
    $stmt->execute([$displayName, $prefsJson, $now, $uid]);
    $row['display_name'] = $displayName;
    $row['notif_prefs_json'] = $prefsJson;

    if ($hasPrefsUpdate) {
        sync_user_notif_prefs_to_subs($pdo, $uid, $newPrefs);
    }

    respond([
        'ok' => true,
        'user' => format_user_payload($row, $pdo),
    ]);
}

// --- POST ?action=save ---
if ($action === 'save') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $row = current_user_row($pdo);
    if (!$row) {
        respond(['ok' => false, 'error' => 'Sign in to save progress.'], 401);
    }
    $raw = $input['progress'] ?? null;
    if (!is_array($raw)) {
        respond(['ok' => false, 'error' => 'Missing progress payload.'], 400);
    }

    $clean = sanitize_progress($raw);
    $isMerge = !empty($input['merge']);
    // Guard against client-side XP tampering (+250 per normal save; +2500 for merged offline sessions)
    $existingProg = decode_progress((string)$row['progress_json']);
    if ($isMerge) {
        $clean = merge_progress($existingProg, $clean);
    }
    $maxDelta = $isMerge ? 2500 : 250;
    $maxAllowedXp = ((int)$existingProg['xp']) + $maxDelta;
    if ($clean['xp'] > $maxAllowedXp) {
        $clean['xp'] = $maxAllowedXp;
    }
    $stmt = $pdo->prepare('UPDATE users SET progress_json = ?, updated_at = ? WHERE id = ?');
    $stmt->execute([json_encode($clean, JSON_UNESCAPED_UNICODE), date('c'), (int)$row['id']]);

    respond(['ok' => true, 'progress' => $clean]);
}

// --- GET ?action=leaderboard (&group_id=optional) ---
if ($action === 'leaderboard') {
    $pdo = get_db($dbFile);
    $meId = (int)($_SESSION['study_user_id'] ?? 0);
    $meRow = current_user_row($pdo);
    $groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
    $groupName = '';

    if ($groupId > 0) {
        $gStmt = $pdo->prepare('SELECT id, name FROM study_groups WHERE id = ? LIMIT 1');
        $gStmt->execute([$groupId]);
        $gRow = $gStmt->fetch();
        if ($gRow) {
            $groupName = (string)$gRow['name'];
            $stmt = $pdo->prepare('
                SELECT u.id, u.username, u.display_name, u.progress_json
                FROM users u
                INNER JOIN study_group_members m ON m.user_id = u.id
                WHERE m.group_id = ?
            ');
            $stmt->execute([$groupId]);
            $userRows = $stmt->fetchAll();
        } else {
            $groupId = 0;
            $userRows = $pdo->query('SELECT id, username, display_name, progress_json FROM users')->fetchAll();
        }
    } else {
        $userRows = $pdo->query('SELECT id, username, display_name, progress_json FROM users')->fetchAll();
    }

    $availableGroups = [];
    if (is_admin_row($meRow)) {
        foreach ($pdo->query('SELECT id, name FROM study_groups ORDER BY name ASC')->fetchAll() as $ag) {
            $availableGroups[] = ['id' => (int)$ag['id'], 'name' => (string)$ag['name']];
        }
    } elseif ($meId > 0) {
        $availableGroups = get_user_groups($pdo, $meId);
    }

    $rows = [];
    foreach ($userRows as $u) {
        $p = decode_progress((string)$u['progress_json']);
        $xp = (int)$p['xp'];
        $answered = (int)$p['answered'];
        $correct = (int)$p['correct'];
        $accuracy = $answered > 0 ? (int)round(($correct / $answered) * 100) : 0;
        $level = (int)floor($xp / 100) + 1;
        $rows[] = [
            'username' => (string)$u['display_name'],
            'picture' => '',
            'xp' => $xp,
            'level' => $level,
            'accuracy' => $accuracy,
            'answered' => $answered,
            'bestStreak' => (int)$p['bestStreak'],
            'completedCount' => count($p['completedUnits']),
            'booksStudiedCount' => count($p['booksStudied']),
            'isMe' => ($meId > 0 && (int)$u['id'] === $meId),
        ];
    }

    usort($rows, function ($a, $b) {
        if ($b['xp'] !== $a['xp']) return $b['xp'] <=> $a['xp'];
        if ($b['accuracy'] !== $a['accuracy']) return $b['accuracy'] <=> $a['accuracy'];
        return $b['bestStreak'] <=> $a['bestStreak'];
    });

    foreach ($rows as $idx => &$r) {
        $r['rank'] = $idx + 1;
    }
    unset($r);

    respond([
        'ok' => true,
        'totalUsers' => count($rows),
        'groupId' => $groupId,
        'groupName' => $groupName,
        'availableGroups' => $availableGroups,
        'leaders' => $rows,
    ]);
}

// --- ADMIN ENDPOINTS (ONLY pyledw) ---
if (strpos($action, 'admin_') === 0) {
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!is_admin_row($meRow)) {
        respond(['ok' => false, 'error' => 'Admin access required.'], 403);
    }

    if ($action === 'admin_overview') {
        $groups = [];
        $gStmt = $pdo->query('
            SELECT g.id, g.name, COUNT(m.user_id) AS member_count
            FROM study_groups g
            LEFT JOIN study_group_members m ON m.group_id = g.id
            GROUP BY g.id, g.name
            ORDER BY g.name ASC
        ');
        foreach ($gStmt->fetchAll() as $g) {
            $groups[] = [
                'id' => (int)$g['id'],
                'name' => (string)$g['name'],
                'memberCount' => (int)$g['member_count'],
            ];
        }

        $users = [];
        $uStmt = $pdo->query('SELECT id, username, email, display_name, is_admin, is_greeter, progress_json, created_at FROM users ORDER BY id ASC');
        foreach ($uStmt->fetchAll() as $u) {
            $p = decode_progress((string)$u['progress_json']);
            $uid = (int)$u['id'];
            $users[] = [
                'id' => $uid,
                'username' => (string)$u['username'],
                'email' => (string)($u['email'] ?? ''),
                'displayName' => (string)$u['display_name'],
                'xp' => (int)$p['xp'],
                'isAdmin' => is_admin_row($u),
                'isGreeter' => is_greeter_row($u, $pdo),
                'isExplicitGreeter' => (int)($u['is_greeter'] ?? 0) === 1,
                'groups' => get_user_groups($pdo, $uid),
            ];
        }
        respond(['ok' => true, 'groups' => $groups, 'users' => $users]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    if ($action === 'admin_adjust_score') {
        $uid = (int)($input['user_id'] ?? 0);
        $newXp = max(0, min(500000, (int)($input['xp'] ?? 0)));
        $stmt = $pdo->prepare('SELECT id, progress_json FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $target = $stmt->fetch();
        if (!$target) respond(['ok' => false, 'error' => 'User not found.'], 404);
        $p = decode_progress((string)$target['progress_json']);
        $p['xp'] = $newXp;
        $p['updatedAt'] = date('c');
        $upd = $pdo->prepare('UPDATE users SET progress_json = ?, updated_at = ? WHERE id = ?');
        $upd->execute([json_encode($p, JSON_UNESCAPED_UNICODE), date('c'), $uid]);
        respond(['ok' => true, 'user_id' => $uid, 'xp' => $newXp]);
    }

    if ($action === 'admin_delete_user') {
        $uid = (int)($input['user_id'] ?? 0);
        if ($uid === (int)$meRow['id']) {
            respond(['ok' => false, 'error' => 'You cannot delete the account you are currently signed in with.'], 400);
        }
        $stmt = $pdo->prepare('SELECT id, username FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $target = $stmt->fetch();
        if (!$target) respond(['ok' => false, 'error' => 'User not found.'], 404);
        $pdo->prepare('DELETE FROM study_group_members WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM push_subscriptions WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM greeter_chat_reads WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        respond(['ok' => true, 'deleted_user_id' => $uid]);
    }

    if ($action === 'admin_merge_users') {
        $srcId = (int)($input['source_user_id'] ?? 0);
        $dstId = (int)($input['target_user_id'] ?? 0);
        if ($srcId <= 0 || $dstId <= 0 || $srcId === $dstId) {
            respond(['ok' => false, 'error' => 'Choose two different accounts to merge.'], 400);
        }
        if ($srcId === (int)$meRow['id']) {
            respond(['ok' => false, 'error' => 'Sign in as the target account first, or merge the other account into this one.'], 400);
        }
        $sStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $sStmt->execute([$srcId]);
        $src = $sStmt->fetch();
        $dStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $dStmt->execute([$dstId]);
        $dst = $dStmt->fetch();
        if (!$src || !$dst) respond(['ok' => false, 'error' => 'User not found.'], 404);

        $sp = decode_progress((string)$src['progress_json']);
        $dp = decode_progress((string)$dst['progress_json']);
        $merged = [
            'xp' => max((int)$sp['xp'], (int)$dp['xp']),
            'answered' => max((int)$sp['answered'], (int)$dp['answered']),
            'correct' => max((int)$sp['correct'], (int)$dp['correct']),
            'streak' => max((int)$sp['streak'], (int)$dp['streak']),
            'bestStreak' => max((int)$sp['bestStreak'], (int)$dp['bestStreak']),
            'perfectRounds' => max((int)$sp['perfectRounds'], (int)$dp['perfectRounds']),
            'booksSorted' => max((int)$sp['booksSorted'], (int)$dp['booksSorted']),
            'booksStudied' => array_values(array_unique(array_merge($dp['booksStudied'], $sp['booksStudied']))),
            'completedUnits' => array_values(array_unique(array_merge($dp['completedUnits'], $sp['completedUnits']))),
            'answeredCorrectIds' => array_values(array_unique(array_merge($dp['answeredCorrectIds'], $sp['answeredCorrectIds']))),
            'studiedIds' => array_values(array_unique(array_merge($dp['studiedIds'], $sp['studiedIds']))),
            'dailyStreak' => max((int)$sp['dailyStreak'], (int)$dp['dailyStreak']),
            'bestDailyStreak' => max((int)$sp['bestDailyStreak'], (int)$dp['bestDailyStreak']),
            'streakFreezes' => min(5, max((int)$sp['streakFreezes'], (int)$dp['streakFreezes'])),
            'activeDates' => array_values(array_unique(array_merge($dp['activeDates'], $sp['activeDates']))),
            'frozenDates' => array_values(array_unique(array_merge($dp['frozenDates'], $sp['frozenDates']))),
            'updatedAt' => date('c'),
        ];

        $newEmail = trim((string)($dst['email'] ?? ''));
        if ($newEmail === '') {
            $srcEmail = trim((string)($src['email'] ?? ''));
            if ($srcEmail !== '') $newEmail = $srcEmail;
            elseif (strpos((string)$src['username'], '@') !== false) $newEmail = strtolower((string)$src['username']);
        }

        $mergedGreeter = max((int)($src['is_greeter'] ?? 0), (int)($dst['is_greeter'] ?? 0));
        $mergedAdmin = max((int)($src['is_admin'] ?? 0), (int)($dst['is_admin'] ?? 0));
        $mergedTemp = min((int)($src['is_temp'] ?? 0), (int)($dst['is_temp'] ?? 0));
        $mergedVisitorId = (int)($dst['visitor_id'] ?? 0);
        if ($mergedVisitorId <= 0) {
            $mergedVisitorId = (int)($src['visitor_id'] ?? 0);
        }
        $pdo->prepare('UPDATE users SET email = ?, is_admin = ?, is_greeter = ?, is_temp = ?, visitor_id = ?, progress_json = ?, updated_at = ? WHERE id = ?')
            ->execute([$newEmail, $mergedAdmin, $mergedGreeter, $mergedTemp, $mergedVisitorId, json_encode($merged, JSON_UNESCAPED_UNICODE), date('c'), $dstId]);
        $pdo->prepare('UPDATE OR IGNORE study_group_members SET user_id = ? WHERE user_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('DELETE FROM study_group_members WHERE user_id = ?')->execute([$srcId]);
        $pdo->prepare('DELETE FROM greeter_chat_reads WHERE user_id = ?')->execute([$srcId]);
        $pdo->prepare('DELETE FROM group_chat_reads WHERE user_id = ?')->execute([$srcId]);
        $pdo->prepare('DELETE FROM user_thread_states WHERE user_id = ?')->execute([$srcId]);
        $pdo->prepare('DELETE FROM chat_typing WHERE user_id = ? OR partner_id = ?')->execute([$srcId, $srcId]);
        $pdo->prepare('UPDATE push_subscriptions SET user_id = ? WHERE user_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('UPDATE messages SET recipient_id = ? WHERE recipient_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('UPDATE messages SET sender_id = ? WHERE sender_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('UPDATE visitor_group_chats SET visitor_user_id = ? WHERE visitor_user_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('UPDATE visitor_notes SET author_id = ? WHERE author_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('UPDATE visitor_visits SET recorded_by_user_id = ? WHERE recorded_by_user_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('UPDATE visitors SET created_by_user_id = ? WHERE created_by_user_id = ?')->execute([$dstId, $srcId]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$srcId]);

        respond(['ok' => true, 'merged_into' => $dstId, 'deleted_source' => $srcId]);
    }

    if ($action === 'admin_create_group') {
        $name = trim(preg_replace('/\s+/', ' ', (string)($input['name'] ?? '')));
        if (strlen($name) < 2 || strlen($name) > 40) {
            respond(['ok' => false, 'error' => 'Group name must be 2–40 characters.'], 400);
        }
        try {
            $ins = $pdo->prepare('INSERT INTO study_groups (name, created_at) VALUES (?, ?)');
            $ins->execute([$name, date('c')]);
            respond(['ok' => true, 'id' => (int)$pdo->lastInsertId(), 'name' => $name]);
        } catch (Throwable $e) {
            respond(['ok' => false, 'error' => 'A group with that name already exists.'], 409);
        }
    }

    if ($action === 'admin_delete_group') {
        $gid = (int)($input['group_id'] ?? 0);
        $pdo->prepare('DELETE FROM study_group_members WHERE group_id = ?')->execute([$gid]);
        $pdo->prepare('DELETE FROM study_groups WHERE id = ?')->execute([$gid]);
        respond(['ok' => true, 'deleted_group_id' => $gid]);
    }

    if ($action === 'admin_assign_group') {
        $uid = (int)($input['user_id'] ?? 0);
        $gid = (int)($input['group_id'] ?? 0);
        $member = !empty($input['member']);
        if ($uid <= 0 || $gid <= 0) {
            respond(['ok' => false, 'error' => 'Invalid user or group.'], 400);
        }
        if ($member) {
            $ins = $pdo->prepare('INSERT OR IGNORE INTO study_group_members (group_id, user_id, joined_at) VALUES (?, ?, ?)');
            $ins->execute([$gid, $uid, date('c')]);
        } else {
            $del = $pdo->prepare('DELETE FROM study_group_members WHERE group_id = ? AND user_id = ?');
            $del->execute([$gid, $uid]);
        }
        respond(['ok' => true]);
    }

    if ($action === 'admin_send_push') {
        $gid = (int)($input['group_id'] ?? 0);
        $title = trim((string)($input['title'] ?? 'Woodson Chapel'));
        $body = trim((string)($input['body'] ?? ''));
        $url = trim((string)($input['url'] ?? '/study/?tab=mailbox'));
        $sendAt = trim((string)($input['send_at'] ?? ''));
        if ($body === '' || strlen($body) > 500) {
            respond(['ok' => false, 'error' => 'Message must be 1–500 characters.'], 400);
        }

        // Scheduled push for a future date/time
        if ($sendAt !== '') {
            $ts = strtotime($sendAt);
            if ($ts === false) {
                respond(['ok' => false, 'error' => 'Invalid schedule date/time.'], 400);
            }
            $isoAt = gmdate('Y-m-d H:i:s', $ts);
            $ins = $pdo->prepare('INSERT INTO scheduled_pushes (group_id, title, body, send_at, created_at) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$gid, $title ?: 'Woodson Chapel', $body, $isoAt, date('c')]);
            respond(['ok' => true, 'scheduled' => true, 'id' => (int)$pdo->lastInsertId(), 'send_at' => $isoAt]);
        }

        // Immediate push + deliver into recipients' Mailboxes
        if ($gid > 0) {
            $uStmt = $pdo->prepare('SELECT user_id FROM study_group_members WHERE group_id = ?');
            $uStmt->execute([$gid]);
            $recipientIds = array_map(fn($r) => (int)$r['user_id'], $uStmt->fetchAll());
            $stmt = $pdo->prepare('
                SELECT ps.*
                FROM push_subscriptions ps
                INNER JOIN study_group_members m ON m.user_id = ps.user_id
                WHERE m.group_id = ? AND ps.event_reminders = 1
            ');
            $stmt->execute([$gid]);
            $subs = $stmt->fetchAll();
        } else {
            $recipientIds = array_map(fn($r) => (int)$r['id'], $pdo->query('SELECT id FROM users')->fetchAll());
            $subs = $pdo->query('SELECT * FROM push_subscriptions WHERE event_reminders = 1')->fetchAll();
        }

        $msgIns = $pdo->prepare('INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
        $now = date('c');
        $senderName = (string)$meRow['display_name'];
        foreach ($recipientIds as $rid) {
            $msgIns->execute([(int)$meRow['id'], $senderName, $rid, $title ?: 'Woodson Chapel', $body, $now]);
        }

        if (!$subs) {
            respond(['ok' => true, 'sent' => 0, 'failed' => 0, 'deliveredToMailbox' => count($recipientIds)]);
        }
        $pushUrl = ($url && $url !== '/study/?tab=mailbox')
            ? $url
            : ('/study/?tab=mailbox&chat=' . (int)$meRow['id']);
        $res = woodson_send_push_batch($pdo, $dataDir, $subs, $title ?: 'Woodson Chapel', $body, $pushUrl);
        respond(array_merge(['ok' => true, 'deliveredToMailbox' => count($recipientIds)], $res));
    }

    if ($action === 'admin_toggle_admin') {
        $uid = (int)($input['user_id'] ?? 0);
        $makeAdmin = !empty($input['is_admin']) ? 1 : 0;
        $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $target = $stmt->fetch();
        if (!$target) respond(['ok' => false, 'error' => 'User not found.'], 404);
        $tu = strtolower((string)$target['username']);
        $te = strtolower((string)($target['email'] ?? ''));
        if (!$makeAdmin && ($tu === 'pyledw' || $te === 'pyledw@gmail.com')) {
            respond(['ok' => false, 'error' => 'Primary admin cannot be demoted.'], 400);
        }
        $pdo->prepare('UPDATE users SET is_admin = ?, updated_at = ? WHERE id = ?')->execute([$makeAdmin, date('c'), $uid]);
        respond(['ok' => true, 'user_id' => $uid, 'is_admin' => (bool)$makeAdmin]);
    }

    if ($action === 'admin_toggle_greeter') {
        $uid = (int)($input['user_id'] ?? 0);
        $makeGreeter = !empty($input['is_greeter']) ? 1 : 0;
        $stmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $target = $stmt->fetch();
        if (!$target) respond(['ok' => false, 'error' => 'User not found.'], 404);
        $pdo->prepare('UPDATE users SET is_greeter = ?, updated_at = ? WHERE id = ?')->execute([$makeGreeter, date('c'), $uid]);
        $target['is_greeter'] = $makeGreeter;
        respond([
            'ok' => true,
            'user_id' => $uid,
            'is_greeter' => is_greeter_row($target),
            'is_explicit_greeter' => (bool)$makeGreeter,
        ]);
    }

    if ($action === 'admin_delete_scheduled') {
        $sid = (int)($input['id'] ?? 0);
        $pdo->prepare('DELETE FROM scheduled_pushes WHERE id = ?')->execute([$sid]);
        respond(['ok' => true]);
    }

    respond(['ok' => false, 'error' => 'Unknown admin action.'], 400);
}

// --- IN-APP MAILBOX ENDPOINTS ---
if ($action === 'messages_list') {
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) {
        respond(['ok' => false, 'error' => 'Sign in to view your mailbox.'], 401);
    }
    $meId = (int)$meRow['id'];
    $meIsGreeter = is_greeter_row($meRow, $pdo);
    $meIsTempForSurface = (int)($meRow['is_temp'] ?? 0) === 1;
    $reqSurface = strtolower(trim((string)($_GET['surface'] ?? '')));
    if ($meIsTempForSurface) {
        $reqSurface = 'website';
    }
    if (in_array($reqSurface, ['website', 'study', 'greeters'], true)) {
        try {
            $pdo->prepare("UPDATE push_subscriptions SET last_chat_surface = ? WHERE user_id = ? AND COALESCE(last_chat_surface, '') != ?")->execute([$reqSurface, $meId, $reqSurface]);
        } catch (Throwable $e) {}
    }

    // Load per-user archive / delete conversation states
    $stateStmt = $pdo->prepare('SELECT partner_id, state, cleared_before_id FROM user_thread_states WHERE user_id = ?');
    $stateStmt->execute([$meId]);
    $threadStatesMap = [];
    $clearedMap = [];
    foreach ($stateStmt->fetchAll() as $stRow) {
        $pidKey = (int)$stRow['partner_id'];
        $threadStatesMap[(string)$pidKey] = (string)$stRow['state'];
        $clearedMap[$pidKey] = (int)$stRow['cleared_before_id'];
    }

    $stmt = $pdo->prepare('
        SELECT id, sender_id, sender_name, subject, body, is_read, created_at
        FROM messages
        WHERE recipient_id = ?
        ORDER BY id DESC
        LIMIT 150
    ');
    $stmt->execute([$meId]);
    $msgs = [];
    $unread = 0;
    foreach ($stmt->fetchAll() as $m) {
        $mid = (int)$m['id'];
        $sid = (int)$m['sender_id'];
        if (isset($clearedMap[$sid]) && $mid <= $clearedMap[$sid]) {
            continue;
        }
        $isArchived = ($threadStatesMap[(string)$sid] ?? 'active') === 'archived';
        $isRead = (int)$m['is_read'] === 1;
        if (!$isRead && !$isArchived) $unread++;
        $msgs[] = [
            'id' => $mid,
            'senderId' => $sid,
            'senderName' => (string)$m['sender_name'],
            'subject' => (string)$m['subject'],
            'body' => (string)$m['body'],
            'isRead' => $isRead,
            'createdAt' => (string)$m['created_at'],
        ];
    }

    // Unified Greeters Team Chat (recipient_id = -1) integrated into existing Mailbox for Greeters/Admins
    if ($meIsGreeter) {
        $grStmt = $pdo->prepare('SELECT last_read_id FROM greeter_chat_reads WHERE user_id = ? LIMIT 1');
        $grStmt->execute([$meId]);
        $lastGreeterReadId = (int)($grStmt->fetch()['last_read_id'] ?? 0);
        $greeterClearedBefore = $clearedMap[WOODSON_GREETERS_CHAT_ID] ?? 0;
        $greeterArchived = ($threadStatesMap[(string)WOODSON_GREETERS_CHAT_ID] ?? 'active') === 'archived';

        $gmStmt = $pdo->prepare('
            SELECT id, sender_id, sender_name, subject, body, created_at
            FROM messages
            WHERE recipient_id = ? AND sender_id != ?
            ORDER BY id DESC
            LIMIT 150
        ');
        $gmStmt->execute([WOODSON_GREETERS_CHAT_ID, $meId]);
        foreach ($gmStmt->fetchAll() as $gm) {
            $gmid = (int)$gm['id'];
            if ($gmid <= $greeterClearedBefore) {
                continue;
            }
            $isRead = ($gmid <= $lastGreeterReadId);
            if (!$isRead && !$greeterArchived) $unread++;
            $msgs[] = [
                'id' => $gmid,
                'senderId' => WOODSON_GREETERS_CHAT_ID,
                'senderName' => 'Greeters Team Chat',
                'authorId' => (int)$gm['sender_id'],
                'authorName' => (string)$gm['sender_name'],
                'subject' => 'Greeters Chat',
                'body' => (string)$gm['body'],
                'isRead' => $isRead,
                'createdAt' => (string)$gm['created_at'],
            ];
        }
    }

    if ($meIsGreeter) {
        $sentStmt = $pdo->prepare('
            SELECT m.id, m.recipient_id, u.display_name AS recipient_name, m.subject, m.body, m.created_at
            FROM messages m
            LEFT JOIN users u ON u.id = m.recipient_id
            WHERE m.sender_id = ? AND (m.recipient_id > 0 OR m.recipient_id = ?)
            ORDER BY m.id DESC
            LIMIT 150
        ');
        $sentStmt->execute([$meId, WOODSON_GREETERS_CHAT_ID]);
    } else {
        $sentStmt = $pdo->prepare('
            SELECT m.id, m.recipient_id, u.display_name AS recipient_name, m.subject, m.body, m.created_at
            FROM messages m
            LEFT JOIN users u ON u.id = m.recipient_id
            WHERE m.sender_id = ? AND m.recipient_id > 0
            ORDER BY m.id DESC
            LIMIT 150
        ');
        $sentStmt->execute([$meId]);
    }
    $sentMsgs = [];
    foreach ($sentStmt->fetchAll() as $sm) {
        $smid = (int)$sm['id'];
        $rid = (int)$sm['recipient_id'];
        if (isset($clearedMap[$rid]) && $smid <= $clearedMap[$rid]) {
            continue;
        }
        $sentMsgs[] = [
            'id' => $smid,
            'recipientId' => $rid,
            'recipientName' => $rid === WOODSON_GREETERS_CHAT_ID
                ? 'Greeters Team Chat'
                : (string)($sm['recipient_name'] ?: 'User'),
            'subject' => (string)$sm['subject'],
            'body' => (string)$sm['body'],
            'createdAt' => (string)$sm['created_at'],
        ];
    }

    // Load accessible Visitor + Greeters Group Chats (thread_id <= -1001)
    if ($meIsGreeter) {
        $vgcRows = $pdo->query('SELECT * FROM visitor_group_chats ORDER BY created_at DESC')->fetchAll();
    } else {
        $vgcStmt = $pdo->prepare('SELECT * FROM visitor_group_chats WHERE visitor_user_id = ? ORDER BY created_at DESC');
        $vgcStmt->execute([$meId]);
        $vgcRows = $vgcStmt->fetchAll();
    }
    $groupThreadsMeta = [];
    $gReadStmt = $pdo->prepare('SELECT last_read_id FROM group_chat_reads WHERE thread_id = ? AND user_id = ? LIMIT 1');
    $gmGroupStmt = $pdo->prepare('
        SELECT id, sender_id, sender_name, subject, body, created_at
        FROM messages
        WHERE recipient_id = ?
        ORDER BY id DESC
        LIMIT 150
    ');
    $gTypeStmt = $pdo->prepare("
        SELECT COALESCE(NULLIF(TRIM(u.display_name), ''), u.username) AS display_name
        FROM chat_typing ct
        INNER JOIN users u ON u.id = ct.user_id
        WHERE ct.partner_id = ? AND ct.user_id != ? AND ct.updated_at >= ?
    ");
    $groupTypingNamesMap = [];
    $typingIds = [];

    foreach ($vgcRows as $vgc) {
        $tid = (int)$vgc['thread_id'];
        $gTitle = (string)$vgc['title'];
        $groupThreadsMeta[] = [
            'threadId' => $tid,
            'visitorId' => (int)$vgc['visitor_id'],
            'visitorUserId' => (int)$vgc['visitor_user_id'],
            'title' => $gTitle,
        ];
        $gReadStmt->execute([$tid, $meId]);
        $lastGroupReadId = (int)($gReadStmt->fetch()['last_read_id'] ?? 0);
        $gClearedBefore = $clearedMap[$tid] ?? 0;
        $gArchived = ($threadStatesMap[(string)$tid] ?? 'active') === 'archived';

        $gmGroupStmt->execute([$tid]);
        foreach ($gmGroupStmt->fetchAll() as $gm) {
            $gmid = (int)$gm['id'];
            if ($gmid <= $gClearedBefore) continue;
            $sid = (int)$gm['sender_id'];
            if ($sid === $meId) {
                $sentMsgs[] = [
                    'id' => $gmid,
                    'recipientId' => $tid,
                    'recipientName' => $gTitle,
                    'subject' => (string)$gm['subject'],
                    'body' => (string)$gm['body'],
                    'createdAt' => (string)$gm['created_at'],
                ];
            } else {
                $isRead = ($gmid <= $lastGroupReadId);
                if (!$isRead && !$gArchived) $unread++;
                $msgs[] = [
                    'id' => $gmid,
                    'senderId' => $tid,
                    'senderName' => $gTitle,
                    'authorId' => $sid,
                    'authorName' => (string)$gm['sender_name'],
                    'subject' => (string)$gm['subject'],
                    'body' => (string)$gm['body'],
                    'isRead' => $isRead,
                    'createdAt' => (string)$gm['created_at'],
                ];
            }
        }

        $gTypeStmt->execute([$tid, $meId, time() - 5]);
        $tNames = array_map(fn($r) => (string)$r['display_name'], $gTypeStmt->fetchAll());
        if ($tNames) {
            $groupTypingNamesMap[(string)$tid] = $tNames;
            $typingIds[] = $tid;
        }
    }

    $typingStmt = $pdo->prepare('SELECT user_id FROM chat_typing WHERE partner_id = ? AND updated_at >= ?');
    $typingStmt->execute([$meId, time() - 5]);
    $typingIds = array_values(array_unique(array_merge(
        $typingIds,
        array_map(fn($r) => (int)$r['user_id'], $typingStmt->fetchAll())
    )));

    $greeterTypingNames = [];
    if ($meIsGreeter) {
        $gtStmt = $pdo->prepare("
            SELECT COALESCE(NULLIF(TRIM(u.display_name), ''), u.username) AS display_name
            FROM chat_typing ct
            INNER JOIN users u ON u.id = ct.user_id
            WHERE ct.partner_id = ? AND ct.user_id != ? AND ct.updated_at >= ?
        ");
        $gtStmt->execute([WOODSON_GREETERS_CHAT_ID, $meId, time() - 5]);
        $greeterTypingNames = array_map(fn($r) => (string)$r['display_name'], $gtStmt->fetchAll());
        if (count($greeterTypingNames) > 0) {
            $typingIds[] = WOODSON_GREETERS_CHAT_ID;
        }
    }

    $meIsTemp = (int)($meRow['is_temp'] ?? 0) === 1;
    $users = [];
    if (!$meIsTemp) {
        if ($meIsGreeter) {
            $users[] = ['id' => WOODSON_GREETERS_CHAT_ID, 'username' => 'greeters', 'name' => 'Greeters Team Chat'];
        }
        foreach ($pdo->query('SELECT id, username, display_name, is_admin, is_greeter, is_temp, email FROM users ORDER BY display_name ASC')->fetchAll() as $u) {
            if ((int)$u['id'] === $meId) continue;
            // Hide other guests' temp accounts from non-greeters
            if ((int)($u['is_temp'] ?? 0) === 1 && !$meIsGreeter) continue;
            $users[] = [
                'id' => (int)$u['id'],
                'username' => (string)$u['username'],
                'name' => (string)$u['display_name'],
                'isGreeter' => is_greeter_row($u, $pdo),
                'isTemp' => (int)($u['is_temp'] ?? 0) === 1,
            ];
        }
    }
    // Only include archived state if there is actually a message visible for that partner
    $visiblePartners = [];
    foreach ($msgs as $mm) {
        $visiblePartners[(string)$mm['senderId']] = true;
    }
    foreach ($sentMsgs as $smm) {
        $visiblePartners[(string)$smm['recipientId']] = true;
    }
    $archivedCount = 0;
    foreach ($threadStatesMap as $pk => $stVal) {
        if ($stVal === 'archived' && isset($visiblePartners[$pk])) {
            $archivedCount++;
        }
    }

    respond([
        'ok' => true,
        'unread' => $unread,
        'archivedCount' => $archivedCount,
        'threadStates' => $threadStatesMap,
        'groupThreads' => $groupThreadsMeta,
        'groupTypingNames' => $groupTypingNamesMap,
        'isGreeter' => $meIsGreeter,
        'messages' => $msgs,
        'sentMessages' => $sentMsgs,
        'typingIds' => $typingIds,
        'greeterTypingNames' => $greeterTypingNames,
        'users' => $users,
    ]);
}

if ($action === 'message_send') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) {
        respond(['ok' => false, 'error' => 'Sign in to send messages.'], 401);
    }
    enforce_rate_limit($pdo, 'msg:' . (int)$meRow['id'], 25, 300);
    $recipientId = (int)($input['recipient_id'] ?? 0);
    $subject = trim((string)($input['subject'] ?? 'Message'));
    $body = trim((string)($input['body'] ?? ''));
    if (($recipientId <= 0 && $recipientId !== WOODSON_GREETERS_CHAT_ID && $recipientId > -1001) || $body === '' || strlen($body) > 1000) {
        respond(['ok' => false, 'error' => 'Please select a recipient and enter a message.'], 400);
    }

    // Visitor + Greeters Group Chat (thread_id <= -1001)
    if ($recipientId <= -1001) {
        $vgcStmt = $pdo->prepare('SELECT * FROM visitor_group_chats WHERE thread_id = ? LIMIT 1');
        $vgcStmt->execute([$recipientId]);
        $vgc = $vgcStmt->fetch();
        if (!$vgc) {
            respond(['ok' => false, 'error' => 'Group chat not found.'], 404);
        }
        $meId = (int)$meRow['id'];
        $meIsGreeter = is_greeter_row($meRow, $pdo);
        $isVisitorMember = ((int)$vgc['visitor_user_id'] > 0 && (int)$vgc['visitor_user_id'] === $meId);
        if (!$meIsGreeter && !$isVisitorMember) {
            respond(['ok' => false, 'error' => 'You do not have access to this group chat.'], 403);
        }
        $senderName = (string)$meRow['display_name'];
        $now = date('c');
        $ins = $pdo->prepare('INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
        $ins->execute([$meId, $senderName, $recipientId, 'Group Chat', $body, $now]);
        $msgId = (int)$pdo->lastInsertId();

        $pdo->prepare('
            INSERT INTO group_chat_reads (thread_id, user_id, last_read_id, updated_at)
            VALUES (?, ?, ?, ?)
            ON CONFLICT(thread_id, user_id) DO UPDATE SET
                last_read_id = MAX(group_chat_reads.last_read_id, excluded.last_read_id),
                updated_at = excluded.updated_at
        ')->execute([$recipientId, $meId, $msgId, $now]);

        $pdo->prepare('DELETE FROM chat_typing WHERE user_id = ? AND partner_id = ?')->execute([$meId, $recipientId]);

        // Unarchive for sender
        $pdo->prepare("
            INSERT INTO user_thread_states (user_id, partner_id, state, cleared_before_id, updated_at)
            VALUES (?, ?, 'active', 0, ?)
            ON CONFLICT(user_id, partner_id) DO UPDATE SET state = 'active', updated_at = excluded.updated_at
        ")->execute([$meId, $recipientId, $now]);

        // Push to Greeters + Visitor's temp account (excluding sender)
        $targetSubs = woodson_get_greeter_push_subs($pdo, $meId, 'greeter_chat_alerts');
        $vUid = (int)$vgc['visitor_user_id'];
        $visitorOnlySubs = [];
        if ($vUid > 0 && $vUid !== $meId) {
            $vsStmt = $pdo->prepare('SELECT * FROM push_subscriptions WHERE user_id = ? AND COALESCE(message_alerts, 1) = 1');
            $vsStmt->execute([$vUid]);
            $visitorOnlySubs = $vsStmt->fetchAll();
        }

        $pushedDevices = 0;
        $preview = strlen($body) > 100 ? (substr($body, 0, 97) . '...') : $body;
        $vIsTempStmt = $pdo->prepare('SELECT is_temp FROM users WHERE id = ? LIMIT 1');
        $groupedSubs = ['website' => [], 'study' => [], 'greeters' => []];
        $seenEndpoints = [];
        foreach ($targetSubs as $ts) {
            $ep = (string)$ts['endpoint'];
            if (isset($seenEndpoints[$ep])) continue;
            $seenEndpoints[$ep] = true;
            $surf = (string)($ts['last_chat_surface'] ?? 'website');
            if (!isset($groupedSubs[$surf])) $surf = 'website';
            $groupedSubs[$surf][] = $ts;
        }
        foreach ($visitorOnlySubs as $vs) {
            $ep = (string)$vs['endpoint'];
            if (isset($seenEndpoints[$ep])) continue;
            $seenEndpoints[$ep] = true;
            $vIsTempStmt->execute([(int)$vs['user_id']]);
            $isTempTarget = ((int)($vIsTempStmt->fetchColumn() ?: 0) === 1);
            $surf = $isTempTarget ? 'website' : (string)($vs['last_chat_surface'] ?? 'website');
            if (!isset($groupedSubs[$surf])) $surf = 'website';
            $groupedSubs[$surf][] = $vs;
        }
        foreach ($groupedSubs as $surf => $sList) {
            if (!$sList) continue;
            $destUrl = $surf === 'greeters'
                ? '/greeters.php#chat'
                : ($surf === 'study' ? ('/study/?tab=mailbox&chat=' . $recipientId) : ('/messages.php?chat=' . $recipientId));
            try {
                woodson_send_push_batch(
                    $pdo,
                    $dataDir,
                    $sList,
                    (string)$vgc['title'] . ' · ' . $senderName,
                    $preview,
                    $destUrl,
                    ['category' => 'greeters', 'partnerId' => $recipientId]
                );
                $pushedDevices += count($sList);
            } catch (Throwable $e) {
                // Never fail chat send due to a push delivery error
            }
        }
        respond(['ok' => true, 'messageId' => $msgId, 'pushedDevices' => $pushedDevices]);
    }

    if ($recipientId === WOODSON_GREETERS_CHAT_ID) {
        if (!is_greeter_row($meRow, $pdo)) {
            respond(['ok' => false, 'error' => 'Greeter permissions are required to post in Greeters Team Chat.'], 403);
        }
        $meId = (int)$meRow['id'];
        $senderName = (string)$meRow['display_name'];
        $now = date('c');
        $ins = $pdo->prepare("INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at) VALUES (?, ?, ?, 'Greeters Chat', ?, 0, ?)");
        try {
            $ins->execute([$meId, $senderName, WOODSON_GREETERS_CHAT_ID, $body, $now]);
            $msgId = (int)$pdo->lastInsertId();
        } catch (Throwable $e) {
            respond(['ok' => false, 'error' => 'Could not save Greeters message: ' . $e->getMessage()], 500);
        }

        try {
            $pdo->prepare('
                INSERT INTO greeter_chat_reads (user_id, last_read_id, updated_at)
                VALUES (?, ?, ?)
                ON CONFLICT(user_id) DO UPDATE SET
                    last_read_id = MAX(greeter_chat_reads.last_read_id, excluded.last_read_id),
                    updated_at = excluded.updated_at
            ')->execute([$meId, $msgId, $now]);
        } catch (Throwable $e) {}

        // Unarchive Greeters Team Chat for sender if they had archived it
        try {
            $pdo->prepare("
                INSERT INTO user_thread_states (user_id, partner_id, state, cleared_before_id, updated_at)
                VALUES (?, ?, 'active', 0, ?)
                ON CONFLICT(user_id, partner_id) DO UPDATE SET state = 'active', updated_at = excluded.updated_at
            ")->execute([$meId, WOODSON_GREETERS_CHAT_ID, $now]);
        } catch (Throwable $e) {}

        try {
            $pdo->prepare('DELETE FROM chat_typing WHERE user_id = ? AND partner_id = ?')->execute([$meId, WOODSON_GREETERS_CHAT_ID]);
        } catch (Throwable $e) {}

        $pushedDevices = 0;
        try {
            $subs = woodson_get_greeter_push_subs($pdo, $meId, 'greeter_chat_alerts');
            if ($subs) {
                $preview = strlen($body) > 100 ? (substr($body, 0, 97) . '...') : $body;
                woodson_send_push_batch(
                    $pdo,
                    $dataDir,
                    $subs,
                    'Greeters · ' . $senderName,
                    $preview,
                    '/study/?tab=mailbox&chat=-1',
                    ['category' => 'greeters', 'partnerId' => WOODSON_GREETERS_CHAT_ID]
                );
                $pushedDevices = count($subs);
            }
        } catch (Throwable $e) {
            // Never fail chat send due to a push delivery error
        }
        respond(['ok' => true, 'messageId' => $msgId, 'pushedDevices' => $pushedDevices]);
    }

    $rStmt = $pdo->prepare('SELECT id, display_name FROM users WHERE id = ? LIMIT 1');
    $rStmt->execute([$recipientId]);
    if (!$rStmt->fetch()) {
        respond(['ok' => false, 'error' => 'Recipient not found.'], 404);
    }
    // Guest (temp) accounts cannot initiate new DMs — only reply to people who have messaged them
    if ((int)($meRow['is_temp'] ?? 0) === 1) {
        $chkDm = $pdo->prepare('SELECT 1 FROM messages WHERE sender_id = ? AND recipient_id = ? LIMIT 1');
        $chkDm->execute([$recipientId, (int)$meRow['id']]);
        if (!$chkDm->fetchColumn()) {
            respond(['ok' => false, 'error' => 'Guest accounts can only reply to existing conversations.'], 403);
        }
    }
    $senderName = (string)$meRow['display_name'];
    $ins = $pdo->prepare('INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
    $ins->execute([(int)$meRow['id'], $senderName, $recipientId, substr($subject ?: 'Message', 0, 100), $body, date('c')]);

    // Push notification to all of the recipient's subscribed devices that allow message alerts
    $pStmt = $pdo->prepare('SELECT * FROM push_subscriptions WHERE user_id = ? AND message_alerts = 1');
    $pStmt->execute([$recipientId]);
    $subs = $pStmt->fetchAll();
    if ($subs) {
        $preview = strlen($body) > 100 ? (substr($body, 0, 97) . '...') : $body;
        $recIsTempStmt = $pdo->prepare('SELECT is_temp FROM users WHERE id = ? LIMIT 1');
        $recIsTempStmt->execute([$recipientId]);
        $recIsTemp = ((int)($recIsTempStmt->fetchColumn() ?: 0) === 1);
        $bySurface = ['website' => [], 'study' => [], 'greeters' => []];
        foreach ($subs as $s) {
            $surf = $recIsTemp ? 'website' : (string)($s['last_chat_surface'] ?? 'website');
            if (!isset($bySurface[$surf])) $surf = 'website';
            $bySurface[$surf][] = $s;
        }
        foreach ($bySurface as $surf => $sList) {
            if (!$sList) continue;
            $dmUrl = $surf === 'greeters'
                ? '/greeters.php#chat'
                : ($surf === 'study' ? ('/study/?tab=mailbox&chat=' . (int)$meRow['id']) : ('/messages.php?chat=' . (int)$meRow['id']));
            try {
                woodson_send_push_batch($pdo, $dataDir, $sList, 'Message from ' . $senderName, $preview, $dmUrl);
            } catch (Throwable $e) {}
        }
    }

    // Auto-unarchive this thread for sender when they reply
    $pdo->prepare("
        INSERT INTO user_thread_states (user_id, partner_id, state, cleared_before_id, updated_at)
        VALUES (?, ?, 'active', 0, ?)
        ON CONFLICT(user_id, partner_id) DO UPDATE SET state = 'active', updated_at = excluded.updated_at
    ")->execute([(int)$meRow['id'], $recipientId, date('c')]);

    // If recipient previously archived/deleted this conversation, restore to active so they see the new message
    if ($recipientId > 0) {
        $pdo->prepare('
            UPDATE user_thread_states SET state = "active", updated_at = ?
            WHERE user_id = ? AND partner_id = ?
        ')->execute([date('c'), $recipientId, (int)$meRow['id']]);
    }

    // Clear sender's typing indicator once message is sent
    $pdo->prepare('DELETE FROM chat_typing WHERE user_id = ? AND partner_id = ?')->execute([(int)$meRow['id'], $recipientId]);

    respond(['ok' => true, 'pushedDevices' => count($subs)]);
}

if ($action === 'church_checkin') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) {
        respond(['ok' => false, 'error' => 'Please sign in to Check In and earn XP.'], 401);
    }

    $lat = isset($input['lat']) ? (float)$input['lat'] : null;
    $lng = isset($input['lng']) ? (float)$input['lng'] : null;
    if ($lat === null || $lng === null) {
        respond(['ok' => false, 'error' => 'Location coordinates are required to Check In.'], 400);
    }

    // Woodson Chapel coordinates & generous 350m (~1,150 ft) radius for indoor/mobile GPS accuracy
    $churchLat = 36.03635196388463;
    $churchLng = -86.74290276931426;
    $maxRadiusM = 350;

    $earthR = 6371000.0;
    $dLat = deg2rad($lat - $churchLat);
    $dLng = deg2rad($lng - $churchLng);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($churchLat)) * cos(deg2rad($lat)) * sin($dLng / 2) * sin($dLng / 2);
    $distM = (int)round($earthR * 2 * atan2(sqrt($a), sqrt(1 - $a)));

    if ($distM > $maxRadiusM) {
        $miles = round($distM / 1609.34, 2);
        respond([
            'ok' => false,
            'error' => 'You appear to be ' . $miles . ' miles away from Woodson Chapel. Check In when you arrive at church!',
            'distance_m' => $distM,
        ], 400);
    }

    $tz = new DateTimeZone('America/Chicago');
    $now = new DateTimeImmutable('now', $tz);
    $today = $now->format('Y-m-d');
    $meId = (int)$meRow['id'];

    $cntStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM church_checkins WHERE user_id = ? AND checkin_date = ?');
    $cntStmt->execute([$meId, $today]);
    $todayCount = (int)($cntStmt->fetch()['c'] ?? 0);
    if ($todayCount >= 2) {
        respond(['ok' => false, 'error' => 'You have already used both Check-Ins for today (2/2). See you next time!'], 429);
    }

    // Service windows (America/Chicago): Sun 8:30-11:45 AM, Sun 4:30-6:30 PM, Wed 6:30-8:30 PM
    $dow = (int)$now->format('w'); // 0 = Sun, 3 = Wed
    $mins = ((int)$now->format('G')) * 60 + (int)$now->format('i');
    $isService = ($dow === 0 && $mins >= 510 && $mins <= 705)
        || ($dow === 0 && $mins >= 990 && $mins <= 1110)
        || ($dow === 3 && $mins >= 1110 && $mins <= 1230);

    $xpAwarded = $isService ? 100 : 10;

    $pdo->prepare('INSERT INTO church_checkins (user_id, checkin_date, xp_awarded, is_service, distance_m, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$meId, $today, $xpAwarded, $isService ? 1 : 0, $distM, date('c')]);

    $p = decode_progress((string)$meRow['progress_json']);
    $p['xp'] = min(500000, ((int)$p['xp']) + $xpAwarded);
    if (($p['dailyDoneDate'] ?? '') !== $today || !is_array($p['dailyDoneModes'] ?? null)) {
        $p['dailyDoneDate'] = $today;
        $p['dailyDoneModes'] = [];
    }
    if (!in_array('checkin', $p['dailyDoneModes'], true)) {
        $p['dailyDoneModes'][] = 'checkin';
    }
    $p['updatedAt'] = date('c');
    $pdo->prepare('UPDATE users SET progress_json = ?, updated_at = ? WHERE id = ?')
        ->execute([json_encode($p, JSON_UNESCAPED_UNICODE), date('c'), $meId]);

    respond([
        'ok' => true,
        'xpAwarded' => $xpAwarded,
        'isService' => $isService,
        'todayCount' => $todayCount + 1,
        'progress' => $p,
        'message' => $isService
            ? ('Welcome to worship! +' . $xpAwarded . ' Service Check-In Bonus XP! (' . ($todayCount + 1) . '/2 today)')
            : ('Checked in at Woodson Chapel! +' . $xpAwarded . ' XP (' . ($todayCount + 1) . '/2 today)'),
    ]);
}

if ($action === 'chat_typing') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) respond(['ok' => false, 'error' => 'Unauthorized.'], 401);
    $pid = (int)($input['partner_id'] ?? 0);
    if ($pid > 0 || ($pid === WOODSON_GREETERS_CHAT_ID && is_greeter_row($meRow, $pdo)) || $pid <= -1001) {
        $stmt = $pdo->prepare('
            INSERT INTO chat_typing (user_id, partner_id, updated_at) VALUES (?, ?, ?)
            ON CONFLICT(user_id, partner_id) DO UPDATE SET updated_at = excluded.updated_at
        ');
        $stmt->execute([(int)$meRow['id'], $pid, time()]);
    }
    respond(['ok' => true]);
}

if ($action === 'message_mark_read') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) respond(['ok' => false, 'error' => 'Unauthorized.'], 401);
    $mid = (int)($input['message_id'] ?? 0);
    $meId = (int)$meRow['id'];
    if ($mid > 0) {
        $mCheck = $pdo->prepare('SELECT recipient_id FROM messages WHERE id = ? LIMIT 1');
        $mCheck->execute([$mid]);
        $mRow = $mCheck->fetch();
        $mRecId = $mRow ? (int)$mRow['recipient_id'] : 0;
        if ($mRecId === WOODSON_GREETERS_CHAT_ID && is_greeter_row($meRow, $pdo)) {
            $pdo->prepare('
                INSERT INTO greeter_chat_reads (user_id, last_read_id, updated_at)
                VALUES (?, ?, ?)
                ON CONFLICT(user_id) DO UPDATE SET
                    last_read_id = MAX(greeter_chat_reads.last_read_id, excluded.last_read_id),
                    updated_at = excluded.updated_at
            ')->execute([$meId, $mid, date('c')]);
        } elseif ($mRecId <= -1001) {
            $pdo->prepare('
                INSERT INTO group_chat_reads (thread_id, user_id, last_read_id, updated_at)
                VALUES (?, ?, ?, ?)
                ON CONFLICT(thread_id, user_id) DO UPDATE SET
                    last_read_id = MAX(group_chat_reads.last_read_id, excluded.last_read_id),
                    updated_at = excluded.updated_at
            ')->execute([$mRecId, $meId, $mid, date('c')]);
        } else {
            $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ? AND recipient_id = ?')->execute([$mid, $meId]);
        }
    }
    respond(['ok' => true]);
}

if ($action === 'message_delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) respond(['ok' => false, 'error' => 'Unauthorized.'], 401);
    $mid = (int)($input['message_id'] ?? 0);
    $pdo->prepare('DELETE FROM messages WHERE id = ? AND recipient_id = ?')->execute([$mid, (int)$meRow['id']]);
    respond(['ok' => true]);
}

if ($action === 'thread_archive') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) respond(['ok' => false, 'error' => 'Unauthorized.'], 401);
    $pid = (int)($input['partner_id'] ?? 0);
    if ($pid === 0 && !isset($input['partner_id'])) {
        respond(['ok' => false, 'error' => 'Missing conversation partner.'], 400);
    }
    $archived = !empty($input['archived']);
    $newState = $archived ? 'archived' : 'active';
    $meId = (int)$meRow['id'];
    $now = date('c');

    $pdo->prepare('
        INSERT INTO user_thread_states (user_id, partner_id, state, cleared_before_id, updated_at)
        VALUES (?, ?, ?, 0, ?)
        ON CONFLICT(user_id, partner_id) DO UPDATE SET
            state = excluded.state,
            updated_at = excluded.updated_at
    ')->execute([$meId, $pid, $newState, $now]);

    respond(['ok' => true, 'partnerId' => $pid, 'state' => $newState]);
}

if ($action === 'thread_delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) respond(['ok' => false, 'error' => 'Unauthorized.'], 401);
    if (!isset($input['partner_id'])) {
        respond(['ok' => false, 'error' => 'Missing conversation partner.'], 400);
    }
    $pid = (int)$input['partner_id'];
    $meId = (int)$meRow['id'];
    $now = date('c');

    // Find highest message id in this thread for this user so prior messages are cleared for this user only
    if ($pid === WOODSON_GREETERS_CHAT_ID || $pid <= -1001) {
        $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(id), 0) AS mx FROM messages WHERE recipient_id = ?');
        $maxStmt->execute([$pid]);
    } else {
        $maxStmt = $pdo->prepare('
            SELECT COALESCE(MAX(id), 0) AS mx FROM messages
            WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
        ');
        $maxStmt->execute([$pid, $meId, $meId, $pid]);
    }
    $maxId = (int)($maxStmt->fetch()['mx'] ?? 0);

    $pdo->prepare('
        INSERT INTO user_thread_states (user_id, partner_id, state, cleared_before_id, updated_at)
        VALUES (?, ?, "deleted", ?, ?)
        ON CONFLICT(user_id, partner_id) DO UPDATE SET
            state = "deleted",
            cleared_before_id = MAX(user_thread_states.cleared_before_id, excluded.cleared_before_id),
            updated_at = excluded.updated_at
    ')->execute([$meId, $pid, $maxId, $now]);

    // Also mark any existing unread messages from this partner as read for this user
    if ($pid === WOODSON_GREETERS_CHAT_ID && is_greeter_row($meRow, $pdo)) {
        $pdo->prepare('
            INSERT INTO greeter_chat_reads (user_id, last_read_id, updated_at)
            VALUES (?, ?, ?)
            ON CONFLICT(user_id) DO UPDATE SET
                last_read_id = MAX(greeter_chat_reads.last_read_id, excluded.last_read_id),
                updated_at = excluded.updated_at
        ')->execute([$meId, $maxId, $now]);
    } elseif ($pid <= -1001) {
        $pdo->prepare('
            INSERT INTO group_chat_reads (thread_id, user_id, last_read_id, updated_at)
            VALUES (?, ?, ?, ?)
            ON CONFLICT(thread_id, user_id) DO UPDATE SET
                last_read_id = MAX(group_chat_reads.last_read_id, excluded.last_read_id),
                updated_at = excluded.updated_at
        ')->execute([$pid, $meId, $maxId, $now]);
    } else {
        $pdo->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = ? AND recipient_id = ?')->execute([$pid, $meId]);
    }

    respond(['ok' => true, 'partnerId' => $pid, 'clearedBeforeId' => $maxId]);
}

// --- WEB PUSH ENDPOINTS (VAPID) ---
if ($action === 'push_vapid_key') {
    $keys = woodson_get_vapid_keys($dataDir);
    if (!$keys) {
        respond(['ok' => false, 'error' => 'Web Push is not configured on this server.'], 503);
    }
    respond(['ok' => true, 'publicKey' => $keys['publicKey']]);
}

if ($action === 'push_subscribe') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    $uid = (int)($_SESSION['study_user_id'] ?? 0);
    $sub = $input['subscription'] ?? null;
    if (!is_array($sub) || empty($sub['endpoint']) || empty($sub['keys']['p256dh']) || empty($sub['keys']['auth'])) {
        respond(['ok' => false, 'error' => 'Invalid push subscription.'], 400);
    }
    $endpoint = (string)$sub['endpoint'];
    $p256dh = (string)$sub['keys']['p256dh'];
    $auth = (string)$sub['keys']['auth'];

    // Default to user's saved profile notification prefs when individual flags are omitted
    $basePrefs = default_notif_prefs();
    if ($uid > 0) {
        $uRow = current_user_row($pdo);
        if ($uRow) {
            $basePrefs = decode_notif_prefs((string)($uRow['notif_prefs_json'] ?? ''));
        }
    }

    $remEnabled = array_key_exists('reminder_enabled', $input) ? (!empty($input['reminder_enabled']) ? 1 : 0) : ($basePrefs['daily'] ? 1 : 0);
    $remTime = preg_match('/^\d{2}:\d{2}$/', (string)($input['reminder_time'] ?? '')) ? (string)$input['reminder_time'] : $basePrefs['time'];
    $svcRem = array_key_exists('service_reminders', $input) ? (!empty($input['service_reminders']) ? 1 : 0) : ($basePrefs['service'] ? 1 : 0);
    $evtRem = array_key_exists('event_reminders', $input) ? (!empty($input['event_reminders']) ? 1 : 0) : ($basePrefs['events'] ? 1 : 0);
    $msgAlerts = array_key_exists('message_alerts', $input) ? (!empty($input['message_alerts']) ? 1 : 0) : ($basePrefs['messages'] ? 1 : 0);
    $grChatAlerts = array_key_exists('greeter_chat_alerts', $input) ? (!empty($input['greeter_chat_alerts']) ? 1 : 0) : ($basePrefs['greeterChat'] ? 1 : 0);
    $vCardAlerts = array_key_exists('visitor_card_alerts', $input) ? (!empty($input['visitor_card_alerts']) ? 1 : 0) : ($basePrefs['visitorCards'] ? 1 : 0);
    $pushWhenOpen = array_key_exists('push_when_open', $input) ? (!empty($input['push_when_open']) ? 1 : 0) : ($basePrefs['pushWhenOpen'] ? 1 : 0);
    $tzOff = (int)($input['tz_offset_min'] ?? 360);

    $stmt = $pdo->prepare('
        INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth, reminder_enabled, reminder_time, service_reminders, event_reminders, message_alerts, greeter_chat_alerts, visitor_card_alerts, push_when_open, tz_offset_min, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT(endpoint) DO UPDATE SET
            user_id = CASE WHEN excluded.user_id > 0 THEN excluded.user_id ELSE push_subscriptions.user_id END,
            p256dh = excluded.p256dh,
            auth = excluded.auth,
            reminder_enabled = excluded.reminder_enabled,
            reminder_time = excluded.reminder_time,
            service_reminders = excluded.service_reminders,
            event_reminders = excluded.event_reminders,
            message_alerts = excluded.message_alerts,
            greeter_chat_alerts = excluded.greeter_chat_alerts,
            visitor_card_alerts = excluded.visitor_card_alerts,
            push_when_open = excluded.push_when_open,
            tz_offset_min = excluded.tz_offset_min,
            updated_at = excluded.updated_at
    ');
    $stmt->execute([$uid, $endpoint, $p256dh, $auth, $remEnabled, $remTime, $svcRem, $evtRem, $msgAlerts, $grChatAlerts, $vCardAlerts, $pushWhenOpen, $tzOff, date('c')]);
    respond(['ok' => true]);
}

if ($action === 'push_unsubscribe') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    enforce_rate_limit($pdo, 'pushtest:' . client_ip(), 5, 300);
    $endpoint = (string)($input['endpoint'] ?? '');
    if ($endpoint !== '') {
        $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint = ?')->execute([$endpoint]);
    }
    respond(['ok' => true]);
}

if ($action === 'push_test') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $pdo = get_db($dbFile);
    enforce_rate_limit($pdo, 'pushtest:' . client_ip(), 5, 300);
    $endpoint = (string)($input['endpoint'] ?? '');
    $stmt = $pdo->prepare('SELECT * FROM push_subscriptions WHERE endpoint = ? LIMIT 1');
    $stmt->execute([$endpoint]);
    $row = $stmt->fetch();
    if (!$row) {
        respond(['ok' => false, 'error' => 'Device subscription not found. Enable push notifications first.'], 404);
    }
    $res = woodson_send_push_batch(
        $pdo,
        $dataDir,
        [$row],
        'Woodson Chapel Push Active!',
        'True background push notifications are working on your device.',
        '/study/'
    );
    respond(array_merge(['ok' => true], $res));
}

// --- GET ?action=verse&ref=...&translation=web|kjv ---
if ($action === 'verse') {
    $rawRef = trim((string)($_GET['ref'] ?? ''));
    $translation = strtolower(trim((string)($_GET['translation'] ?? 'web')));
    if (!in_array($translation, ['web', 'kjv'], true)) {
        $translation = 'web';
    }
    if ($rawRef === '' || strlen($rawRef) > 80) {
        respond(['ok' => false, 'error' => 'Invalid scripture reference.'], 400);
    }

    $normRef = str_replace(["\u{2013}", "\u{2014}", '–', '—'], '-', $rawRef);
    $normRef = preg_replace('/\s+/', ' ', trim($normRef));

    $cacheDir = $dataDir . '/verse_cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    $cacheFile = $cacheDir . '/' . sha1(strtolower($normRef) . '|' . $translation) . '.json';

    if (file_exists($cacheFile)) {
        $cached = json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['text'])) {
            respond(['ok' => true, 'cached' => true] + $cached);
        }
    }

    $url = 'https://bible-api.com/' . rawurlencode($normRef) . '?translation=' . rawurlencode($translation);
    $body = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'WoodsonBibleBasics/1.0',
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res !== false && $code === 200) {
            $body = $res;
        }
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: WoodsonBibleBasics/1.0\r\n"]]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res !== false) {
            $body = $res;
        }
    }

    if ($body === false) {
        respond(['ok' => false, 'error' => 'Could not load that verse right now.'], 502);
    }

    $data = json_decode($body, true);
    if (!is_array($data) || empty($data['text'])) {
        respond(['ok' => false, 'error' => 'Verse not found in public domain archive.'], 404);
    }

    $payload = [
        'reference' => (string)($data['reference'] ?? $normRef),
        'translation_id' => $translation,
        'translation_name' => $translation === 'kjv' ? 'King James Version (KJV · Public Domain)' : 'World English Bible (WEB · Public Domain)',
        'text' => trim((string)$data['text']),
        'verses' => is_array($data['verses'] ?? null) ? $data['verses'] : [],
    ];

    @file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_UNICODE), LOCK_EX);
    respond(['ok' => true, 'cached' => false] + $payload);
}

respond(['ok' => false, 'error' => 'Unknown action.'], 400);
