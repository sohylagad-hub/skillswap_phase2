<?php
/* =====================================================================
 * SkillSwap - logout.php
 * ---------------------------------------------------------------------
 * Ends the session and returns to the home page. The session id is
 * regenerated before it is destroyed, so an old cookie cannot be reused.
 * ===================================================================== */

require __DIR__ . '/includes/data.php';

start_session();
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => (bool) $params['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

session_destroy();
redirect('index.php');
