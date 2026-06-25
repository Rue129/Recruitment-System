<?php
// controllers/applicant_handler.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/controllers/ApplicantController.php';

verifyCsrf();

$action = trim($_POST['action'] ?? '');

switch ($action) {
    case 'update_profile':
        ApplicantController::updateProfile();
        break;
    case 'upload_avatar':
        ApplicantController::uploadAvatar();
        break;
    case 'upload_cv':
        ApplicantController::uploadCV();
        break;
    case 'change_password':
        ApplicantController::changePassword();
        break;
    default:
        header('Location: ' . BASE_URL . '/views/applicant/dashboard.php');
        exit;
}
