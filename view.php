<?php
/**
 * View Reservation Details
 * Redirects to customer history page
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Redirect to customer history page with any query parameters preserved
$query_string = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header("Location: customer_history.php" . $query_string);
exit();
