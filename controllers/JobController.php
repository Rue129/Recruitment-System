<?php
// =====================================================
// controllers/JobController.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Job.php';
require_once dirname(__DIR__) . '/models/Application.php';
require_once dirname(__DIR__) . '/models/Applicant.php';

class JobController {

    // ---------------------------------------------------
    // Trang tìm kiếm việc làm
    // ---------------------------------------------------
    public static function search(): void {
        $filters = [
            'keyword'     => trim($_GET['keyword']     ?? ''),
            'city'        => trim($_GET['city']        ?? ''),
            'category_id' => (int)($_GET['category_id'] ?? 0),
            'salary_min'  => (int)($_GET['salary_min']  ?? 0),
            'salary_max'  => (int)($_GET['salary_max']  ?? 0),
            'job_type'    => trim($_GET['job_type']    ?? ''),
            'experience'  => trim($_GET['experience']  ?? ''),
        ];
        // Xóa key 0
        foreach ($filters as $k => $v) {
            if ($v === 0 || $v === '') unset($filters[$k]);
        }
        $page      = max(1, (int)($_GET['page'] ?? 1));
        $result    = Job::search($filters, $page, 10);
        $categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
        $cities    = dbQuery("SELECT DISTINCT city FROM jobs WHERE status='active' AND city != '' ORDER BY city ASC");

        require dirname(__DIR__) . '/views/home/jobs.php';
    }

    // ---------------------------------------------------
    // Chi tiết việc làm
    // ---------------------------------------------------
    public static function detail(): void {
        $slug = trim($_GET['slug'] ?? '');
        $id   = (int)($_GET['id']  ?? 0);

        $job = $slug ? Job::findBySlug($slug) : ($id ? Job::findById($id) : null);

        if (!$job) {
            $_SESSION['error'] = 'Không tìm thấy việc làm.';
            header('Location: ' . BASE_URL . '/views/home/jobs.php');
            exit;
        }

        Job::incrementViews((int)$job['id']);

        $hasApplied = false;
        if (!empty($_SESSION['applicant_id'])) {
            $hasApplied = Application::hasApplied((int)$job['id'], (int)$_SESSION['applicant_id']);
        }

        // Việc làm liên quan
        $relatedJobs = dbQuery("SELECT j.*, c.name as company_name, c.logo as company_logo
                                FROM jobs j
                                LEFT JOIN companies c ON j.company_id=c.id
                                WHERE j.status='active' AND j.id != {$job['id']}
                                AND (j.category_id = {$job['category_id']} OR j.city = '" . esc($job['city']) . "')
                                ORDER BY j.created_at DESC LIMIT 5");

        require dirname(__DIR__) . '/views/home/job_detail.php';
    }

    // ---------------------------------------------------
    // Ứng tuyển
    // ---------------------------------------------------
    public static function apply(): void {
        self::requireApplicant();

        $jobId       = (int)($_POST['job_id'] ?? 0);
        $applicantId = (int)($_SESSION['applicant_id'] ?? 0);

        if ($applicantId === 0) {
            $_SESSION['error'] = 'Không tìm thấy hồ sơ ứng viên. Vui lòng đăng nhập lại.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }

        $job = Job::findById($jobId);
        if (!$job || $job['status'] !== 'active') {
            $_SESSION['error'] = 'Tin tuyển dụng không còn hiệu lực.';
            header('Location: ' . BASE_URL . '/views/home/jobs.php');
            exit;
        }

        if (Application::hasApplied($jobId, $applicantId)) {
            $_SESSION['error'] = 'Bạn đã ứng tuyển vào vị trí này rồi.';
            header('Location: ' . BASE_URL . '/views/home/job_detail.php?id=' . $jobId);
            exit;
        }

        $cover  = trim($_POST['cover_letter'] ?? '');
        $cvFile = '';

        // Upload CV riêng nếu có
        if (!empty($_FILES['cv_file']['name'])) {
            $uploaded = self::uploadCV($_FILES['cv_file']);
            if ($uploaded === false) {
                $_SESSION['error'] = 'File CV không hợp lệ. Chỉ chấp nhận PDF, tối đa 5MB.';
                header('Location: ' . BASE_URL . '/views/home/job_detail.php?id=' . $jobId);
                exit;
            }
            $cvFile = $uploaded;
        } else {
            // Dùng CV đã upload trong profile
            $ap = Applicant::findById($applicantId);
            $cvFile = $ap['cv_file'] ?? '';
        }

        $appId = Application::create([
            'job_id'       => $jobId,
            'applicant_id' => $applicantId,
            'cover_letter' => $cover,
            'cv_file'      => $cvFile,
        ]);

        // Gửi thông báo cho ứng viên
        $userId = (int)$_SESSION['user_id'];
        dbExec("INSERT INTO notifications (user_id,title,message,link)
                VALUES ($userId,'Ứng tuyển thành công',
                        'Bạn đã ứng tuyển thành công vào " . esc($job['title']) . ".',
                        '/views/applicant/applications.php')");

        // Gửi thông báo cho công ty
        $companyUser = dbQueryOne("SELECT u.id FROM users u LEFT JOIN companies c ON u.id=c.user_id WHERE c.id={$job['company_id']} LIMIT 1");
        if ($companyUser) {
            $cu = (int)$companyUser['id'];
            dbExec("INSERT INTO notifications (user_id,title,message,link)
                    VALUES ($cu,'Có ứng viên mới',
                            'Có ứng viên mới ứng tuyển vào " . esc($job['title']) . ".',
                            '/views/company/applications.php')");
        }

        $_SESSION['success'] = 'Ứng tuyển thành công! Chúc bạn may mắn.';
        header('Location: ' . BASE_URL . '/views/applicant/applications.php');
        exit;
    }

    // ---------------------------------------------------
    // Company: danh sách bài đăng
    // ---------------------------------------------------
    public static function companyJobs(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];
        $page      = max(1, (int)($_GET['page']   ?? 1));
        $status    = trim($_GET['status'] ?? '');
        $result    = Job::getByCompany($companyId, $page, 10, $status);
        require dirname(__DIR__) . '/views/company/jobs.php';
    }

    // ---------------------------------------------------
    // Company: form thêm bài đăng
    // ---------------------------------------------------
    public static function createJob(): void {
        self::requireCompany();
        $categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
        require dirname(__DIR__) . '/views/company/job_form.php';
    }

    // ---------------------------------------------------
    // Company: lưu bài đăng mới
    // ---------------------------------------------------
    public static function storeJob(): void {
        self::requireCompany();
        $companyId = (int)$_SESSION['company_id'];

        // Kiểm tra công ty đã được duyệt chưa
        $company = dbQueryOne("SELECT status FROM companies WHERE id=$companyId LIMIT 1");
        if (!$company || $company['status'] !== 'approved') {
            $_SESSION['error'] = 'Hồ sơ công ty chưa được phê duyệt. Vui lòng liên hệ Admin.';
            header('Location: ' . BASE_URL . '/views/company/dashboard.php');
            exit;
        }

        $errors = self::validateJobForm();
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old']    = $_POST;
            header('Location: ' . BASE_URL . '/views/company/job_create.php');
            exit;
        }

        $data               = $_POST;
        $data['company_id'] = $companyId;
        $id = Job::create($data);

        $_SESSION['success'] = 'Đăng tin tuyển dụng thành công!';
        header('Location: ' . BASE_URL . '/views/company/jobs.php');
        exit;
    }

    // ---------------------------------------------------
    // Company: form sửa bài đăng
    // ---------------------------------------------------
    public static function editJob(): void {
        self::requireCompany();
        $id  = (int)($_GET['id'] ?? 0);
        $job = Job::findById($id);
        self::checkJobOwner($job);
        $categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
        require dirname(__DIR__) . '/views/company/job_form.php';
    }

    // ---------------------------------------------------
    // Company: cập nhật bài đăng
    // ---------------------------------------------------
    public static function updateJob(): void {
        self::requireCompany();
        $id  = (int)($_POST['job_id'] ?? 0);
        $job = Job::findById($id);
        self::checkJobOwner($job);

        $errors = self::validateJobForm();
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old']    = $_POST;
            header('Location: ' . BASE_URL . '/views/company/job_edit.php?id=' . $id);
            exit;
        }

        Job::update($id, $_POST);
        $_SESSION['success'] = 'Cập nhật tin tuyển dụng thành công!';
        header('Location: ' . BASE_URL . '/views/company/jobs.php');
        exit;
    }

    // ---------------------------------------------------
    // Company: xóa bài đăng
    // ---------------------------------------------------
    public static function deleteJob(): void {
        self::requireCompany();
        $id  = (int)($_POST['job_id'] ?? 0);
        $job = Job::findById($id);
        self::checkJobOwner($job);
        Job::delete($id);
        $_SESSION['success'] = 'Đã xóa tin tuyển dụng.';
        header('Location: ' . BASE_URL . '/views/company/jobs.php');
        exit;
    }

    // ---------------------------------------------------
    // Company: xem ứng viên của 1 tin
    // ---------------------------------------------------
    public static function jobApplicants(): void {
        self::requireCompany();
        $jobId     = (int)($_GET['job_id'] ?? 0);
        $job       = Job::findById($jobId);
        self::checkJobOwner($job);
        $page      = max(1, (int)($_GET['page']   ?? 1));
        $status    = trim($_GET['status'] ?? '');
        $result    = Application::getByJob($jobId, $page, 15, $status);
        require dirname(__DIR__) . '/views/company/job_applicants.php';
    }

    // ---------------------------------------------------
    // Company: duyệt / từ chối hồ sơ
    // ---------------------------------------------------
    public static function reviewApplication(): void {
        self::requireCompany();
        $appId  = (int)($_POST['app_id'] ?? 0);
        $status = trim($_POST['status']  ?? '');
        $note   = trim($_POST['note']    ?? '');

        if (!in_array($status, ['approved', 'rejected'])) {
            $_SESSION['error'] = 'Trạng thái không hợp lệ.';
            header('Location: ' . BASE_URL . '/views/company/applications.php');
            exit;
        }

        $app = Application::findById($appId);
        if (!$app) {
            $_SESSION['error'] = 'Không tìm thấy đơn ứng tuyển.';
            header('Location: ' . BASE_URL . '/views/company/applications.php');
            exit;
        }

        // Kiểm tra công ty sở hữu
        $job = Job::findById((int)$app['job_id']);
        if (!$job || (int)$job['company_id'] !== (int)$_SESSION['company_id']) {
            $_SESSION['error'] = 'Bạn không có quyền thực hiện hành động này.';
            header('Location: ' . BASE_URL . '/views/company/applications.php');
            exit;
        }

        Application::updateStatus($appId, $status, $note);

        // Thông báo cho ứng viên
        $ap = Applicant::findById((int)$app['applicant_id']);
        if ($ap) {
            $uid = (int)dbQueryOne("SELECT user_id FROM applicants WHERE id={$ap['id']}")['user_id'];
            $msg = $status === 'approved'
                ? "Đơn ứng tuyển {$app['job_title']} của bạn đã được chấp thuận. Xin chúc mừng!"
                : "Rất tiếc, đơn ứng tuyển {$app['job_title']} của bạn chưa phù hợp.";
            $title = $status === 'approved' ? 'Hồ sơ được chấp thuận' : 'Hồ sơ chưa phù hợp';
            $msgE  = esc($msg);
            $titleE = esc($title);
            dbExec("INSERT INTO notifications (user_id,title,message,link)
                    VALUES ($uid,'$titleE','$msgE','/views/applicant/applications.php')");
        }

        $_SESSION['success'] = $status === 'approved' ? 'Đã chấp thuận hồ sơ.' : 'Đã từ chối hồ sơ.';
        $redirectJobId = (int)$app['job_id'];
        header('Location: ' . BASE_URL . '/views/company/job_applicants.php?job_id=' . $redirectJobId);
        exit;
    }

    // ---------------------------------------------------
    // Helpers nội bộ
    // ---------------------------------------------------
    private static function requireApplicant(): void {
        if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'applicant') {
            $_SESSION['error'] = 'Vui lòng đăng nhập với tài khoản ứng viên.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }

    private static function requireCompany(): void {
        if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
            $_SESSION['error'] = 'Vui lòng đăng nhập với tài khoản doanh nghiệp.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }

    private static function checkJobOwner(?array $job): void {
        if (!$job || (int)$job['company_id'] !== (int)($_SESSION['company_id'] ?? 0)) {
            $_SESSION['error'] = 'Bạn không có quyền truy cập tin tuyển dụng này.';
            header('Location: ' . BASE_URL . '/views/company/jobs.php');
            exit;
        }
    }

    private static function validateJobForm(): array {
        $errors = [];
        if (empty($_POST['title']))       $errors[] = 'Tiêu đề không được để trống.';
        if (empty($_POST['description'])) $errors[] = 'Mô tả không được để trống.';
        if (empty($_POST['city']))        $errors[] = 'Địa điểm không được để trống.';
        return $errors;
    }

    private static function uploadCV(array $file): string|false {
        $allowedTypes = ['application/pdf'];
        $maxSize      = 5 * 1024 * 1024; // 5MB

        if ($file['error'] !== UPLOAD_ERR_OK)          return false;
        if ($file['size'] > $maxSize)                  return false;
        if (!in_array($file['type'], $allowedTypes))   return false;

        // Double-check extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') return false;

        $dir = BASE_PATH . '/assets/uploads/cvs/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $newName = 'cv_' . uniqid() . '.pdf';
        $dest    = $dir . $newName;

        if (!move_uploaded_file($file['tmp_name'], $dest)) return false;
        return 'cvs/' . $newName;
    }
}
