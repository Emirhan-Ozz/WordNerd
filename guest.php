<?php
require_once __DIR__ . '/config.php';

$next = safe_next(post_text('next'));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf() && current_user() === null) {
    start_guest();
}
header('Location: ' . (current_user() !== null ? $next : 'login.php'));
exit;
