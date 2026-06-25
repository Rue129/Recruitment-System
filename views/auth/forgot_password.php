<?php
// views/auth/forgot_password.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
$pageTitle = 'Quên mật khẩu - RecruitPro';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<main class="auth-page">
    <div class="auth-bg">
        <div class="auth-shape auth-shape-1"></div>
        <div class="auth-shape auth-shape-2"></div>
    </div>
    <div class="container">
        <div class="row justify-content-center min-vh-100 align-items-center py-5">
            <div class="col-lg-5 col-md-7">
                <div class="auth-card animate-fadeIn">
                    <div class="auth-card-header text-center">
                        <div class="auth-icon-wrap mb-3">
                            <i class="bi bi-key"></i>
                        </div>
                        <h2 class="fw-bold mb-1">Quên mật khẩu</h2>
                        <p class="text-muted small">Nhập email và đặt lại mật khẩu mới</p>
                    </div>
                    <div class="auth-card-body">
                        <form method="POST" action="<?= BASE_URL ?>/controllers/auth_handler.php">
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="forgot_password">

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" name="email" id="email"
                                       placeholder="Email" required>
                                <label><i class="bi bi-envelope me-2"></i>Địa chỉ email</label>
                            </div>

                            <div class="form-floating mb-3 position-relative">
                                <input type="password" class="form-control" name="new_password" id="new_password"
                                       placeholder="Mật khẩu mới" required minlength="6">
                                <label><i class="bi bi-lock me-2"></i>Mật khẩu mới</label>
                                <button type="button" class="btn-eye" onclick="togglePwd('new_password')">
                                    <i class="bi bi-eye" id="eye-new_password"></i>
                                </button>
                            </div>

                            <div class="form-floating mb-4 position-relative">
                                <input type="password" class="form-control" name="confirm" id="confirm"
                                       placeholder="Xác nhận mật khẩu" required minlength="6">
                                <label><i class="bi bi-lock-fill me-2"></i>Xác nhận mật khẩu mới</label>
                                <button type="button" class="btn-eye" onclick="togglePwd('confirm')">
                                    <i class="bi bi-eye" id="eye-confirm"></i>
                                </button>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 btn-lg fw-semibold">
                                <i class="bi bi-arrow-clockwise me-2"></i>Đặt lại mật khẩu
                            </button>
                        </form>
                        <p class="text-center mt-4 mb-0 small">
                            <a href="<?= BASE_URL ?>/views/auth/login.php" class="text-primary">
                                <i class="bi bi-arrow-left me-1"></i>Quay lại đăng nhập
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function togglePwd(id) {
    const i = document.getElementById(id);
    const e = document.getElementById('eye-'+id);
    i.type  = i.type === 'password' ? 'text' : 'password';
    e.className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
