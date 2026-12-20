
<?php

// Include database configuration and session setup.
require_once 'includes/config.php';


// Clear all session variables.
$_SESSION = [];


// Delete the session cookie if cookies are enabled.
if (ini_get('session.use_cookies')) {

    $p = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $p['path'],
        $p['domain'],
        $p['secure'],
        $p['httponly']
    );

}


// Destroy the current session.
session_destroy();


// Redirect user to the home page.
header('Location: index.php');

exit;

?>
