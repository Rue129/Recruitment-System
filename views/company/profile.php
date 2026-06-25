<?php
// views/company/profile.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Company.php';
$companyId  = (int)$_SESSION['company_id'];
$company    = Company::findById($companyId);
$categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
$pageTitle  = 'Hồ sơ công ty';
$sidebarType='company'; $activePage='profile';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Hồ sơ công ty</h4></div>
        </div>
        <div class="dash-content">
            <div class="row g-4">
                <!-- Logo Upload -->
                <div class="col-lg-4">
                    <div class="dash-card text-center p-4">
                        <div class="mb-3">
                            <?php if (!empty($company['logo'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($company['logo']) ?>" alt="Logo" class="rounded shadow" style="width:120px;height:120px;object-fit:cover">
                            <?php else: ?>
                            <div class="co-detail-logo-ph mx-auto" style="width:120px;height:120px"><i class="bi bi-building fs-1"></i></div>
                            <?php endif; ?>
                        </div>
                        <h5 class="fw-bold"><?= htmlspecialchars($company['name']??'') ?></h5>
                        <?php $sBadge=['pending'=>'warning','approved'=>'success','rejected'=>'danger']; $sLabel=['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Chưa duyệt']; ?>
                        <span class="badge bg-<?= $sBadge[$company['status']??'pending'] ?> mb-3">
                            <?= $sLabel[$company['status']??'pending'] ?>
                        </span>
                        <form method="POST" action="<?= BASE_URL ?>/controllers/company_handler.php" enctype="multipart/form-data">
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="upload_logo">
                            <div class="mb-3">
                                <input type="file" name="logo" class="form-control form-control-sm" accept="image/*" id="logoInput" onchange="previewLogo(this)">
                                <small class="text-muted">JPG, PNG, GIF, WebP. Tối đa 2MB</small>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-upload me-1"></i>Cập nhật logo
                            </button>
                        </form>
                        <hr>
                        <!-- Đổi mật khẩu -->
                        <button class="btn btn-outline-secondary btn-sm w-100" data-bs-toggle="collapse" data-bs-target="#changePwdBox">
                            <i class="bi bi-key me-1"></i>Đổi mật khẩu
                        </button>
                        <div class="collapse mt-3" id="changePwdBox">
                            <form method="POST" action="<?= BASE_URL ?>/controllers/company_handler.php">
                <?= csrfField() ?>
                                <input type="hidden" name="action" value="change_password">
                                <div class="mb-2"><input type="password" name="current_password" class="form-control form-control-sm" placeholder="Mật khẩu hiện tại" required></div>
                                <div class="mb-2"><input type="password" name="new_password" class="form-control form-control-sm" placeholder="Mật khẩu mới (≥6 ký tự)" required minlength="6"></div>
                                <div class="mb-2"><input type="password" name="confirm" class="form-control form-control-sm" placeholder="Xác nhận mật khẩu mới" required></div>
                                <button type="submit" class="btn btn-warning btn-sm w-100">Đổi mật khẩu</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Profile Form -->
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-building-gear me-2"></i>Thông tin công ty</h5></div>
                        <div class="dash-card-body">
                            <form method="POST" action="<?= BASE_URL ?>/controllers/company_handler.php">
                <?= csrfField() ?>
                                <input type="hidden" name="action" value="update_profile">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Tên công ty <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" required
                                               value="<?= htmlspecialchars($company['name']??'') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Ngành nghề</label>
                                        <select name="category_id" class="form-select">
                                            <option value="">-- Chọn ngành --</option>
                                            <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= ($company['category_id']??0)==$cat['id']?'selected':'' ?>>
                                                <?= htmlspecialchars($cat['name']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Điện thoại</label>
                                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($company['phone']??'') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Email liên hệ</label>
                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($company['email']??'') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Website</label>
                                        <input type="url" name="website" class="form-control" placeholder="https://" value="<?= htmlspecialchars($company['website']??'') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Quy mô</label>
                                        <select name="size" class="form-select">
                                            <?php foreach ([''=>'-- Chọn quy mô --','1-10'=>'1-10','11-50'=>'11-50','51-200'=>'51-200','201-500'=>'201-500','500+'=>'Trên 500'] as $v=>$l): ?>
                                            <option value="<?= $v ?>" <?= ($company['size']??'')===$v?'selected':'' ?>><?= $l ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold">Địa chỉ</label>
                                        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($company['address']??'') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Tỉnh/Thành phố</label>
                                        <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($company['city']??'') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Năm thành lập</label>
                                        <input type="number" name="founded_year" class="form-control" min="1900" max="<?= date('Y') ?>" value="<?= htmlspecialchars($company['founded_year']??'') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Giới thiệu công ty</label>
                                        <textarea name="description" class="form-control" rows="5" placeholder="Mô tả về công ty, văn hóa, môi trường làm việc..."><?= htmlspecialchars($company['description']??'') ?></textarea>
                                    </div>
                                </div>
                                <div class="mt-4">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <i class="bi bi-save me-2"></i>Lưu thay đổi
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
function previewLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.querySelector('.co-detail-logo-ph, img[alt="Logo"]');
            if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
