<?php
/* =====================================================================
 * SkillSwap - My Profile / Dashboard (dashboard.php)
 * ---------------------------------------------------------------------
 * Protected page: a guest is sent to auth.php first (see require_login).
 *
 * The profile itself is rendered by PHP. Adding and removing skills and
 * resources happens in the browser, and the "Save profile" button sends
 * everything to api/profile.php as JSON, where it is validated again
 * before it is written to the database.
 * ===================================================================== */

require __DIR__ . '/includes/data.php';

$me = require_login();

$skills = ['teach' => $me['canTeach'], 'learn' => $me['wantToLearn']];
$percent = completeness($me);
$pending = pending_count((int) $me['id']);

/* Data the page script needs, handed over as JSON (never as PHP code). */
$pageData = [
    'canTeach'    => $me['canTeach'],
    'wantToLearn' => $me['wantToLearn'],
    'resources'   => array_map(static fn (array $r) => [
        'id'    => (int) $r['id'],
        'type'  => $r['type'],
        'title' => $r['title'],
        'url'   => $r['url'],
    ], $me['resources']),
    'limits' => [
        'skill'     => LIMIT_SKILL,
        'skills'    => LIMIT_SKILLS,
        'resources' => LIMIT_RESOURCES,
        'title'     => LIMIT_RESOURCE_TITLE,
        'url'       => LIMIT_URL,
    ],
];

$pageId = 'dashboard';
$pageTitle = 'My Profile';

require __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <div class="page-header">
      <h1>My Profile</h1>
      <p>Tell other students what you can teach and what you want to learn.</p>
    </div>

    <div class="dashboard-layout">
      <!-- Summary side card -->
      <aside class="card" aria-label="Profile summary">
        <div class="profile-head">
          <div class="avatar avatar-large" id="summary-avatar" aria-hidden="true"><?= e(initials($me['name'])) ?></div>
          <div>
            <h2 id="summary-name"><?= e($me['name']) ?></h2>
            <p class="muted small" id="summary-email"><?= e($me['email']) ?></p>
          </div>
        </div>
        <p class="mt-1"><strong>Profile completeness: <span id="summary-percent"><?= $percent ?>%</span></strong></p>
        <div class="progress" aria-hidden="true"><span id="summary-bar" style="width: <?= $percent ?>%"></span></div>
        <ul class="stat-list">
          <li><span>Can teach</span><strong id="stat-teach"><?= count($me['canTeach']) ?></strong></li>
          <li><span>Want to learn</span><strong id="stat-learn"><?= count($me['wantToLearn']) ?></strong></li>
          <li><span>Resources</span><strong id="stat-resources"><?= count($me['resources']) ?></strong></li>
          <li><span>Pending requests</span><strong id="stat-requests"><?= $pending ?></strong></li>
        </ul>
        <p class="mt-1"><a class="btn btn-block" href="matches.php">Find matches</a></p>
      </aside>

      <!-- Profile form (FR-03 .. FR-06) -->
      <form id="profile-form" class="grid" novalidate>
        <section class="card">
          <h2>About me</h2>
          <div class="grid grid-2">
            <div class="form-field">
              <label for="p-name">Full name</label>
              <input type="text" id="p-name" maxlength="<?= LIMIT_NAME ?>" value="<?= e($me['name']) ?>" required>
            </div>
            <div class="form-field">
              <label for="p-major">Major</label>
              <input type="text" id="p-major" maxlength="<?= LIMIT_MAJOR ?>" value="<?= e($me['major']) ?>">
            </div>
            <div class="form-field">
              <label for="p-year">Academic year</label>
              <select id="p-year">
                <option value="">Select...</option>
<?php foreach (['1' => 'Year 1', '2' => 'Year 2', '3' => 'Year 3', '4' => 'Year 4', '5' => 'Year 5+', 'Graduate' => 'Graduate'] as $value => $label): ?>
                <option value="<?= e($value) ?>"<?= $me['year'] === (string) $value ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-field">
            <label for="p-bio">Short bio</label>
            <textarea id="p-bio" maxlength="<?= LIMIT_BIO ?>" placeholder="Who are you and what are you into?"><?= e($me['bio']) ?></textarea>
          </div>
        </section>

        <section class="grid grid-2">
          <div class="card">
            <h2>I can teach</h2>
            <label for="teach-input" class="visually-hidden">Add a skill you can teach</label>
            <div class="inline-add">
              <input type="text" id="teach-input" maxlength="<?= LIMIT_SKILL ?>" placeholder="e.g. Photoshop">
              <button type="button" id="teach-add" class="btn btn-small">Add</button>
            </div>
            <ul id="teach-list" class="chip-list" aria-label="Skills I can teach">
<?php foreach ($skills['teach'] as $skill): ?>
              <li class="chip "><?= e($skill) ?></li>
<?php endforeach; ?>
            </ul>
          </div>
          <div class="card">
            <h2>I want to learn</h2>
            <label for="learn-input" class="visually-hidden">Add a skill you want to learn</label>
            <div class="inline-add">
              <input type="text" id="learn-input" maxlength="<?= LIMIT_SKILL ?>" placeholder="e.g. C++">
              <button type="button" id="learn-add" class="btn btn-small">Add</button>
            </div>
            <ul id="learn-list" class="chip-list" aria-label="Skills I want to learn">
<?php foreach ($skills['learn'] as $skill): ?>
              <li class="chip chip-learn"><?= e($skill) ?></li>
<?php endforeach; ?>
            </ul>
          </div>
        </section>

        <section class="card">
          <h2>Learning experience &amp; resources</h2>
          <div class="form-field">
            <label for="p-experience">How did you learn your skills?</label>
            <textarea id="p-experience" maxlength="<?= LIMIT_EXPERIENCE ?>" placeholder="Courses, projects, practice, how long..."><?= e($me['experience']) ?></textarea>
          </div>

          <h3>Resources</h3>
          <div class="resource-grid">
            <div>
              <label for="res-type" class="visually-hidden">Resource type</label>
              <select id="res-type">
<?php foreach (RESOURCE_TYPES as $type): ?>
                <option value="<?= e($type) ?>"><?= e(ucfirst($type)) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="res-title" class="visually-hidden">Resource title</label>
              <input type="text" id="res-title" maxlength="<?= LIMIT_RESOURCE_TITLE ?>" placeholder="Title">
            </div>
            <div>
              <label for="res-url" class="visually-hidden">Resource link</label>
              <input type="url" id="res-url" maxlength="<?= LIMIT_URL ?>" placeholder="https://... (optional)">
            </div>
            <button type="button" id="res-add" class="btn btn-small">Add</button>
          </div>
          <ul id="res-list" class="resource-list" aria-label="My resources">
<?php foreach ($me['resources'] as $resource): ?>
            <li>
              <span><span class="resource-type"><?= e($resource['type']) ?></span><?php if ($resource['url'] !== ''): ?><a href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($resource['title']) ?></a><?php else: ?><span><?= e($resource['title']) ?></span><?php endif; ?></span>
            </li>
<?php endforeach; ?>
          </ul>
        </section>

        <fieldset class="card">
          <legend>Teaching preference</legend>
<?php foreach (['one-on-one' => 'One-on-one teaching', 'resources' => 'Resource sharing', 'both' => 'Both'] as $value => $label): ?>
          <label class="radio-option"><input type="radio" name="teachingPref" value="<?= e($value) ?>"<?= $me['teaching_pref'] === $value ? ' checked' : '' ?>> <?= e($label) ?></label>
<?php endforeach; ?>
        </fieldset>

        <div id="profile-alert" class="alert" role="alert" hidden></div>
        <div><button type="submit" class="btn" id="save-profile">Save profile</button></div>
      </form>
    </div>
  </main>

  <script type="application/json" id="page-data"><?= json_encode($pageData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
