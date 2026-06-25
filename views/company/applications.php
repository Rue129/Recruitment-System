<?php
// views/company/applications.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Application.php';
$companyId = (int)$_SESSION['company_id'];
$page      = max(1,(int)($_GET['page']??1));
$status    = trim($_GET['status']??'');
$search    = trim($_GET['search']??'');
$result    = Application::getByCompany($companyId,$page,15,$status,$search);
$pageTitle = 'Tất cả hồ sơ ứng tuyển';
$sidebarType='company'; $activePage='applications';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Hồ sơ ứng tuyển</h4><small class="text-muted"><?= number_format($result['total']) ?> hồ sơ</small></div>
        </div>
        <div class="dash-content">
            <div class="dash-card mb-4">
                <div class="dash-card-body">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-lg-4">
                            <input type="text" name="search" class="form-control" placeholder="Tên ứng viên, email..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-lg-3">
                            <select name="status" class="form-select">
                                <option value="">Tất cả trạng thái</option>
                                <option value="pending"  <?= $status==='pending'?'selected':''?>>Chờ duyệt</option>
                                <option value="approved" <?= $status==='approved'?'selected':''?>>Đã duyệt</option>
                                <option value="rejected" <?= $status==='rejected'?'selected':''?>>Từ chối</option>
                            </select>
                        </div>
                        <div class="col-lg-5 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
                            <a href="<?= BASE_URL ?>/views/company/applications.php" class="btn btn-outline-secondary">Reset</a>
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
                                    <th>Ứng viên</th>
                                    <th>Vị trí ứng tuyển</th>
                                    <th>CV</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày nộp</th>
                                    <th class="text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['data'] as $app): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($app['avatar'])): ?>
                                            <img src="<?= UPLOAD_URL.htmlspecialchars($app['avatar']) ?>" alt="" width="36" height="36" class="rounded-circle" style="object-fit:cover">
                                            <?php else: ?>
                                            <div class="user-role-icon role-applicant" style="width:36px;height:36px"><i class="bi bi-person"></i></div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold small"><?= htmlspecialchars($app['full_name']??'') ?></div>
                                                <div class="text-muted" style="font-size:0.7rem"><?= htmlspecialchars($app['email']??'') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/views/company/job_applicants.php?job_id=<?= $app['job_id'] ?>" class="small text-primary text-decoration-none">
                                            <?= htmlspecialchars(mb_substr($app['job_title']??'',0,35)) ?>...
                                        </a>
                                    </td>
                                    <td>
                                        <?php if (!empty($app['cv_file'])): ?>
                                        <a href="<?= UPLOAD_URL.htmlspecialchars($app['cv_file']) ?>" target="_blank" class="badge bg-danger text-decoration-none">
                                            <i class="bi bi-file-pdf me-1"></i>PDF
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php $aBadge=['pending'=>'warning','approved'=>'success','rejected'=>'danger']; $aLabel=['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối']; ?>
                                        <span class="badge bg-<?= $aBadge[$app['status']] ?>"><?= $aLabel[$app['status']] ?></span>
                                    </td>
                                    <td class="small text-muted"><?= date('d/m/Y', strtotime($app['created_at'])) ?></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <?php if ($app['status']==='pending'): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action"  value="review_application">
                                                <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                                <input type="hidden" name="status" value="approved">
                                                <button class="btn btn-sm btn-success" title="Duyệt" onclick="return confirm('Duyệt hồ sơ?')"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action"  value="review_application">
                                                <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                                <input type="hidden" name="status" value="rejected">
                                                <button class="btn btn-sm btn-danger" title="Từ chối" onclick="return confirm('Từ chối hồ sơ?')"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                            <?php endif; ?>
                                            <a href="<?= BASE_URL ?>/views/company/job_applicants.php?job_id=<?= $app['job_id'] ?>" class="btn btn-sm btn-outline-info" title="Xem tất cả hồ sơ bài này">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($result['data'])): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Không tìm thấy hồ sơ ứng tuyển</td></tr>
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
