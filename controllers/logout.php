<?php
// controllers/logout.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';
session_destroy();
header('Location: ' . BASE_URL . '/index.php');
exit;
