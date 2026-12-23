<?php
/* =====================================================================
 * SkillSwap - Student profile and exchange request (profile.php)
 * ---------------------------------------------------------------------
 * Protected page. It shows one student's public profile (?id=...) and the
 * form that sends an exchange request.
 *
 * The profile is rendered by PHP with e() on every value. The request
 * form posts back to this page, PHP checks it again, saves the row and
 * redirects (post/redirect/get), so a refresh cannot send it twice.
 * ===================================================================== */

require __DIR__ . '/includes/data.php';

$me = require_login();

$otherId = (int) ($_GET['id'] ?? 0);
$other = $otherId > 0 ? load_user($otherId) : null;
$isSelf = $other !== null && (int) $other['id'] === (int) $me['id'];
$match = ($other !== null && !$isSelf) ? compare_users($me, $other) : null;
$requestError = '';
$flash = '';

/* ---------------- Send an exchange request (FR-09) ---------------- */
if ($other !== null && !$isSelf && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $offered = clean_text($_POST['offer_skill'] ?? '', LIMIT_SKILL);
    $wanted = clean_text($_POST['want_skill'] ?? '', LIMIT_SKILL);
    $message = clean_multiline($_POST['message'] ?? '', LIMIT_MESSAGE);

    $messageError = check_message($message);
    if ($messageError !== null) {
        $requestError = $messageError;
    } else {
        $result = create_request((int) $me['id'], (int) $other['id'], $offered, $wanted, $message);
        if ($result['ok']) {
            flash_set('request', 'Request sent! You can follow it on the My Requests page.');
            redirect('profile.php?id=' . (int) $other['id']);
        }
        $requestError = $result['error'];
    }
}

$flash = flash_get('request');
$existing = ($other !== null && !$isSelf) ? request_between((int) $me['id'], (int) $other['id']) : null;

$pageId = 'profile';
$pageTitle = 'Student Profile';

require __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <p class="mt-15"><a href="matches.php">&larr; Back to matches</a></p>

<?php if ($other === null): ?>
    <div id="profile-missing" class="empty-state">
      <h2>Student not found</h2>
      <p>This profile does not exist. <a href="matches.php">Go back to your matches</a>.</p>
    </div>
<?php else: ?>
    <div id="profile-view" class="profile-layout">
      <!-- Public profile (FR-08) -->
      <article class="card">
        <header class="profile-head">
          <div class="avatar avatar-large" id="sp-avatar" aria-hidden="true"><?= e(initials($other['name'])) ?></div>
          <div>
            <h1 id="sp-name"><?= e($other['name']) ?></h1>
            <p class="muted" id="sp-meta"><?= e(implode(' · ', array_filter([$other['major'], $other['year'] !== '' ? 'Year ' . $other['year'] : '']))) ?: 'Student' ?></p>
<?php if ($match !== null && $match['score'] > 0): ?>
            <span class="badge <?= $match['reciprocal'] ? 'badge-reciprocal' : 'badge-partial' ?>" id="sp-match-badge"><?= $match['reciprocal'] ? 'Two-way match' : 'One-way match' ?></span>
<?php endif; ?>
          </div>
        </header>

        <section class="profile-section">
          <h3>About</h3>
          <p id="sp-bio" class="muted"><?= e($other['bio'] !== '' ? $other['bio'] : 'No bio yet.') ?></p>
        </section>
        <section class="profile-section">
          <h3>Can teach</h3>
          <ul id="sp-teach" class="chip-list">
<?php if ($other['canTeach'] === []): ?>
            <li class="muted small">Nothing added yet.</li>
<?php endif; ?>
<?php foreach ($other['canTeach'] as $skill): ?>
<?php $isMatch = $match !== null && in_array(mb_strtolower($skill), array_map('mb_strtolower', array_merge($match['youCanTeach'], $match['theyCanTeach'])), true); ?>
            <li class="chip <?= $isMatch ? 'chip-match' : '' ?>"><?= e($skill) ?></li>
<?php endforeach; ?>
          </ul>
        </section>
        <section class="profile-section">
          <h3>Wants to learn</h3>
          <ul id="sp-learn" class="chip-list">
<?php if ($other['wantToLearn'] === []): ?>
            <li class="muted small">Nothing added yet.</li>
<?php endif; ?>
<?php foreach ($other['wantToLearn'] as $skill): ?>
<?php $isMatch = $match !== null && in_array(mb_strtolower($skill), array_map('mb_strtolower', $match['youCanTeach']), true); ?>
            <li class="chip chip-learn <?= $isMatch ? 'chip-match' : '' ?>"><?= e($skill) ?></li>
<?php endforeach; ?>
          </ul>
        </section>
        <section class="profile-section">
          <h3>Learning experience</h3>
          <p id="sp-experience" class="muted"><?= e($other['experience'] !== '' ? $other['experience'] : 'No learning experience added yet.') ?></p>
        </section>
        <section class="profile-section">
          <h3>Resources</h3>
          <ul id="sp-resources" class="resource-list">
<?php if ($other['resources'] === []): ?>
            <li class="muted small">No resources shared yet.</li>
<?php endif; ?>
<?php foreach ($other['resources'] as $resource): ?>
            <li>
              <span><span class="resource-type"><?= e($resource['type']) ?></span><?php if ($resource['url'] !== ''): ?><a href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($resource['title']) ?></a><?php else: ?><span><?= e($resource['title']) ?></span><?php endif; ?></span>
            </li>
<?php endforeach; ?>
          </ul>
        </section>
        <section class="profile-section">
          <h3>Teaching preference</h3>
          <p id="sp-pref"><?= e(pref_label($other['teaching_pref'])) ?></p>
        </section>
      </article>

      <!-- Send request (FR-09) -->
      <aside class="card" id="request-section">
        <h2>Exchange request</h2>

<?php if ($flash !== ''): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($isSelf): ?>
        <div id="request-own">
          <p>This is your own profile.</p>
          <a class="btn btn-block" href="dashboard.php">Edit my profile</a>
        </div>
<?php else: ?>
<?php if ($existing !== null): ?>
        <div id="request-status" class="alert alert-info">
          <?= $existing['from_id'] == $me['id'] ? 'You sent' : 'They sent you' ?> a request on <?= e(format_date($existing['created_at'])) ?> &ndash; status: <?= e($existing['status']) ?>.
        </div>
<?php endif; ?>

<?php if ($requestError !== ''): ?>
        <div id="request-error" class="alert alert-error" role="alert"><?= e($requestError) ?></div>
<?php endif; ?>

        <form id="request-form" action="profile.php?id=<?= (int) $other['id'] ?>" method="post" novalidate>
<?php if ($me['canTeach'] === []): ?>
          <div class="alert alert-info">Add at least one skill you can teach in "My Profile" before sending a request.</div>
<?php endif; ?>
          <div class="form-field">
            <label for="offer-skill">I will teach</label>
            <select id="offer-skill" name="offer_skill" required>
<?php foreach ($me['canTeach'] as $skill): ?>
              <option value="<?= e($skill) ?>"<?= $match !== null && in_array($skill, $match['youCanTeach'], true) ? ' selected' : '' ?>><?= e($skill) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="form-field">
            <label for="want-skill">I want to learn</label>
            <select id="want-skill" name="want_skill" required>
<?php foreach ($other['canTeach'] as $skill): ?>
              <option value="<?= e($skill) ?>"<?= $match !== null && in_array($skill, $match['theyCanTeach'], true) ? ' selected' : '' ?>><?= e($skill) ?></option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="form-field">
            <label for="request-message">Message <span class="muted">(optional)</span></label>
            <textarea id="request-message" name="message" maxlength="<?= LIMIT_MESSAGE ?>" placeholder="Say hello and suggest how you would like to exchange..."></textarea>
          </div>
          <button type="submit" class="btn btn-block" id="send-request"<?= ($me['canTeach'] === [] || $other['canTeach'] === []) ? ' disabled' : '' ?>>Send request</button>
<?php if ($other['canTeach'] === []): ?>
          <p class="hint">This student has not listed a skill to teach yet.</p>
<?php endif; ?>
        </form>
<?php endif; ?>
      </aside>
    </div>
<?php endif; ?>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
