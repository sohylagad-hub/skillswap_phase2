<?php
/* =====================================================================
 * SkillSwap - AJAX endpoint: matches (JSON)
 * ---------------------------------------------------------------------
 * GET api/matches.php?q=photo&reciprocal=1
 *
 * Answers with JSON, which js/app.js reads with fetch() and renders into
 * the match cards on matches.php. This is the JSON half of the
 * "XML or JSON based AJAX" requirement.
 *
 * Answer shape:
 * {
 *   "ok": true,
 *   "count": 2,
 *   "hasSkills": true,
 *   "matches": [
 *     { "id": 2, "name": "Ahmed Hassan", "major": "Computer Engineering",
 *       "year": "3", "reciprocal": true, "score": 2,
 *       "youCanTeach": ["Photoshop"], "theyCanTeach": ["C++"] }
 *   ]
 * }
 * ===================================================================== */

require_once __DIR__ . '/../includes/data.php';

$me = current_user();
if ($me === null) {
    json_out(['ok' => false, 'error' => 'Your session has ended. Please log in again.'], 401);
}

$query = clean_text($_GET['q'] ?? '', 60);
$reciprocalOnly = (string) ($_GET['reciprocal'] ?? '') === '1';

$matches = matches_for($me, $query, $reciprocalOnly);

$payload = [];
foreach ($matches as $entry) {
    $payload[] = [
        'id'           => (int) $entry['user']['id'],
        'name'         => $entry['user']['name'],
        'major'        => $entry['user']['major'],
        'year'         => $entry['user']['year'],
        'reciprocal'   => (bool) $entry['match']['reciprocal'],
        'score'        => (int) $entry['match']['score'],
        'youCanTeach'  => $entry['match']['youCanTeach'],
        'theyCanTeach' => $entry['match']['theyCanTeach'],
    ];
}

json_out([
    'ok'        => true,
    'query'     => $query,
    'count'     => count($payload),
    'hasSkills' => ($me['canTeach'] !== [] || $me['wantToLearn'] !== []),
    'matches'   => $payload,
]);
