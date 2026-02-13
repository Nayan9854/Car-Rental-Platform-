<?php
/**
 * Logout Handler
 * Destroys session and redirects to login
 */
require_once __DIR__ . '/includes/functions.php';

// Destroy session
session_destroy();

// Redirect to login
header('Location: /pages/login.php');
exit();
