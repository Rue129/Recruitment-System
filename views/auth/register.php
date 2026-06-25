<?php
// views/auth/register.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php'); exit;
}
$pageTitle  = 'Đăng ký - RecruitPro';
$categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
$old        = $_SESSION['old'] ?? [];
$defaultRole = $_GET['role'] ?? ($old['role'] ?? 'applicant');
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<main class="auth-page">
    <div class="auth-bg">
        <div class="auth-shape auth-shape-1"></div>
        <div class="auth-shape auth-shape-2"></div>
    </div>
    <div class="container">
        <div class="row justify-content-center py-5">
            <div class="col-lg-6 col-md-8">

                <div class="auth-card animate-fadeIn">
                    <div class="auth-card-header text-center">
                        <div class="auth-icon-wrap mb-3">
                            <i class="bi bi-person-plus"></i>
                        </div>
                        <h2 class="fw-bold mb-1">Tạo tài khoản</h2>
                        <p class="text-muted small">Tham gia RecruitPro ngay hôm nay</p>
                    </div>

                    <div class="auth-card-body">
                        <!-- Role tabs -->
                        <div class="role-tabs mb-4">
                            <button class="role-tab <?= $defaultRole === 'applicant' ? 'active' : '' ?>"
                                    onclick="switchRole('applicant')" id="tab-applicant">
                                <i class="bi bi-person-badge me-2"></i>Tôi là Ứng viên
                            </button>
                            <button class="role-tab <?= $defaultRole === 'company' ? 'active' : '' ?>"
                                    onclick="switchRole('company')" id="tab-company">
                                <i class="bi bi-building me-2"></i>Tôi là Doanh nghiệp
                            </button>
                        </div>

                        <form method="POST" action="<?= BASE_URL ?>/controllers/auth_handler.php" id="registerForm">
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="register">
                            <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($defaultRole) ?>">

                            <!-- Ứng viên fields -->
                            <div id="applicantFields" style="<?= $defaultRole === 'company' ? 'display:none' : '' ?>">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="full_name" id="full_name"
                                           placeholder="Họ và tên" value="<?= htmlspecialchars($old['full_name'] ?? '') ?>">
                                    <label><i class="bi bi-person me-2"></i>Họ và tên <span class="text-danger">*</span></label>
                                </div>
                            </div>

                            <!-- Công ty fields -->
                            <div id="companyFields" style="<?= $defaultRole === 'applicant' ? 'display:none' : '' ?>">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="company_name" id="company_name"
                                           placeholder="Tên công ty" value="<?= htmlspecialchars($old['company_name'] ?? '') ?>">
                                    <label><i class="bi bi-building me-2"></i>Tên công ty <span class="text-danger">*</span></label>
                                </div>
                                <div class="mb-3">
                                    <select class="form-select" name="category_id" style="height:58px">
                                        <option value="">-- Chọn ngành nghề --</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"
                                            <?= ($old['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Common fields -->
                            <div class="form-floating mb-3">
                                <input type="tel" class="form-control" name="phone" id="phone"
                                       placeholder="Số điện thoại" value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
                                <label><i class="bi bi-telephone me-2"></i>Số điện thoại</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" name="city" id="city"
                                       placeholder="Tỉnh/Thành phố" value="<?= htmlspecialchars($old['city'] ?? '') ?>">
                                <label><i class="bi bi-geo-alt me-2"></i>Tỉnh/Thành phố</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" name="email" id="email"
                                       placeholder="Email" required value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                                <label><i class="bi bi-envelope me-2"></i>Địa chỉ email <span class="text-danger">*</span></label>
                            </div>

                            <div class="form-floating mb-3 position-relative">
                                <input type="password" class="form-control" name="password" id="password"
                                       placeholder="Mật khẩu" required minlength="6">
                                <label><i class="bi bi-lock me-2"></i>Mật khẩu <span class="text-danger">*</span></label>
                                <button type="button" class="btn-eye" onclick="togglePwd('password')">
                                    <i class="bi bi-eye" id="eye-password"></i>
                                </button>
                            </div>

                            <div class="form-floating mb-4 position-relative">
                                <input type="password" class="form-control" name="confirm" id="confirm"
                                       placeholder="Xác nhận mật khẩu" required minlength="6">
                                <label><i class="bi bi-lock-fill me-2"></i>Xác nhận mật khẩu <span class="text-danger">*</span></label>
                                <button type="button" class="btn-eye" onclick="togglePwd('confirm')">
                                    <i class="bi bi-eye" id="eye-confirm"></i>
                                </button>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="agree" required>
                                <label class="form-check-label small" for="agree">
                                    Tôi đồng ý với
                                    <a href="#" class="text-primary">Điều khoản sử dụng</a> và
                                    <a href="#" class="text-primary">Chính sách bảo mật</a>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 btn-lg fw-semibold">
                                <i class="bi bi-person-check me-2"></i>Tạo tài khoản
                            </button>
                        </form>

                        <p class="text-center mt-4 mb-0 small">
                            Đã có tài khoản?
                            <a href="<?= BASE_URL ?>/views/auth/login.php" class="fw-semibold text-primary">Đăng nhập</a>
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
function switchRole(role) {
    document.getElementById('roleInput').value = role;
    document.getElementById('tab-applicant').classList.toggle('active', role === 'applicant');
    document.getElementById('tab-company').classList.toggle('active',   role === 'company');
    document.getElementById('applicantFields').style.display = role === 'applicant' ? '' : 'none';
    document.getElementById('companyFields').style.display   = role === 'company'   ? '' : 'none';
}
function togglePwd(id) {
    const input = document.getElementById(id);
    const icon  = document.getElementById('eye-' + id);
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>

<?php unset($_SESSION['old']); require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
