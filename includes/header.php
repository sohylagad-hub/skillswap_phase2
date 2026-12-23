<?php
/* =====================================================================
 * SkillSwap - shared page header (document head + navigation)
 * ---------------------------------------------------------------------
 * Every page sets $pageId and $pageTitle and then includes this file, so
 * the navigation bar is written once instead of six times.
 *
 * The session decides what the bar shows: guests see "Login / Sign Up",
 * logged-in students see their profile, matches and request links.
 * ===================================================================== */

require_once __DIR__ . '/data.php';

$navUser    = current_user();
$navIsUser  = $navUser !== null;
$navPage    = $pageId ?? 'home';
$navPending = $navIsUser ? pending_count((int) $navUser['id']) : 0;

/** aria-current for the active menu link (server side, so it also works without JavaScript). */
function nav_current(string $page, string $current): string
{
    return $page === $current ? ' aria-current="page"' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="SkillSwap - a platform where university students exchange skills.">
  <title><?= e($pageTitle ?? 'Home') ?> | SkillSwap</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%234f46e5'/%3E%3Ctext x='32' y='45' font-family='Segoe UI,Arial,sans-serif' font-size='38' font-weight='bold' fill='white' text-anchor='middle'%3ES%3C/text%3E%3C/svg%3E">
  <link rel="stylesheet" href="css/style.css">
</head>
<body data-page="<?= e($navPage) ?>" data-auth="<?= $navIsUser ? 'user' : 'guest' ?>">
  <!-- ===== Site header / navigation ===== -->
  <header class="site-header">
    <div class="container nav-bar">
      <a class="brand" href="index.php">Skill<span>Swap</span></a>

      <!-- CSS-only hamburger menu for small screens -->
      <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Open or close the menu">
      <label for="nav-toggle" class="nav-burger" title="Menu">&#9776;</label>

      <ul class="nav-links">
        <li><a href="index.php"<?= nav_current('home', $navPage) ?>>Home</a></li>
        <li class="auth-only"><a href="dashboard.php"<?= nav_current('dashboard', $navPage) ?>>My Profile</a></li>
        <li class="auth-only"><a href="matches.php"<?= nav_current('matches', $navPage) ?>>Find Matches</a></li>
        <li class="auth-only"><a href="requests.php"<?= nav_current('requests', $navPage) ?>>My Requests <span id="nav-request-count" class="count-pill"<?= $navPending === 0 ? ' hidden' : '' ?>><?= (int) $navPending ?></span></a></li>
        <li class="guest-only"><a href="auth.php"<?= nav_current('auth', $navPage) ?>>Login / Sign Up</a></li>
        <li class="auth-only"><button id="logout-btn" class="btn btn-outline btn-small" type="button">Logout</button></li>
      </ul>
    </div>
  </header>
