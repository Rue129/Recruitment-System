<?php
// views/auth/login.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php'); exit;
}
$pageTitle = 'Đăng nhập - RecruitPro';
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
                            <i class="bi bi-box-arrow-in-right"></i>
                        </div>
                        <h2 class="fw-bold mb-1">Đăng nhập</h2>
                        <p class="text-muted small">Chào mừng bạn quay lại RecruitPro</p>
                    </div>

                    <div class="auth-card-body">
                        <form method="POST" action="<?= BASE_URL ?>/controllers/auth_handler.php" novalidate>
                <?= csrfField() ?>
                            <input type="hidden" name="action" value="login">

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email"
                                       placeholder="Email" required
                                       value="<?= htmlspecialchars($_SESSION['old']['email'] ?? '') ?>">
                                <label for="email"><i class="bi bi-envelope me-2"></i>Địa chỉ email</label>
                            </div>

                            <div class="form-floating mb-3 position-relative">
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="Mật khẩu" required>
                                <label for="password"><i class="bi bi-lock me-2"></i>Mật khẩu</label>
                                <button type="button" class="btn-eye" onclick="togglePassword('password')">
                                    <i class="bi bi-eye" id="eye-password"></i>
                                </button>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                    <label class="form-check-label small" for="remember">Ghi nhớ đăng nhập</label>
                                </div>
                                <a href="<?= BASE_URL ?>/views/auth/forgot_password.php" class="small text-primary">
                                    Quên mật khẩu?
                                </a>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 btn-lg fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Đăng nhập
                            </button>
                        </form>

                        <div class="auth-divider my-4">
                            <span>Hoặc đăng nhập nhanh với</span>
                        </div>

                        <!-- Demo accounts -->
                        <div class="demo-accounts">
                            <p class="text-muted small text-center mb-2">Tài khoản demo (password: <code>password</code>)</p>
                            <div class="row g-2">
                                <div class="col-4">
                                    <button class="btn btn-outline-secondary btn-sm w-100"
                                            onclick="fillLogin('admin@recruitment.vn','password')">
                                        <i class="bi bi-shield-check d-block mb-1"></i>Admin
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button class="btn btn-outline-primary btn-sm w-100"
                                            onclick="fillLogin('fpt@company.vn','password')">
                                        <i class="bi bi-building d-block mb-1"></i>Công ty
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button class="btn btn-outline-success btn-sm w-100"
                                            onclick="fillLogin('nguyen.van.a@gmail.com','password')">
                                        <i class="bi bi-person d-block mb-1"></i>Ứng viên
                                    </button>
                                </div>
                            </div>
                        </div>

                        <p class="text-center mt-4 mb-0 small">
                            Chưa có tài khoản?
                            <a href="<?= BASE_URL ?>/views/auth/register.php" class="fw-semibold text-primary">
                                Đăng ký ngay
                            </a>
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
function fillLogin(email, pass) {
    document.getElementById('email').value    = email;
    document.getElementById('password').value = pass;
}
function togglePassword(id) {
    const input = document.getElementById(id);
    const icon  = document.getElementById('eye-' + id);
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

<?php unset($_SESSION['old']); require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
