<?php
/**
 * Guard for protected pages (admin/ and user/).
 *
 * Usage at the top of an admin page:
 *     require_once __DIR__ . '/../session_check.php';
 *     require_role('admin');   // use 'user' on user/dashboard.php
 */

require_once __DIR__ . '/auth.php';

require_login();

// Stop the browser showing protected pages after logout (Back button)
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// Print this before </body>: it opens the login page when the session expires
function session_timeout_script(): void
{
    $delay = (SESSION_TIMEOUT + 2) * 1000;
    $url   = json_encode(BASE_URL . 'login.php');

    echo "<script>setTimeout(function () { window.location.href = $url; }, $delay);</script>";
}