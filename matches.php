<?php
/* =====================================================================
 * SkillSwap - Find Matches (matches.php)
 * ---------------------------------------------------------------------
 * Protected page. The matching itself is done by PHP in
 * includes/data.php and sent to this page as JSON by api/matches.php,
 * which the page fetches with fetch() every time the search box or the
 * "two-way only" checkbox changes.
 * ===================================================================== */

require __DIR__ . '/includes/data.php';

require_login();

$pageId = 'matches';
$pageTitle = 'Find Matches';

require __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <div class="page-header">
      <h1>Find Matches</h1>
      <p id="match-summary">Students whose skills and goals complement yours.</p>
    </div>

    <div class="card filter-bar">
      <div class="row">
        <div>
          <label for="match-search" class="visually-hidden">Search matches</label>
          <input type="search" id="match-search" placeholder="Search by name, major or skill" maxlength="60">
        </div>
        <label class="checkbox-label" for="reciprocal-only">
          <input type="checkbox" id="reciprocal-only"> Two-way matches only
        </label>
      </div>
    </div>

    <noscript>
      <div class="alert alert-info">This page loads your matches with JavaScript. Please enable JavaScript in your browser.</div>
    </noscript>

    <section id="match-results" class="grid grid-2" aria-live="polite" aria-busy="false">
      <div class="empty-state">
        <h3>Loading matches...</h3>
        <p>Looking for students who share your skills.</p>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
