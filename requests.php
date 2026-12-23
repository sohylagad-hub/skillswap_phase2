<?php
/* =====================================================================
 * SkillSwap - My Requests (requests.php)
 * ---------------------------------------------------------------------
 * Protected page. The two tabs (Received / Sent) are loaded from
 * api/requests.php, which answers in XML; the page parses that answer
 * with DOMParser and builds the cards.
 *
 * Accept and Reject send a small JSON post to api/respond.php, then the
 * XML list is fetched again so the status badge and the counters update.
 * ===================================================================== */

require __DIR__ . '/includes/data.php';

$me = require_login();
$counts = request_counts((int) $me['id']);

$pageId = 'requests';
$pageTitle = 'My Requests';

require __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <div class="page-header">
      <h1>My Requests</h1>
      <p>Answer requests you received and follow the ones you sent.</p>
    </div>

    <div class="tabs" role="tablist" aria-label="Request type">
      <button class="tab" id="tab-received" data-tab="received" role="tab" type="button" aria-selected="true">Received <span id="count-received" class="count-pill"><?= $counts['received'] ?></span></button>
      <button class="tab" id="tab-sent" data-tab="sent" role="tab" type="button" aria-selected="false">Sent <span id="count-sent" class="count-pill"><?= $counts['sent'] ?></span></button>
    </div>

    <noscript>
      <div class="alert alert-info">This page loads your requests with JavaScript. Please enable JavaScript in your browser.</div>
    </noscript>

    <section id="requests-list" aria-live="polite" aria-busy="false">
      <div class="empty-state">
        <h3>Loading requests...</h3>
        <p>Reading your received and sent requests.</p>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
