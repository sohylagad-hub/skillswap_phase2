<?php
/* =====================================================================
 * SkillSwap - Login and Sign Up (auth.php)
 * ---------------------------------------------------------------------
 * Both forms post to this page:
 *   action=login   e-mail + password      -> session_start + user id
 *   action=signup  name, e-mail, password -> new row in `users`
 *
 * The browser validates the fields first (js/validation.js), then this
 * page validates them again with the same rules (includes/functions.php),
 * because a client can always be bypassed. Passwords are checked with
 * password_verify() against the bcrypt hash in the database.
 * ===================================================================== */

require __DIR__ . '/includes/data.php';

$currentUser = current_user();
if ($currentUser !== null) {
    redirect('dashboard.php');
}

$tab = 'login';          // which panel is open
$errors = [];            // field name => message
$formError = '';         // message shown above the form
$next = safe_next((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
$old = ['name' => '', 'email' => '', 'major' => '', 'login_email' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    /* ---------------- Login ---------------- */
    if ($action === 'login') {
        $tab = 'login';
        $email = mb_strtolower(clean_text($_POST['email'] ?? '', 120));
        $password = (string) ($_POST['password'] ?? '');
        $old['login_email'] = $email;

        if ($email === '' || $password === '') {
            $formError = 'Please enter your e-mail and password.';
        } else {
            $user = find_user_by_email($email);
            // The same message for "unknown e-mail" and "wrong password",
            // so the page does not reveal which accounts exist.
            if ($user === null || !password_verify($password, $user['password_hash'])) {
                $formError = 'Incorrect e-mail or password.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                redirect($next !== '' ? $next : 'dashboard.php');
            }
        }
    }

    /* ---------------- Sign up ---------------- */
    if ($action === 'signup') {
        $tab = 'signup';
        $old['name'] = clean_text($_POST['name'] ?? '', LIMIT_NAME);
        $old['email'] = mb_strtolower(clean_text($_POST['email'] ?? '', 120));
        $old['major'] = clean_text($_POST['major'] ?? '', LIMIT_MAJOR);
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');

        $errors['name'] = check_name($old['name']);
        $errors['email'] = check_email($old['email']);
        $errors['major'] = check_major($old['major']);
        $errors['password'] = check_password($password);
        if ($errors['password'] === null && $confirm !== $password) {
            $errors['confirm'] = 'The two passwords do not match.';
        }
        $errors = array_filter($errors, static fn ($message) => $message !== null);

        if ($errors === [] && find_user_by_email($old['email']) !== null) {
            $errors['email'] = 'An account with this e-mail already exists. Try logging in instead.';
        }

        if ($errors === []) {
            $id = create_user([
                'name'     => $old['name'],
                'email'    => $old['email'],
                'password' => $password,
                'major'    => $old['major'],
            ]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $id;
            redirect($next !== '' ? $next : 'dashboard.php');
        }
    }
}

$pageId = 'auth';
$pageTitle = 'Login / Sign Up';

require __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <div class="auth-wrap">
      <div class="card">
        <div class="tabs" role="tablist" aria-label="Account">
          <button class="tab" id="tab-login" role="tab" type="button" aria-selected="<?= $tab === 'login' ? 'true' : 'false' ?>" aria-controls="panel-login">Login</button>
          <button class="tab" id="tab-signup" role="tab" type="button" aria-selected="<?= $tab === 'signup' ? 'true' : 'false' ?>" aria-controls="panel-signup">Sign Up</button>
        </div>

        <!-- Login form (FR-02) -->
        <section id="panel-login" class="tab-panel" role="tabpanel" aria-labelledby="tab-login"<?= $tab === 'login' ? '' : ' hidden' ?>>
          <div id="login-error" class="alert alert-error" role="alert"<?= $formError !== '' && $tab === 'login' ? '' : ' hidden' ?>><?= e($tab === 'login' ? $formError : '') ?></div>
          <form id="login-form" action="auth.php" method="post" novalidate>
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="form-field">
              <label for="login-email">E-mail</label>
              <input type="email" id="login-email" name="email" autocomplete="email" placeholder="you@ejust.edu.eg" maxlength="120" value="<?= e($old['login_email']) ?>" required>
            </div>
            <div class="form-field">
              <label for="login-password">Password</label>
              <input type="password" id="login-password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-block">Login</button>
          </form>
          <div class="demo-box">
            <strong>Try a demo account</strong><br>
            E-mail: <code>sara@ejust.edu.eg</code><br>
            Password: <code><?= e(DEMO_PASSWORD) ?></code>
            <div class="mt-half"><button type="button" id="fill-demo" class="btn btn-outline btn-small">Fill demo login</button></div>
          </div>
        </section>

        <!-- Sign-up form (FR-01) -->
        <section id="panel-signup" class="tab-panel" role="tabpanel" aria-labelledby="tab-signup"<?= $tab === 'signup' ? '' : ' hidden' ?>>
          <div id="signup-error" class="alert alert-error" role="alert" hidden></div>
          <form id="signup-form" action="auth.php" method="post" novalidate>
            <input type="hidden" name="action" value="signup">
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="form-field">
              <label for="signup-name">Full name</label>
              <input type="text" id="signup-name" name="name" autocomplete="name" maxlength="<?= LIMIT_NAME ?>" value="<?= e($old['name']) ?>"<?= field_invalid($errors, 'name') ?> required>
              <?= field_error($errors, 'name') ?>
            </div>
            <div class="form-field">
              <label for="signup-email">E-mail</label>
              <input type="email" id="signup-email" name="email" autocomplete="email" maxlength="120" value="<?= e($old['email']) ?>"<?= field_invalid($errors, 'email') ?> required>
              <?= field_error($errors, 'email') ?>
            </div>
            <div class="form-field">
              <label for="signup-major">Major <span class="muted">(optional)</span></label>
              <input type="text" id="signup-major" name="major" maxlength="<?= LIMIT_MAJOR ?>" placeholder="e.g. Computer Science" value="<?= e($old['major']) ?>"<?= field_invalid($errors, 'major') ?>>
              <?= field_error($errors, 'major') ?>
            </div>
            <div class="form-field">
              <label for="signup-password">Password</label>
              <input type="password" id="signup-password" name="password" autocomplete="new-password"<?= field_invalid($errors, 'password') ?> required>
              <p class="hint">At least 8 characters, with letters and numbers.</p>
              <?= field_error($errors, 'password') ?>
            </div>
            <div class="form-field">
              <label for="signup-confirm">Confirm password</label>
              <input type="password" id="signup-confirm" name="confirm" autocomplete="new-password"<?= field_invalid($errors, 'confirm') ?> required>
              <?= field_error($errors, 'confirm') ?>
            </div>
            <button type="submit" class="btn btn-block">Create account</button>
          </form>
        </section>
      </div>
    </div>
  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
