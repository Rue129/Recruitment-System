<?php
// =====================================================
// controllers/AuthController.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/User.php';
require_once dirname(__DIR__) . '/models/Applicant.php';
require_once dirname(__DIR__) . '/models/Company.php';

class AuthController {

    // ---------------------------------------------------
    // Hiển thị form đăng ký
    // ---------------------------------------------------
    public static function showRegister(): void {
        $categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
        require dirname(__DIR__) . '/views/auth/register.php';
    }

    // ---------------------------------------------------
    // Xử lý đăng ký
    // ---------------------------------------------------
    public static function handleRegister(): void {
        $errors = [];
        $role   = trim($_POST['role'] ?? '');

        if (!in_array($role, ['applicant', 'company'])) {
            $errors[] = 'Vai trò không hợp lệ.';
        }

        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm  = trim($_POST['confirm']  ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Mật khẩu ít nhất 6 ký tự.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Xác nhận mật khẩu không khớp.';
        }
        if (!empty($email) && User::emailExists($email)) {
            $errors[] = 'Email đã được sử dụng.';
        }

        if ($role === 'applicant') {
            $fullName = trim($_POST['full_name'] ?? '');
            if (empty($fullName)) $errors[] = 'Họ tên không được để trống.';
        } else {
            $companyName = trim($_POST['company_name'] ?? '');
            if (empty($companyName)) $errors[] = 'Tên công ty không được để trống.';
        }

        if (!empty($errors)) {
            $_SESSION['errors']  = $errors;
            $_SESSION['old']     = $_POST;
            header('Location: ' . BASE_URL . '/views/auth/register.php');
            exit;
        }

        // Tạo user
        $userId = User::create($email, $password, $role);

        if ($role === 'applicant') {
            Applicant::createProfile([
                'user_id'   => $userId,
                'full_name' => trim($_POST['full_name'] ?? ''),
                'phone'     => trim($_POST['phone']     ?? ''),
                'city'      => trim($_POST['city']      ?? ''),
            ]);
        } else {
            Company::createProfile([
                'user_id'     => $userId,
                'name'        => trim($_POST['company_name'] ?? ''),
                'phone'       => trim($_POST['phone']        ?? ''),
                'city'        => trim($_POST['city']         ?? ''),
                'category_id' => (int)($_POST['category_id'] ?? 0),
            ]);
        }

        $_SESSION['success'] = 'Đăng ký thành công! Vui lòng đăng nhập.';
        header('Location: ' . BASE_URL . '/views/auth/login.php');
        exit;
    }

    // ---------------------------------------------------
    // Hiển thị form đăng nhập
    // ---------------------------------------------------
    public static function showLogin(): void {
        require dirname(__DIR__) . '/views/auth/login.php';
    }

    // ---------------------------------------------------
    // Xử lý đăng nhập
    // ---------------------------------------------------
    public static function handleLogin(): void {
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $_SESSION['error'] = 'Vui lòng nhập đầy đủ thông tin.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }

        $user = User::findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION['error'] = 'Email hoặc mật khẩu không đúng.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }

        if ($user['status'] === 'locked') {
            $_SESSION['error'] = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Admin.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }

        // Lưu session
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role']  = $user['role'];

        // Lưu thêm profile id
        if ($user['role'] === 'applicant') {
            $ap = Applicant::findByUserId((int)$user['id']);
            $_SESSION['applicant_id']   = $ap ? (int)$ap['id'] : 0;
            $_SESSION['applicant_name'] = $ap ? $ap['full_name'] : '';
        } elseif ($user['role'] === 'company') {
            $co = Company::findByUserId((int)$user['id']);
            $_SESSION['company_id']   = $co ? (int)$co['id'] : 0;
            $_SESSION['company_name'] = $co ? $co['name'] : '';
        }

        // Redirect theo role
        switch ($user['role']) {
            case 'admin':
                header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
                break;
            case 'company':
                header('Location: ' . BASE_URL . '/views/company/dashboard.php');
                break;
            default:
                header('Location: ' . BASE_URL . '/views/applicant/dashboard.php');
        }
        exit;
    }

    // ---------------------------------------------------
    // Đăng xuất
    // ---------------------------------------------------
    public static function logout(): void {
        session_destroy();
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }

    // ---------------------------------------------------
    // Quên mật khẩu (demo: reset thẳng không gửi mail)
    // ---------------------------------------------------
    public static function showForgotPassword(): void {
        require dirname(__DIR__) . '/views/auth/forgot_password.php';
    }

    public static function handleForgotPassword(): void {
        $email       = trim($_POST['email']        ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirm     = trim($_POST['confirm']       ?? '');

        $errors = [];
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        if (strlen($newPassword) < 6) {
            $errors[] = 'Mật khẩu mới ít nhất 6 ký tự.';
        }
        if ($newPassword !== $confirm) {
            $errors[] = 'Xác nhận mật khẩu không khớp.';
        }

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            header('Location: ' . BASE_URL . '/views/auth/forgot_password.php');
            exit;
        }

        $user = User::findByEmail($email);
        if (!$user) {
            $_SESSION['error'] = 'Email không tồn tại trong hệ thống.';
            header('Location: ' . BASE_URL . '/views/auth/forgot_password.php');
            exit;
        }

        User::updatePassword((int)$user['id'], $newPassword);
        $_SESSION['success'] = 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập.';
        header('Location: ' . BASE_URL . '/views/auth/login.php');
        exit;
    }
}
