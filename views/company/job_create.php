<?php
// views/company/job_create.php  (dùng chung với job_edit.php qua $job)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}

// Nếu là edit: lấy job từ GET id
$job        = null;
$isEdit     = false;
$editId     = (int)($_GET['id'] ?? 0);
if ($editId > 0) {
    require_once dirname(dirname(__DIR__)) . '/models/Job.php';
    $job    = Job::findById($editId);
    if (!$job || (int)$job['company_id'] !== (int)$_SESSION['company_id']) {
        $_SESSION['error'] = 'Không có quyền chỉnh sửa tin này.';
        header('Location: ' . BASE_URL . '/views/company/jobs.php'); exit;
    }
    $isEdit = true;
}

$categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
$old        = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

// Hàm lấy giá trị cũ hoặc từ $job
function val(string $key, $job = null, $old = []): string {
    if (isset($old[$key]) && $old[$key] !== '') return htmlspecialchars((string)$old[$key]);
    if ($job && isset($job[$key]) && $job[$key] !== null) return htmlspecialchars((string)$job[$key]);
    return '';
}

function valSelected(string $key, string $checkVal, $job = null, $old = []): string {
    $current = '';
    if (isset($old[$key]) && $old[$key] !== '') $current = (string)$old[$key];
    elseif ($job && isset($job[$key]) && $job[$key] !== null) $current = (string)$job[$key];
    return $current == $checkVal ? 'selected' : '';
}

$pageTitle   = $isEdit ? 'Chỉnh sửa tin tuyển dụng' : 'Đăng tin tuyển dụng mới';
$sidebarType = 'company';
$activePage  = $isEdit ? 'jobs' : 'job_create';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold"><?= $pageTitle ?></h4>
                <small class="text-muted"><?= $isEdit ? 'Cập nhật thông tin tin tuyển dụng' : 'Điền thông tin để đăng tin tuyển dụng' ?></small>
            </div>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>/views/company/jobs.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Quay lại
                </a>
            </div>
        </div>

        <div class="dash-content">
            <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" id="jobForm">
                <?= csrfField() ?>
                <input type="hidden" name="action"  value="<?= $isEdit ? 'update_job' : 'store_job' ?>">
                <?php if ($isEdit): ?>
                <input type="hidden" name="job_id"  value="<?= (int)$job['id'] ?>">
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Main info -->
                    <div class="col-lg-8">
                        <div class="dash-card mb-4">
                            <div class="dash-card-header">
                                <h5 class="dash-card-title"><i class="bi bi-file-text me-2"></i>Thông tin cơ bản</h5>
                            </div>
                            <div class="dash-card-body">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Tiêu đề công việc <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="form-control form-control-lg"
                                               placeholder="VD: Senior PHP Developer, Marketing Manager..."
                                               value="<?= val('title',$job,$old) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Vị trí / Chức danh</label>
                                        <input type="text" name="position" class="form-control"
                                               placeholder="VD: Trưởng phòng, Chuyên viên..."
                                               value="<?= val('position',$job,$old) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Ngành nghề</label>
                                        <select name="category_id" class="form-select">
                                            <option value="">-- Chọn ngành nghề --</option>
                                            <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>"
                                                <?= valSelected('category_id', (string)$cat['id'], $job, $old) ?>>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Mô tả công việc <span class="text-danger">*</span></label>
                                        <textarea name="description" id="description" class="form-control" rows="8"
                                                  placeholder="Mô tả chi tiết về công việc, nhiệm vụ cần thực hiện..." required><?= val('description',$job,$old) ?></textarea>
                                        <small class="text-muted">Hỗ trợ HTML cơ bản (ul, li, b, p)</small>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Yêu cầu ứng viên</label>
                                        <textarea name="requirements" class="form-control" rows="5"
                                                  placeholder="Bằng cấp, kinh nghiệm, kỹ năng cần có..."><?= val('requirements',$job,$old) ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Quyền lợi / Phúc lợi</label>
                                        <textarea name="benefits" class="form-control" rows="5"
                                                  placeholder="Lương thưởng, bảo hiểm, nghỉ phép, đào tạo..."><?= val('benefits',$job,$old) ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Side info -->
                    <div class="col-lg-4">
                        <!-- Địa điểm & Loại hình -->
                        <div class="dash-card mb-4">
                            <div class="dash-card-header">
                                <h5 class="dash-card-title"><i class="bi bi-geo-alt me-2"></i>Địa điểm & Loại hình</h5>
                            </div>
                            <div class="dash-card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Tỉnh/Thành phố <span class="text-danger">*</span></label>
                                    <input type="text" name="city" class="form-control" required
                                           placeholder="VD: Hà Nội, TP. Hồ Chí Minh..."
                                           value="<?= val('city',$job,$old) ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Địa chỉ cụ thể</label>
                                    <input type="text" name="address" class="form-control"
                                           placeholder="Số nhà, đường, quận..."
                                           value="<?= val('address',$job,$old) ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Loại hình công việc</label>
                                    <select name="job_type" class="form-select">
                                        <?php
                                        $jobTypes=['full-time'=>'Toàn thời gian','part-time'=>'Bán thời gian','remote'=>'Làm từ xa','internship'=>'Thực tập','contract'=>'Hợp đồng'];
                                        $curType = val('job_type',$job,$old) ?: 'full-time';
                                        foreach ($jobTypes as $v=>$l):
                                        ?>
                                        <option value="<?= $v ?>" <?= $curType===$v?'selected':'' ?>><?= $l ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Kinh nghiệm yêu cầu</label>
                                    <select name="experience" class="form-select">
                                        <option value="">-- Chọn kinh nghiệm --</option>
                                        <?php
                                        $exps=['no-experience'=>'Không cần KN','under-1'=>'Dưới 1 năm','1-3'=>'1-3 năm','3-5'=>'3-5 năm','over-5'=>'Trên 5 năm'];
                                        $curExp = val('experience',$job,$old);
                                        foreach ($exps as $v=>$l):
                                        ?>
                                        <option value="<?= $v ?>" <?= $curExp===$v?'selected':'' ?>><?= $l ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Số lượng tuyển</label>
                                    <input type="number" name="quantity" class="form-control" min="1"
                                           value="<?= val('quantity',$job,$old) ?: 1 ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Hạn nộp hồ sơ</label>
                                    <input type="date" name="deadline" class="form-control"
                                           min="<?= date('Y-m-d') ?>"
                                           value="<?= val('deadline',$job,$old) ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Lương -->
                        <div class="dash-card mb-4">
                            <div class="dash-card-header">
                                <h5 class="dash-card-title"><i class="bi bi-cash-coin me-2"></i>Mức lương</h5>
                            </div>
                            <div class="dash-card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Hiển thị lương</label>
                                    <input type="text" name="salary_text" class="form-control"
                                           placeholder="VD: Thỏa thuận, Cạnh tranh..."
                                           value="<?= val('salary_text',$job,$old) ?>">
                                    <small class="text-muted">Để trống nếu nhập khoảng lương bên dưới</small>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Từ (VNĐ)</label>
                                        <input type="number" name="salary_min" class="form-control" min="0"
                                               placeholder="0"
                                               value="<?= val('salary_min',$job,$old) ?>">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small">Đến (VNĐ)</label>
                                        <input type="number" name="salary_max" class="form-control" min="0"
                                               placeholder="0"
                                               value="<?= val('salary_max',$job,$old) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Trạng thái -->
                        <div class="dash-card mb-4">
                            <div class="dash-card-header">
                                <h5 class="dash-card-title"><i class="bi bi-toggles me-2"></i>Cài đặt đăng tin</h5>
                            </div>
                            <div class="dash-card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Trạng thái</label>
                                    <select name="status" class="form-select">
                                        <?php $curStatus = val('status',$job,$old) ?: 'active'; ?>
                                        <option value="active" <?= $curStatus==='active'?'selected':'' ?>>Đang tuyển</option>
                                        <option value="draft"  <?= $curStatus==='draft'?'selected':'' ?>>Lưu nháp</option>
                                        <option value="closed" <?= $curStatus==='closed'?'selected':'' ?>>Đã đóng</option>
                                    </select>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured"
                                           value="1" <?= ($job&&$job['is_featured'])||(!empty($old['is_featured']))?'checked':'' ?>>
                                    <label class="form-check-label fw-semibold" for="isFeatured">
                                        <i class="bi bi-star-fill text-warning me-1"></i>Tin nổi bật
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-<?= $isEdit ? 'save' : 'send' ?> me-2"></i>
                                <?= $isEdit ? 'Cập nhật tin' : 'Đăng tin tuyển dụng' ?>
                            </button>
                            <a href="<?= BASE_URL ?>/views/company/jobs.php" class="btn btn-outline-secondary">
                                Hủy bỏ
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
