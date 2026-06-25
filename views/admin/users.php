<?php
// views/admin/users.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/User.php';

$pageTitle  = 'Quản lý tài khoản - Admin';
$page       = max(1, (int)($_GET['page']   ?? 1));
$search     = trim($_GET['search'] ?? '');
$role       = trim($_GET['role']   ?? '');
$result     = User::getAll($page, 20, $search, $role);
$users      = $result['data'];

$sidebarType = 'admin';
$activePage  = 'users';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>

    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold">Quản lý tài khoản</h4>
                <small class="text-muted">Tổng cộng <?= number_format($result['total']) ?> tài khoản</small>
            </div>
        </div>

        <div class="dash-content">
            <!-- Filter -->
            <div class="dash-card mb-4">
                <div class="dash-card-body">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-lg-5 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control" placeholder="Tìm theo email..."
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-4">
                            <select name="role" class="form-select">
                                <option value="">Tất cả vai trò</option>
                                <option value="admin"     <?= $role==='admin'     ? 'selected':'' ?>>Admin</option>
                                <option value="company"   <?= $role==='company'   ? 'selected':'' ?>>Doanh nghiệp</option>
                                <option value="applicant" <?= $role==='applicant' ? 'selected':'' ?>>Ứng viên</option>
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
                            <a href="<?= BASE_URL ?>/views/admin/users.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="dash-card">
                <div class="dash-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Email</th>
                                    <th>Vai trò</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày tạo</th>
                                    <th class="text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $i => $u): ?>
                                <tr>
                                    <td class="text-muted small"><?= ($page-1)*20 + $i + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="user-role-icon role-<?= $u['role'] ?>">
                                                <?php
                                                $icons = ['admin'=>'bi-shield-check','company'=>'bi-building','applicant'=>'bi-person'];
                                                ?>
                                                <i class="bi <?= $icons[$u['role']] ?>"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold small"><?= htmlspecialchars($u['email']) ?></div>
                                                <div class="text-muted" style="font-size:0.7rem">ID: <?= $u['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php $roleBadge=['admin'=>'danger','company'=>'primary','applicant'=>'success']; $roleLabel=['admin'=>'Admin','company'=>'Doanh nghiệp','applicant'=>'Ứng viên']; ?>
                                        <span class="badge bg-<?= $roleBadge[$u['role']] ?>">
                                            <?= $roleLabel[$u['role']] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($u['status'] === 'active'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Hoạt động</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger"><i class="bi bi-lock me-1"></i>Bị khóa</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                                    <td class="text-center">
                                        <?php if ($u['role'] !== 'admin'): ?>
                                        <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                            <input type="hidden" name="action"  value="toggle_user">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <?php if ($u['status'] === 'active'): ?>
                                            <input type="hidden" name="action_type" value="lock">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Khóa tài khoản này?')"
                                                    title="Khóa tài khoản">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                            <?php else: ?>
                                            <input type="hidden" name="action_type" value="unlock">
                                            <button type="submit" class="btn btn-sm btn-outline-success"
                                                    onclick="return confirm('Mở khóa tài khoản này?')"
                                                    title="Mở khóa">
                                                <i class="bi bi-unlock"></i>
                                            </button>
                                            <?php endif; ?>
                                        </form>
                                        <?php else: ?>
                                        <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($users)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Không tìm thấy tài khoản nào</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <!-- Pagination -->
                <?php if ($result['pages'] > 1): ?>
                <div class="dash-card-footer">
                    <nav><ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                        <li class="page-item <?= $i===$result['page']?'active':'' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                    </ul></nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
