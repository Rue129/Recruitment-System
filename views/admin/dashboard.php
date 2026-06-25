<?php
// views/admin/dashboard.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/User.php';
require_once dirname(dirname(__DIR__)) . '/models/Application.php';

$pageTitle   = 'Dashboard Admin - RecruitPro';
$totalUsers  = dbCount('users');
$totalJobs   = dbCount('jobs');
$totalApps   = dbCount('applications');
$totalCos    = dbCount('companies');
$roleCounts  = User::countByRole();
$appStats    = Application::countByStatus();
$regStats    = User::getRegistrationStats(6);
$appMonthly  = Application::getMonthlyStats(6);
$newCompanies = dbQuery("SELECT c.*, u.email FROM companies c LEFT JOIN users u ON c.user_id=u.id ORDER BY c.created_at DESC LIMIT 5");
$newJobs      = dbQuery("SELECT j.*, c.name as company_name FROM jobs j LEFT JOIN companies c ON j.company_id=c.id ORDER BY j.created_at DESC LIMIT 5");

$sidebarType = 'admin';
$activePage  = 'dashboard';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>

    <main class="dashboard-main" id="dashboardMain">
        <!-- Top bar -->
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold">Dashboard</h4>
                <small class="text-muted">Tổng quan hệ thống</small>
            </div>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-muted small"><?= date('d/m/Y H:i') ?></span>
            </div>
        </div>

        <div class="dash-content">
            <!-- Stats Cards -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-card-blue">
                        <div class="stat-card-icon"><i class="bi bi-people-fill"></i></div>
                        <div class="stat-card-body">
                            <div class="stat-card-number"><?= number_format($totalUsers) ?></div>
                            <div class="stat-card-label">Tổng người dùng</div>
                            <div class="stat-card-sub">
                                <i class="bi bi-building me-1"></i><?= $roleCounts['company'] ?> DN |
                                <i class="bi bi-person me-1 ms-1"></i><?= $roleCounts['applicant'] ?> UV
                            </div>
                        </div>
                        <div class="stat-card-bg-icon"><i class="bi bi-people-fill"></i></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-card-green">
                        <div class="stat-card-icon"><i class="bi bi-briefcase-fill"></i></div>
                        <div class="stat-card-body">
                            <div class="stat-card-number"><?= number_format($totalJobs) ?></div>
                            <div class="stat-card-label">Tin tuyển dụng</div>
                            <div class="stat-card-sub">
                                Active: <?= dbCount('jobs', "status='active'") ?>
                            </div>
                        </div>
                        <div class="stat-card-bg-icon"><i class="bi bi-briefcase-fill"></i></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-card-orange">
                        <div class="stat-card-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                        <div class="stat-card-body">
                            <div class="stat-card-number"><?= number_format($totalApps) ?></div>
                            <div class="stat-card-label">Đơn ứng tuyển</div>
                            <div class="stat-card-sub">
                                Chờ: <?= $appStats['pending'] ?> | Duyệt: <?= $appStats['approved'] ?>
                            </div>
                        </div>
                        <div class="stat-card-bg-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-card-purple">
                        <div class="stat-card-icon"><i class="bi bi-building-fill"></i></div>
                        <div class="stat-card-body">
                            <div class="stat-card-number"><?= number_format($totalCos) ?></div>
                            <div class="stat-card-label">Doanh nghiệp</div>
                            <div class="stat-card-sub">
                                Đã duyệt: <?= dbCount('companies',"status='approved'") ?>
                            </div>
                        </div>
                        <div class="stat-card-bg-icon"><i class="bi bi-building-fill"></i></div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row g-3 mb-4">
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header">
                            <h5 class="dash-card-title"><i class="bi bi-graph-up me-2 text-primary"></i>Thống kê đăng ký & ứng tuyển</h5>
                        </div>
                        <div class="dash-card-body">
                            <canvas id="lineChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="dash-card">
                        <div class="dash-card-header">
                            <h5 class="dash-card-title"><i class="bi bi-pie-chart me-2 text-warning"></i>Trạng thái đơn ứng tuyển</h5>
                        </div>
                        <div class="dash-card-body">
                            <canvas id="doughnutChart" height="200"></canvas>
                            <div class="chart-legend mt-3">
                                <div class="d-flex justify-content-around text-center">
                                    <div>
                                        <div class="fw-bold text-warning fs-5"><?= $appStats['pending'] ?></div>
                                        <div class="small text-muted">Chờ duyệt</div>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-success fs-5"><?= $appStats['approved'] ?></div>
                                        <div class="small text-muted">Đã duyệt</div>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-danger fs-5"><?= $appStats['rejected'] ?></div>
                                        <div class="small text-muted">Từ chối</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tables Row -->
            <div class="row g-3">
                <!-- New Companies -->
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header d-flex justify-content-between">
                            <h5 class="dash-card-title"><i class="bi bi-building me-2"></i>Doanh nghiệp mới</h5>
                            <a href="<?= BASE_URL ?>/views/admin/companies.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
                        </div>
                        <div class="dash-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Công ty</th>
                                            <th>Trạng thái</th>
                                            <th>Ngày đăng ký</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($newCompanies as $co): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold small"><?= htmlspecialchars($co['name']) ?></div>
                                                <div class="text-muted" style="font-size:0.72rem"><?= htmlspecialchars($co['email']) ?></div>
                                            </td>
                                            <td>
                                                <?php
                                                $sBadge = ['pending'=>'warning','approved'=>'success','rejected'=>'danger'];
                                                $sLabel = ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối'];
                                                ?>
                                                <span class="badge bg-<?= $sBadge[$co['status']] ?>">
                                                    <?= $sLabel[$co['status']] ?>
                                                </span>
                                            </td>
                                            <td class="small text-muted"><?= date('d/m/Y', strtotime($co['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New Jobs -->
                <div class="col-lg-6">
                    <div class="dash-card">
                        <div class="dash-card-header d-flex justify-content-between">
                            <h5 class="dash-card-title"><i class="bi bi-briefcase me-2"></i>Tin tuyển dụng mới</h5>
                            <a href="<?= BASE_URL ?>/views/admin/jobs.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
                        </div>
                        <div class="dash-card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tiêu đề</th>
                                            <th>Công ty</th>
                                            <th>Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($newJobs as $job): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>" class="small fw-semibold text-primary text-decoration-none">
                                                    <?= htmlspecialchars(mb_substr($job['title'],0,35)) ?>...
                                                </a>
                                            </td>
                                            <td class="small text-muted"><?= htmlspecialchars($job['company_name']) ?></td>
                                            <td>
                                                <?php $jBadge = ['active'=>'success','closed'=>'secondary','draft'=>'warning']; ?>
                                                <span class="badge bg-<?= $jBadge[$job['status']] ?>"><?= ucfirst($job['status']) ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div><!-- end dash-content -->
    </main>
</div>

<?php
// Build chart data
$regLabels = array_column($regStats, 'month');
$regData   = array_column($regStats, 'cnt');
$appLabels = array_column($appMonthly, 'month');
$appData   = array_column($appMonthly, 'cnt');
// Merge labels
$allLabels = array_unique(array_merge($regLabels, $appLabels));
sort($allLabels);
$regDataMap = array_combine($regLabels, $regData);
$appDataMap = array_combine($appLabels, $appData);
$finalReg = $finalApp = [];
foreach ($allLabels as $l) {
    $finalReg[] = $regDataMap[$l] ?? 0;
    $finalApp[] = $appDataMap[$l] ?? 0;
}
$labelsJson  = json_encode($allLabels);
$regJson     = json_encode($finalReg);
$appJson     = json_encode($finalApp);
$extraJs = <<<JS
<script>
// Line Chart
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: $labelsJson,
        datasets: [
            {
                label: 'Đăng ký mới',
                data: $regJson,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13,110,253,0.1)',
                tension: 0.4, fill: true, pointRadius: 4
            },
            {
                label: 'Ứng tuyển',
                data: $appJson,
                borderColor: '#198754',
                backgroundColor: 'rgba(25,135,84,0.1)',
                tension: 0.4, fill: true, pointRadius: 4
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
// Doughnut
new Chart(document.getElementById('doughnutChart'), {
    type: 'doughnut',
    data: {
        labels: ['Chờ duyệt', 'Đã duyệt', 'Từ chối'],
        datasets: [{
            data: [{$appStats['pending']}, {$appStats['approved']}, {$appStats['rejected']}],
            backgroundColor: ['#ffc107','#198754','#dc3545'],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});
</script>
JS;
require dirname(dirname(__DIR__)) . '/includes/footer.php';
?>
