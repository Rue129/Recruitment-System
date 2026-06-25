<?php
// controllers/admin_handler.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/controllers/AdminController.php';

verifyCsrf();

$action = trim($_POST['action'] ?? '');

switch ($action) {
    case 'toggle_user':
        AdminController::toggleUserStatus();
        break;
    case 'update_company_status':
        AdminController::updateCompanyStatus();
        break;
    case 'update_job_status':
        AdminController::updateJobStatus();
        break;
    case 'delete_job':
        AdminController::deleteJob();
        break;
    default:
        header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
        exit;
}
