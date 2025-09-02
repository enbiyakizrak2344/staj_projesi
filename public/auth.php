<?php
// Oturum başlatma ve kullanıcı kontrolü
require_once __DIR__ . '/includes/security.php';
security_session_bootstrap();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
