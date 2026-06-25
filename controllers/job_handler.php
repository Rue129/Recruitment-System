<?php
// controllers/job_handler.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/controllers/JobController.php';

verifyCsrf();

$action = trim($_POST['action'] ?? $_GET['action'] ?? '');

switch ($action) {
    case 'apply':
        JobController::apply();
        break;
    case 'store_job':
        JobController::storeJob();
        break;
    case 'update_job':
        JobController::updateJob();
        break;
    case 'delete_job':
        JobController::deleteJob();
        break;
    case 'review_application':
        JobController::reviewApplication();
        break;
    default:
        header('Location: ' . BASE_URL . '/index.php');
        exit;
}
