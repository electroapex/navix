<?php

require_once __DIR__ . '/../../../app/bootstrap.php';

// Get the authenticated user's role before destroying the session
$user = Auth::user();

if ($user && isset($user['role'])) {
    $role = $user['role'];
} else {
    $role = null;
}

// Logout and destroy the session
Auth::logout();

// Redirect according to the user's actual role
if ($role !== null) {
    header('Location: login.php?role=' . urlencode($role));
} else {
    // If no authenticated user exists, return to portal selection
    header('Location: ../../../index.php#portals');
}

exit;