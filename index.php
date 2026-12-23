<?php
/* =====================================================================
 * SkillSwap - Home page (index.php)
 * ---------------------------------------------------------------------
 * Public landing page: what the platform does, how it works and the
 * example of a two-way match. Nothing here needs a login.
 * ===================================================================== */

$pageId = 'home';
$pageTitle = 'Home';

require __DIR__ . '/includes/header.php';
?>

  <main>
    <!-- Hero -->
    <section class="hero">
      <div class="container">
        <h1>Teach what you know. Learn what you want.</h1>
        <p>SkillSwap connects university students who can teach each other: you share a skill, and a classmate shares one back &ndash; no payments, just peer learning.</p>
        <div class="row">
          <a class="btn guest-only" href="auth.php#signup">Create a free account</a>
          <a class="btn btn-outline guest-only" href="auth.php">Login</a>
          <a class="btn auth-only" href="matches.php">Find my matches</a>
          <a class="btn btn-outline auth-only" href="dashboard.php">Edit my profile</a>
        </div>
      </div>
    </section>

    <!-- How it works -->
    <section class="section">
      <div class="container">
        <div class="section-title">
          <h2>How it works</h2>
          <p>Three simple steps from profile to skill exchange.</p>
        </div>
        <ol class="grid grid-3 steps">
          <li class="card">
            <h3>Build your profile</h3>
            <p>List the skills you <strong>can teach</strong> and the skills you <strong>want to learn</strong>, and add your learning experience and useful resources.</p>
          </li>
          <li class="card">
            <h3>Get matched</h3>
            <p>SkillSwap compares both lists and suggests students whose skills and goals complement yours.</p>
          </li>
          <li class="card">
            <h3>Send a request</h3>
            <p>Open a profile, choose what you offer and what you want, and send an exchange request that can be accepted or rejected.</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- Example scenario -->
    <section class="section">
      <div class="container">
        <div class="section-title">
          <h2>A reciprocal match</h2>
          <p>Sara teaches Photoshop and wants C++. Ahmed teaches C++ and wants Photoshop.</p>
        </div>
        <div class="scenario">
          <article class="card">
            <h3>Sara</h3>
            <p class="muted small">Can teach</p>
            <ul class="chip-list"><li class="chip">Photoshop</li></ul>
            <p class="muted small">Wants to learn</p>
            <ul class="chip-list"><li class="chip chip-learn">C++</li></ul>
          </article>
          <div class="scenario-arrow" aria-hidden="true">&#8644;</div>
          <article class="card">
            <h3>Ahmed</h3>
            <p class="muted small">Can teach</p>
            <ul class="chip-list"><li class="chip">C++</li></ul>
            <p class="muted small">Wants to learn</p>
            <ul class="chip-list"><li class="chip chip-learn">Photoshop</li></ul>
          </article>
        </div>
      </div>
    </section>

    <!-- Main features -->
    <section class="section">
      <div class="container">
        <div class="section-title">
          <h2>What you can do</h2>
        </div>
        <div class="grid grid-3">
          <article class="card"><h3>Student profiles</h3><p>Skills to teach, skills to learn, bio and major in one place.</p></article>
          <article class="card"><h3>Smart matching</h3><p>Two-way matches appear first so every exchange is fair.</p></article>
          <article class="card"><h3>Learning resources</h3><p>Share courses, websites, videos, books and notes that helped you.</p></article>
          <article class="card"><h3>Teaching preferences</h3><p>Choose one-on-one teaching, resource sharing, or both.</p></article>
          <article class="card"><h3>Exchange requests</h3><p>Send, accept or reject requests and follow their status.</p></article>
          <article class="card"><h3>Works everywhere</h3><p>Responsive design for desktop, tablet and phone browsers.</p></article>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
