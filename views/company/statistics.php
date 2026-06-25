<?php
// views/company/statistics.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Application.php';

$companyId   = (int)$_SESSION['company_id'];
$appStats    = Application::countByStatus($companyId);
$totalJobs   = dbCount('jobs', "company_id=$companyId");
$activeJobs  = dbCount('jobs', "company_id=$companyId AND status='active'");
$closedJobs  = dbCount('jobs', "company_id=$companyId AND status='closed'");

$monthlyApps = Application::getMonthlyStats(6, $companyId);

$topJobs = dbQuery("SELECT j.title, COUNT(a.id) as cnt
                    FROM jobs j LEFT JOIN applications a ON j.id=a.job_id
                    WHERE j.company_id=$companyId
                    GROUP BY j.id ORDER BY cnt DESC LIMIT 5");

$pageTitle   = 'Thống kê tuyển dụng';
$sidebarType = 'company'; $activePage = 'statistics';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Thống kê tuyển dụng</h4></div>
        </div>
        <div class="dash-content">
            <!-- Summary -->
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="stat-card stat-card-blue"><div class="stat-card-icon"><i class="bi bi-briefcase-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= $totalJobs ?></div><div class="stat-card-label">Tổng tin đăng</div></div><div class="stat-card-bg-icon"><i class="bi bi-briefcase-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-green"><div class="stat-card-icon"><i class="bi bi-play-circle-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= $activeJobs ?></div><div class="stat-card-label">Đang tuyển</div></div><div class="stat-card-bg-icon"><i class="bi bi-play-circle-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-orange"><div class="stat-card-icon"><i class="bi bi-file-earmark-person-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= array_sum($appStats) ?></div><div class="stat-card-label">Tổng hồ sơ</div></div><div class="stat-card-bg-icon"><i class="bi bi-file-earmark-person-fill"></i></div></div></div>
                <div class="col-md-3"><div class="stat-card stat-card-purple"><div class="stat-card-icon"><i class="bi bi-check-circle-fill"></i></div><div class="stat-card-body"><div class="stat-card-number"><?= $appStats['approved'] ?></div><div class="stat-card-label">Hồ sơ đã duyệt</div></div><div class="stat-card-bg-icon"><i class="bi bi-check-circle-fill"></i></div></div></div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-graph-up me-2 text-primary"></i>Hồ sơ ứng tuyển theo tháng</h5></div>
                        <div class="dash-card-body"><canvas id="monthlyChart" height="120"></canvas></div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-pie-chart me-2"></i>Trạng thái hồ sơ</h5></div>
                        <div class="dash-card-body">
                            <canvas id="statusChart" height="220"></canvas>
                            <div class="row text-center mt-3">
                                <div class="col-4"><div class="fw-bold text-warning fs-5"><?= $appStats['pending'] ?></div><div class="small text-muted">Chờ</div></div>
                                <div class="col-4"><div class="fw-bold text-success fs-5"><?= $appStats['approved'] ?></div><div class="small text-muted">Duyệt</div></div>
                                <div class="col-4"><div class="fw-bold text-danger fs-5"><?= $appStats['rejected'] ?></div><div class="small text-muted">Từ chối</div></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-trophy me-2 text-warning"></i>Top tin tuyển dụng nhiều hồ sơ nhất</h5></div>
                        <div class="dash-card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light"><tr><th>Tên vị trí</th><th class="text-end">Hồ sơ</th></tr></thead>
                                <tbody>
                                    <?php foreach ($topJobs as $j): ?>
                                    <tr>
                                        <td class="small"><?= htmlspecialchars(mb_substr($j['title'],0,40)) ?></td>
                                        <td class="text-end"><span class="badge bg-primary"><?= $j['cnt'] ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($topJobs)): ?><tr><td colspan="2" class="text-center text-muted py-3">Chưa có dữ liệu</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-bar-chart me-2"></i>Tỷ lệ duyệt hồ sơ</h5></div>
                        <div class="dash-card-body">
                            <?php
                            $total = array_sum($appStats);
                            $rates = [
                                'Đã duyệt'  => ['count'=>$appStats['approved'],'color'=>'bg-success'],
                                'Từ chối'   => ['count'=>$appStats['rejected'],'color'=>'bg-danger'],
                                'Chờ duyệt' => ['count'=>$appStats['pending'], 'color'=>'bg-warning'],
                            ];
                            foreach ($rates as $label => $r):
                                $pct = $total > 0 ? round($r['count']/$total*100,1) : 0;
                            ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span><?= $label ?></span>
                                    <span class="fw-bold"><?= $r['count'] ?> (<?= $pct ?>%)</span>
                                </div>
                                <div class="progress" style="height:10px;border-radius:10px">
                                    <div class="progress-bar <?= $r['color'] ?>" style="width:<?= $pct ?>%;border-radius:10px"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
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
new Chart(document.getElementById("monthlyChart"),{type:"line",data:{labels:'.$mLabels.',datasets:[{label:"Hồ sơ ứng tuyển",data:'.$mData.',borderColor:"#0d6efd",backgroundColor:"rgba(13,110,253,0.1)",tension:0.4,fill:true,pointRadius:4}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{stepSize:1}}}}});
new Chart(document.getElementById("statusChart"),{type:"doughnut",data:{labels:["Chờ duyệt","Đã duyệt","Từ chối"],datasets:[{data:['.$appStats['pending'].','.$appStats['approved'].','.$appStats['rejected'].'],backgroundColor:["#ffc107","#198754","#dc3545"],borderWidth:2}]},options:{responsive:true,cutout:"65%",plugins:{legend:{position:"bottom"}}}});
</script>';
require dirname(dirname(__DIR__)) . '/includes/footer.php';
?>
