<?php
// views/company/jobs.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Job.php';
$companyId = (int)$_SESSION['company_id'];
$page      = max(1,(int)($_GET['page']??1));
$status    = trim($_GET['status']??'');
$result    = Job::getByCompany($companyId,$page,10,$status);
$pageTitle = 'Quản lý tin tuyển dụng';
$sidebarType='company'; $activePage='jobs';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Tin tuyển dụng</h4><small class="text-muted"><?= number_format($result['total']) ?> bài đăng</small></div>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>/views/company/job_create.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Đăng tin mới
                </a>
            </div>
        </div>
        <div class="dash-content">
            <!-- Filter tabs -->
            <div class="dash-card mb-4">
                <div class="dash-card-body py-2">
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?= BASE_URL ?>/views/company/jobs.php" class="btn btn-sm <?= $status===''?'btn-primary':'btn-outline-secondary' ?>">Tất cả</a>
                        <a href="?status=active"  class="btn btn-sm <?= $status==='active'?'btn-success':'btn-outline-success' ?>">Đang tuyển</a>
                        <a href="?status=closed"  class="btn btn-sm <?= $status==='closed'?'btn-secondary':'btn-outline-secondary' ?>">Đã đóng</a>
                        <a href="?status=draft"   class="btn btn-sm <?= $status==='draft'?'btn-warning':'btn-outline-warning' ?>">Bản nháp</a>
                    </div>
                </div>
            </div>

            <?php if (empty($result['data'])): ?>
            <div class="empty-state">
                <i class="bi bi-briefcase"></i>
                <h5>Chưa có tin tuyển dụng</h5>
                <p>Bắt đầu đăng tin để tìm kiếm ứng viên phù hợp</p>
                <a href="<?= BASE_URL ?>/views/company/job_create.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>Đăng tin đầu tiên
                </a>
            </div>
            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($result['data'] as $job): ?>
                <div class="col-12">
                    <div class="company-job-card">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <h5 class="mb-0 fw-bold"><?= htmlspecialchars($job['title']) ?></h5>
                                    <?php $jB=['active'=>'success','closed'=>'secondary','draft'=>'warning']; $jL=['active'=>'Đang tuyển','closed'=>'Đã đóng','draft'=>'Bản nháp']; ?>
                                    <span class="badge bg-<?= $jB[$job['status']] ?>"><?= $jL[$job['status']] ?></span>
                                    <?php if ($job['is_featured']): ?><span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Nổi bật</span><?php endif; ?>
                                </div>
                                <div class="d-flex gap-3 text-muted small flex-wrap">
                                    <span><i class="bi bi-geo-alt me-1 text-primary"></i><?= htmlspecialchars($job['city']??'') ?></span>
                                    <span><i class="bi bi-cash me-1 text-success"></i>
                                        <?php
                                        if ($job['salary_min']&&$job['salary_max'])
                                            echo number_format($job['salary_min']/1000000,0).'-'.number_format($job['salary_max']/1000000,0).' triệu';
                                        else echo 'Thỏa thuận';
                                        ?>
                                    </span>
                                    <?php if (!empty($job['deadline'])): ?>
                                    <span><i class="bi bi-calendar me-1 text-warning"></i>HSD: <?= date('d/m/Y',strtotime($job['deadline'])) ?></span>
                                    <?php endif; ?>
                                    <span><i class="bi bi-calendar-plus me-1"></i>Đăng: <?= date('d/m/Y',strtotime($job['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <div class="text-center">
                                    <div class="fw-bold fs-5 text-primary"><?= $job['applicant_count'] ?></div>
                                    <div class="text-muted" style="font-size:0.72rem">Hồ sơ</div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="<?= BASE_URL ?>/views/company/job_applicants.php?job_id=<?= $job['id'] ?>"
                                       class="btn btn-sm btn-outline-info" title="Xem hồ sơ">
                                        <i class="bi bi-people"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/views/company/job_edit.php?id=<?= $job['id'] ?>"
                                       class="btn btn-sm btn-outline-primary" title="Chỉnh sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>"
                                       class="btn btn-sm btn-outline-secondary" target="_blank" title="Xem trước">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" class="d-inline">
                <?= csrfField() ?>
                                        <input type="hidden" name="action"  value="delete_job">
                                        <input type="hidden" name="job_id"  value="<?= $job['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa"
                                                onclick="return confirm('Xóa tin tuyển dụng này?')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($result['pages']>1): ?>
            <nav class="mt-4"><ul class="pagination justify-content-center">
                <?php for ($i=1;$i<=$result['pages'];$i++): ?>
                <li class="page-item <?= $i===$result['page']?'active':''?>"><a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul></nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
