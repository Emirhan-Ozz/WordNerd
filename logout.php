<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    logout_user();
}
$targets = ['admin' => 'login.php?admin=1&next=admin.php', 'register' => 'register.php'];
header('Location: ' . ($targets[$_POST['to'] ?? ''] ?? 'login.php'));
exit;
