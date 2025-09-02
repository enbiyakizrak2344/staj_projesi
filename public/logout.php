<?php
require_once __DIR__ . '/includes/security.php';
security_session_bootstrap();
session_destroy();
header('Location: login.php');
exit;
