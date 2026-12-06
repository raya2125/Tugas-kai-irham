<?php
require_once dirname(__DIR__) . '/includes/auth.php';

$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $pdo = db();
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$user['id']]);
}

$back = $_SERVER['HTTP_REFERER'] ?? url('pages/dashboard.php');
header('Location: ' . $back);
exit;
