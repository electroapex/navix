<?php

// Old URL kept for bookmarks: forward to the live tracking page.
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: track.php' . ($query !== '' ? '?' . $query : ''));
exit;
