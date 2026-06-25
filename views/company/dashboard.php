<?php
// views/company/dashboard.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Company.php';
require_once dirname(dirname(__DIR__)) . '/models/Application.php';

$companyId  = (int)$_SESSION['company_id'];
$company    = Company::findById($companyId);
$totalJobs  = dbCount('jobs', "company_id=$companyId");
$activeJobs = dbCount('jobs', "company_id=$companyId AND status='active'");
$appStats   = Application::countByStatus($companyId);
$latestJobs = dbQuery("SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id=j.id) as app_cnt FROM jobs j WHERE j.company_id=$companyId ORDER BY j.created_at DESC LIMIT 5");
$latestApps = dbQuery("SELECT a.*, j.title as job_title, ap.full_name, ap.avatar FROM applications a LEFT JOIN jobs j ON a.job_id=j.id LEFT JOIN applicants ap ON a.applicant_id=ap.id WHERE j.company_id=$companyId ORDER BY a.created_at DESC LIMIT 5");

$monthlyApps = dbQuery("SELECT DATE_FORMAT(a.created_at,'%Y-%m') as month, COUNT(*) as cnt FROM applications a LEFT JOIN jobs j ON a.job_id=j.id WHERE j.company_id=$companyId AND a.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC");

$pageTitle  = 'Dashboard - ' . htmlspecialchars($company['name'] ?? '');
$sidebarType='company'; $activePage='dashboard';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold">Dashboard</h4>
                <small class="text-muted">Xin chào, <?= htmlspecialchars($company['name'] ?? '') ?></small>
            </div>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>/views/company/job_create.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Đăng tin mới
                </a>
            </div>
        </div>

        <?php if ($company && $company['status'] !== 'approved'): ?>
        <div class="alert alert-warning m-3">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Hồ sơ công ty của bạn đang <strong>chờ phê duyệt</strong> từ Admin. Bạn sẽ được đăng tin sau khi được duyệt.
        </div>
        <?php endif; ?>

        <div class="dash-content">
            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="stat-card stat-card-blue"><div class="stat-card-icon"><i class="bi bi-briefcase-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= $totalJobs ?></div><div class="stat-card-label">Tổng tin đăng</div><div class="stat-card-sub">Đang tuyển: <?= $activeJobs ?></div></div><div class="stat-card-bg-icon"><i class="bi bi-briefcase-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-orange"><div class="stat-card-icon"><i class="bi bi-file-earmark-person-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= array_sum($appStats) ?></div><div class="stat-card-label">Tổng hồ sơ</div><div class="stat-card-sub">Chờ: <?= $appStats['pending'] ?></div></div><div class="stat-card-bg-icon"><i class="bi bi-file-earmark-person-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-green"><div class="stat-card-icon"><i class="bi bi-check-circle-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= $appStats['approved'] ?></div><div class="stat-card-label">Đã duyệt</div></div><div class="stat-card-bg-icon"><i class="bi bi-check-circle-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-purple"><div class="stat-card-icon"><i class="bi bi-x-circle-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= $appStats['rejected'] ?></div><div class="stat-card-label">Từ chối</div></div><div class="stat-card-bg-icon"><i class="bi bi-x-circle-fill"></i></div></div></div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-graph-up me-2 text-primary"></i>Ứng tuyển theo tháng</h5></div>
                        <div class="dash-card-body"><canvas id="appChart" height="120"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-pie-chart me-2"></i>Trạng thái hồ sơ</h5></div>
                        <div class="dash-card-body">
                            <canvas id="pieChart" height="200"></canvas>
                            <div class="d-flex justify-content-around text-center mt-3">
                                <div><div class="fw-bold text-warning"><?= $appStats['pending'] ?></div><div class="small text-muted">Chờ</div></div>
                                <div><div class="fw-bold text-success"><?= $appStats['approved'] ?></div><div class="small text-muted">Duyệt</div></div>
                                <div><div class="fw-bold text-danger"><?= $appStats['rejected'] ?></div><div class="small text-muted">Từ chối</div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header d-flex justify-content-between"><h5 class="dash-card-title"><i class="bi bi-briefcase me-2"></i>Tin tuyển dụng gần đây</h5><a href="<?= BASE_URL ?>/views/company/jobs.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a></div>
                        <div class="dash-card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light"><tr><th>Tiêu đề</th><th>Hồ sơ</th><th>Trạng thái</th></tr></thead>
                                <tbody>
                                    <?php foreach ($latestJobs as $job): ?>
                                    <tr>
                                        <td><a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>" class="small fw-semibold text-decoration-none"><?= htmlspecialchars(mb_substr($job['title'],0,30)) ?>...</a></td>
                                        <td class="text-center"><span class="badge bg-info"><?= $job['app_cnt'] ?></span></td>
                                        <td><?php $jB=['active'=>'success','closed'=>'secondary','draft'=>'warning']; ?><span class="badge bg-<?= $jB[$job['status']] ?>"><?= ucfirst($job['status']) ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($latestJobs)): ?><tr><td colspan="3" class="text-center text-muted py-3">Chưa có tin tuyển dụng</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header d-flex justify-content-between"><h5 class="dash-card-title"><i class="bi bi-person-badge me-2"></i>Hồ sơ mới nhất</h5><a href="<?= BASE_URL ?>/views/company/applications.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a></div>
                        <div class="dash-card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light"><tr><th>Ứng viên</th><th>Vị trí</th><th>Trạng thái</th></tr></thead>
                                <tbody>
                                    <?php foreach ($latestApps as $app): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($app['avatar'])): ?>
                                                <img src="<?= UPLOAD_URL.htmlspecialchars($app['avatar']) ?>" width="28" height="28" class="rounded-circle" style="object-fit:cover" alt="">
                                                <?php else: ?>
                                                <div class="user-role-icon role-applicant" style="width:28px;height:28px;font-size:0.7rem"><i class="bi bi-person"></i></div>
                                                <?php endif; ?>
                                                <span class="small fw-semibold"><?= htmlspecialchars($app['full_name']??'') ?></span>
                                            </div>
                                        </td>
                                        <td class="small text-muted"><?= htmlspecialchars(mb_substr($app['job_title']??'',0,25)) ?>...</td>
                                        <td><?php $aB=['pending'=>'warning','approved'=>'success','rejected'=>'danger'];$aL=['pending'=>'Chờ','approved'=>'Duyệt','rejected'=>'Từ chối']; ?><span class="badge bg-<?= $aB[$app['status']] ?>"><?= $aL[$app['status']] ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($latestApps)): ?><tr><td colspan="3" class="text-center text-muted py-3">Chưa có hồ sơ ứng tuyển</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php
$mLabels = json_encode(array_column($monthlyApps,'month'));
$mData   = json_encode(array_column($monthlyApps,'cnt'));
$extraJs = '
<script>
new Chart(document.getElementById("appChart"),{type:"bar",data:{labels:'.$mLabels.',datasets:[{label:"Hồ sơ ứng tuyển",data:'.$mData.',backgroundColor:"rgba(13,110,253,0.7)",borderRadius:6}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}});
new Chart(document.getElementById("pieChart"),{type:"doughnut",data:{labels:["Chờ duyệt","Đã duyệt","Từ chối"],datasets:[{data:['.$appStats['pending'].','.$appStats['approved'].','.$appStats['rejected'].'],backgroundColor:["#ffc107","#198754","#dc3545"],borderWidth:2}]},options:{responsive:true,cutout:"65%",plugins:{legend:{display:false}}}});
</script>';
require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
