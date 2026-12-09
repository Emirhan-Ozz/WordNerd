<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_csrf()) {
    logout_user();
}
header('Location: ' . (($_POST['to'] ?? '') === 'admin' ? 'login.php?admin=1&next=admin.php' : 'login.php'));
exit;
