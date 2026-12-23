<?php
/* =====================================================================
 * SkillSwap - AJAX endpoint: save my profile (JSON)
 * ---------------------------------------------------------------------
 * POST api/profile.php
 * body: { name, major, year, bio, experience, teachingPref,
 *         canTeach: [...], wantToLearn: [...],
 *         resources: [{ type, title, url }, ...] }
 *
 * The dashboard sends the whole profile here. Every field is validated
 * again with the same regular expressions the browser used, so a request
 * that skips the JavaScript cannot store bad data.
 *
 * Answers 200 { "ok": true, ... } or 422 { "ok": false, "errors": {...} }.
 * ===================================================================== */

require_once __DIR__ . '/../includes/data.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'Please send this form with POST.'], 405);
}

$me = current_user();
if ($me === null) {
    json_out(['ok' => false, 'error' => 'Your session has ended. Please log in again.'], 401);
}

$body = read_json_body();
$errors = [];

/* ---- About me ------------------------------------------------------ */
$name = clean_text($body['name'] ?? '');
$error = check_name($name);
if ($error !== null) {
    $errors['name'] = $error;
}

$major = clean_text($body['major'] ?? '');
$error = check_major($major);
if ($error !== null) {
    $errors['major'] = $error;
}

$year = clean_text($body['year'] ?? '');
if (!in_array($year, ['', '1', '2', '3', '4', '5', 'Graduate'], true)) {
    $errors['year'] = 'Please choose your academic year from the list.';
}

$bio = clean_multiline($body['bio'] ?? '');
if (mb_strlen($bio) > LIMIT_BIO) {
    $errors['bio'] = 'The bio can be at most ' . LIMIT_BIO . ' characters.';
}

$experience = clean_multiline($body['experience'] ?? '');
if (mb_strlen($experience) > LIMIT_EXPERIENCE) {
    $errors['experience'] = 'The experience text can be at most ' . LIMIT_EXPERIENCE . ' characters.';
}

/* ---- Teaching preference ------------------------------------------- */
$pref = clean_text($body['teachingPref'] ?? '');
$error = check_teaching_pref($pref);
if ($error !== null) {
    $errors['teachingPref'] = $error;
}

/* ---- Skill lists --------------------------------------------------- */
$cleanSkills = ['canTeach' => [], 'wantToLearn' => []];
foreach (['canTeach', 'wantToLearn'] as $field) {
    $list = $body[$field] ?? [];
    if (!is_array($list)) {
        $errors[$field] = 'The skill list could not be read. Please reload the page.';
        continue;
    }
    $seen = [];
    foreach ($list as $item) {
        if (!is_string($item)) {
            continue;
        }
        $skill = clean_text($item);
        $error = check_skill($skill);
        if ($error !== null) {
            $errors[$field] = $error;
            break;
        }
        $key = mb_strtolower($skill);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $cleanSkills[$field][] = $skill;
    }
    if (count($cleanSkills[$field]) > LIMIT_SKILLS) {
        $errors[$field] = 'You can list up to ' . LIMIT_SKILLS . ' skills.';
    }
}

/* ---- Resources ----------------------------------------------------- */
$cleanResources = [];
$resourcesIn = $body['resources'] ?? [];
if (!is_array($resourcesIn)) {
    $errors['resources'] = 'The resource list could not be read. Please reload the page.';
} elseif (count($resourcesIn) > LIMIT_RESOURCES) {
    $errors['resources'] = 'You can add up to ' . LIMIT_RESOURCES . ' resources.';
} else {
    foreach (array_values($resourcesIn) as $index => $row) {
        if (!is_array($row)) {
            continue;
        }
        $type = clean_text($row['type'] ?? '');
        $title = clean_text($row['title'] ?? '');
        $url = clean_text($row['url'] ?? '');

        $error = check_resource_type($type)
            ?? check_resource_title($title)
            ?? check_url($url);

        if ($error !== null) {
            $errors['resources'] = 'Resource ' . ($index + 1) . ': ' . $error;
            break;
        }
        $cleanResources[] = ['type' => $type, 'title' => $title, 'url' => $url];
    }
}

if ($errors !== []) {
    json_out([
        'ok'     => false,
        'error'  => 'Please check the highlighted fields.',
        'errors' => $errors,
    ], 422);
}

/* ---- Save ---------------------------------------------------------- */
$userId = (int) $me['id'];
update_user($userId, [
    'name'          => $name,
    'major'         => $major,
    'year'          => $year,
    'bio'           => $bio,
    'experience'    => $experience,
    'teaching_pref' => $pref,
]);
replace_skills($userId, 'teach', $cleanSkills['canTeach']);
replace_skills($userId, 'learn', $cleanSkills['wantToLearn']);
replace_resources($userId, $cleanResources);

$saved = load_user($userId);

json_out([
    'ok'           => true,
    'message'      => 'Profile saved. You can now find matches.',
    'completeness' => completeness($saved),
    'user'         => self_user($saved),
]);
