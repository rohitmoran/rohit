<?php
require_once __DIR__ . '/../includes/session_polyfill.php';
session_start();
session_destroy();
header('Location: login.php');
exit;
