<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

startSecureSession();
$db = getDb();
$user = currentUser();
