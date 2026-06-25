<?php
// views/company/job_edit.php  — wrapper: loads job_create.php with edit mode
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Job.php';

$editId = (int)($_GET['id'] ?? 0);
if (!$editId) {
    header('Location: ' . BASE_URL . '/views/company/jobs.php'); exit;
}
// job_create.php checks GET id itself, just forward
header('Location: ' . BASE_URL . '/views/company/job_create.php?id=' . $editId);
exit;
