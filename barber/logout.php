<?php
require_once __DIR__ . '/include/auth.php';
logout();
header('Location: /barber/sim/html/index.php');
exit;
