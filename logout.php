<?php
/**
 * logout.php
 * Destroys the session and redirects to login.
 */

declare(strict_types=1);

session_start();
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
