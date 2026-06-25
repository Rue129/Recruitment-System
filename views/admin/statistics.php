<?php
// views/admin/statistics.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/User.php';
require_once dirname(dirname(__DIR__)) . '/models/Application.php';

$pageTitle   = 'Thống kê - Admin';
$totalUsers  = dbCount('users');
$totalJobs   = dbCount('jobs');
$totalApps   = dbCount('applications');
$totalCos    = dbCount('companies');
$roleCounts  = User::countByRole();
$appStats    = Application::countByStatus();
$regStats    = User::getRegistrationStats(12);
$appMonthly  = Application::getMonthlyStats(12);
$topCompanies  = dbQuery("SELECT c.name, COUNT(j.id) as job_cnt FROM companies c LEFT JOIN jobs j ON c.id=j.company_id GROUP BY c.id ORDER BY job_cnt DESC LIMIT 10");
$topCategories = dbQuery("SELECT cat.name, COUNT(j.id) as cnt FROM categories cat LEFT JOIN jobs j ON cat.id=j.category_id AND j.status='active' GROUP BY cat.id ORDER BY cnt DESC");

$sidebarType='admin'; $activePage='statistics';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Thống kê tổng hợp</h4></div>
        </div>
        <div class="dash-content">
            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="stat-card stat-card-blue"><div class="stat-card-icon"><i class="bi bi-people-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= number_format($totalUsers) ?></div><div class="stat-card-label">Tổng người dùng</div></div><div class="stat-card-bg-icon"><i class="bi bi-people-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-green"><div class="stat-card-icon"><i class="bi bi-briefcase-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= number_format($totalJobs) ?></div><div class="stat-card-label">Tin tuyển dụng</div></div><div class="stat-card-bg-icon"><i class="bi bi-briefcase-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-orange"><div class="stat-card-icon"><i class="bi bi-file-earmark-text-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= number_format($totalApps) ?></div><div class="stat-card-label">Đơn ứng tuyển</div></div><div class="stat-card-bg-icon"><i class="bi bi-file-earmark-text-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-purple"><div class="stat-card-icon"><i class="bi bi-building-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= number_format($totalCos) ?></div><div class="stat-card-label">Doanh nghiệp</div></div><div class="stat-card-bg-icon"><i class="bi bi-building-fill"></i></div></div></div>
            </div>

            <!-- Charts -->
            <div class="row g-3 mb-4">
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-graph-up me-2 text-primary"></i>Xu hướng 12 tháng</h5></div>
                        <div class="dash-card-body"><canvas id="trendChart" height="100"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-pie-chart me-2"></i>Tỷ lệ người dùng</h5></div>
                        <div class="dash-card-body"><canvas id="roleChart" height="220"></canvas></div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-building me-2"></i>Top công ty có nhiều tin nhất</h5></div>
                        <div class="dash-card-body p-0">
                            <table class="table table-sm mb-0">
                                <thead class="table-light"><tr><th>Công ty</th><th class="text-end">Số tin</th></tr></thead>
                                <tbody>
                                    <?php foreach ($topCompanies as $co): ?>
                                    <tr><td><?= htmlspecialchars($co['name']) ?></td><td class="text-end"><span class="badge bg-primary"><?= $co['job_cnt'] ?></span></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-tags me-2"></i>Ngành nghề theo số việc làm</h5></div>
                        <div class="dash-card-body"><canvas id="catChart" height="220"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php
$allLabels = [];
$regMap = []; $appMap = [];
foreach ($regStats as $r) { $regMap[$r['month']] = $r['cnt']; $allLabels[] = $r['month']; }
foreach ($appMonthly as $a) { $appMap[$a['month']] = $a['cnt']; $allLabels[] = $a['month']; }
$allLabels = array_unique($allLabels); sort($allLabels);
$finalReg = $finalApp = [];
foreach ($allLabels as $l) { $finalReg[] = $regMap[$l]??0; $finalApp[] = $appMap[$l]??0; }

$catNames = json_encode(array_column($topCategories,'name'));
$catCounts = json_encode(array_column($topCategories,'cnt'));

$extraJs = '
<script>
new Chart(document.getElementById("trendChart"),{type:"line",data:{labels:'.json_encode($allLabels).',datasets:[{label:"Đăng ký",data:'.json_encode($finalReg).',borderColor:"#0d6efd",backgroundColor:"rgba(13,110,253,0.1)",tension:0.4,fill:true},{label:"Ứng tuyển",data:'.json_encode($finalApp).',borderColor:"#198754",backgroundColor:"rgba(25,135,84,0.1)",tension:0.4,fill:true}]},options:{responsive:true,plugins:{legend:{position:"top"}},scales:{y:{beginAtZero:true}}}});
new Chart(document.getElementById("roleChart"),{type:"doughnut",data:{labels:["Admin","Doanh nghiệp","Ứng viên"],datasets:[{data:['.$roleCounts['admin'].','.$roleCounts['company'].','.$roleCounts['applicant'].'],backgroundColor:["#dc3545","#0d6efd","#198754"],borderWidth:2}]},options:{responsive:true,cutout:"60%",plugins:{legend:{position:"bottom"}}}});
new Chart(document.getElementById("catChart"),{type:"bar",data:{labels:'.$catNames.',datasets:[{label:"Số việc làm",data:'.$catCounts.',backgroundColor:"rgba(13,110,253,0.75)",borderRadius:6}]},options:{responsive:true,indexAxis:"y",plugins:{legend:{display:false}},scales:{x:{beginAtZero:true}}}});
</script>';
require dirname(dirname(__DIR__)) . '/includes/footer.php';
?>
