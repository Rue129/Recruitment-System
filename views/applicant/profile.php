<?php
// views/applicant/profile.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'applicant') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Applicant.php';
$applicantId = (int)$_SESSION['applicant_id'];
$applicant   = Applicant::findById($applicantId);
$pageTitle   = 'Hồ sơ cá nhân';
$sidebarType = 'applicant'; $activePage = 'profile';
require dirname(dirname(__DIR__)) . '/includes/header.php';
$avSrc = BASE_URL . '/assets/images/default-avatar.png';
if (!empty($applicant['avatar'])) $avSrc = UPLOAD_URL . $applicant['avatar'];
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Hồ sơ cá nhân</h4></div>
        </div>
        <div class="dash-content">
            <div class="row g-4">
                <!-- Left: Avatar + CV -->
                <div class="col-lg-4">
                    <!-- Avatar Card -->
                    <div class="dash-card text-center p-4 mb-4">
                        <div class="mb-3 position-relative d-inline-block">
                            <img src="<?= $avSrc ?>" alt="Avatar" id="avatarPreview"
                                 class="rounded-circle shadow" style="width:120px;height:120px;object-fit:cover">
                            <label for="avatarInput" class="avatar-edit-btn" title="Đổi ảnh">
                                <i class="bi bi-camera-fill"></i>
                            </label>
                        </div>
                        <h5 class="fw-bold mb-0"><?= htmlspecialchars($applicant['full_name']??'') ?></h5>
                        <p class="text-muted small mb-3"><?= htmlspecialchars($applicant['desire_position']??'') ?></p>

                        <form method="POST" action="<?= BASE_URL ?>/controllers/applicant_handler.php"
                              enctype="multipart/form-data" id="avatarForm">
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="upload_avatar">
                            <input type="file" name="avatar" id="avatarInput" accept="image/*"
                                   class="d-none" onchange="previewAndSubmit(this)">
                        </form>
                        <small class="text-muted d-block">JPG, PNG, WebP — tối đa 2MB</small>
                    </div>

                    <!-- CV Card -->
                    <div class="dash-card p-3 mb-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>CV của bạn</h6>
                        <?php if (!empty($applicant['cv_file'])): ?>
                        <div class="d-flex align-items-center gap-3 mb-3 p-2 bg-light rounded">
                            <i class="bi bi-file-pdf-fill text-danger fs-3"></i>
                            <div>
                                <div class="small fw-semibold">CV hiện tại</div>
                                <a href="<?= UPLOAD_URL . htmlspecialchars($applicant['cv_file']) ?>" target="_blank" class="small text-primary">
                                    Xem / Tải xuống
                                </a>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning py-2 small">
                            <i class="bi bi-exclamation-triangle me-1"></i>Chưa có CV. Upload ngay!
                        </div>
                        <?php endif; ?>
                        <form method="POST" action="<?= BASE_URL ?>/controllers/applicant_handler.php"
                              enctype="multipart/form-data">
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="upload_cv">
                            <div class="mb-2">
                                <input type="file" name="cv_file" class="form-control form-control-sm" accept=".pdf" required>
                                <small class="text-muted">Chỉ PDF, tối đa 5MB</small>
                            </div>
                            <button type="submit" class="btn btn-danger btn-sm w-100">
                                <i class="bi bi-upload me-1"></i><?= !empty($applicant['cv_file']) ? 'Cập nhật CV' : 'Upload CV' ?>
                            </button>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="dash-card p-3">
                        <h6 class="fw-bold mb-3"><i class="bi bi-key me-2"></i>Đổi mật khẩu</h6>
                        <form method="POST" action="<?= BASE_URL ?>/controllers/applicant_handler.php">
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="change_password">
                            <div class="mb-2">
                                <input type="password" name="current_password" class="form-control form-control-sm" placeholder="Mật khẩu hiện tại" required>
                            </div>
                            <div class="mb-2">
                                <input type="password" name="new_password" class="form-control form-control-sm" placeholder="Mật khẩu mới (≥6 ký tự)" required minlength="6">
                            </div>
                            <div class="mb-2">
                                <input type="password" name="confirm" class="form-control form-control-sm" placeholder="Xác nhận mật khẩu mới" required>
                            </div>
                            <button type="submit" class="btn btn-warning btn-sm w-100">Đổi mật khẩu</button>
                        </form>
                    </div>
                </div>

                <!-- Right: Profile form -->
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header">
                            <h5 class="dash-card-title"><i class="bi bi-person-lines-fill me-2"></i>Thông tin cá nhân</h5>
                        </div>
                        <div class="dash-card-body">
                            <form method="POST" action="<?= BASE_URL ?>/controllers/applicant_handler.php">
                <?= csrfField() ?>
                                <input type="hidden" name="action" value="update_profile">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                                        <input type="text" name="full_name" class="form-control" required
                                               value="<?= htmlspecialchars($applicant['full_name']??'') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Số điện thoại</label>
                                        <input type="tel" name="phone" class="form-control"
                                               value="<?= htmlspecialchars($applicant['phone']??'') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Giới tính</label>
                                        <select name="gender" class="form-select">
                                            <option value="male"   <?= ($applicant['gender']??'')==='male'  ?'selected':'' ?>>Nam</option>
                                            <option value="female" <?= ($applicant['gender']??'')==='female'?'selected':'' ?>>Nữ</option>
                                            <option value="other"  <?= ($applicant['gender']??'')==='other' ?'selected':'' ?>>Khác</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Ngày sinh</label>
                                        <input type="date" name="birthday" class="form-control"
                                               value="<?= htmlspecialchars($applicant['birthday']??'') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Tỉnh/Thành phố</label>
                                        <input type="text" name="city" class="form-control" placeholder="Hà Nội..."
                                               value="<?= htmlspecialchars($applicant['city']??'') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Địa chỉ</label>
                                        <input type="text" name="address" class="form-control"
                                               value="<?= htmlspecialchars($applicant['address']??'') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Giới thiệu bản thân</label>
                                        <textarea name="summary" class="form-control" rows="4"
                                                  placeholder="Tóm tắt về bản thân, kinh nghiệm, mục tiêu..."><?= htmlspecialchars($applicant['summary']??'') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Kinh nghiệm làm việc</label>
                                        <textarea name="experience" class="form-control" rows="4"
                                                  placeholder="Mô tả kinh nghiệm làm việc của bạn..."><?= htmlspecialchars($applicant['experience']??'') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Học vấn</label>
                                        <textarea name="education" class="form-control" rows="3"
                                                  placeholder="Trường, chuyên ngành, năm tốt nghiệp..."><?= htmlspecialchars($applicant['education']??'') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Kỹ năng</label>
                                        <input type="text" name="skills" class="form-control"
                                               placeholder="PHP, MySQL, JavaScript, HTML/CSS..."
                                               value="<?= htmlspecialchars($applicant['skills']??'') ?>">
                                        <small class="text-muted">Các kỹ năng cách nhau bằng dấu phẩy</small>
                                    </div>

                                    <hr class="my-1">
                                    <h6 class="text-muted">Mong muốn nghề nghiệp</h6>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Vị trí mong muốn</label>
                                        <input type="text" name="desire_position" class="form-control"
                                               placeholder="PHP Developer..."
                                               value="<?= htmlspecialchars($applicant['desire_position']??'') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Mức lương mong muốn (VNĐ)</label>
                                        <input type="number" name="desire_salary" class="form-control" min="0"
                                               value="<?= htmlspecialchars($applicant['desire_salary']??'') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Địa điểm làm việc</label>
                                        <input type="text" name="desire_city" class="form-control" placeholder="Hà Nội..."
                                               value="<?= htmlspecialchars($applicant['desire_city']??'') ?>">
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary px-5">
                                        <i class="bi bi-save me-2"></i>Lưu hồ sơ
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function previewAndSubmit(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
        setTimeout(() => document.getElementById('avatarForm').submit(), 500);
    }
}
</script>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
