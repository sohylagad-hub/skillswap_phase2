<?php
/* =====================================================================
 * SkillSwap - data access layer
 * ---------------------------------------------------------------------
 * All SQL lives in this file. The pages and the AJAX endpoints call
 * these functions and never write SQL themselves.
 *
 * Tables (see database.sql):
 *   users      one row per student account
 *   skills     one row per skill, kind = 'teach' (can teach) or 'learn'
 *   resources  learning resources shared on a profile
 *   requests   exchange requests from one student to another
 * ===================================================================== */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

/* ---------------------------------------------------------------------
 * 1. Session user
 * ------------------------------------------------------------------- */

/**
 * The student who is logged in, or null. The session only stores the
 * user id; the row itself is always read back from the database.
 */
function current_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }
    $cached = true;

    start_session();
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $user = load_user($id);
    return $user;
}

/**
 * Route guard for protected pages: sends guests to the login page and
 * remembers where they wanted to go.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('auth.php?next=' . rawurlencode(current_location()));
    }
    return $user;
}

/* ---------------------------------------------------------------------
 * 2. Users
 * ------------------------------------------------------------------- */

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([mb_strtolower($email)]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/** A user row with the skills and resources that belong to it. */
function load_user(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row === false) {
        return null;
    }
    $skills = skills_for($id);
    $row['canTeach'] = $skills['teach'];
    $row['wantToLearn'] = $skills['learn'];
    $row['resources'] = resources_for($id);
    return $row;
}

function create_user(array $data): int
{
    $stmt = db()->prepare(
        'INSERT INTO users (name, email, password_hash, major, year, bio, experience, teaching_pref, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $data['name'],
        mb_strtolower($data['email']),
        password_hash($data['password'], PASSWORD_DEFAULT),
        $data['major'] ?? '',
        '',
        '',
        '',
        'both',
        date('Y-m-d H:i:s'),
    ]);
    return (int) db()->lastInsertId();
}

/** Update the profile columns of one student (only the given columns). */
function update_user(int $id, array $fields): void
{
    $allowed = ['name', 'major', 'year', 'bio', 'experience', 'teaching_pref'];
    $set = [];
    $values = [];
    foreach ($allowed as $column) {
        if (array_key_exists($column, $fields)) {
            $set[] = $column . ' = ?';
            $values[] = $fields[$column];
        }
    }
    if ($set === []) {
        return;
    }
    $values[] = $id;
    $stmt = db()->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id = ?');
    $stmt->execute($values);
}

/** All students, each one with canTeach / wantToLearn already attached. */
function all_users(): array
{
    $users = db()->query('SELECT * FROM users ORDER BY name')->fetchAll();

    $teach = [];
    $learn = [];
    $stmt = db()->query('SELECT user_id, name, kind FROM skills ORDER BY id');
    foreach ($stmt->fetchAll() as $row) {
        if ($row['kind'] === 'teach') {
            $teach[(int) $row['user_id']][] = $row['name'];
        } else {
            $learn[(int) $row['user_id']][] = $row['name'];
        }
    }

    foreach ($users as $index => $user) {
        $id = (int) $user['id'];
        $users[$index]['canTeach'] = $teach[$id] ?? [];
        $users[$index]['wantToLearn'] = $learn[$id] ?? [];
    }
    return $users;
}

/** The student as other students see them: no e-mail, no password hash. */
function public_user(array $row): array
{
    unset($row['password_hash'], $row['email']);
    return $row;
}

/** The student as they see themselves: no password hash. */
function self_user(array $row): array
{
    unset($row['password_hash']);
    return $row;
}

/* ---------------------------------------------------------------------
 * 3. Skills
 * ------------------------------------------------------------------- */

function skills_for(int $userId): array
{
    $stmt = db()->prepare('SELECT name, kind FROM skills WHERE user_id = ? ORDER BY id');
    $stmt->execute([$userId]);
    $lists = ['teach' => [], 'learn' => []];
    foreach ($stmt->fetchAll() as $row) {
        $lists[$row['kind'] === 'teach' ? 'teach' : 'learn'][] = $row['name'];
    }
    return $lists;
}

/**
 * Replace one list of skills ('teach' or 'learn') with the given names.
 * Duplicates (ignoring case) are dropped, and the list is capped.
 */
function replace_skills(int $userId, string $kind, array $names): void
{
    if ($kind !== 'teach' && $kind !== 'learn') {
        return;
    }
    db()->prepare('DELETE FROM skills WHERE user_id = ? AND kind = ?')->execute([$userId, $kind]);

    $insert = db()->prepare('INSERT INTO skills (user_id, name, kind) VALUES (?, ?, ?)');
    $seen = [];
    foreach (array_slice($names, 0, LIMIT_SKILLS) as $name) {
        $key = mb_strtolower($name);
        if ($key === '' || isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $insert->execute([$userId, $name, $kind]);
    }
}

/* ---------------------------------------------------------------------
 * 4. Resources
 * ------------------------------------------------------------------- */

function resources_for(int $userId): array
{
    $stmt = db()->prepare('SELECT id, type, title, url FROM resources WHERE user_id = ? ORDER BY id');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function replace_resources(int $userId, array $rows): void
{
    db()->prepare('DELETE FROM resources WHERE user_id = ?')->execute([$userId]);

    $insert = db()->prepare('INSERT INTO resources (user_id, type, title, url) VALUES (?, ?, ?, ?)');
    foreach (array_slice($rows, 0, LIMIT_RESOURCES) as $row) {
        $insert->execute([$userId, $row['type'], $row['title'], $row['url'] ?? '']);
    }
}

/* ---------------------------------------------------------------------
 * 5. Matching (the same two-way rule as Phase 1, now on the server)
 * ------------------------------------------------------------------- */

function skill_key(string $skill): string
{
    return mb_strtolower(trim($skill));
}

/** Skills that appear in both lists, keeping the spelling of the first list. */
function intersect_skills(array $listA, array $listB): array
{
    $keys = [];
    foreach ($listB as $skill) {
        $keys[skill_key($skill)] = true;
    }
    $shared = [];
    foreach ($listA as $skill) {
        if (isset($keys[skill_key($skill)])) {
            $shared[] = $skill;
        }
    }
    return $shared;
}

/**
 * Compare the logged-in student with another student.
 *   youCanTeach  : skills I can teach that they want to learn
 *   theyCanTeach : skills they can teach that I want to learn
 *   reciprocal   : both directions exist, so the exchange is fair
 */
function compare_users(array $me, array $other): array
{
    $youCanTeach = intersect_skills($me['canTeach'], $other['wantToLearn']);
    $theyCanTeach = intersect_skills($other['canTeach'], $me['wantToLearn']);

    return [
        'youCanTeach'  => $youCanTeach,
        'theyCanTeach' => $theyCanTeach,
        'reciprocal'   => $youCanTeach !== [] && $theyCanTeach !== [],
        'score'        => count($youCanTeach) + count($theyCanTeach),
    ];
}

/** Profile completeness in percent (same seven checks as Phase 1). */
function completeness(array $user): int
{
    $checks = [
        ($user['name'] ?? '') !== '',
        ($user['major'] ?? '') !== '',
        ($user['bio'] ?? '') !== '',
        ($user['experience'] ?? '') !== '',
        ($user['canTeach'] ?? []) !== [],
        ($user['wantToLearn'] ?? []) !== [],
        ($user['resources'] ?? []) !== [],
    ];
    $done = count(array_filter($checks));
    return (int) round(($done / count($checks)) * 100);
}

/**
 * Matches for one student, already sorted: two-way matches first, then the
 * higher score, then the name. A text query filters on name, major, skills.
 */
function matches_for(array $me, string $query = '', bool $reciprocalOnly = false): array
{
    $needle = mb_strtolower(trim($query));
    $results = [];

    foreach (all_users() as $other) {
        if ((int) $other['id'] === (int) $me['id']) {
            continue;
        }
        $match = compare_users($me, $other);
        if ($match['score'] === 0) {
            continue;
        }
        if ($reciprocalOnly && !$match['reciprocal']) {
            continue;
        }
        if ($needle !== '') {
            $haystack = mb_strtolower(implode(' ', array_merge(
                [$other['name'], $other['major']],
                $other['canTeach'],
                $other['wantToLearn']
            )));
            if (mb_strpos($haystack, $needle) === false) {
                continue;
            }
        }
        $results[] = ['user' => public_user($other), 'match' => $match];
    }

    usort($results, static function (array $a, array $b): int {
        if ($a['match']['reciprocal'] !== $b['match']['reciprocal']) {
            return $a['match']['reciprocal'] ? -1 : 1;
        }
        if ($b['match']['score'] !== $a['match']['score']) {
            return $b['match']['score'] <=> $a['match']['score'];
        }
        return strcmp(mb_strtolower($a['user']['name']), mb_strtolower($b['user']['name']));
    });

    return $results;
}

/* ---------------------------------------------------------------------
 * 6. Exchange requests
 * ------------------------------------------------------------------- */

function pending_count(int $userId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) AS total FROM requests WHERE to_id = ? AND status = 'pending'");
    $stmt->execute([$userId]);
    return (int) ($stmt->fetch()['total'] ?? 0);
}

/** Requests of one student, with the other student's name and id attached. */
function requests_for(int $userId, string $box): array
{
    if ($box === 'sent') {
        $sql = 'SELECT r.*, u.name AS other_name, u.major AS other_major
                FROM requests r JOIN users u ON u.id = r.to_id
                WHERE r.from_id = ? ORDER BY r.created_at DESC, r.id DESC';
    } else {
        $sql = 'SELECT r.*, u.name AS other_name, u.major AS other_major
                FROM requests r JOIN users u ON u.id = r.from_id
                WHERE r.to_id = ? ORDER BY r.created_at DESC, r.id DESC';
    }
    $stmt = db()->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function request_counts(int $userId): array
{
    $stmt = db()->prepare('SELECT
            SUM(CASE WHEN to_id = ? THEN 1 ELSE 0 END) AS received,
            SUM(CASE WHEN from_id = ? THEN 1 ELSE 0 END) AS sent
        FROM requests');
    $stmt->execute([$userId, $userId]);
    $row = $stmt->fetch() ?: ['received' => 0, 'sent' => 0];
    return ['received' => (int) $row['received'], 'sent' => (int) $row['sent']];
}

/** The newest request between two students, in either direction. */
function request_between(int $userA, int $userB): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM requests
         WHERE (from_id = ? AND to_id = ?) OR (from_id = ? AND to_id = ?)
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute([$userA, $userB, $userB, $userA]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/**
 * Create a request after checking it on the server: no self requests, the
 * offered skill must be one the sender teaches, the wanted skill must be
 * one the receiver teaches, and only one open request per pair.
 *
 * Returns ['ok' => true, 'id' => int] or ['ok' => false, 'error' => string].
 */
function create_request(int $fromId, int $toId, string $offeredSkill, string $requestedSkill, string $message): array
{
    $from = load_user($fromId);
    $to = load_user($toId);

    if ($from === null) {
        return ['ok' => false, 'error' => 'Please log in first.'];
    }
    if ($to === null) {
        return ['ok' => false, 'error' => 'That student could not be found.'];
    }
    if ($fromId === $toId) {
        return ['ok' => false, 'error' => 'You cannot send a request to yourself.'];
    }
    if ($offeredSkill === '' || $requestedSkill === '') {
        return ['ok' => false, 'error' => 'Choose the skill you offer and the skill you want.'];
    }
    if (intersect_skills([$offeredSkill], $from['canTeach']) === []) {
        return ['ok' => false, 'error' => 'You can only offer a skill from your "Can teach" list.'];
    }
    if (intersect_skills([$requestedSkill], $to['canTeach']) === []) {
        return ['ok' => false, 'error' => 'That student does not teach the selected skill.'];
    }

    $open = request_between($fromId, $toId);
    if ($open !== null && $open['status'] === 'pending') {
        return [
            'ok'    => false,
            'error' => (int) $open['from_id'] === $fromId
                ? 'You already have a pending request to this student.'
                : 'This student already sent you a request. Check "My Requests".',
        ];
    }

    $stmt = db()->prepare(
        'INSERT INTO requests (from_id, to_id, offered_skill, requested_skill, message, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $fromId, $toId, $offeredSkill, $requestedSkill, $message, 'pending', date('Y-m-d H:i:s'),
    ]);
    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * Accept or reject a request. Only the receiver may answer, and only once.
 *
 * Returns ['ok' => true, 'status' => string] or ['ok' => false, 'error' => string].
 */
function respond_request(int $requestId, int $userId, string $decision): array
{
    if (!in_array($decision, ['accepted', 'rejected'], true)) {
        return ['ok' => false, 'error' => 'Invalid decision.'];
    }

    $stmt = db()->prepare('SELECT * FROM requests WHERE id = ?');
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();

    if ($request === false) {
        return ['ok' => false, 'error' => 'Request not found.'];
    }
    if ((int) $request['to_id'] !== $userId) {
        return ['ok' => false, 'error' => 'Only the receiver can answer this request.'];
    }
    if ($request['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'This request was already answered.'];
    }

    $update = db()->prepare('UPDATE requests SET status = ?, decided_at = ? WHERE id = ?');
    $update->execute([$decision, date('Y-m-d H:i:s'), $requestId]);

    return ['ok' => true, 'status' => $decision];
}
