<?php
// =====================================================
// controllers/CompanyController.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Company.php';
require_once dirname(__DIR__) . '/models/Job.php';
require_once dirname(__DIR__) . '/models/Application.php';
require_once dirname(__DIR__) . '/models/User.php';

class CompanyController {

    // ---------------------------------------------------
    // Dashboard công ty
    // ---------------------------------------------------
    public static function dashboard(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];

        if ($companyId === 0) {
            $_SESSION['error'] = 'Không tìm thấy hồ sơ công ty. Vui lòng hoàn thiện thông tin.';
            header('Location: ' . BASE_URL . '/views/company/profile.php');
            exit;
        }
        $company   = Company::findById($companyId);

        // Thống kê
        $totalJobs    = dbCount('jobs',  "company_id=$companyId");
        $activeJobs   = dbCount('jobs',  "company_id=$companyId AND status='active'");
        $appStats     = Application::countByStatus($companyId);

        // Tin mới nhất
        $latestJobs   = dbQuery("SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id=j.id) as app_cnt
                                 FROM jobs j WHERE j.company_id=$companyId
                                 ORDER BY j.created_at DESC LIMIT 5");
        // Ứng viên mới nhất
        $latestApps   = dbQuery("SELECT a.*, j.title as job_title, ap.full_name, ap.avatar
                                 FROM applications a
                                 LEFT JOIN jobs j ON a.job_id=j.id
                                 LEFT JOIN applicants ap ON a.applicant_id=ap.id
                                 WHERE j.company_id=$companyId
                                 ORDER BY a.created_at DESC LIMIT 5");

        require dirname(__DIR__) . '/views/company/dashboard.php';
    }

    // ---------------------------------------------------
    // Hồ sơ công ty
    // ---------------------------------------------------
    public static function profile(): void {
        self::requireCompany();
        $companyId  = (int)$_SESSION['company_id'];
        $company    = Company::findById($companyId);
        $categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
        require dirname(__DIR__) . '/views/company/profile.php';
    }

    // ---------------------------------------------------
    // Cập nhật hồ sơ công ty
    // ---------------------------------------------------
    public static function updateProfile(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];

        $errors = [];
        if (empty(trim($_POST['name'] ?? ''))) $errors[] = 'Tên công ty không được để trống.';

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            header('Location: ' . BASE_URL . '/views/company/profile.php');
            exit;
        }

        Company::updateProfile($companyId, $_POST);
        $_SESSION['company_name'] = trim($_POST['name']);
        $_SESSION['success'] = 'Cập nhật hồ sơ công ty thành công!';
        header('Location: ' . BASE_URL . '/views/company/profile.php');
        exit;
    }

    // ---------------------------------------------------
    // Upload logo
    // ---------------------------------------------------
    public static function uploadLogo(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];

        if (empty($_FILES['logo']['name'])) {
            $_SESSION['error'] = 'Vui lòng chọn logo.';
            header('Location: ' . BASE_URL . '/views/company/profile.php');
            exit;
        }

        $file    = $_FILES['logo'];
        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 2 * 1024 * 1024;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Lỗi khi upload logo.';
        } elseif ($file['size'] > $maxSize) {
            $_SESSION['error'] = 'Logo quá lớn. Tối đa 2MB.';
        } elseif (!in_array($file['type'], $allowed)) {
            $_SESSION['error'] = 'Định dạng không hợp lệ (JPG, PNG, GIF, WebP).';
        } else {
            $imgInfo = @getimagesize($file['tmp_name']);
            if ($imgInfo === false) {
                $_SESSION['error'] = 'File không phải ảnh hợp lệ.';
            } else {
                $dir = BASE_PATH . '/assets/uploads/logos/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);

                $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $newName = 'logo_' . uniqid() . '.' . $ext;

                // Xóa logo cũ
                $co = Company::findById($companyId);
                if ($co && !empty($co['logo'])) {
                    $oldPath = BASE_PATH . '/assets/uploads/' . $co['logo'];
                    if (file_exists($oldPath)) @unlink($oldPath);
                }

                if (move_uploaded_file($file['tmp_name'], $dir . $newName)) {
                    Company::updateLogo($companyId, 'logos/' . $newName);
                    $_SESSION['success'] = 'Cập nhật logo thành công!';
                } else {
                    $_SESSION['error'] = 'Lưu logo thất bại.';
                }
            }
        }

        header('Location: ' . BASE_URL . '/views/company/profile.php');
        exit;
    }

    // ---------------------------------------------------
    // Danh sách ứng viên (tất cả job của công ty)
    // ---------------------------------------------------
    public static function allApplications(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];
        $page      = max(1, (int)($_GET['page']   ?? 1));
        $status    = trim($_GET['status'] ?? '');
        $search    = trim($_GET['search'] ?? '');
        $result    = Application::getByCompany($companyId, $page, 15, $status, $search);
        require dirname(__DIR__) . '/views/company/applications.php';
    }

    // ---------------------------------------------------
    // Thống kê
    // ---------------------------------------------------
    public static function statistics(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];

        $appStats  = Application::countByStatus($companyId);
        $totalJobs = dbCount('jobs', "company_id=$companyId");
        $activeJobs = dbCount('jobs', "company_id=$companyId AND status='active'");

        // Thống kê ứng tuyển theo tháng
        $monthlyApps = dbQuery("SELECT DATE_FORMAT(a.created_at,'%Y-%m') as month, COUNT(*) as cnt
                                FROM applications a
                                LEFT JOIN jobs j ON a.job_id=j.id
                                WHERE j.company_id=$companyId
                                AND a.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                                GROUP BY month ORDER BY month ASC");

        // Job có nhiều ứng viên nhất
        $topJobs = dbQuery("SELECT j.title, COUNT(a.id) as cnt
                            FROM jobs j
                            LEFT JOIN applications a ON j.id=a.job_id
                            WHERE j.company_id=$companyId
                            GROUP BY j.id ORDER BY cnt DESC LIMIT 5");

        require dirname(__DIR__) . '/views/company/statistics.php';
    }

    // ---------------------------------------------------
    // Thông báo công ty
    // ---------------------------------------------------
    public static function notifications(): void {
        self::requireCompany();
        $userId = (int)$_SESSION['user_id'];
        dbExec("UPDATE notifications SET is_read=1 WHERE user_id=$userId");
        $notifications = dbQuery("SELECT * FROM notifications WHERE user_id=$userId ORDER BY created_at DESC LIMIT 50");
        require dirname(__DIR__) . '/views/company/notifications.php';
    }

    // ---------------------------------------------------
    // Đổi mật khẩu
    // ---------------------------------------------------
    public static function changePassword(): void {
        self::requireCompany();
        $userId  = (int)$_SESSION['user_id'];
        $current = trim($_POST['current_password'] ?? '');
        $new     = trim($_POST['new_password']     ?? '');
        $confirm = trim($_POST['confirm']           ?? '');

        $user = User::findById($userId);
        if (!$user || !password_verify($current, $user['password'])) {
            $_SESSION['error'] = 'Mật khẩu hiện tại không đúng.';
        } elseif (strlen($new) < 6) {
            $_SESSION['error'] = 'Mật khẩu mới ít nhất 6 ký tự.';
        } elseif ($new !== $confirm) {
            $_SESSION['error'] = 'Xác nhận mật khẩu không khớp.';
        } else {
            User::updatePassword($userId, $new);
            $_SESSION['success'] = 'Đổi mật khẩu thành công!';
        }
        header('Location: ' . BASE_URL . '/views/company/profile.php');
        exit;
    }

    // ---------------------------------------------------
    private static function requireCompany(): void {
        if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
            $_SESSION['error'] = 'Vui lòng đăng nhập với tài khoản doanh nghiệp.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }
}
