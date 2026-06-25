<?php
// views/admin/companies.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Company.php';

$pageTitle = 'Quản lý doanh nghiệp - Admin';
$page      = max(1,(int)($_GET['page']??1));
$search    = trim($_GET['search']??'');
$status    = trim($_GET['status']??'');
$result    = Company::getAll($page,15,$search,$status);

$sidebarType='admin'; $activePage='companies';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold">Quản lý doanh nghiệp</h4>
                <small class="text-muted"><?= number_format($result['total']) ?> doanh nghiệp</small>
            </div>
        </div>
        <div class="dash-content">
            <!-- Filter -->
            <div class="dash-card mb-4">
                <div class="dash-card-body">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-lg-5"><input type="text" name="search" class="form-control" placeholder="Tìm tên công ty..." value="<?= htmlspecialchars($search) ?>"></div>
                        <div class="col-lg-3">
                            <select name="status" class="form-select">
                                <option value="">Tất cả trạng thái</option>
                                <option value="pending"  <?= $status==='pending'  ?'selected':''?>>Chờ duyệt</option>
                                <option value="approved" <?= $status==='approved' ?'selected':''?>>Đã duyệt</option>
                                <option value="rejected" <?= $status==='rejected' ?'selected':''?>>Từ chối</option>
                            </select>
                        </div>
                        <div class="col-lg-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
                            <a href="<?= BASE_URL ?>/views/admin/companies.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="dash-card">
                <div class="dash-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Công ty</th>
                                    <th>Ngành</th>
                                    <th>Địa điểm</th>
                                    <th>Trạng thái TK</th>
                                    <th>Trạng thái CT</th>
                                    <th>Ngày đăng ký</th>
                                    <th class="text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['data'] as $co): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($co['logo'])): ?>
                                            <img src="<?= UPLOAD_URL . htmlspecialchars($co['logo']) ?>" alt="" width="36" height="36" class="rounded" style="object-fit:cover">
                                            <?php else: ?>
                                            <div class="co-table-logo-ph"><i class="bi bi-building"></i></div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold small"><?= htmlspecialchars($co['name']) ?></div>
                                                <div class="text-muted" style="font-size:0.7rem"><?= htmlspecialchars($co['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small"><?= htmlspecialchars($co['category_name']??'-') ?></td>
                                    <td class="small"><?= htmlspecialchars($co['city']??'-') ?></td>
                                    <td>
                                        <?php if ($co['user_status']==='active'): ?>
                                        <span class="badge bg-success">Hoạt động</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger">Bị khóa</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $sBadge=['pending'=>'warning','approved'=>'success','rejected'=>'danger']; $sLabel=['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối']; ?>
                                        <span class="badge bg-<?= $sBadge[$co['status']] ?>"><?= $sLabel[$co['status']] ?></span>
                                    </td>
                                    <td class="small text-muted"><?= date('d/m/Y', strtotime($co['created_at'])) ?></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <a href="<?= BASE_URL ?>/views/home/company_detail.php?id=<?= $co['id'] ?>" class="btn btn-sm btn-outline-info" target="_blank" title="Xem">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($co['status'] !== 'approved'): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action"     value="update_company_status">
                                                <input type="hidden" name="company_id" value="<?= $co['id'] ?>">
                                                <input type="hidden" name="status"     value="approved">
                                                <button type="submit" class="btn btn-sm btn-success" title="Duyệt">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                            <?php if ($co['status'] !== 'rejected'): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action"     value="update_company_status">
                                                <input type="hidden" name="company_id" value="<?= $co['id'] ?>">
                                                <input type="hidden" name="status"     value="rejected">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Từ chối" onclick="return confirm('Từ chối công ty này?')">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                            <!-- Lock/Unlock user -->
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action"    value="toggle_user">
                                                <input type="hidden" name="user_id"  value="<?= $co['user_id'] ?>">
                                                <?php if ($co['user_status']==='active'): ?>
                                                <input type="hidden" name="action_type" value="lock">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Khóa TK" onclick="return confirm('Khóa tài khoản?')">
                                                    <i class="bi bi-lock"></i>
                                                </button>
                                                <?php else: ?>
                                                <input type="hidden" name="action_type" value="unlock">
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Mở khóa">
                                                    <i class="bi bi-unlock"></i>
                                                </button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($result['data'])): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">Không tìm thấy doanh nghiệp</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($result['pages']>1): ?>
                <div class="dash-card-footer">
                    <nav><ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php for ($i=1;$i<=$result['pages'];$i++): ?>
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
