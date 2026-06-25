<?php
// views/admin/jobs.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Job.php';
$pageTitle='Quản lý tin tuyển dụng - Admin';
$page=max(1,(int)($_GET['page']??1));
$search=trim($_GET['search']??'');
$status=trim($_GET['status']??'');
$result=Job::getAdminAll($page,15,$search,$status);
$sidebarType='admin'; $activePage='jobs';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Quản lý tin tuyển dụng</h4><small class="text-muted"><?= number_format($result['total']) ?> bài đăng</small></div>
        </div>
        <div class="dash-content">
            <div class="dash-card mb-4">
                <div class="dash-card-body">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-lg-5"><input type="text" name="search" class="form-control" placeholder="Tìm tiêu đề, công ty..." value="<?= htmlspecialchars($search) ?>"></div>
                        <div class="col-lg-3">
                            <select name="status" class="form-select">
                                <option value="">Tất cả trạng thái</option>
                                <option value="active"  <?= $status==='active'  ?'selected':''?>>Đang tuyển</option>
                                <option value="closed"  <?= $status==='closed'  ?'selected':''?>>Đã đóng</option>
                                <option value="draft"   <?= $status==='draft'   ?'selected':''?>>Bản nháp</option>
                            </select>
                        </div>
                        <div class="col-lg-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
                            <a href="<?= BASE_URL ?>/views/admin/jobs.php" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
            <div class="dash-card">
                <div class="dash-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr><th>Tiêu đề</th><th>Công ty</th><th>Ngành</th><th>Lương</th><th>Ứng viên</th><th>Trạng thái</th><th>Ngày đăng</th><th class="text-center">Hành động</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['data'] as $job): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>" class="fw-semibold small text-primary text-decoration-none" target="_blank">
                                            <?= htmlspecialchars(mb_substr($job['title'],0,40)) ?>
                                        </a>
                                    </td>
                                    <td class="small text-muted"><?= htmlspecialchars($job['company_name']??'-') ?></td>
                                    <td class="small"><?= htmlspecialchars($job['category_name']??'-') ?></td>
                                    <td class="small">
                                        <?php
                                        if ($job['salary_min']&&$job['salary_max'])
                                            echo number_format($job['salary_min']/1000000,0).'-'.number_format($job['salary_max']/1000000,0).'tr';
                                        else echo 'Thỏa thuận';
                                        ?>
                                    </td>
                                    <td class="text-center"><span class="badge bg-primary"><?= $job['applicant_count'] ?></span></td>
                                    <td>
                                        <?php $jBadge=['active'=>'success','closed'=>'secondary','draft'=>'warning']; $jLabel=['active'=>'Đang tuyển','closed'=>'Đã đóng','draft'=>'Bản nháp']; ?>
                                        <span class="badge bg-<?= $jBadge[$job['status']] ?>"><?= $jLabel[$job['status']] ?></span>
                                    </td>
                                    <td class="small text-muted"><?= date('d/m/Y',strtotime($job['created_at'])) ?></td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-info" target="_blank" title="Xem"><i class="bi bi-eye"></i></a>
                                            <?php if ($job['status']==='active'): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update_job_status">
                                                <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                                <input type="hidden" name="status" value="closed">
                                                <button class="btn btn-sm btn-outline-warning" title="Đóng tin" onclick="return confirm('Đóng tin này?')"><i class="bi bi-pause-circle"></i></button>
                                            </form>
                                            <?php elseif ($job['status']==='closed'): ?>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update_job_status">
                                                <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                                <input type="hidden" name="status" value="active">
                                                <button class="btn btn-sm btn-outline-success" title="Kích hoạt"><i class="bi bi-play-circle"></i></button>
                                            </form>
                                            <?php endif; ?>
                                            <form method="POST" action="<?= BASE_URL ?>/controllers/admin_handler.php" class="d-inline">
                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete_job">
                                                <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger" title="Xóa" onclick="return confirm('Xóa tin tuyển dụng này? Không thể hoàn tác!')"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($result['data'])): ?>
                                <tr><td colspan="8" class="text-center py-4 text-muted">Không tìm thấy tin tuyển dụng</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($result['pages']>1): ?>
                <div class="dash-card-footer">
                    <nav><ul class="pagination pagination-sm justify-content-center mb-0">
                        <?php for ($i=1;$i<=$result['pages'];$i++): ?>
                        <li class="page-item <?= $i===$result['page']?'active':'' ?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a></li>
                        <?php endfor; ?>
                    </ul></nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
