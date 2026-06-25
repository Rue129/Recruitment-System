<?php
// controllers/auth_handler.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/controllers/AuthController.php';

// CSRF chỉ verify với POST có token (login/register đều có csrfField)
verifyCsrf();

$action = trim($_POST['action'] ?? '');

switch ($action) {
    case 'login':
        AuthController::handleLogin();
        break;
    case 'register':
        AuthController::handleRegister();
        break;
    case 'forgot_password':
        AuthController::handleForgotPassword();
        break;
    default:
        header('Location: ' . BASE_URL . '/index.php');
        exit;
}
