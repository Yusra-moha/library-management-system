<?php
/**
 * Logs the user out. Accepts only a POST request with a valid CSRF token.
 *
 * Logout button (in an admin/ or user/ page):
 *     <form method="post" action="<?= BASE_URL ?>logout.php">
 *         <?= csrf_field() ?>
 *         <button type="submit">Logout</button>
 *     </form>
 */

require_once __DIR__ . '/auth.php';

if (!is_logged_in()) {
    redirect('login.php' . ($sessionExpired ? '?expired=1' : ''));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(dashboard_path());
}

verify_csrf();

// Delete the session data and cookies, then destroy the session
end_login();

$_SESSION = [];
set_app_cookie(session_name(), '', time() - 3600);
session_destroy();

redirect('login.php?logged_out=1');