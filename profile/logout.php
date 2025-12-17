<?php
session_start();

// Destroy all session data
$_SESSION = [];
session_unset();
session_destroy();

// Redirect to main page
header("Location: http://localhost/web-fall-project/signUp/wellcome.php");
exit;
?>