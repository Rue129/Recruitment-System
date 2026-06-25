<?php
// =====================================================
// controllers/AdminController.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/User.php';
require_once dirname(__DIR__) . '/models/Applicant.php';
require_once dirname(__DIR__) . '/models/Company.php';
require_once dirname(__DIR__) . '/models/Job.php';
require_once dirname(__DIR__) . '/models/Application.php';

class AdminController {

    // ---------------------------------------------------
    // Dashboard
    // ---------------------------------------------------
    public static function dashboard(): void {
        self::requireAdmin();

        $totalUsers     = dbCount('users');
        $totalJobs      = dbCount('jobs');
        $totalApps      = dbCount('applications');
        $totalCompanies = dbCount('companies');

        $roleCounts     = User::countByRole();
        $appStats       = Application::countByStatus();

        // Biểu đồ đăng ký
        $regStats       = User::getRegistrationStats(6);
        $appMonthly     = Application::getMonthlyStats(6);

        // Công ty mới nhất
        $newCompanies = dbQuery("SELECT c.*, u.email FROM companies c
                                 LEFT JOIN users u ON c.user_id=u.id
                                 ORDER BY c.created_at DESC LIMIT 5");
        // Jobs mới nhất
        $newJobs      = dbQuery("SELECT j.*, c.name as company_name FROM jobs j
                                 LEFT JOIN companies c ON j.company_id=c.id
                                 ORDER BY j.created_at DESC LIMIT 5");

        require dirname(__DIR__) . '/views/admin/dashboard.php';
    }

    // ---------------------------------------------------
    // Quản lý người dùng
    // ---------------------------------------------------
    public static function users(): void {
        self::requireAdmin();
        $page   = max(1, (int)($_GET['page']   ?? 1));
        $search = trim($_GET['search'] ?? '');
        $role   = trim($_GET['role']   ?? '');
        $result = User::getAll($page, 20, $search, $role);
        require dirname(__DIR__) . '/views/admin/users.php';
    }

    // ---------------------------------------------------
    // Khóa / Mở khóa user
    // ---------------------------------------------------
    public static function toggleUserStatus(): void {
        self::requireAdmin();
        $id     = (int)($_POST['user_id']     ?? 0);
        $action = trim($_POST['action_type']  ?? $_POST['action'] ?? '');

        if (!in_array($action, ['lock', 'unlock'])) {
            $_SESSION['error'] = 'Hành động không hợp lệ.';
            header('Location: ' . BASE_URL . '/views/admin/users.php');
            exit;
        }

        $user = User::findById($id);
        if (!$user || $user['role'] === 'admin') {
            $_SESSION['error'] = 'Không thể thực hiện với tài khoản này.';
            header('Location: ' . BASE_URL . '/views/admin/users.php');
            exit;
        }

        $status = $action === 'lock' ? 'locked' : 'active';
        User::setStatus($id, $status);
        $_SESSION['success'] = $action === 'lock' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.';
        header('Location: ' . BASE_URL . '/views/admin/users.php');
        exit;
    }

    // ---------------------------------------------------
    // Quản lý doanh nghiệp
    // ---------------------------------------------------
    public static function companies(): void {
        self::requireAdmin();
        $page   = max(1, (int)($_GET['page']   ?? 1));
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $result = Company::getAll($page, 15, $search, $status);
        require dirname(__DIR__) . '/views/admin/companies.php';
    }

    // ---------------------------------------------------
    // Duyệt / Từ chối / Pending công ty
    // ---------------------------------------------------
    public static function updateCompanyStatus(): void {
        self::requireAdmin();
        $id     = (int)($_POST['company_id'] ?? 0);
        $status = trim($_POST['status']       ?? '');

        if (!in_array($status, ['approved', 'rejected', 'pending'])) {
            $_SESSION['error'] = 'Trạng thái không hợp lệ.';
            header('Location: ' . BASE_URL . '/views/admin/companies.php');
            exit;
        }

        Company::updateStatus($id, $status);

        // Thông báo cho công ty
        $co = Company::findById($id);
        if ($co) {
            $uid = (int)$co['user_id'];
            $msg = $status === 'approved'
                ? 'Hồ sơ công ty của bạn đã được phê duyệt. Bạn có thể đăng tin tuyển dụng!'
                : 'Hồ sơ công ty của bạn đã bị từ chối. Vui lòng liên hệ Admin.';
            $title  = $status === 'approved' ? 'Công ty được phê duyệt' : 'Công ty bị từ chối';
            $msgE   = esc($msg);
            $titleE = esc($title);
            dbExec("INSERT INTO notifications (user_id,title,message,link)
                    VALUES ($uid,'$titleE','$msgE','/views/company/profile.php')");
        }

        $_SESSION['success'] = 'Đã cập nhật trạng thái công ty.';
        header('Location: ' . BASE_URL . '/views/admin/companies.php');
        exit;
    }

    // ---------------------------------------------------
    // Quản lý ứng viên
    // ---------------------------------------------------
    public static function applicants(): void {
        self::requireAdmin();
        $page   = max(1, (int)($_GET['page']   ?? 1));
        $search = trim($_GET['search'] ?? '');
        $city   = trim($_GET['city']   ?? '');
        $result = Applicant::getAll($page, 20, $search, $city);
        require dirname(__DIR__) . '/views/admin/applicants.php';
    }

    // ---------------------------------------------------
    // Quản lý bài tuyển dụng
    // ---------------------------------------------------
    public static function jobs(): void {
        self::requireAdmin();
        $page   = max(1, (int)($_GET['page']   ?? 1));
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $result = Job::getAdminAll($page, 15, $search, $status);
        require dirname(__DIR__) . '/views/admin/jobs.php';
    }

    // ---------------------------------------------------
    // Admin: cập nhật trạng thái job
    // ---------------------------------------------------
    public static function updateJobStatus(): void {
        self::requireAdmin();
        $id     = (int)($_POST['job_id'] ?? 0);
        $status = trim($_POST['status']   ?? '');

        if (!in_array($status, ['active', 'closed', 'draft'])) {
            $_SESSION['error'] = 'Trạng thái không hợp lệ.';
        } else {
            dbExec("UPDATE jobs SET status='$status' WHERE id=$id");
            $_SESSION['success'] = 'Đã cập nhật trạng thái tin tuyển dụng.';
        }

        header('Location: ' . BASE_URL . '/views/admin/jobs.php');
        exit;
    }

    // ---------------------------------------------------
    // Admin: xóa job
    // ---------------------------------------------------
    public static function deleteJob(): void {
        self::requireAdmin();
        $id = (int)($_POST['job_id'] ?? 0);
        Job::delete($id);
        $_SESSION['success'] = 'Đã xóa tin tuyển dụng.';
        header('Location: ' . BASE_URL . '/views/admin/jobs.php');
        exit;
    }

    // ---------------------------------------------------
    // Thống kê tổng hợp
    // ---------------------------------------------------
    public static function statistics(): void {
        self::requireAdmin();

        $totalUsers     = dbCount('users');
        $totalJobs      = dbCount('jobs');
        $totalApps      = dbCount('applications');
        $totalCompanies = dbCount('companies');
        $roleCounts     = User::countByRole();
        $appStats       = Application::countByStatus();
        $regStats       = User::getRegistrationStats(12);
        $appMonthly     = Application::getMonthlyStats(12);

        // Top công ty có nhiều tin nhất
        $topCompanies = dbQuery("SELECT c.name, COUNT(j.id) as job_cnt
                                 FROM companies c
                                 LEFT JOIN jobs j ON c.id=j.company_id
                                 GROUP BY c.id ORDER BY job_cnt DESC LIMIT 10");

        // Top categories
        $topCategories = dbQuery("SELECT cat.name, COUNT(j.id) as cnt
                                  FROM categories cat
                                  LEFT JOIN jobs j ON cat.id=j.category_id AND j.status='active'
                                  GROUP BY cat.id ORDER BY cnt DESC");

        require dirname(__DIR__) . '/views/admin/statistics.php';
    }

    // ---------------------------------------------------
    private static function requireAdmin(): void {
        if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
            $_SESSION['error'] = 'Bạn không có quyền truy cập trang này.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }
}
