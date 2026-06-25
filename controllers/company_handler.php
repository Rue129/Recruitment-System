<?php
// controllers/company_handler.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/controllers/CompanyController.php';

verifyCsrf();

$action = trim($_POST['action'] ?? '');

switch ($action) {
    case 'update_profile':
        CompanyController::updateProfile();
        break;
    case 'upload_logo':
        CompanyController::uploadLogo();
        break;
    case 'change_password':
        CompanyController::changePassword();
        break;
    default:
        header('Location: ' . BASE_URL . '/views/company/dashboard.php');
        exit;
}
