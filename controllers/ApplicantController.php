<?php
// =====================================================
// controllers/ApplicantController.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Applicant.php';
require_once dirname(__DIR__) . '/models/Application.php';
require_once dirname(__DIR__) . '/models/User.php';

class ApplicantController {

    // ---------------------------------------------------
    // Dashboard ứng viên
    // ---------------------------------------------------
    public static function dashboard(): void {
        self::requireApplicant();
        $applicantId = (int)$_SESSION['applicant_id'];
        $applicant   = Applicant::findById($applicantId);

        $statuses    = Application::countByStatus(0);
        // Lấy đơn ứng tuyển gần đây
        $recentApps  = dbQuery("SELECT a.*, j.title as job_title, c.name as company_name, c.logo as company_logo
                                FROM applications a
                                LEFT JOIN jobs j ON a.job_id=j.id
                                LEFT JOIN companies c ON j.company_id=c.id
                                WHERE a.applicant_id=$applicantId
                                ORDER BY a.created_at DESC LIMIT 5");
        require dirname(__DIR__) . '/views/applicant/dashboard.php';
    }

    // ---------------------------------------------------
    // Hồ sơ cá nhân
    // ---------------------------------------------------
    public static function profile(): void {
        self::requireApplicant();
        $applicant  = Applicant::findById((int)$_SESSION['applicant_id']);
        require dirname(__DIR__) . '/views/applicant/profile.php';
    }

    // ---------------------------------------------------
    // Cập nhật hồ sơ
    // ---------------------------------------------------
    public static function updateProfile(): void {
        self::requireApplicant();
        $id     = (int)$_SESSION['applicant_id'];

        $errors = [];
        $fullName = trim($_POST['full_name'] ?? '');
        if (empty($fullName)) $errors[] = 'Họ tên không được để trống.';

        $phone = trim($_POST['phone'] ?? '');
        if (!empty($phone) && !preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            header('Location: ' . BASE_URL . '/views/applicant/profile.php');
            exit;
        }

        Applicant::updateProfile($id, $_POST);
        $_SESSION['applicant_name'] = $fullName;
        $_SESSION['success'] = 'Cập nhật hồ sơ thành công!';
        header('Location: ' . BASE_URL . '/views/applicant/profile.php');
        exit;
    }

    // ---------------------------------------------------
    // Upload avatar
    // ---------------------------------------------------
    public static function uploadAvatar(): void {
        self::requireApplicant();
        $id = (int)$_SESSION['applicant_id'];

        if (empty($_FILES['avatar']['name'])) {
            $_SESSION['error'] = 'Vui lòng chọn ảnh.';
            header('Location: ' . BASE_URL . '/views/applicant/profile.php');
            exit;
        }

        $file     = $_FILES['avatar'];
        $allowed  = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize  = 2 * 1024 * 1024;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Lỗi khi upload ảnh.';
        } elseif ($file['size'] > $maxSize) {
            $_SESSION['error'] = 'Ảnh quá lớn. Tối đa 2MB.';
        } elseif (!in_array($file['type'], $allowed)) {
            $_SESSION['error'] = 'Định dạng ảnh không hợp lệ (JPG, PNG, GIF, WebP).';
        } else {
            // Kiểm tra thực sự là ảnh
            $imgInfo = @getimagesize($file['tmp_name']);
            if ($imgInfo === false) {
                $_SESSION['error'] = 'File không phải ảnh hợp lệ.';
            } else {
                $dir = BASE_PATH . '/assets/uploads/avatars/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);

                $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $newName = 'av_' . uniqid() . '.' . $ext;
                $dest    = $dir . $newName;

                // Xóa ảnh cũ
                $old = Applicant::findById($id);
                if ($old && !empty($old['avatar'])) {
                    $oldPath = BASE_PATH . '/assets/uploads/' . $old['avatar'];
                    if (file_exists($oldPath)) @unlink($oldPath);
                }

                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    Applicant::updateAvatar($id, 'avatars/' . $newName);
                    $_SESSION['success'] = 'Cập nhật ảnh đại diện thành công!';
                } else {
                    $_SESSION['error'] = 'Lưu ảnh thất bại.';
                }
            }
        }

        header('Location: ' . BASE_URL . '/views/applicant/profile.php');
        exit;
    }

    // ---------------------------------------------------
    // Upload CV
    // ---------------------------------------------------
    public static function uploadCV(): void {
        self::requireApplicant();
        $id = (int)$_SESSION['applicant_id'];

        if (empty($_FILES['cv_file']['name'])) {
            $_SESSION['error'] = 'Vui lòng chọn file CV.';
            header('Location: ' . BASE_URL . '/views/applicant/profile.php');
            exit;
        }

        $file    = $_FILES['cv_file'];
        $maxSize = 5 * 1024 * 1024;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Lỗi khi upload CV.';
        } elseif ($file['size'] > $maxSize) {
            $_SESSION['error'] = 'File CV quá lớn. Tối đa 5MB.';
        } elseif ($file['type'] !== 'application/pdf') {
            $_SESSION['error'] = 'Chỉ chấp nhận file PDF.';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                $_SESSION['error'] = 'Chỉ chấp nhận file PDF.';
            } else {
                $dir = BASE_PATH . '/assets/uploads/cvs/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);

                $newName = 'cv_' . uniqid() . '.pdf';
                $dest    = $dir . $newName;

                // Xóa CV cũ
                $old = Applicant::findById($id);
                if ($old && !empty($old['cv_file'])) {
                    $oldPath = BASE_PATH . '/assets/uploads/' . $old['cv_file'];
                    if (file_exists($oldPath)) @unlink($oldPath);
                }

                if (move_uploaded_file($file['tmp_name'], $dest)) {
                    Applicant::updateCV($id, 'cvs/' . $newName);
                    $_SESSION['success'] = 'Upload CV thành công!';
                } else {
                    $_SESSION['error'] = 'Lưu CV thất bại.';
                }
            }
        }

        header('Location: ' . BASE_URL . '/views/applicant/profile.php');
        exit;
    }

    // ---------------------------------------------------
    // Danh sách đơn ứng tuyển
    // ---------------------------------------------------
    public static function applications(): void {
        self::requireApplicant();
        $applicantId = (int)$_SESSION['applicant_id'];
        $page        = max(1, (int)($_GET['page'] ?? 1));
        $result      = Application::getByApplicant($applicantId, $page, 10);
        require dirname(__DIR__) . '/views/applicant/applications.php';
    }

    // ---------------------------------------------------
    // Thông báo
    // ---------------------------------------------------
    public static function notifications(): void {
        self::requireApplicant();
        $userId = (int)$_SESSION['user_id'];

        // Đánh dấu đọc hết
        dbExec("UPDATE notifications SET is_read=1 WHERE user_id=$userId");

        $notifications = dbQuery("SELECT * FROM notifications WHERE user_id=$userId ORDER BY created_at DESC LIMIT 50");
        require dirname(__DIR__) . '/views/applicant/notifications.php';
    }

    // ---------------------------------------------------
    // Đổi mật khẩu
    // ---------------------------------------------------
    public static function changePassword(): void {
        self::requireApplicant();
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
        header('Location: ' . BASE_URL . '/views/applicant/profile.php');
        exit;
    }

    // ---------------------------------------------------
    private static function requireApplicant(): void {
        if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'applicant') {
            $_SESSION['error'] = 'Vui lòng đăng nhập với tài khoản ứng viên.';
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }
}
