<?php
/**
 * FutsalKota Mataram - Logout
 */
session_start();
session_unset();
session_destroy();

// Redirect ke login
header("Location: /futsal/login.php");
exit;
