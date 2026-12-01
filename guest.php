<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf() && current_user() === null) {
    login_guest();
    header('Location: index.php');
    exit;
}
header('Location: login.php');
exit;
