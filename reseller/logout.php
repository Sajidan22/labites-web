<?php
require_once __DIR__ . '/auth.php';
unset($_SESSION['reseller_id'], $_SESSION['reseller_name'], $_SESSION['reseller_cart']);
header('Location: login.php'); exit;
