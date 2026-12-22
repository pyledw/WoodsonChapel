<?php
/**
 * Woodson Chapel — Visitors Connection Card, Greeter Portal & Threaded Notes API
 * Included by study/api.php (shares SQLite PDO, sessions, rate-limiting & Web Push).
 */
declare(strict_types=1);

const WOODSON_GREETERS_CHAT_ID = -1;

function woodson_today_date(): string {
    $tz = new DateTimeZone('America/Chicago');
    return (new DateTimeImmutable('now', $tz))->format('Y-m-d');
}

function woodson_default_service_slot(): string {
    $tz = new DateTimeZone('America/Chicago');
    $now = new DateTimeImmutable('now', $tz);
    $dow = (int)$now->format('w'); // 0 = Sun, 3 = Wed
    $hour = (int)$now->format('G');
    if ($dow === 0) {
        return $hour >= 14 ? 'sun_pm' : 'sun_am';
    }
    if ($dow === 3) {
        return 'wed_pm';
    }
    return 'sun_am';
}

function woodson_service_slot_label(string $slot): string {
    return match ($slot) {
        'sun_am' => 'Sunday Morning (9:00 AM / 10:15 AM)',
        'sun_pm' => 'Sunday Evening (5:00 PM)',
        'wed_pm' => 'Wednesday Study (7:00 PM)',
        'event'  => 'Special Event / Fellowship',
        default  => 'Other Gathering',
    };
}

function woodson_guest_type_label(string $type): string {
    return match ($type) {
        'first_time'         => 'First-Time Guest',
        'second_time'        => 'Returning Guest',
        'regular_guest'      => 'Regular Visitor',
        'out_of_town'        => 'Visiting from Out of Town',
        'placing_membership' => 'Interested in Membership',
        'member_family'      => 'Family of Member',
        default              => 'Guest',
    };
}

function woodson_clean_text($val, int $maxLen = 120): string {
    if (!is_string($val) && !is_numeric($val)) return '';
    $s = trim((string)$val);
    // Normalize control chars while preserving newlines where appropriate
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    return mb_substr($s, 0, $maxLen);
}

function woodson_clean_single_line($val, int $maxLen = 120): string {
    $s = woodson_clean_text($val, $maxLen * 2);
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    return mb_substr($s, 0, $maxLen);
}

function woodson_clean_date($val, string $fallback = ''): string {
    $s = trim((string)($val ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return $s;
    }
    return $fallback;
}

function woodson_normalize_phone(string $phone): string {
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) === 11 && str_starts_with($digits, '1')) {
        $digits = substr($digits, 1);
    }
    return $digits;
}

function woodson_clean_interests($raw): array {
    if (!is_array($raw)) return [];
    $allowed = [
        'adult_classes',
        'childrens_ministry',
        'youth_ministry',
        'cayac_young_adults',
        'personal_bible_study',
        'meet_minister_shepherd',
        'small_groups_fellowship',
        'community_care_counseling',
        'spanish_international',
        'baptism_faith_questions',
    ];
    $out = [];
    foreach ($raw as $item) {
        $k = trim((string)$item);
        if (in_array($k, $allowed, true) && !in_array($k, $out, true)) {
            $out[] = $k;
        }
    }
    return $out;
}

function woodson_interest_label(string $key): string {
    return match ($key) {
        'adult_classes'             => 'Adult Bible Classes',
        'childrens_ministry'        => 'Children’s Ministry',
        'youth_ministry'            => 'Youth & Club 56',
        'cayac_young_adults'        => 'College & Young Adults (CAYAC)',
        'personal_bible_study'      => 'Personal Bible Study',
        'meet_minister_shepherd'    => 'Meet a Minister / Shepherd',
        'small_groups_fellowship'   => 'Fellowship & Groups',
        'community_care_counseling' => 'Community Care / Counseling',
        'spanish_international'     => 'Spanish / International Class',
        'baptism_faith_questions'   => 'Baptism / Faith Questions',
        default                     => $key,
    };
}

function woodson_clean_enum($val, array $allowed, string $default): string {
    $s = strtolower(trim((string)($val ?? '')));
    return in_array($s, $allowed, true) ? $s : $default;
}

function woodson_get_greeter_push_subs(PDO $pdo, int $excludeUserId = 0, string $prefCol = 'greeter_chat_alerts'): array {
    $allowedCols = ['greeter_chat_alerts', 'visitor_card_alerts', 'message_alerts', 'event_reminders'];
    $col = in_array($prefCol, $allowedCols, true) ? $prefCol : 'greeter_chat_alerts';
    $stmt = $pdo->prepare("
        SELECT DISTINCT ps.*
        FROM push_subscriptions ps
        INNER JOIN users u ON u.id = ps.user_id
        LEFT JOIN study_group_members sgm ON sgm.user_id = u.id
        LEFT JOIN study_groups sg ON sg.id = sgm.group_id
        WHERE u.id != ?
          AND COALESCE(ps.$col, 1) = 1
          AND (
              u.is_greeter = 1
              OR u.is_admin = 1
              OR lower(u.username) IN ('pyledw', 'pyledw@gmail.com')
              OR lower(u.email) = 'pyledw@gmail.com'
              OR lower(COALESCE(sg.name, '')) IN ('greeters', 'greeter')
          )
    ");
    $stmt->execute([$excludeUserId]);
    return $stmt->fetchAll();
}

function woodson_get_greeters_roster(PDO $pdo): array {
    $rows = $pdo->query('
        SELECT id, username, email, display_name, is_admin, is_greeter
        FROM users
        ORDER BY display_name COLLATE NOCASE ASC
    ')->fetchAll();
    $out = [];
    foreach ($rows as $u) {
        if (!is_greeter_row($u, $pdo)) continue;
        $out[] = [
            'id' => (int)$u['id'],
            'username' => (string)$u['username'],
            'name' => (string)$u['display_name'],
            'isAdmin' => is_admin_row($u),
            'isExplicitGreeter' => (int)($u['is_greeter'] ?? 0) === 1,
        ];
    }
    return $out;
}

/**
 * Find or create a background Temp Account for a visitor (tied to device session, email, or visitor_id).
 */
function woodson_ensure_visitor_temp_user(PDO $pdo, int $visitorId, string $fullName, string $email = '', ?array $currentSessionUser = null): ?array {
    $cleanName = mb_substr(trim($fullName) !== '' ? trim($fullName) : 'Guest', 0, 40);
    $cleanEmail = strtolower(trim($email));

    // 1. Reuse if current session already has a temp account
    if ($currentSessionUser && (int)($currentSessionUser['is_temp'] ?? 0) === 1) {
        $uid = (int)$currentSessionUser['id'];
        $pdo->prepare('
            UPDATE users
            SET visitor_id = ?, display_name = ?, email = CASE WHEN ? != "" THEN ? ELSE email END, updated_at = ?
            WHERE id = ?
        ')->execute([$visitorId, $cleanName, $cleanEmail, $cleanEmail, date('c'), $uid]);
        $stmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, is_temp, visitor_id, notif_prefs_json, progress_json FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        return $stmt->fetch() ?: null;
    }

    // 2. Reuse if a temp account already exists for this visitor_id
    $vStmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, is_temp, visitor_id, notif_prefs_json, progress_json FROM users WHERE visitor_id = ? LIMIT 1');
    $vStmt->execute([$visitorId]);
    $existingByVid = $vStmt->fetch();
    if ($existingByVid) {
        return $existingByVid;
    }

    // 3. Reuse if email matches an existing account (never hijack a permanent account silently!)
    if ($cleanEmail !== '') {
        $eStmt = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, is_temp, visitor_id, notif_prefs_json, progress_json FROM users WHERE email != "" AND lower(email) = lower(?) LIMIT 1');
        $eStmt->execute([$cleanEmail]);
        $existingByEmail = $eStmt->fetch();
        if ($existingByEmail) {
            if ((int)($existingByEmail['is_temp'] ?? 0) === 1) {
                $pdo->prepare('UPDATE users SET visitor_id = ?, display_name = ?, updated_at = ? WHERE id = ?')
                    ->execute([$visitorId, $cleanName, date('c'), (int)$existingByEmail['id']]);
                $existingByEmail['visitor_id'] = $visitorId;
                $existingByEmail['display_name'] = $cleanName;
                return $existingByEmail;
            }
            // Permanent account exists with that email — link visitor group chat to it later without logging in
            return null;
        }
    }

    // 4. Create a brand-new temp account tied to this visitor
    $slugBase = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', explode(' ', $cleanName)[0] ?? 'guest') ?? 'guest');
    if (strlen($slugBase) < 2) $slugBase = 'guest';
    $username = 'guest_' . substr($slugBase, 0, 10) . '_' . $visitorId;
    $suffix = 0;
    while (true) {
        $cand = $suffix === 0 ? $username : ($username . '_' . $suffix);
        $chk = $pdo->prepare('SELECT id FROM users WHERE lower(username) = lower(?) LIMIT 1');
        $chk->execute([$cand]);
        if (!$chk->fetch()) {
            $username = substr($cand, 0, 24);
            break;
        }
        $suffix++;
    }

    $now = date('c');
    $randHash = hash_password_secure(bin2hex(random_bytes(24)));
    $initProg = json_encode(default_progress(), JSON_UNESCAPED_UNICODE);
    $initPrefs = json_encode(array_merge(default_notif_prefs(), [
        'daily' => false,
        'service' => false,
        'events' => false,
        'messages' => true,
        'greeterChat' => false,
        'visitorCards' => false,
        'pushWhenOpen' => false,
    ]), JSON_UNESCAPED_UNICODE);

    $ins = $pdo->prepare('
        INSERT INTO users (username, email, display_name, password_hash, is_admin, is_greeter, is_temp, visitor_id, notif_prefs_json, progress_json, created_at, updated_at)
        VALUES (?, ?, ?, ?, 0, 0, 1, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$username, $cleanEmail, $cleanName, $randHash, $visitorId, $initPrefs, $initProg, $now, $now]);
    $newUid = (int)$pdo->lastInsertId();

    $fetch = $pdo->prepare('SELECT id, username, email, display_name, is_admin, is_greeter, is_temp, visitor_id, notif_prefs_json, progress_json FROM users WHERE id = ? LIMIT 1');
    $fetch->execute([$newUid]);
    return $fetch->fetch() ?: null;
}

function woodson_recalc_visitor_dates(PDO $pdo, int $visitorId): void {
    $stmt = $pdo->prepare('
        SELECT COUNT(*) AS cnt, MIN(visit_date) AS min_d, MAX(visit_date) AS max_d
        FROM visitor_visits
        WHERE visitor_id = ?
    ');
    $stmt->execute([$visitorId]);
    $agg = $stmt->fetch();
    $cnt = (int)($agg['cnt'] ?? 0);
    if ($cnt > 0) {
        $pdo->prepare('
            UPDATE visitors
            SET visit_count = ?, first_visit_date = ?, last_visit_date = ?, updated_at = ?
            WHERE id = ?
        ')->execute([$cnt, (string)$agg['min_d'], (string)$agg['max_d'], date('c'), $visitorId]);
    } else {
        $pdo->prepare('UPDATE visitors SET visit_count = 0, updated_at = ? WHERE id = ?')
            ->execute([date('c'), $visitorId]);
    }
}

function woodson_format_visitor_row(array $row, string $today, array $todayVisitedSet = [], ?array $visitMeta = null, ?array $noteSummary = null): array {
    $vid = (int)$row['id'];
    $interests = json_decode((string)($row['interests_json'] ?? '[]'), true);
    if (!is_array($interests)) $interests = [];
    $firstName = (string)$row['first_name'];
    $lastName = (string)($row['last_name'] ?? '');
    $fullName = trim($firstName . ' ' . $lastName);

    $out = [
        'id' => $vid,
        'firstName' => $firstName,
        'lastName' => $lastName,
        'fullName' => $fullName,
        'preferredName' => (string)($row['preferred_name'] ?? ''),
        'spousePartnerName' => (string)($row['spouse_partner_name'] ?? ''),
        'childrenNamesAges' => (string)($row['children_names_ages'] ?? ''),
        'email' => (string)($row['email'] ?? ''),
        'phone' => (string)($row['phone'] ?? ''),
        'preferredContact' => (string)($row['preferred_contact'] ?? ''),
        'addressStreet' => (string)($row['address_street'] ?? ''),
        'addressCity' => (string)($row['address_city'] ?? ''),
        'addressState' => (string)($row['address_state'] ?? ''),
        'addressZip' => (string)($row['address_zip'] ?? ''),
        'ageStage' => (string)($row['age_stage'] ?? ''),
        'guestType' => (string)($row['guest_type'] ?? 'first_time'),
        'churchBackground' => (string)($row['church_background'] ?? ''),
        'invitedBy' => (string)($row['invited_by'] ?? ''),
        'interests' => $interests,
        'prayerRequests' => (string)($row['prayer_requests'] ?? ''),
        'followUpStatus' => (string)($row['follow_up_status'] ?? 'new'),
        'assignedTo' => (string)($row['assigned_to'] ?? ''),
        'seatingContext' => (string)($row['physical_description_seating'] ?? ''),
        'hospitalityNotes' => (string)($row['dietary_accessibility'] ?? ''),
        'source' => (string)($row['source'] ?? 'greeter'),
        'firstVisitDate' => (string)($row['first_visit_date'] ?? ''),
        'lastVisitDate' => (string)($row['last_visit_date'] ?? ''),
        'visitCount' => (int)($row['visit_count'] ?? 0),
        'visitedToday' => isset($todayVisitedSet[$vid]) || ((string)($row['last_visit_date'] ?? '') === $today),
        'createdByUserId' => (int)($row['created_by_user_id'] ?? 0),
        'createdByName' => (string)($row['created_by_name'] ?? ''),
        'createdAt' => (string)($row['created_at'] ?? ''),
        'updatedAt' => (string)($row['updated_at'] ?? ''),
        'noteCount' => (int)($noteSummary['count'] ?? 0),
        'latestNote' => $noteSummary['latest'] ?? null,
    ];

    if ($visitMeta !== null) {
        $out['dateVisit'] = $visitMeta;
    }

    return $out;
}

function woodson_fetch_note_summaries(PDO $pdo, array $visitorIds): array {
    if (!$visitorIds) return [];
    $placeholders = implode(',', array_fill(0, count($visitorIds), '?'));
    $stmt = $pdo->prepare("
        SELECT id, visitor_id, author_name, category, body, created_at
        FROM visitor_notes
        WHERE visitor_id IN ($placeholders)
        ORDER BY id DESC
    ");
    $stmt->execute(array_values($visitorIds));
    $map = [];
    foreach ($stmt->fetchAll() as $n) {
        $vid = (int)$n['visitor_id'];
        if (!isset($map[$vid])) {
            $map[$vid] = [
                'count' => 1,
                'latest' => [
                    'id' => (int)$n['id'],
                    'authorName' => (string)$n['author_name'],
                    'category' => (string)$n['category'],
                    'body' => mb_strlen((string)$n['body']) > 140
                        ? (mb_substr((string)$n['body'], 0, 137) . '...')
                        : (string)$n['body'],
                    'createdAt' => (string)$n['created_at'],
                ],
            ];
        } else {
            $map[$vid]['count']++;
        }
    }
    return $map;
}

function woodson_load_visitor_detail(PDO $pdo, int $visitorId, ?array $meRow = null): ?array {
    $stmt = $pdo->prepare('SELECT * FROM visitors WHERE id = ? LIMIT 1');
    $stmt->execute([$visitorId]);
    $row = $stmt->fetch();
    if (!$row) return null;

    $today = woodson_today_date();
    $vStmt = $pdo->prepare('
        SELECT id, visit_date, service_slot, party_summary, recorded_by_user_id, recorded_by_name, created_at
        FROM visitor_visits
        WHERE visitor_id = ?
        ORDER BY visit_date DESC, id DESC
    ');
    $vStmt->execute([$visitorId]);
    $visits = [];
    $todaySet = [];
    foreach ($vStmt->fetchAll() as $v) {
        if ((string)$v['visit_date'] === $today) {
            $todaySet[$visitorId] = true;
        }
        $visits[] = [
            'id' => (int)$v['id'],
            'visitDate' => (string)$v['visit_date'],
            'serviceSlot' => (string)$v['service_slot'],
            'serviceLabel' => woodson_service_slot_label((string)$v['service_slot']),
            'partySummary' => (string)$v['party_summary'],
            'recordedByUserId' => (int)$v['recorded_by_user_id'],
            'recordedByName' => (string)$v['recorded_by_name'],
            'createdAt' => (string)$v['created_at'],
        ];
    }

    $meId = (int)($meRow['id'] ?? 0);
    $isAdmin = is_admin_row($meRow);

    $nStmt = $pdo->prepare('
        SELECT id, visitor_id, parent_note_id, visit_date, category, author_id, author_name, body, created_at, updated_at
        FROM visitor_notes
        WHERE visitor_id = ?
        ORDER BY created_at ASC, id ASC
    ');
    $nStmt->execute([$visitorId]);
    $notes = [];
    foreach ($nStmt->fetchAll() as $n) {
        $authorId = (int)$n['author_id'];
        $notes[] = [
            'id' => (int)$n['id'],
            'visitorId' => (int)$n['visitor_id'],
            'parentNoteId' => (int)$n['parent_note_id'],
            'visitDate' => (string)$n['visit_date'],
            'category' => (string)$n['category'],
            'authorId' => $authorId,
            'authorName' => (string)$n['author_name'],
            'body' => (string)$n['body'],
            'createdAt' => (string)$n['created_at'],
            'updatedAt' => (string)$n['updated_at'],
            'canEdit' => ($meId > 0 && $authorId === $meId) || $isAdmin,
            'canDelete' => ($meId > 0 && $authorId === $meId) || $isAdmin,
        ];
    }

    $noteSummaries = woodson_fetch_note_summaries($pdo, [$visitorId]);
    $visitor = woodson_format_visitor_row($row, $today, $todaySet, null, $noteSummaries[$visitorId] ?? null);
    $visitor['visitedToday'] = isset($todaySet[$visitorId]);

    $gcStmt = $pdo->prepare('SELECT thread_id, visitor_user_id, title, created_by_name, created_at FROM visitor_group_chats WHERE visitor_id = ? LIMIT 1');
    $gcStmt->execute([$visitorId]);
    $gcRow = $gcStmt->fetch();
    $groupChat = $gcRow ? [
        'threadId' => (int)$gcRow['thread_id'],
        'visitorUserId' => (int)$gcRow['visitor_user_id'],
        'title' => (string)$gcRow['title'],
        'createdByName' => (string)$gcRow['created_by_name'],
        'createdAt' => (string)$gcRow['created_at'],
    ] : null;

    return [
        'visitor' => $visitor,
        'visits' => $visits,
        'notes' => $notes,
        'groupChat' => $groupChat,
        'today' => $today,
    ];
}

function woodson_extract_visitor_fields(array $in, array $existing = []): array {
    $guestTypes = ['first_time', 'second_time', 'regular_guest', 'out_of_town', 'placing_membership', 'member_family'];
    $followStatuses = ['new', 'welcomed', 'contacted', 'connected', 'no_followup'];
    $contactPrefs = ['', 'text', 'call', 'email', 'in_person', 'no_contact'];
    $ageStages = ['', 'youth', 'college_young_adult', 'young_family', 'adult', 'empty_nester_senior', 'mixed_family'];

    $emailRaw = isset($in['email']) ? strtolower(woodson_clean_single_line($in['email'], 120)) : (string)($existing['email'] ?? '');
    if ($emailRaw !== '' && !filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
        respond(['ok' => false, 'error' => 'Please enter a valid email address (or leave email blank).'], 400);
    }

    $interests = array_key_exists('interests', $in)
        ? woodson_clean_interests($in['interests'])
        : (json_decode((string)($existing['interests_json'] ?? '[]'), true) ?: []);

    return [
        'first_name' => array_key_exists('first_name', $in)
            ? woodson_clean_single_line($in['first_name'], 60)
            : (string)($existing['first_name'] ?? ''),
        'last_name' => array_key_exists('last_name', $in)
            ? woodson_clean_single_line($in['last_name'], 60)
            : (string)($existing['last_name'] ?? ''),
        'preferred_name' => array_key_exists('preferred_name', $in)
            ? woodson_clean_single_line($in['preferred_name'], 60)
            : (string)($existing['preferred_name'] ?? ''),
        'spouse_partner_name' => array_key_exists('spouse_partner_name', $in)
            ? woodson_clean_single_line($in['spouse_partner_name'], 80)
            : (string)($existing['spouse_partner_name'] ?? ''),
        'children_names_ages' => array_key_exists('children_names_ages', $in)
            ? woodson_clean_text($in['children_names_ages'], 300)
            : (string)($existing['children_names_ages'] ?? ''),
        'email' => $emailRaw,
        'phone' => array_key_exists('phone', $in)
            ? woodson_clean_single_line($in['phone'], 40)
            : (string)($existing['phone'] ?? ''),
        'preferred_contact' => array_key_exists('preferred_contact', $in)
            ? woodson_clean_enum($in['preferred_contact'], $contactPrefs, '')
            : (string)($existing['preferred_contact'] ?? ''),
        'address_street' => array_key_exists('address_street', $in)
            ? woodson_clean_single_line($in['address_street'], 120)
            : (string)($existing['address_street'] ?? ''),
        'address_city' => array_key_exists('address_city', $in)
            ? woodson_clean_single_line($in['address_city'], 60)
            : (string)($existing['address_city'] ?? ''),
        'address_state' => array_key_exists('address_state', $in)
            ? woodson_clean_single_line($in['address_state'], 30)
            : (string)($existing['address_state'] ?? ''),
        'address_zip' => array_key_exists('address_zip', $in)
            ? woodson_clean_single_line($in['address_zip'], 20)
            : (string)($existing['address_zip'] ?? ''),
        'age_stage' => array_key_exists('age_stage', $in)
            ? woodson_clean_enum($in['age_stage'], $ageStages, '')
            : (string)($existing['age_stage'] ?? ''),
        'guest_type' => array_key_exists('guest_type', $in)
            ? woodson_clean_enum($in['guest_type'], $guestTypes, 'first_time')
            : (string)($existing['guest_type'] ?? 'first_time'),
        'church_background' => array_key_exists('church_background', $in)
            ? woodson_clean_single_line($in['church_background'], 160)
            : (string)($existing['church_background'] ?? ''),
        'invited_by' => array_key_exists('invited_by', $in)
            ? woodson_clean_single_line($in['invited_by'], 120)
            : (string)($existing['invited_by'] ?? ''),
        'interests_json' => json_encode($interests, JSON_UNESCAPED_UNICODE),
        'prayer_requests' => array_key_exists('prayer_requests', $in)
            ? woodson_clean_text($in['prayer_requests'], 1000)
            : (string)($existing['prayer_requests'] ?? ''),
        'follow_up_status' => array_key_exists('follow_up_status', $in)
            ? woodson_clean_enum($in['follow_up_status'], $followStatuses, 'new')
            : (string)($existing['follow_up_status'] ?? 'new'),
        'assigned_to' => array_key_exists('assigned_to', $in)
            ? woodson_clean_single_line($in['assigned_to'], 80)
            : (string)($existing['assigned_to'] ?? ''),
        'physical_description_seating' => array_key_exists('seating_context', $in)
            ? woodson_clean_text($in['seating_context'], 300)
            : (string)($existing['physical_description_seating'] ?? ''),
        'dietary_accessibility' => array_key_exists('hospitality_notes', $in)
            ? woodson_clean_text($in['hospitality_notes'], 300)
            : (string)($existing['dietary_accessibility'] ?? ''),
    ];
}

// =========================================================================
// PUBLIC ENDPOINT: SUBMIT VISITOR CONNECTION CARD
// =========================================================================
if ($action === 'visitor_card_submit') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    // Simple honeypot trap for spam bots
    if (!empty($input['website_url_hp'])) {
        respond(['ok' => true, 'submitted' => true]);
    }

    $pdo = get_db($dbFile);
    enforce_rate_limit($pdo, 'vcard:' . client_ip(), 10, 600);

    $fields = woodson_extract_visitor_fields($input);
    if ($fields['first_name'] === '') {
        respond(['ok' => false, 'error' => 'Please enter your first name so we know who to welcome.'], 400);
    }

    $today = woodson_today_date();
    $visitDate = woodson_clean_date($input['visit_date'] ?? '', $today);
    $serviceSlot = woodson_clean_enum(
        $input['service_slot'] ?? '',
        ['sun_am', 'sun_pm', 'wed_pm', 'event', 'other'],
        woodson_default_service_slot()
    );
    $questionsNotes = woodson_clean_text($input['questions_notes'] ?? '', 1000);
    $now = date('c');

    // Smart returning-guest match: exact first+last name AND matching email or normalized phone
    $matchedVisitor = null;
    $normPhone = woodson_normalize_phone($fields['phone']);
    if ($fields['email'] !== '' || strlen($normPhone) >= 7) {
        $candStmt = $pdo->prepare('
            SELECT * FROM visitors
            WHERE lower(first_name) = lower(?) AND lower(last_name) = lower(?)
            ORDER BY id DESC LIMIT 10
        ');
        $candStmt->execute([$fields['first_name'], $fields['last_name']]);
        foreach ($candStmt->fetchAll() as $cand) {
            $cEmail = strtolower((string)($cand['email'] ?? ''));
            $cPhone = woodson_normalize_phone((string)($cand['phone'] ?? ''));
            if (($fields['email'] !== '' && $cEmail !== '' && $fields['email'] === $cEmail)
                || (strlen($normPhone) >= 7 && $cPhone !== '' && $normPhone === $cPhone)) {
                $matchedVisitor = $cand;
                break;
            }
        }
    }

    if ($matchedVisitor) {
        $visitorId = (int)$matchedVisitor['id'];
        // Merge non-empty guest updates without wiping greeter notes
        $mergedInterests = array_values(array_unique(array_merge(
            json_decode((string)($matchedVisitor['interests_json'] ?? '[]'), true) ?: [],
            json_decode($fields['interests_json'], true) ?: []
        )));
        $upd = $pdo->prepare('
            UPDATE visitors SET
                spouse_partner_name = CASE WHEN ? != "" THEN ? ELSE spouse_partner_name END,
                children_names_ages = CASE WHEN ? != "" THEN ? ELSE children_names_ages END,
                email = CASE WHEN ? != "" THEN ? ELSE email END,
                phone = CASE WHEN ? != "" THEN ? ELSE phone END,
                preferred_contact = CASE WHEN ? != "" THEN ? ELSE preferred_contact END,
                address_street = CASE WHEN ? != "" THEN ? ELSE address_street END,
                address_city = CASE WHEN ? != "" THEN ? ELSE address_city END,
                address_state = CASE WHEN ? != "" THEN ? ELSE address_state END,
                address_zip = CASE WHEN ? != "" THEN ? ELSE address_zip END,
                age_stage = CASE WHEN ? != "" THEN ? ELSE age_stage END,
                church_background = CASE WHEN ? != "" THEN ? ELSE church_background END,
                invited_by = CASE WHEN ? != "" THEN ? ELSE invited_by END,
                interests_json = ?,
                prayer_requests = CASE WHEN ? != "" THEN ? ELSE prayer_requests END,
                updated_at = ?
            WHERE id = ?
        ');
        $upd->execute([
            $fields['spouse_partner_name'], $fields['spouse_partner_name'],
            $fields['children_names_ages'], $fields['children_names_ages'],
            $fields['email'], $fields['email'],
            $fields['phone'], $fields['phone'],
            $fields['preferred_contact'], $fields['preferred_contact'],
            $fields['address_street'], $fields['address_street'],
            $fields['address_city'], $fields['address_city'],
            $fields['address_state'], $fields['address_state'],
            $fields['address_zip'], $fields['address_zip'],
            $fields['age_stage'], $fields['age_stage'],
            $fields['church_background'], $fields['church_background'],
            $fields['invited_by'], $fields['invited_by'],
            json_encode($mergedInterests, JSON_UNESCAPED_UNICODE),
            $fields['prayer_requests'], $fields['prayer_requests'],
            $now,
            $visitorId,
        ]);
    } else {
        $ins = $pdo->prepare('
            INSERT INTO visitors (
                first_name, last_name, preferred_name, spouse_partner_name, children_names_ages,
                email, phone, preferred_contact, address_street, address_city, address_state, address_zip,
                age_stage, guest_type, church_background, invited_by, interests_json, prayer_requests,
                follow_up_status, assigned_to, physical_description_seating, dietary_accessibility,
                source, first_visit_date, last_visit_date, visit_count,
                created_by_user_id, created_by_name, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                "new", "", "", "",
                "connection_card", ?, ?, 1,
                0, "Connection Card", ?, ?
            )
        ');
        $ins->execute([
            $fields['first_name'],
            $fields['last_name'],
            $fields['preferred_name'],
            $fields['spouse_partner_name'],
            $fields['children_names_ages'],
            $fields['email'],
            $fields['phone'],
            $fields['preferred_contact'],
            $fields['address_street'],
            $fields['address_city'],
            $fields['address_state'],
            $fields['address_zip'],
            $fields['age_stage'],
            $fields['guest_type'],
            $fields['church_background'],
            $fields['invited_by'],
            $fields['interests_json'],
            $fields['prayer_requests'],
            $visitDate,
            $visitDate,
            $now,
            $now,
        ]);
        $visitorId = (int)$pdo->lastInsertId();
    }

    // Record visit for the date
    $partyParts = array_filter([$fields['spouse_partner_name'], $fields['children_names_ages']]);
    $partySummary = mb_substr(implode(' · ', $partyParts), 0, 200);
    $vIns = $pdo->prepare('
        INSERT INTO visitor_visits (visitor_id, visit_date, service_slot, party_summary, recorded_by_user_id, recorded_by_name, created_at)
        VALUES (?, ?, ?, ?, 0, "Connection Card", ?)
        ON CONFLICT(visitor_id, visit_date) DO UPDATE SET
            service_slot = excluded.service_slot,
            party_summary = CASE WHEN excluded.party_summary != "" THEN excluded.party_summary ELSE visitor_visits.party_summary END
    ');
    $vIns->execute([$visitorId, $visitDate, $serviceSlot, $partySummary, $now]);
    woodson_recalc_visitor_dates($pdo, $visitorId);

    // Record guest's questions / prayer request as an initial threaded note if provided
    $notePieces = [];
    if ($questionsNotes !== '') {
        $notePieces[] = 'Guest note / question: ' . $questionsNotes;
    }
    if ($fields['prayer_requests'] !== '') {
        $notePieces[] = 'Prayer request: ' . $fields['prayer_requests'];
    }
    if ($notePieces) {
        $pdo->prepare('
            INSERT INTO visitor_notes (visitor_id, parent_note_id, visit_date, category, author_id, author_name, body, created_at, updated_at)
            VALUES (?, 0, ?, ?, 0, "Connection Card", ?, ?, ?)
        ')->execute([
            $visitorId,
            $visitDate,
            $fields['prayer_requests'] !== '' && $questionsNotes === '' ? 'prayer' : 'general',
            implode("\n\n", $notePieces),
            $now,
            $now,
        ]);
    }

    // Post automatic alert into Unified Greeters Chat + send Web Push notification
    $fullName = trim($fields['first_name'] . ' ' . $fields['last_name']);
    $alertDetails = [woodson_guest_type_label($fields['guest_type']), woodson_service_slot_label($serviceSlot)];
    if ($fields['spouse_partner_name'] !== '') {
        $alertDetails[] = 'With: ' . $fields['spouse_partner_name'];
    }
    if ($fields['children_names_ages'] !== '') {
        $alertDetails[] = 'Family/Kids: ' . $fields['children_names_ages'];
    }
    $interestList = json_decode($fields['interests_json'], true) ?: [];
    if ($interestList) {
        $labels = array_map('woodson_interest_label', array_slice($interestList, 0, 3));
        $alertDetails[] = 'Interests: ' . implode(', ', $labels);
    }
    $chatBody = '📋 New Connection Card from ' . $fullName . ' (' . implode(' · ', $alertDetails) . ')';
    if ($questionsNotes !== '') {
        $chatBody .= ' — "' . mb_substr($questionsNotes, 0, 140) . '"';
    }
    $chatBody .= ' [visitor:#' . $visitorId . ']';

    $pdo->prepare('
        INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at)
        VALUES (0, "Connection Card", ?, "Greeters Chat", ?, 0, ?)
    ')->execute([WOODSON_GREETERS_CHAT_ID, mb_substr($chatBody, 0, 980), $now]);

    // Immediately dispatch high-priority Web Push to every subscribed Greeter & Admin device
    $pushedCount = 0;
    $subs = woodson_get_greeter_push_subs($pdo, 0, 'visitor_card_alerts');
    if ($subs) {
        $pushSummaryBits = [woodson_guest_type_label($fields['guest_type']), woodson_service_slot_label($serviceSlot)];
        if ($fields['spouse_partner_name'] !== '') {
            $pushSummaryBits[] = 'with ' . $fields['spouse_partner_name'];
        }
        if ($fields['children_names_ages'] !== '') {
            $pushSummaryBits[] = 'Kids: ' . $fields['children_names_ages'];
        }
        $pushBody = implode(' · ', $pushSummaryBits);
        if ($questionsNotes !== '') {
            $pushBody .= ' — "' . mb_substr($questionsNotes, 0, 90) . '"';
        }
        try {
            $pushRes = woodson_send_push_batch(
                $pdo,
                $dataDir,
                $subs,
                '👋 New Visitor: ' . $fullName,
                mb_substr($pushBody, 0, 220),
                '/greeters?visitor=' . $visitorId,
                [
                    'category' => 'visitor_card',
                    'visitorId' => $visitorId,
                    'partnerId' => WOODSON_GREETERS_CHAT_ID,
                    'tag' => 'woodson-vcard-' . $visitorId . '-' . time(),
                    'urgent' => true,
                ]
            );
            $pushedCount = (int)($pushRes['sent'] ?? 0);
        } catch (Throwable $e) {
            // Never fail guest card save if a push transport issue occurs
        }
    }

    // Create or reuse a background Temp Account for the submitting guest (never overwrites a permanent signed-in account)
    $currentSessionUser = current_user_row($pdo);
    $tempUserPayload = null;
    if (!$currentSessionUser || (int)($currentSessionUser['is_temp'] ?? 0) === 1) {
        $tempRow = woodson_ensure_visitor_temp_user($pdo, $visitorId, $fullName, $fields['email'], $currentSessionUser);
        if ($tempRow) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['study_user_id'] = (int)$tempRow['id'];
            $tempUserPayload = format_user_payload($tempRow, $pdo);
        }
    }

    respond([
        'ok' => true,
        'submitted' => true,
        'visitorId' => $visitorId,
        'name' => $fullName,
        'pushedDevices' => $pushedCount,
        'tempUser' => $tempUserPayload,
    ], 201);
}

// =========================================================================
// GREETER & ADMIN PROTECTED ENDPOINTS
// =========================================================================
$greeterActions = [
    'visitors_dashboard',
    'visitor_detail',
    'visitor_create',
    'visitor_update',
    'visitor_delete',
    'visitor_mark_visit',
    'visitor_group_chat_create',
    'visitor_note_add',
    'visitor_note_edit',
    'visitor_note_delete',
    'greeter_chat_poll',
    'greeter_chat_send',
    'admin_greeters_list',
];

if (in_array($action, $greeterActions, true)) {
    $pdo = get_db($dbFile);
    $meRow = current_user_row($pdo);
    if (!$meRow) {
        respond(['ok' => false, 'error' => 'Please sign in with a Greeter account.'], 401);
    }
    if (!is_greeter_row($meRow, $pdo)) {
        respond(['ok' => false, 'error' => 'Greeter permissions are required. Ask an administrator to convert your login to a Greeter.'], 403);
    }

    $meId = (int)$meRow['id'];
    $meName = (string)$meRow['display_name'];
    $today = woodson_today_date();

    // --- GET ?action=visitors_dashboard ---
    if ($action === 'visitors_dashboard') {
        $selectedDate = woodson_clean_date($_GET['date'] ?? '', $today);

        // Today's visited IDs so every card accurately reflects "Visited Today"
        $tStmt = $pdo->prepare('SELECT visitor_id FROM visitor_visits WHERE visit_date = ?');
        $tStmt->execute([$today]);
        $todaySet = [];
        foreach ($tStmt->fetchAll() as $tr) {
            $todaySet[(int)$tr['visitor_id']] = true;
        }

        // Recent gathering dates with visitor counts
        $dStmt = $pdo->query('
            SELECT visit_date, COUNT(*) AS visitor_count
            FROM visitor_visits
            GROUP BY visit_date
            ORDER BY visit_date DESC
            LIMIT 28
        ');
        $recentDates = [];
        $hasTodayInRecent = false;
        $hasSelectedInRecent = false;
        foreach ($dStmt->fetchAll() as $dr) {
            $vd = (string)$dr['visit_date'];
            if ($vd === $today) $hasTodayInRecent = true;
            if ($vd === $selectedDate) $hasSelectedInRecent = true;
            $recentDates[] = [
                'date' => $vd,
                'count' => (int)$dr['visitor_count'],
                'isToday' => ($vd === $today),
            ];
        }
        if (!$hasTodayInRecent) {
            array_unshift($recentDates, ['date' => $today, 'count' => 0, 'isToday' => true]);
        }
        if (!$hasSelectedInRecent && $selectedDate !== $today) {
            $recentDates[] = ['date' => $selectedDate, 'count' => 0, 'isToday' => false];
        }
        usort($recentDates, fn($a, $b) => strcmp($b['date'], $a['date']));

        // Visitors recorded on selectedDate
        $dvStmt = $pdo->prepare('
            SELECT v.*,
                   vv.id AS vv_id,
                   vv.visit_date AS vv_date,
                   vv.service_slot AS vv_slot,
                   vv.party_summary AS vv_party,
                   vv.recorded_by_name AS vv_recorder,
                   vv.created_at AS vv_created_at
            FROM visitor_visits vv
            INNER JOIN visitors v ON v.id = vv.visitor_id
            WHERE vv.visit_date = ?
            ORDER BY vv.id DESC
        ');
        $dvStmt->execute([$selectedDate]);
        $dvRows = $dvStmt->fetchAll();

        // All visitors in the database (up to 600 most recent for instant client search & check-in)
        $allRows = $pdo->query('
            SELECT * FROM visitors
            ORDER BY last_visit_date DESC, id DESC
            LIMIT 600
        ')->fetchAll();

        $allIds = array_values(array_unique(array_merge(
            array_map(fn($r) => (int)$r['id'], $dvRows),
            array_map(fn($r) => (int)$r['id'], $allRows)
        )));
        $noteMap = woodson_fetch_note_summaries($pdo, $allIds);

        $selectedDateSet = [];
        $dateVisitors = [];
        foreach ($dvRows as $r) {
            $vid = (int)$r['id'];
            $selectedDateSet[$vid] = true;
            $visitMeta = [
                'id' => (int)$r['vv_id'],
                'visitDate' => (string)$r['vv_date'],
                'serviceSlot' => (string)$r['vv_slot'],
                'serviceLabel' => woodson_service_slot_label((string)$r['vv_slot']),
                'partySummary' => (string)$r['vv_party'],
                'recordedByName' => (string)$r['vv_recorder'],
                'createdAt' => (string)$r['vv_created_at'],
            ];
            $item = woodson_format_visitor_row($r, $today, $todaySet, $visitMeta, $noteMap[$vid] ?? null);
            $item['visitedToday'] = isset($todaySet[$vid]);
            $item['visitedSelectedDate'] = true;
            $dateVisitors[] = $item;
        }

        $directoryVisitors = [];
        foreach ($allRows as $r) {
            $vid = (int)$r['id'];
            $item = woodson_format_visitor_row($r, $today, $todaySet, null, $noteMap[$vid] ?? null);
            $item['visitedToday'] = isset($todaySet[$vid]);
            $item['visitedSelectedDate'] = isset($selectedDateSet[$vid]);
            $directoryVisitors[] = $item;
        }

        $totalCount = (int)($pdo->query('SELECT COUNT(*) AS c FROM visitors')->fetch()['c'] ?? 0);

        // Unread count for Greeters Team Chat
        $rStmt = $pdo->prepare('SELECT last_read_id FROM greeter_chat_reads WHERE user_id = ? LIMIT 1');
        $rStmt->execute([$meId]);
        $lastReadId = (int)($rStmt->fetch()['last_read_id'] ?? 0);
        $uStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM messages WHERE recipient_id = ? AND sender_id != ? AND id > ?');
        $uStmt->execute([WOODSON_GREETERS_CHAT_ID, $meId, $lastReadId]);
        $chatUnread = (int)($uStmt->fetch()['c'] ?? 0);

        respond([
            'ok' => true,
            'today' => $today,
            'selectedDate' => $selectedDate,
            'defaultServiceSlot' => woodson_default_service_slot(),
            'totalVisitors' => $totalCount,
            'todayCount' => count($todaySet),
            'recentDates' => $recentDates,
            'dateVisitors' => $dateVisitors,
            'directoryVisitors' => $directoryVisitors,
            'greeters' => woodson_get_greeters_roster($pdo),
            'chatUnread' => $chatUnread,
        ]);
    }

    // --- GET ?action=visitor_detail&id=... ---
    if ($action === 'visitor_detail') {
        $vid = (int)($_GET['id'] ?? 0);
        if ($vid <= 0) {
            respond(['ok' => false, 'error' => 'Invalid visitor ID.'], 400);
        }
        $detail = woodson_load_visitor_detail($pdo, $vid, $meRow);
        if (!$detail) {
            respond(['ok' => false, 'error' => 'Visitor not found.'], 404);
        }
        respond(['ok' => true] + $detail);
    }

    // --- POST ?action=visitor_create ---
    if ($action === 'visitor_create') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $fields = woodson_extract_visitor_fields($input);
        if ($fields['first_name'] === '') {
            respond(['ok' => false, 'error' => 'First name is required to add a visitor.'], 400);
        }

        $visitDate = woodson_clean_date($input['visit_date'] ?? '', $today);
        $recordVisit = !array_key_exists('record_visit', $input) || !empty($input['record_visit']);
        $serviceSlot = woodson_clean_enum(
            $input['service_slot'] ?? '',
            ['sun_am', 'sun_pm', 'wed_pm', 'event', 'other'],
            woodson_default_service_slot()
        );
        $partySummary = woodson_clean_single_line($input['party_summary'] ?? '', 200);
        $initialNote = woodson_clean_text($input['initial_note'] ?? '', 2000);
        $initialNoteCat = woodson_clean_enum(
            $input['initial_note_category'] ?? '',
            ['general', 'conversation', 'followup', 'family', 'prayer'],
            'general'
        );
        $now = date('c');

        $ins = $pdo->prepare('
            INSERT INTO visitors (
                first_name, last_name, preferred_name, spouse_partner_name, children_names_ages,
                email, phone, preferred_contact, address_street, address_city, address_state, address_zip,
                age_stage, guest_type, church_background, invited_by, interests_json, prayer_requests,
                follow_up_status, assigned_to, physical_description_seating, dietary_accessibility,
                source, first_visit_date, last_visit_date, visit_count,
                created_by_user_id, created_by_name, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                "greeter", ?, ?, ?,
                ?, ?, ?, ?
            )
        ');
        $ins->execute([
            $fields['first_name'],
            $fields['last_name'],
            $fields['preferred_name'],
            $fields['spouse_partner_name'],
            $fields['children_names_ages'],
            $fields['email'],
            $fields['phone'],
            $fields['preferred_contact'],
            $fields['address_street'],
            $fields['address_city'],
            $fields['address_state'],
            $fields['address_zip'],
            $fields['age_stage'],
            $fields['guest_type'],
            $fields['church_background'],
            $fields['invited_by'],
            $fields['interests_json'],
            $fields['prayer_requests'],
            $fields['follow_up_status'],
            $fields['assigned_to'],
            $fields['physical_description_seating'],
            $fields['dietary_accessibility'],
            $visitDate,
            $visitDate,
            $recordVisit ? 1 : 0,
            $meId,
            $meName,
            $now,
            $now,
        ]);
        $visitorId = (int)$pdo->lastInsertId();

        if ($recordVisit) {
            if ($partySummary === '') {
                $parts = array_filter([$fields['spouse_partner_name'], $fields['children_names_ages']]);
                $partySummary = mb_substr(implode(' · ', $parts), 0, 200);
            }
            $pdo->prepare('
                INSERT INTO visitor_visits (visitor_id, visit_date, service_slot, party_summary, recorded_by_user_id, recorded_by_name, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ')->execute([$visitorId, $visitDate, $serviceSlot, $partySummary, $meId, $meName, $now]);
            woodson_recalc_visitor_dates($pdo, $visitorId);
        }

        if ($initialNote !== '') {
            $pdo->prepare('
                INSERT INTO visitor_notes (visitor_id, parent_note_id, visit_date, category, author_id, author_name, body, created_at, updated_at)
                VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([$visitorId, $visitDate, $initialNoteCat, $meId, $meName, $initialNote, $now, $now]);
        }

        $detail = woodson_load_visitor_detail($pdo, $visitorId, $meRow);
        respond(['ok' => true] + ($detail ?: []), 201);
    }

    // --- POST ?action=visitor_update ---
    if ($action === 'visitor_update') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $vid = (int)($input['visitor_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM visitors WHERE id = ? LIMIT 1');
        $stmt->execute([$vid]);
        $existing = $stmt->fetch();
        if (!$existing) {
            respond(['ok' => false, 'error' => 'Visitor not found.'], 404);
        }

        $fields = woodson_extract_visitor_fields($input, $existing);
        if ($fields['first_name'] === '') {
            respond(['ok' => false, 'error' => 'First name cannot be empty.'], 400);
        }

        $upd = $pdo->prepare('
            UPDATE visitors SET
                first_name = ?,
                last_name = ?,
                preferred_name = ?,
                spouse_partner_name = ?,
                children_names_ages = ?,
                email = ?,
                phone = ?,
                preferred_contact = ?,
                address_street = ?,
                address_city = ?,
                address_state = ?,
                address_zip = ?,
                age_stage = ?,
                guest_type = ?,
                church_background = ?,
                invited_by = ?,
                interests_json = ?,
                prayer_requests = ?,
                follow_up_status = ?,
                assigned_to = ?,
                physical_description_seating = ?,
                dietary_accessibility = ?,
                updated_at = ?
            WHERE id = ?
        ');
        $upd->execute([
            $fields['first_name'],
            $fields['last_name'],
            $fields['preferred_name'],
            $fields['spouse_partner_name'],
            $fields['children_names_ages'],
            $fields['email'],
            $fields['phone'],
            $fields['preferred_contact'],
            $fields['address_street'],
            $fields['address_city'],
            $fields['address_state'],
            $fields['address_zip'],
            $fields['age_stage'],
            $fields['guest_type'],
            $fields['church_background'],
            $fields['invited_by'],
            $fields['interests_json'],
            $fields['prayer_requests'],
            $fields['follow_up_status'],
            $fields['assigned_to'],
            $fields['physical_description_seating'],
            $fields['dietary_accessibility'],
            date('c'),
            $vid,
        ]);

        $detail = woodson_load_visitor_detail($pdo, $vid, $meRow);
        respond(['ok' => true] + ($detail ?: []));
    }

    // --- POST ?action=visitor_delete ---
    if ($action === 'visitor_delete') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $vid = (int)($input['visitor_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, created_by_user_id FROM visitors WHERE id = ? LIMIT 1');
        $stmt->execute([$vid]);
        $target = $stmt->fetch();
        if (!$target) {
            respond(['ok' => false, 'error' => 'Visitor not found.'], 404);
        }
        if (!is_admin_row($meRow) && (int)$target['created_by_user_id'] !== $meId) {
            respond(['ok' => false, 'error' => 'Only administrators (or the greeter who created this record) can delete a visitor profile.'], 403);
        }
        $pdo->prepare('DELETE FROM visitor_notes WHERE visitor_id = ?')->execute([$vid]);
        $pdo->prepare('DELETE FROM visitor_visits WHERE visitor_id = ?')->execute([$vid]);
        $pdo->prepare('DELETE FROM visitors WHERE id = ?')->execute([$vid]);
        respond(['ok' => true, 'deletedVisitorId' => $vid]);
    }

    // --- POST ?action=visitor_mark_visit ---
    if ($action === 'visitor_mark_visit') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $vid = (int)($input['visitor_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM visitors WHERE id = ? LIMIT 1');
        $stmt->execute([$vid]);
        $existing = $stmt->fetch();
        if (!$existing) {
            respond(['ok' => false, 'error' => 'Visitor not found.'], 404);
        }

        $visitDate = woodson_clean_date($input['visit_date'] ?? '', $today);
        $visited = !array_key_exists('visited', $input) || !empty($input['visited']);
        $serviceSlot = woodson_clean_enum(
            $input['service_slot'] ?? '',
            ['sun_am', 'sun_pm', 'wed_pm', 'event', 'other'],
            woodson_default_service_slot()
        );
        $partySummary = woodson_clean_single_line($input['party_summary'] ?? '', 200);

        if ($visited) {
            $pdo->prepare('
                INSERT INTO visitor_visits (visitor_id, visit_date, service_slot, party_summary, recorded_by_user_id, recorded_by_name, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON CONFLICT(visitor_id, visit_date) DO UPDATE SET
                    service_slot = excluded.service_slot,
                    party_summary = CASE WHEN excluded.party_summary != "" THEN excluded.party_summary ELSE visitor_visits.party_summary END,
                    recorded_by_user_id = excluded.recorded_by_user_id,
                    recorded_by_name = excluded.recorded_by_name
            ')->execute([$vid, $visitDate, $serviceSlot, $partySummary, $meId, $meName, date('c')]);
        } else {
            $pdo->prepare('DELETE FROM visitor_visits WHERE visitor_id = ? AND visit_date = ?')
                ->execute([$vid, $visitDate]);
        }

        woodson_recalc_visitor_dates($pdo, $vid);

        // Auto-promote first_time -> second_time when their 2nd+ visit is recorded
        $cStmt = $pdo->prepare('SELECT visit_count, guest_type FROM visitors WHERE id = ? LIMIT 1');
        $cStmt->execute([$vid]);
        $cRow = $cStmt->fetch();
        if ($cRow && (string)$cRow['guest_type'] === 'first_time' && (int)$cRow['visit_count'] >= 2) {
            $newType = (int)$cRow['visit_count'] >= 4 ? 'regular_guest' : 'second_time';
            $pdo->prepare('UPDATE visitors SET guest_type = ?, updated_at = ? WHERE id = ?')
                ->execute([$newType, date('c'), $vid]);
        }

        $detail = woodson_load_visitor_detail($pdo, $vid, $meRow);
        respond(['ok' => true, 'visitDate' => $visitDate, 'visited' => $visited] + ($detail ?: []));
    }

    // --- POST ?action=visitor_note_add ---
    if ($action === 'visitor_note_add') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $vid = (int)($input['visitor_id'] ?? 0);
        $parentNoteId = max(0, (int)($input['parent_note_id'] ?? 0));
        $body = woodson_clean_text($input['body'] ?? '', 2000);
        $category = woodson_clean_enum(
            $input['category'] ?? '',
            ['general', 'conversation', 'followup', 'family', 'prayer'],
            'general'
        );
        $visitDate = woodson_clean_date($input['visit_date'] ?? '', $today);

        if ($vid <= 0 || $body === '') {
            respond(['ok' => false, 'error' => 'Please enter a note before saving.'], 400);
        }
        $vCheck = $pdo->prepare('SELECT id FROM visitors WHERE id = ? LIMIT 1');
        $vCheck->execute([$vid]);
        if (!$vCheck->fetch()) {
            respond(['ok' => false, 'error' => 'Visitor not found.'], 404);
        }
        if ($parentNoteId > 0) {
            $pCheck = $pdo->prepare('SELECT id, category FROM visitor_notes WHERE id = ? AND visitor_id = ? LIMIT 1');
            $pCheck->execute([$parentNoteId, $vid]);
            $pRow = $pCheck->fetch();
            if (!$pRow) {
                respond(['ok' => false, 'error' => 'Parent note not found for this visitor.'], 404);
            }
            if (empty($input['category'])) {
                $category = (string)$pRow['category'];
            }
        }

        $now = date('c');
        $ins = $pdo->prepare('
            INSERT INTO visitor_notes (visitor_id, parent_note_id, visit_date, category, author_id, author_name, body, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([$vid, $parentNoteId, $visitDate, $category, $meId, $meName, $body, $now, $now]);
        $noteId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE visitors SET updated_at = ? WHERE id = ?')->execute([$now, $vid]);

        $detail = woodson_load_visitor_detail($pdo, $vid, $meRow);
        respond(['ok' => true, 'noteId' => $noteId] + ($detail ?: []), 201);
    }

    // --- POST ?action=visitor_note_edit ---
    if ($action === 'visitor_note_edit') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $nid = (int)($input['note_id'] ?? 0);
        $body = woodson_clean_text($input['body'] ?? '', 2000);
        if ($nid <= 0 || $body === '') {
            respond(['ok' => false, 'error' => 'Note text cannot be empty.'], 400);
        }
        $nStmt = $pdo->prepare('SELECT * FROM visitor_notes WHERE id = ? LIMIT 1');
        $nStmt->execute([$nid]);
        $nRow = $nStmt->fetch();
        if (!$nRow) {
            respond(['ok' => false, 'error' => 'Note not found.'], 404);
        }
        if ((int)$nRow['author_id'] !== $meId && !is_admin_row($meRow)) {
            respond(['ok' => false, 'error' => 'You can only edit notes that you entered.'], 403);
        }
        $now = date('c');
        $pdo->prepare('UPDATE visitor_notes SET body = ?, updated_at = ? WHERE id = ?')
            ->execute([$body, $now, $nid]);
        $detail = woodson_load_visitor_detail($pdo, (int)$nRow['visitor_id'], $meRow);
        respond(['ok' => true] + ($detail ?: []));
    }

    // --- POST ?action=visitor_note_delete ---
    if ($action === 'visitor_note_delete') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $nid = (int)($input['note_id'] ?? 0);
        $nStmt = $pdo->prepare('SELECT * FROM visitor_notes WHERE id = ? LIMIT 1');
        $nStmt->execute([$nid]);
        $nRow = $nStmt->fetch();
        if (!$nRow) {
            respond(['ok' => false, 'error' => 'Note not found.'], 404);
        }
        if ((int)$nRow['author_id'] !== $meId && !is_admin_row($meRow)) {
            respond(['ok' => false, 'error' => 'You can only delete notes that you entered.'], 403);
        }
        $vid = (int)$nRow['visitor_id'];
        // Re-parent any direct replies to this note's parent so threaded context is never orphaned
        $pdo->prepare('UPDATE visitor_notes SET parent_note_id = ? WHERE parent_note_id = ?')
            ->execute([(int)$nRow['parent_note_id'], $nid]);
        $pdo->prepare('DELETE FROM visitor_notes WHERE id = ?')->execute([$nid]);
        $detail = woodson_load_visitor_detail($pdo, $vid, $meRow);
        respond(['ok' => true] + ($detail ?: []));
    }

    // --- GET ?action=greeter_chat_poll (&mark_read=1) ---
    if ($action === 'greeter_chat_poll') {
        $markRead = !empty($_GET['mark_read']);
        $rStmt = $pdo->prepare('SELECT last_read_id FROM greeter_chat_reads WHERE user_id = ? LIMIT 1');
        $rStmt->execute([$meId]);
        $lastReadId = (int)($rStmt->fetch()['last_read_id'] ?? 0);

        $mStmt = $pdo->prepare('
            SELECT id, sender_id, sender_name, subject, body, created_at
            FROM messages
            WHERE recipient_id = ?
            ORDER BY id DESC
            LIMIT 150
        ');
        $mStmt->execute([WOODSON_GREETERS_CHAT_ID]);
        $rows = array_reverse($mStmt->fetchAll());

        $messages = [];
        $maxId = $lastReadId;
        $unread = 0;
        foreach ($rows as $m) {
            $mid = (int)$m['id'];
            $sid = (int)$m['sender_id'];
            $mine = ($sid === $meId);
            if ($mid > $maxId) $maxId = $mid;
            $isRead = $mine || ($mid <= $lastReadId);
            if (!$isRead) $unread++;
            $messages[] = [
                'id' => $mid,
                'senderId' => $sid,
                'senderName' => (string)$m['sender_name'],
                'mine' => $mine,
                'isSystem' => ($sid === 0),
                'body' => (string)$m['body'],
                'createdAt' => (string)$m['created_at'],
                'isRead' => $markRead ? true : $isRead,
            ];
        }

        if ($markRead && $maxId > $lastReadId) {
            $pdo->prepare('
                INSERT INTO greeter_chat_reads (user_id, last_read_id, updated_at)
                VALUES (?, ?, ?)
                ON CONFLICT(user_id) DO UPDATE SET
                    last_read_id = MAX(greeter_chat_reads.last_read_id, excluded.last_read_id),
                    updated_at = excluded.updated_at
            ')->execute([$meId, $maxId, date('c')]);
            $unread = 0;
        }

        $tStmt = $pdo->prepare('
            SELECT u.display_name
            FROM chat_typing ct
            INNER JOIN users u ON u.id = ct.user_id
            WHERE ct.partner_id = ? AND ct.user_id != ? AND ct.updated_at >= ?
        ');
        $tStmt->execute([WOODSON_GREETERS_CHAT_ID, $meId, time() - 5]);
        $typingNames = array_map(fn($r) => (string)$r['display_name'], $tStmt->fetchAll());

        respond([
            'ok' => true,
            'unread' => $unread,
            'messages' => $messages,
            'typingNames' => $typingNames,
            'greeters' => woodson_get_greeters_roster($pdo),
        ]);
    }

    // --- POST ?action=greeter_chat_send ---
    if ($action === 'greeter_chat_send') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        enforce_rate_limit($pdo, 'msg:' . $meId, 35, 300);
        $body = woodson_clean_text($input['body'] ?? '', 1000);
        if ($body === '') {
            respond(['ok' => false, 'error' => 'Please enter a message.'], 400);
        }
        $now = date('c');
        $pdo->prepare('
            INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at)
            VALUES (?, ?, ?, "Greeters Chat", ?, 0, ?)
        ')->execute([$meId, $meName, WOODSON_GREETERS_CHAT_ID, $body, $now]);
        $msgId = (int)$pdo->lastInsertId();

        $pdo->prepare('
            INSERT INTO greeter_chat_reads (user_id, last_read_id, updated_at)
            VALUES (?, ?, ?)
            ON CONFLICT(user_id) DO UPDATE SET
                last_read_id = MAX(greeter_chat_reads.last_read_id, excluded.last_read_id),
                updated_at = excluded.updated_at
        ')->execute([$meId, $msgId, $now]);

        $pdo->prepare('DELETE FROM chat_typing WHERE user_id = ? AND partner_id = ?')
            ->execute([$meId, WOODSON_GREETERS_CHAT_ID]);

        $pushedDevices = 0;
        $subs = woodson_get_greeter_push_subs($pdo, $meId, 'greeter_chat_alerts');
        if ($subs) {
            try {
                $preview = mb_strlen($body) > 100 ? (mb_substr($body, 0, 97) . '...') : $body;
                woodson_send_push_batch(
                    $pdo,
                    $dataDir,
                    $subs,
                    'Greeters · ' . $meName,
                    $preview,
                    '/greeters#chat',
                    ['category' => 'greeters', 'partnerId' => WOODSON_GREETERS_CHAT_ID]
                );
                $pushedDevices = count($subs);
            } catch (Throwable $e) {
                // Never fail chat send due to a push delivery error
            }
        }

        respond(['ok' => true, 'messageId' => $msgId, 'pushedDevices' => $pushedDevices]);
    }

    // --- POST ?action=visitor_group_chat_create ---
    // Creates a shared Group Chat with the visitor's temp account AND the entire Greeter team
    if ($action === 'visitor_group_chat_create') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
        }
        $vid = (int)($input['visitor_id'] ?? 0);
        if ($vid <= 0) {
            respond(['ok' => false, 'error' => 'Invalid visitor ID.'], 400);
        }
        $vStmt = $pdo->prepare('SELECT * FROM visitors WHERE id = ? LIMIT 1');
        $vStmt->execute([$vid]);
        $vRow = $vStmt->fetch();
        if (!$vRow) {
            respond(['ok' => false, 'error' => 'Visitor not found.'], 404);
        }

        $threadId = -(1000 + $vid);
        $fullName = trim((string)$vRow['first_name'] . ' ' . (string)($vRow['last_name'] ?? ''));
        $title = 'Welcome: ' . mb_substr($fullName !== '' ? $fullName : 'Guest', 0, 50);

        $existingStmt = $pdo->prepare('SELECT * FROM visitor_group_chats WHERE visitor_id = ? LIMIT 1');
        $existingStmt->execute([$vid]);
        $gc = $existingStmt->fetch();

        $created = false;
        if (!$gc) {
            $tempRow = woodson_ensure_visitor_temp_user($pdo, $vid, $fullName, (string)($vRow['email'] ?? ''), null);
            $visitorUserId = $tempRow ? (int)$tempRow['id'] : 0;
            // If visitor used a permanent account's email, attach that user ID cleanly
            if ($visitorUserId === 0 && !empty($vRow['email'])) {
                $eu = $pdo->prepare('SELECT id FROM users WHERE email != "" AND lower(email) = lower(?) LIMIT 1');
                $eu->execute([(string)$vRow['email']]);
                $euRow = $eu->fetch();
                if ($euRow) $visitorUserId = (int)$euRow['id'];
            }

            $now = date('c');
            $pdo->prepare('
                INSERT INTO visitor_group_chats (visitor_id, thread_id, visitor_user_id, title, created_by_user_id, created_by_name, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ')->execute([$vid, $threadId, $visitorUserId, $title, $meId, $meName, $now]);
            $created = true;

            $initialMsg = woodson_clean_text($input['initial_message'] ?? '', 1000);
            if ($initialMsg === '') {
                $initialMsg = 'Hi ' . (string)$vRow['first_name'] . '! Thank you for visiting Woodson Chapel — this is a group chat with our entire greeting team so we can all welcome you and answer any questions in one place.';
            }

            $pdo->prepare('
                INSERT INTO messages (sender_id, sender_name, recipient_id, subject, body, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, 0, ?)
            ')->execute([$meId, $meName, $threadId, 'Group Chat', $initialMsg, $now]);
            $msgId = (int)$pdo->lastInsertId();

            $pdo->prepare('
                INSERT INTO group_chat_reads (thread_id, user_id, last_read_id, updated_at)
                VALUES (?, ?, ?, ?)
                ON CONFLICT(thread_id, user_id) DO UPDATE SET last_read_id = excluded.last_read_id, updated_at = excluded.updated_at
            ')->execute([$threadId, $meId, $msgId, $now]);

            // Push to both the visitor's temp account and all other Greeters
            $targetSubs = woodson_get_greeter_push_subs($pdo, $meId, 'greeter_chat_alerts');
            if ($visitorUserId > 0 && $visitorUserId !== $meId) {
                $vsStmt = $pdo->prepare('SELECT * FROM push_subscriptions WHERE user_id = ? AND COALESCE(message_alerts, 1) = 1');
                $vsStmt->execute([$visitorUserId]);
                $seen = [];
                foreach ($targetSubs as $ts) $seen[(string)$ts['endpoint']] = true;
                foreach ($vsStmt->fetchAll() as $vs) {
                    if (!isset($seen[(string)$vs['endpoint']])) $targetSubs[] = $vs;
                }
            }
            if ($targetSubs) {
                woodson_send_push_batch(
                    $pdo,
                    $dataDir,
                    $targetSubs,
                    $title,
                    mb_substr($initialMsg, 0, 140),
                    '/study/?tab=mailbox&chat=' . $threadId,
                    ['category' => 'greeters', 'partnerId' => $threadId]
                );
            }

            $gc = [
                'visitor_id' => $vid,
                'thread_id' => $threadId,
                'visitor_user_id' => $visitorUserId,
                'title' => $title,
                'created_by_name' => $meName,
                'created_at' => $now,
            ];
        }

        respond([
            'ok' => true,
            'created' => $created,
            'groupChat' => [
                'threadId' => (int)$gc['thread_id'],
                'visitorId' => (int)$gc['visitor_id'],
                'visitorUserId' => (int)$gc['visitor_user_id'],
                'title' => (string)$gc['title'],
                'createdByName' => (string)$gc['created_by_name'],
                'createdAt' => (string)$gc['created_at'],
            ],
        ]);
    }

    // --- GET ?action=admin_greeters_list (Admin-only user roster inside /greeters) ---
    if ($action === 'admin_greeters_list') {
        if (!is_admin_row($meRow)) {
            respond(['ok' => false, 'error' => 'Admin access required.'], 403);
        }
        $rows = $pdo->query('
            SELECT id, username, email, display_name, is_admin, is_greeter, is_temp, created_at
            FROM users
            ORDER BY is_temp ASC, is_admin DESC, is_greeter DESC, display_name COLLATE NOCASE ASC
        ')->fetchAll();
        $users = [];
        foreach ($rows as $u) {
            $users[] = [
                'id' => (int)$u['id'],
                'username' => (string)$u['username'],
                'email' => (string)($u['email'] ?? ''),
                'displayName' => (string)$u['display_name'],
                'isAdmin' => is_admin_row($u),
                'isGreeter' => is_greeter_row($u, $pdo),
                'isExplicitGreeter' => (int)($u['is_greeter'] ?? 0) === 1,
                'isTemp' => (int)($u['is_temp'] ?? 0) === 1,
                'createdAt' => (string)$u['created_at'],
            ];
        }
        respond(['ok' => true, 'users' => $users]);
    }
}
