<?php
// views/admin/applicants.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Applicant.php';
$pageTitle='Quản lý ứng viên - Admin';
$page=max(1,(int)($_GET['page']??1));
$search=trim($_GET['search']??'');
$city=trim($_GET['city']??'');
$result=Applicant::getAll($page,20,$search,$city);
$sidebarType='admin'; $activePage='applicants';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Quản lý ứng viên</h4><small class="text-muted"><?= number_format($result['total']) ?> ứng viên</small></div>
        </div>
        <div class="dash-content">
            <div class="dash-card mb-4">
                <div class="dash-card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-lg-5"><input type="text" name="search" class="form-control" placeholder="Tên, email, kỹ năng..." value="<?= htmlspecialchars($search) ?>"></div>
                        <div class="col-lg-3"><input type="text" name="city" class="form-control" placeholder="Tỉnh/Thành phố..." value="<?= htmlspecialchars($city) ?>"></div>
                        <div class="col-lg-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
                            <a href="<?= BASE_URL ?>/views/admin/applicants.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
            <div class="dash-card">
                <div class="dash-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr><th>Ứng viên</th><th>Email</th><th>Điện thoại</th><th>Địa điểm</th><th>Kỹ năng</th><th>Trạng thái TK</th><th>Ngày đăng ký</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['data'] as $ap): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($ap['avatar'])): ?>
                                            <img src="<?= UPLOAD_URL . htmlspecialchars($ap['avatar']) ?>" alt="" width="36" height="36" class="rounded-circle" style="object-fit:cover">
                                            <?php else: ?>
                                            <div class="user-role-icon role-applicant"><i class="bi bi-person"></i></div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold small"><?= htmlspecialchars($ap['full_name']) ?></div>
                                                <?php if (!empty($ap['cv_file'])): ?>
                                                <a href="<?= UPLOAD_URL . htmlspecialchars($ap['cv_file']) ?>" target="_blank" class="badge bg-danger text-decoration-none" style="font-size:0.65rem">
                                                    <i class="bi bi-file-pdf me-1"></i>CV
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-muted"><?= htmlspecialchars($ap['email']??'') ?></td>
                                    <td class="small"><?= htmlspecialchars($ap['phone']??'-') ?></td>
                                    <td class="small"><?= htmlspecialchars($ap['city']??'-') ?></td>
                                    <td class="small text-muted" style="max-width:150px">
                                        <span class="text-truncate d-inline-block" style="max-width:140px" title="<?= htmlspecialchars($ap['skills']??'') ?>">
                                            <?= htmlspecialchars($ap['skills']??'-') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (($ap['user_status']??'active')==='active'): ?>
                                        <span class="badge bg-success">Hoạt động</span>
                                        <?php else: ?>
                                        <span class="badge bg-danger">Bị khóa</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= date('d/m/Y', strtotime($ap['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($result['data'])): ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">Không tìm thấy ứng viên</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($result['pages']>1): ?>
                <div class="dash-card-footer">
                    <nav><ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php for ($i=1;$i<=$result['pages'];$i++): ?>
                        <li class="page-item <?= $i===$result['page']?'active':''?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a></li>
                        <?php endfor; ?>
                    </ul></nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
